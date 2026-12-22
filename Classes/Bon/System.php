<?php
namespace Bon;

/** Prints of printerclub itself, in the look of the Bons and the language of the user. Each returns a PNG. */
class System
{
    public static function verification(int $user_id, string $printer, string $code, string $link): string
    {
        return Lang::forUser($user_id, function () use ($printer, $code, $link) {
            $c = self::start(Lang::t("Hallo!"), $printer);
            $c->image(Animals::scene("cat", "peek")[0]);
            $c->space(8);
            $c->text(Lang::t("Dein Code, um diesen Drucker zu bestätigen:"), 14, false, "center");
            $c->space(6);
            $c->stamp($code);
            $c->space(12);
            $c->text(Lang::t("Gib ihn auf printerclub ein oder scanne zuerst den QR-Code:"), 13, false, "center");
            $c->space(8);
            $c->qr($link, 170);
            $c->space(8);
            $c->text($link, 10, false, "center");
            $c->space(8);
            $c->text(Lang::t("Du hast das nicht angefordert? Dann wirf den Zettel weg und gib den Code nicht weiter."), 10, false, "center");
            return $c->png();
        });
    }

    public static function publicLink(int $user_id, string $printer, string $owner, string $link): string
    {
        return Lang::forUser($user_id, function () use ($printer, $owner, $link) {
            $c = self::start(Lang::t("Schreib mir!"), $printer);
            $c->text(Lang::t("Scanne den Code und deine Nachricht kommt hier aus dem Drucker."), 15, false, "center");
            $c->space(12);
            $c->qr($link, 250);
            $c->space(10);
            $c->text($link, 10, false, "center");
            $c->space(10);
            $c->image(Animals::scene("dog", "ball")[0]);
            $c->space(4);
            $c->text(Lang::t("Dieser Drucker gehört %s.", $owner), 12, false, "center");
            return $c->png();
        });
    }

    public static function pairing(string $code, string $link): string
    {
        $c = new Canvas();
        $c->text(Lang::t("Hallo!"), 26, true, "center");
        $c->text(Lang::t("Ich bin dein neuer Drucker."), 13, false, "center");
        $c->space(8);
        $c->rule();
        $c->image(Animals::scene("cat", "peek")[0]);
        $c->space(8);
        $c->text(Lang::t("Mit diesem Code verbindest du mich mit deinem Konto:"), 14, false, "center");
        $c->space(6);
        $c->stamp($code);
        $c->space(12);
        $c->qr($link, 170);
        $c->space(8);
        $c->text($link, 10, false, "center");
        return $c->png();
    }

    public static function welcome(int $user_id, string $printer): string
    {
        return Lang::forUser($user_id, function () use ($printer) {
            $c = self::start(Lang::t("Verbunden!"), $printer);
            $c->image(Animals::scene("dog", "ball")[0]);
            $c->space(8);
            $c->text(Lang::t("Ab jetzt kommen deine Bons direkt von printerclub."), 14, false, "center");
            return $c->png();
        });
    }

    /** Printers with a direct connection need no session and no login */
    public static function isDeviceRequest(): bool
    {
        return preg_match('#^/api/device(/|\?|$)#', $_SERVER["REQUEST_URI"] ?? "") === 1;
    }

    private static function start(string $title, string $printer): Canvas
    {
        $c = new Canvas();
        $c->text($title, 26, true, "center");
        $c->text($printer, 13, false, "center");
        $c->space(8);
        $c->rule();
        return $c;
    }
}
