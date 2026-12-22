(function () {
    "use strict";

    const { tr, api, $id } = window.pc;

    function say(text) {
        $id("calendarState").textContent = text;
    }

    async function draw() {
        const calendars = await api("GET", "/bon/calendar");
        $id("calendarList").replaceChildren(...calendars.map((calendar) => {
            const item = document.createElement("li");
            item.className = "bon-item mb-2";
            const text = document.createElement("div");
            const name = document.createElement("strong");
            name.textContent = calendar.name;
            const host = document.createElement("div");
            host.className = "text-muted";
            host.textContent = calendar.host;
            text.append(name, host);
            const button = document.createElement("button");
            button.type = "button";
            button.className = "btn btn-link text-danger btn-sm";
            button.textContent = tr("Entfernen");
            button.setAttribute("aria-label", tr("%s entfernen", calendar.name));
            button.addEventListener("click", async () => {
                if (!window.confirm(tr("Kalender „%s“ entfernen? Deine Bons drucken ihn dann nicht mehr.", calendar.name))) return;
                button.disabled = true;
                try {
                    await api("DELETE", "/bon/calendar/" + calendar.calendar_id);
                    await draw();
                    say(tr("Kalender entfernt."));
                } catch (error) {
                    button.disabled = false;
                    say(error.message);
                }
            });
            item.append(text, button);
            return item;
        }));
    }

    $id("calendarForm").addEventListener("submit", async (event) => {
        event.preventDefault();
        const button = $id("calendarAdd");
        button.disabled = true;
        say(tr("Kalender wird geprüft …"));
        try {
            const { events } = await api("POST", "/bon/calendar", { name: $id("calendarName").value, url: $id("calendarUrl").value });
            event.target.reset();
            await draw();
            say(tr("Gespeichert. Termine in den nächsten 7 Tagen: %d", events));
        } catch (error) {
            say(error.message);
        } finally {
            button.disabled = false;
        }
    });
    draw().catch((error) => say(error.message));
})();
