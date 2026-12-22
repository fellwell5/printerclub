(function () {
    "use strict";

    const { tr, el, toast, busy, $id } = window.pc;
    const api = (method, path, body) => window.pc.api(method, "/bon" + path, body);
    const DAYS = tr("Mo,Di,Mi,Do,Fr,Sa,So").split(",");
    const SCHEDULE = { mode: "off", time: "07:00", days: [1, 2, 3, 4, 5, 6, 7], from: "09:00", to: "20:00", every: 3, only_home: false };
    const STARTERS = [
        { name: tr("Morgenbriefing"), blocks: ["header", "briefing", "weather", "calendar", "animal"], schedule: { mode: "daily", time: "07:00" } },
        { name: tr("Überraschung!"), blocks: ["animal", "ai"], schedule: { mode: "surprise", only_home: true } },
        { name: tr("Rätselpause"), blocks: ["crossword", "sudoku"], schedule: {} },
        { name: tr("Sonntagsspaß"), blocks: ["maze", "sudoku", "animal"], schedule: { mode: "daily", time: "10:00", days: [7] } },
        { name: tr("Nachrichten & Witz"), blocks: ["news", "web"], schedule: {} },
        { name: tr("Post von IFTTT & Co."), blocks: [["header", { title: tr("Pling!") }], ["message", { text: "{{text}}" }]], schedule: {} },
        { name: tr("Lied des Tages"), blocks: ["spotify"], schedule: {} },
        { name: tr("MedAT täglich"), blocks: ["header", "medat"], schedule: { mode: "daily", time: "07:00" } },
        { name: tr("Leerer Bon"), blocks: ["header"], schedule: {} },
    ];

    // What to enter where. {{...}} are the placeholders for the blocks.
    const SERVICES = {
        "IFTTT": (url) => tr(`Bei „Then That“ den Dienst Webhooks wählen, dann „Make a web request“.

URL: %s
Method: POST
Content Type: application/json
Body: {"text": "Hier in IFTTT „Add ingredient“ einfügen"}

Im Bon steht der Wert dann mit {{text}}.
IFTTT kann für Webhooks ein Abo verlangen.`, url),
        "Zapier": (url) => tr(`Als Aktion „Webhooks by Zapier“ wählen, dann „POST“.

URL: %s
Payload Type: json
Data: text = gewünschtes Feld aus dem Auslöser

Im Bon steht der Wert dann mit {{text}}.
Zapier kann für Webhooks ein Abo verlangen. Make und n8n funktionieren genauso.`, url),
        "Home Assistant": (url) => tr(`# configuration.yaml
rest_command:
  printerclub_bon:
    url: "%s"
    method: post
    content_type: "application/json"
    payload: '{"text": {{ text | tojson }}}'

# Aktion in einer Automation, zum Beispiel wenn die Waschmaschine fertig ist
- action: rest_command.printerclub_bon
  data:
    text: "Die Waschmaschine ist fertig!"`, url),
        [tr("iPhone Kurzbefehle")]: (url) => tr(`Aktion „Inhalte von URL abrufen“ hinzufügen.

URL: %s
Methode: POST
Haupttext anfordern: JSON
Feld hinzufügen (Text): text = Eingabe oder diktierter Text

Tipp: Mit „Text diktieren“ davor druckst du per Siri.`, url),
        "GitHub": (url) => tr(`Im Repo: Settings, Webhooks, Add webhook.

Payload URL: %s
Content type: application/json

Platzhalter im Bon, zum Beispiel:
{{repository.full_name}}
{{head_commit.message}}
{{pusher.name}}`, url),
        "Terminal (curl)": (url) => tr(`curl -X POST "%s" \\
  -H "Content-Type: application/json" \\
  -d '{"text": "Hallo Drucker!"}'`, url),
    };

    let state = { bons: [], types: {}, printers: [], calendars: [], presence: null, ai: false };
    let bon = null;
    let dirty = false;
    let previewTimer = null;
    let previewRun = 0;

    function newBlock(type) {
        if (Array.isArray(type)) {
            const block = newBlock(type[0]);
            Object.assign(block.options, type[1]);
            return block;
        }
        const options = {};
        for (const [key, field] of Object.entries(state.types[type].fields)) options[key] = field.default;
        return { type, options };
    }

    // --- list ---------------------------------------------------------------

    function when(b) {
        const s = b.schedule;
        if (b.next_run_at === null) return b.hook_token ? tr("Wird von anderen Diensten ausgelöst") : tr("Druckt nur auf Knopfdruck");
        const home = s.only_home ? tr(", nur wenn du zuhause bist") : "";
        if (s.mode === "surprise") return tr("Überraschung, etwa alle %d Tage", s.every) + home;
        const days = s.days.length === 7 ? tr("Täglich") : s.days.map((d) => DAYS[d - 1]).join(", ");
        return tr("%s um %s", days, s.time) + home;
    }

    function drawList() {
        $id("bons").replaceChildren(...(state.bons.length ? state.bons.map((b) => el("div", { className: "bon-block bon-item" },
            el("div", {}, el("strong", { textContent: b.name }), el("div", { className: "text-muted", textContent: when(b) })),
            el("button", { type: "button", className: "btn btn-primary btn-sm", textContent: tr("Bearbeiten"), onclick: () => edit(b) }),
            el("button", { type: "button", className: "btn btn-outline-primary btn-sm", textContent: b.share_code ? tr("Link kopieren") : tr("Teilen"), onclick: (e) => busy(e.target, () => share(b)) }),
            ...(b.share_code ? [el("button", { type: "button", className: "btn btn-link text-secondary btn-sm", textContent: tr("Nicht mehr teilen"), onclick: (e) => busy(e.target, () => unshare(b)) })] : []),
            el("button", { type: "button", className: "btn btn-link text-danger btn-sm", textContent: tr("Löschen"), onclick: (e) => busy(e.target, () => remove(b)) }),
        )) : [el("p", { className: "text-muted", textContent: tr("Noch keine Bons. Such dir oben eine Vorlage aus.") })]));

        $id("aiMissing").classList.toggle("d-none", state.ai);
        $id("designBtn").disabled = !state.ai;
        const p = state.presence;
        $id("presenceState").textContent = !p ? tr("Verbinde Home Assistant, damit Bons nur kommen, wenn du da bist.")
            : p.changed_at === null ? tr("Eingerichtet, aber es kam noch keine Meldung.")
            : ["unknown", "unavailable", "None", ""].includes(p.state) ? tr("Home Assistant kennt diese Person nicht oder weiß gerade nicht, wo sie ist. Prüfe den Namen der Person.")
            : (p.is_home ? tr("Du bist gerade zuhause (gemeldet %s).", new Date(p.changed_at * 1000).toLocaleString(tr("de-AT")))
                : tr("Du bist gerade unterwegs (gemeldet %s).", new Date(p.changed_at * 1000).toLocaleString(tr("de-AT"))))
                + (p.is_home ? "" : " " + (p.state === null ? tr("Stimmt nicht? Dann passt vermutlich der Name der Person in Home Assistant nicht. Richte es unten neu ein.") : tr("Home Assistant meldet: %s", p.state)));
        $id("presenceBtn").textContent = p ? tr("Neu einrichten") : tr("Einrichten");
    }

    async function reload() {
        state = await api("GET", "");
        drawList();
    }

    async function share(b) {
        const { share_code } = await api("PUT", `/${b.bon_id}/share`, { on: true });
        const link = `${location.origin}/app-bons.php?vorlage=${share_code}`;
        await reload();
        try {
            await navigator.clipboard.writeText(link);
            toast(tr("Link kopiert. Deine Kalender und dein Ort werden nicht mitgeteilt, Texte schon."));
        } catch (error) {
            window.prompt(tr("Link zum Teilen"), link);
        }
    }

    async function unshare(b) {
        await api("PUT", `/${b.bon_id}/share`, { on: false });
        await reload();
    }

    async function remove(b) {
        if (!window.confirm(tr("„%s“ wirklich löschen?", b.name))) return;
        await api("DELETE", `/${b.bon_id}`);
        await reload();
    }

    // --- editor -------------------------------------------------------------

    function edit(source) {
        bon = structuredClone(source);
        bon.schedule = { ...SCHEDULE, ...bon.schedule };
        dirty = !bon.bon_id;
        $id("bonList").classList.add("d-none");
        $id("bonEditor").classList.remove("d-none");
        $id("bonName").value = bon.name;
        const known = state.printers.some((p) => p.printer_id == bon.printer_id);
        if (!known) bon.printer_id = bon.bon_id ? null : (state.printers[0]?.printer_id ?? null);
        $id("bonPrinter").replaceChildren(
            el("option", { value: "", textContent: state.printers.length ? tr("Kein Drucker") : tr("Noch kein verifizierter Drucker") }),
            ...state.printers.map((p) => el("option", { value: p.printer_id, textContent: p.friendly_name })));
        $id("bonPrinter").value = bon.printer_id ?? "";
        $id("palette").replaceChildren(...Object.entries(state.types).map(([type, info]) =>
            el("button", { type: "button", onclick: () => { if (bon.blocks.length < 12) { bon.blocks.push(newBlock(type)); drawBlocks(); changed(); } else toast(tr("Mehr als 12 Bausteine passen nicht."), false); } },
                el("ion-icon", { name: info.icon }), info.label)));
        drawBlocks();
        drawSchedule();
        drawHook();
        preview();
        window.scrollTo(0, 0);
    }

    function changed() {
        dirty = true;
        clearTimeout(previewTimer);
        previewTimer = setTimeout(() => preview(), 600);
    }

    function fieldInput(block, key, field) {
        const set = (value) => { block.options[key] = value; changed(); };
        const value = block.options[key];
        if (field.type === "check") return el("input", { type: "checkbox", checked: !!value, onchange: (e) => set(e.target.checked) });
        if (field.type === "select") {
            const select = el("select", { className: "form-control", onchange: (e) => set(e.target.value) }, ...field.options.map((o, i) => el("option", { value: o, textContent: field.names[i] })));
            select.value = value;
            return select;
        }
        if (field.type === "calendars") return calendarInput(value, set);
        if (field.type === "area") return el("textarea", { className: "form-control", rows: 3, maxLength: 1000, value, oninput: (e) => set(e.target.value) });
        const input = el("input", { type: field.type, className: "form-control", value, oninput: (e) => set(e.target.value) });
        if (field.type === "text" || field.type === "url") input.maxLength = field.max || 120;
        if (field.type === "number") { input.min = field.min; input.max = field.maxValue; }
        return input;
    }

    // An empty value means all calendars, also those added later
    function calendarInput(value, set) {
        const ids = value ? value.split(",").map(Number) : [];
        const boxes = state.calendars.map((calendar) => el("input", { type: "checkbox", value: calendar.calendar_id, checked: !ids.length || ids.includes(calendar.calendar_id) }));
        boxes.forEach((box) => box.addEventListener("change", () => {
            const chosen = boxes.filter((b) => b.checked);
            if (!chosen.length) {
                box.checked = true;
                toast(tr("Mindestens ein Kalender muss ausgewählt sein."), false);
                return;
            }
            set(chosen.length === boxes.length ? "" : chosen.map((b) => b.value).join(","));
        }));
        return el("div", {},
            ...boxes.map((box, i) => el("label", {}, box, " " + state.calendars[i].name)),
            el("a", { href: "/app-settings.php#kalender", target: "_blank", textContent: boxes.length ? tr("Kalender verwalten") : tr("Ersten Kalender hinterlegen") }));
    }

    // Calendars are managed in another tab, so look again when the user comes back
    window.addEventListener("focus", async () => {
        if (!bon) return;
        const calendars = await api("GET", "/calendar").catch(() => state.calendars);
        if (!bon || JSON.stringify(calendars) === JSON.stringify(state.calendars)) return;
        state.calendars = calendars;
        drawBlocks();
        preview();
    });

    function drawBlocks() {
        const move = (i, by) => { bon.blocks.splice(i + by, 0, ...bon.blocks.splice(i, 1)); drawBlocks(); changed(); };
        $id("blocks").replaceChildren(...bon.blocks.map((block, i) => {
            const info = state.types[block.type];
            return el("div", { className: "bon-block" },
                el("div", { className: "bon-block-head" },
                    el("span", {}, el("ion-icon", { name: info.icon }), info.label),
                    el("span", {},
                        el("button", { type: "button", textContent: "↑", ariaLabel: tr("%s nach oben", info.label), disabled: i === 0, onclick: () => move(i, -1) }),
                        el("button", { type: "button", textContent: "↓", ariaLabel: tr("%s nach unten", info.label), disabled: i === bon.blocks.length - 1, onclick: () => move(i, 1) }),
                        el("button", { type: "button", textContent: "✕", ariaLabel: tr("%s entfernen", info.label), onclick: () => { bon.blocks.splice(i, 1); drawBlocks(); changed(); } }))),
                ...Object.entries(info.fields).map(([key, field]) => field.type === "check"
                    ? el("label", {}, fieldInput(block, key, field), " " + field.label)
                    : el(field.type === "calendars" ? "div" : "label", { className: "bon-field" }, field.label, fieldInput(block, key, field))),
                ...(info.ai ? [el("div", { className: "text-muted mt-2", textContent: block.type === "medat" ? tr("BMS-Fragen schreibt und prüft die KI beim Drucken (OpenRouter), KFF-Aufgaben entstehen ohne KI. Alle Aufgaben sind auf Deutsch wie in der Prüfung.")
                    : block.type === "briefing"
                    ? tr("Die Inhalte dieses Bons gehen dafür an die KI (OpenRouter), nur Spotify nicht.") : tr("Der Text entsteht beim Drucken neu (OpenRouter).") })] : []));
        }));
    }

    function drawSchedule() {
        const s = bon.schedule;
        $id("mode").value = s.mode;
        for (const key of ["time", "from", "to", "every"]) $id(key).value = s[key];
        $id("onlyHome").checked = s.only_home;
        $id("dailyFields").classList.toggle("d-none", s.mode !== "daily");
        $id("surpriseFields").classList.toggle("d-none", s.mode !== "surprise");
        $id("homeField").classList.toggle("d-none", s.mode === "off" && !bon.hook_token);
        $id("days").replaceChildren(...DAYS.map((name, i) => el("label", {},
            el("input", { type: "checkbox", checked: s.days.includes(i + 1), onchange: (e) => { s.days = e.target.checked ? [...s.days, i + 1] : s.days.filter((d) => d !== i + 1); dirty = true; } }),
            el("span", { textContent: name }))));
    }

    function hookUrl() {
        return `${location.origin}/api/hook/${bon.hook_token}`;
    }

    function drawHook() {
        $id("hookOn").classList.toggle("d-none", !!bon.hook_token);
        $id("hookBox").classList.toggle("d-none", !bon.hook_token);
        if (!bon.hook_token) return;
        $id("hookUrl").value = hookUrl();
        $id("hookHelp").textContent = SERVICES[$id("hookService").value](hookUrl());
    }

    async function setHook(on) {
        bon.hook_token = (await api("PUT", `/${bon.bon_id}/hook`, { on })).hook_token;
        drawHook();
        drawSchedule();
        await reload();
    }

    async function preview(live = false) {
        clearTimeout(previewTimer);
        const run = ++previewRun;
        $id("previewState").textContent = live ? tr("Die KI schreibt …") : tr("Vorschau wird gezeichnet …");
        try {
            const blob = await api("POST", "/preview", { blocks: bon.blocks, live });
            if (run !== previewRun) return;
            const old = $id("preview").src;
            $id("preview").src = URL.createObjectURL(blob);
            if (old) URL.revokeObjectURL(old);
            $id("previewState").textContent = tr("Rätsel und Tiere werden bei jedem Druck neu gemischt.");
        } catch (error) {
            if (run === previewRun) $id("previewState").textContent = error.message;
        }
    }

    async function save() {
        const body = { name: bon.name, printer_id: bon.printer_id, blocks: bon.blocks, schedule: bon.schedule };
        const saved = bon.bon_id ? await api("PUT", `/${bon.bon_id}`, body) : await api("POST", "", body);
        bon.bon_id = saved.bon_id;
        bon.schedule = saved.schedule;
        drawSchedule();
        dirty = false;
        await reload();
    }

    function close() {
        if (dirty && !window.confirm(tr("Änderungen verwerfen?"))) return;
        dirty = false;
        bon = null;
        previewRun++;
        clearTimeout(previewTimer);
        $id("bonEditor").classList.add("d-none");
        $id("bonList").classList.remove("d-none");
    }

    $id("bonName").addEventListener("input", (e) => { bon.name = e.target.value; dirty = true; });
    $id("bonPrinter").addEventListener("change", (e) => { bon.printer_id = e.target.value ? Number(e.target.value) : null; dirty = true; });
    $id("mode").addEventListener("change", (e) => { bon.schedule.mode = e.target.value; dirty = true; drawSchedule(); });
    for (const key of ["time", "from", "to", "every"]) $id(key).addEventListener("change", (e) => { bon.schedule[key] = e.target.value; dirty = true; });
    $id("onlyHome").addEventListener("change", (e) => { bon.schedule.only_home = e.target.checked; dirty = true; });
    $id("backBtn").addEventListener("click", close);
    $id("liveBtn").addEventListener("click", (e) => busy(e.target, () => preview(true)));
    $id("saveBtn").addEventListener("click", (e) => busy(e.target, async () => {
        await save();
        toast(bon.schedule.mode !== "off" && !bon.printer_id ? tr("Gespeichert. Für den Zeitplan fehlt noch ein Drucker.") : tr("Gespeichert"));
    }));
    $id("printBtn").addEventListener("click", (e) => busy(e.target, async () => {
        if (!bon.printer_id) throw new Error(tr("Wähle zuerst einen Drucker."));
        await save();
        const { printed } = await api("POST", `/${bon.bon_id}/print`);
        toast(printed ? tr("Wird gedruckt!") : tr("Der Drucker ist gerade offline."), printed);
    }));
    $id("hookService").replaceChildren(...Object.keys(SERVICES).map((name) => el("option", { value: name, textContent: name })));
    $id("hookService").addEventListener("change", drawHook);
    $id("hookOn").addEventListener("click", (e) => busy(e.target, async () => {
        if (!bon.printer_id) throw new Error(tr("Wähle zuerst einen Drucker."));
        await save();
        await setHook(true);
    }));
    $id("hookOff").addEventListener("click", (e) => busy(e.target, async () => {
        if (window.confirm(tr("Die Adresse funktioniert dann nicht mehr, und wartende Drucke werden gelöscht. Ausschalten?"))) await setHook(false);
    }));
    $id("hookCopy").addEventListener("click", (e) => busy(e.target, async () => {
        $id("hookUrl").select();
        await navigator.clipboard.writeText(hookUrl());
        toast(tr("Adresse kopiert"));
    }));
    $id("hookTest").addEventListener("click", (e) => busy(e.target, async () => {
        if (dirty) await save();
        const response = await fetch(hookUrl(), { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ text: tr("Test von printerclub: Die Verbindung klappt!") }) });
        if (!response.ok) throw new Error(response.status === 429 ? tr("Zu viele Drucke, bitte später noch einmal.") : tr("Der Test hat nicht geklappt."));
        const night = new Date((await response.json()).not_before) - Date.now() > 120000;
        toast(night ? tr("Es ist Nacht. Der Bon druckt um 7 Uhr.") : bon.schedule.only_home ? tr("Druckt, sobald du zuhause bist.") : tr("Druckt innerhalb einer Minute."));
    }));
    $id("designBtn").addEventListener("click", (e) => busy(e.target, async () => {
        const wish = $id("wish").value.trim();
        if (!wish) throw new Error(tr("Beschreib zuerst, was du drucken möchtest."));
        e.target.textContent = tr("Die KI baut …");
        try {
            edit(await api("POST", "/design", { wish }));
        } finally {
            e.target.textContent = tr("Mit KI bauen");
        }
    }));
    $id("presenceBtn").addEventListener("click", (e) => busy(e.target, async () => {
        const person = $id("presencePerson").value.trim().toLowerCase();
        if (!/^(person|device_tracker)\.[a-z0-9_]+$/.test(person)) throw new Error(tr("Gib zuerst deine Person ein, zum Beispiel person.anna. Du findest sie in Home Assistant unter Entwicklerwerkzeuge, Zustände."));
        if (state.presence && !window.confirm(tr("Der bisherige Schlüssel funktioniert dann nicht mehr. Fortfahren?"))) return;
        const { token } = await api("POST", "/presence-token");
        await reload();
        $id("presenceSetup").replaceChildren(
            el("p", { textContent: tr("Ersetze damit in Home Assistant die bisherigen Einträge und starte neu. Der Schlüssel wird nur jetzt angezeigt.") }),
            el("pre", { textContent: `# configuration.yaml
rest_command:
  printerclub_presence:
    url: "${location.origin}/api/presence"
    method: post
    content_type: "application/json"
    headers:
      X-Presence-Token: "${token}"
    payload: '{"home": {{ home | tojson }}}'

# automations.yaml
- alias: "printerclub: Anwesenheit melden"
  triggers:
    - trigger: state
      entity_id: ${person}
    - trigger: homeassistant
      event: start
    - trigger: time_pattern
      minutes: "/30"
  actions:
    - action: rest_command.printerclub_presence
      data:
        home: "{{ states('${person}') }}"` }));
    }));
    window.addEventListener("beforeunload", (e) => { if (dirty) e.preventDefault(); });

    async function start() {
        await reload();
        $id("starters").replaceChildren(...STARTERS.map((s) => el("button", {
            type: "button", textContent: s.name, onclick: () => edit({ name: s.name, blocks: s.blocks.map(newBlock), schedule: s.schedule }),
        })));
        const type = new URLSearchParams(location.search).get("baustein");
        if (Object.hasOwn(state.types, type ?? "")) {
            history.replaceState(null, "", location.pathname);
            edit({ name: state.types[type].label, blocks: [newBlock(type)], schedule: {} });
        }
        const code = new URLSearchParams(location.search).get("vorlage");
        if (code && /^[0-9a-f]{16}$/.test(code)) {
            const shared = await api("GET", "/shared/" + code);
            $id("bonImport").classList.remove("d-none");
            $id("bonImport").replaceChildren(el("div", { className: "bon-block" },
                el("strong", { textContent: tr("Geteilte Vorlage: %s", shared.name) }),
                el("p", { textContent: shared.blocks.map((b) => state.types[b.type].label).join(", ") }),
                el("button", { type: "button", className: "btn btn-primary btn-sm", textContent: tr("Ansehen und übernehmen"), onclick: () => { $id("bonImport").classList.add("d-none"); edit(shared); } })));
        }
    }
    start().catch((error) => toast(error.message, false));
})();
