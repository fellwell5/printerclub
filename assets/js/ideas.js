(function () {
    "use strict";

    const { tr, el, api, toast, busy, $id } = window.pc;
    const STATUS = { planned: tr("Geplant"), done: tr("Umgesetzt"), declined: tr("Kommt nicht") };

    function draw(ideas) {
        $id("ideas").replaceChildren(...(ideas.length ? ideas.map((idea) => {
            const open = !["done", "declined"].includes(idea.status);
            return el("div", { className: "bon-block bon-item" },
                el("button", {
                    type: "button", className: "idea-vote" + (idea.voted ? " active" : ""), disabled: !open,
                    ariaPressed: String(idea.voted), ariaLabel: tr("Für „%s“ stimmen, %d Stimmen", idea.title, idea.votes),
                    onclick: (e) => busy(e.currentTarget, async () => draw(await api("PUT", `/idea/${idea.idea_id}/vote`, { on: !idea.voted }))),
                }, el("span", { textContent: "▲" }), el("strong", { textContent: idea.votes })),
                el("div", {},
                    el("strong", { textContent: idea.title }),
                    ...(STATUS[idea.status] ? [" ", el("span", { className: "badge " + (idea.status === "declined" ? "badge-secondary" : "badge-success"), textContent: STATUS[idea.status] })] : []),
                    el("div", { className: "text-muted idea-text", textContent: idea.text })),
                ...(idea.mine && open ? [el("button", { type: "button", className: "btn btn-link text-danger btn-sm", textContent: tr("Löschen"), onclick: (e) => busy(e.target, async () => {
                    if (window.confirm(tr("„%s“ wirklich löschen?", idea.title))) draw(await api("DELETE", `/idea/${idea.idea_id}`));
                }) })] : []));
        }) : [el("p", { className: "text-muted", textContent: tr("Noch keine Ideen. Mach den Anfang!") })]));
    }

    $id("ideaForm").addEventListener("submit", (event) => {
        event.preventDefault();
        const form = event.target;
        busy($id("ideaAdd"), async () => {
            draw(await api("POST", "/idea", { title: $id("ideaTitle").value, text: $id("ideaText").value }));
            form.reset();
            toast(tr("Danke für deine Idee!"));
        });
    });
    api("GET", "/idea").then(draw).catch((error) => toast(error.message, false));
})();
