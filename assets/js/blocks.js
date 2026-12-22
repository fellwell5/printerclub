(function () {
    "use strict";

    const { tr, el, api, toast, busy, $id } = window.pc;

    function print(button, type) {
        busy(button, async () => {
            const printer_id = Number($id("testPrinter").value);
            if (!printer_id) throw new Error(tr("Wähle zuerst einen Drucker."));
            const text = button.textContent;
            button.textContent = tr("Wird vorbereitet …");
            try {
                const { printed } = await api("POST", "/bon/sample/print", { printer_id, type });
                toast(printed ? tr("Wird gedruckt!") : tr("Der Drucker ist gerade offline."), printed);
            } finally {
                button.textContent = text;
            }
        });
    }

    // The large preview is drawn exactly like a test print, so AI blocks show real text
    const dialog = $id("previewDialog");
    let shown = null;
    let previewRun = 0;

    function showPicture(src) {
        const image = $id("previewImage");
        if (image.src) URL.revokeObjectURL(image.src);
        image.hidden = !src;
        if (src) image.src = src;
        else image.removeAttribute("src");
    }

    async function draw() {
        const run = ++previewRun;
        const { type, ai } = shown;
        showPicture(null);
        $id("previewState").textContent = ai ? tr("Die KI schreibt …") : tr("Vorschau wird gezeichnet …");
        $id("previewAgain").disabled = true;
        try {
            const blob = await api("POST", "/bon/sample/preview", { type });
            if (run !== previewRun) return;
            showPicture(URL.createObjectURL(blob));
            $id("previewState").textContent = "";
        } catch (error) {
            if (run === previewRun) $id("previewState").textContent = error.message;
        } finally {
            if (run === previewRun) $id("previewAgain").disabled = false;
        }
    }

    function openPreview(sample) {
        shown = sample;
        $id("previewTitle").textContent = sample.label;
        dialog.showModal();
        draw();
    }

    dialog.addEventListener("close", () => { previewRun++; showPicture(null); });
    dialog.addEventListener("click", (e) => { if (e.target === dialog) dialog.close(); });
    $id("previewClose").addEventListener("click", () => dialog.close());
    $id("previewAgain").addEventListener("click", draw);
    // Messages would be hidden behind the open dialog
    $id("previewPrint").addEventListener("click", (e) => { dialog.close(); print(e.target, shown.type); });

    // Examples are drawn when they come into view, three at a time
    const queues = [Promise.resolve(), Promise.resolve(), Promise.resolve()];
    let next = 0;
    const observer = new IntersectionObserver((entries) => entries.filter((e) => e.isIntersecting).forEach(({ target }) => {
        observer.unobserve(target);
        const line = next++ % queues.length;
        queues[line] = queues[line].then(async () => {
            const state = target.querySelector("p");
            try {
                const src = URL.createObjectURL(await api("POST", "/bon/preview", { blocks: target.sample.blocks }));
                state.replaceWith(el("img", { src, alt: tr("Beispiel: %s", target.sample.label) }));
            } catch (error) {
                state.textContent = error.message;
            }
        });
    }), { rootMargin: "200px" });

    async function start() {
        const { samples, printers } = await api("GET", "/bon/sample");
        $id("testPrinter").replaceChildren(...(printers.length ? printers.map((p) => el("option", { value: p.printer_id, textContent: p.friendly_name }))
            : [el("option", { value: "", textContent: tr("Noch kein verifizierter Drucker") })]));
        $id("samples").replaceChildren(...samples.map((sample) => {
            const picture = el("div", { className: "bon-sample-picture" }, el("p", { className: "text-muted", textContent: tr("Vorschau wird gezeichnet …") }));
            picture.sample = sample;
            observer.observe(picture);
            return el("div", { className: "bon-block" },
                el("div", { className: "bon-block-head" }, el("span", {}, el("ion-icon", { name: sample.icon }), sample.label)),
                el("p", { className: "mb-2", textContent: sample.about + (sample.ai ? " " + tr("Nutzt die KI.") : "") }),
                picture,
                el("button", { type: "button", className: "btn btn-primary btn-sm", textContent: tr("Testdruck"), onclick: (e) => print(e.target, sample.type) }), " ",
                el("button", { type: "button", className: "btn btn-outline-primary btn-sm", textContent: tr("Vorschau"), onclick: () => openPreview(sample) }), " ",
                el("a", { className: "btn btn-outline-primary btn-sm", href: "/app-bons.php?baustein=" + sample.type, textContent: tr("In neuen Bon") }));
        }));
    }

    $id("overviewBtn").addEventListener("click", (e) => print(e.target, "overview"));
    $id("overviewPreviewBtn").addEventListener("click", () => openPreview({ type: "overview", label: tr("Alle Bausteine") }));
    start().catch((error) => toast(error.message, false));
})();
