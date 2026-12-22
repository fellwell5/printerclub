(function () {
    "use strict";

    const { tr, el, api, toast, busy, $id } = window.pc;

    async function draw() {
        const { redirect_uri, status } = await api("GET", "/connect/spotify");
        const connected = status?.connected;
        $id("spotifyState").textContent = connected ? tr("Verbunden. Spotify verlangt bis zum %s eine neue Anmeldung.", new Date(status.until * 1000).toLocaleDateString(tr("de-AT")))
            : status ? tr("Die Verbindung ist abgelaufen. Bitte verbinde Spotify neu.") : tr("Nicht verbunden.");
        $id("spotifyRedirect").value = redirect_uri;
        $id("spotifySetup").classList.toggle("d-none", !!connected);
        $id("spotifyOff").classList.toggle("d-none", !status);
    }

    $id("spotifyCopy").addEventListener("click", (e) => busy(e.target, async () => {
        $id("spotifyRedirect").select();
        await navigator.clipboard.writeText($id("spotifyRedirect").value);
        toast(tr("Adresse kopiert"));
    }));
    $id("spotifyForm").addEventListener("submit", (event) => {
        event.preventDefault();
        busy($id("spotifyOn"), async () => {
            location.href = (await api("POST", "/connect/spotify", { client_id: $id("spotifyClient").value })).url;
        });
    });
    $id("spotifyOff").addEventListener("click", (e) => busy(e.target, async () => {
        if (!window.confirm(tr("Spotify trennen? Deine Anmeldung und das Lied des Tages werden hier gelöscht."))) return;
        await api("DELETE", "/connect/spotify");
        await draw();
    }));

    const result = new URLSearchParams(location.search).get("spotify");
    if (result) {
        history.replaceState(null, "", location.pathname + location.hash);
        toast(result === "ok" ? tr("Spotify ist verbunden!") : tr("Spotify konnte nicht verbunden werden. Prüfe Client-ID und Redirect-URI."), result === "ok");
    }
    draw().catch((error) => { $id("spotifyState").textContent = error.message; });
})();
