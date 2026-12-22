// Public links of a printer, on the page with all printers
(function () {
    "use strict";

    const { tr, el, api, toast, busy, $id } = window.pc;
    let printer = null;
    let changed = false;

    const path = (link) => "/printer/" + printer + "/links" + (link ? "/" + link.link_id : "");

    async function copy(address) {
        try {
            await navigator.clipboard.writeText(address);
            toast(tr("Link kopiert."));
        } catch (error) {
            window.prompt(tr("Link zum Kopieren:"), address);
        }
    }

    function row(link) {
        const address = location.origin + "/public/" + link.public_id;
        const button = (text, work, extra = "") => el("button", {
            type: "button", className: "btn btn-link btn-sm pl-0 mr-2 " + extra, textContent: text, "aria-label": link.name + ": " + text,
            onclick: (event) => busy(event.currentTarget, work),
        });
        const save = (change) => async () => {
            await api("PUT", path(link), change);
            changed = true;
            await draw();
        };
        const buttons = link.active ? [
            button(tr("Kopieren"), () => copy(address)),
            button(tr("QR-Code drucken"), async () => {
                const { printed } = await api("POST", path(link) + "/print");
                toast(printed ? tr("Wird gedruckt.") : tr("Der Drucker ist nicht erreichbar."), printed);
            }),
            button(tr("Ausschalten"), save({ active: false }), "text-danger"),
        ] : [button(tr("Einschalten"), save({ active: true }))];
        buttons.push(button(tr("Umbenennen"), async () => {
            const name = window.prompt(tr("Name des Links:"), link.name);
            if (name !== null) await save({ name })();
        }));
        buttons.push(button(tr("Löschen"), async () => {
            if (!window.confirm(tr("Link „%s“ löschen? Die Adresse funktioniert dann nie wieder.", link.name))) return;
            await api("DELETE", path(link));
            changed = true;
            await draw();
        }, "text-danger"));
        return el("li", { className: "link-item" + (link.active ? "" : " link-off") },
            el("strong", { textContent: link.name }),
            link.active ? "" : el("span", { className: "tag tag-plain ml-2", textContent: tr("Ausgeschaltet") }),
            el("div", { className: "small link-address", textContent: address }),
            el("div", { className: "small text-muted", textContent: link.prints ? tr("Drucke: %d, zuletzt %s", link.prints, link.last_print) : tr("Noch keine Drucke") }),
            el("div", {}, ...buttons));
    }

    async function draw() {
        const links = await api("GET", path());
        $id("linkList").replaceChildren(...(links.length ? links.map(row) : [el("li", { className: "text-muted mb-3", textContent: tr("Noch kein Link. Nur du und deine Freigaben können drucken.") })]));
    }

    async function open(printer_id) {
        printer = printer_id;
        try {
            await draw();
            window.jQuery("#linksDialog").modal("show");
        } catch (error) {
            toast(error.message, false);
        }
    }

    window.jQuery(".open_links_btn").on("click", (event) => open(window.jQuery(event.currentTarget).data("printerid")));
    window.jQuery("#linksDialog").on("hidden.bs.modal", () => { if (changed) location.reload(); });

    $id("linkForm").addEventListener("submit", (event) => {
        event.preventDefault();
        busy($id("linkAdd"), async () => {
            await api("POST", path(), { name: $id("linkName").value });
            changed = true;
            event.target.reset();
            await draw();
        });
    });
})();
