// Shared by the pages about Bons, settings and ideas
window.pc = (function () {
    "use strict";

    // Texts are written in German, window.printerclub.texts has the translation (empty for German)
    function tr(german, ...values) {
        const text = window.printerclub.texts[german] || german;
        return text.replace(/%[sd]/g, () => String(values.shift()));
    }

    // Builds elements with textContent only, so user text can never become HTML
    function el(tag, props = {}, ...children) {
        const node = document.createElement(tag);
        for (const [key, value] of Object.entries(props)) {
            if (key.startsWith("on")) node.addEventListener(key.slice(2), value);
            else if (key in node) node[key] = value;
            else node.setAttribute(key, value);
        }
        node.append(...children);
        return node;
    }

    async function api(method, path, body) {
        const response = await fetch("/api" + path, {
            method,
            headers: { Accept: "application/json", "Content-Type": "application/json" },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
        if (!response.ok) {
            const error = await response.json().catch(() => null);
            throw new Error(error?.error?.description || tr("Das hat nicht geklappt. Bitte versuch es noch einmal."));
        }
        if (response.status === 204) return null;
        return (response.headers.get("Content-Type") || "").includes("image/") ? response.blob() : response.json();
    }

    function toast(text, ok = true) {
        window.jQuery("body").toastbox({
            position: "center", icon: ok ? "checkmark-circle-outline" : "close-circle-outline",
            icon_class: ok ? "text-success" : "text-danger", taptoclose: true, autoclose: 3000, closebtn: false,
            text: el("span", { textContent: text }).innerHTML,
        });
    }

    async function busy(button, work) {
        button.disabled = true;
        try {
            await work();
        } catch (error) {
            toast(error.message, false);
        } finally {
            button.disabled = false;
        }
    }

    return { tr, el, api, toast, busy, $id: (id) => document.getElementById(id) };
})();
