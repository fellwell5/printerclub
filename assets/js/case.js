// Window and buttons of a case, on the page with all printers
(function () {
    "use strict";

    const { tr, el, api, toast, busy, $id } = window.pc;
    const form = $id("caseForm");
    const numbers = ["face_width", "face_top", "face_bottom", "tear_edge"];
    const buttons = ["button_1", "button_2"];
    let printer = null;

    const path = (what = "") => "/printer/" + printer + "/case" + what;
    const face = () => form.elements.face.value;

    function choice(value, label, picture, chosen) {
        return el("label", { className: "face-item" },
            el("input", { type: "radio", name: "face", value, checked: value === chosen, onchange: showSizes }),
            picture ? el("img", { src: "/api/face/" + value, alt: "", width: 84, height: 90 }) : el("span", { className: "face-empty", textContent: value ? "?" : "–" }),
            el("span", { textContent: label }));
    }

    function showSizes() {
        $id("caseSizes").hidden = $id("caseSizes").disabled = face() === "";
    }

    async function save() {
        const data = { face: face() || null };
        for (const key of numbers) data[key] = form.elements[key].value;
        for (const key of buttons) data[key] = form.elements[key].value;
        await api("PUT", path(), data);
    }

    function printed(result) {
        toast(result.printed ? tr("Wird gedruckt.") : tr("Der Drucker ist nicht erreichbar."), result.printed);
    }

    window.jQuery("#openCase").on("click", async (event) => {
        printer = window.jQuery(event.currentTarget).data("printerid");
        try {
            const data = await api("GET", path());
            const chosen = data.face || "";
            $id("caseFaces").replaceChildren(
                choice("", tr("Kein Gesicht"), false, chosen),
                choice("random", tr("Jedes Mal ein anderes"), false, chosen),
                ...Object.entries(data.faces).map(([kind, label]) => choice(kind, label, true, chosen)));
            for (const key of numbers) form.elements[key].value = data[key];
            for (const key of buttons) {
                form.elements[key].replaceChildren(...Object.entries(data.actions).map(([value, textContent]) => el("option", { value, textContent })));
                form.elements[key].value = data[key];
            }
            showSizes();
            window.jQuery("#caseDialog").modal("show");
        } catch (error) {
            toast(error.message, false);
        }
    });

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        busy($id("caseSave"), async () => {
            await save();
            window.jQuery("#caseDialog").modal("hide");
            toast(tr("Gespeichert."));
        });
    });
    $id("caseTest").addEventListener("click", (event) => {
        if (!form.reportValidity()) return;
        busy(event.currentTarget, async () => {
            await save();
            if (face()) printed(await api("POST", path("/face")));
            else toast(tr("Gespeichert."));
        });
    });
    $id("caseRuler").addEventListener("click", (event) => busy(event.currentTarget, async () => printed(await api("POST", path("/ruler")))));
})();
