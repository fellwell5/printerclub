<?php
namespace Bon;

/** One example per block, for the overview page and test prints. A block without a text here is missing in both. */
class Samples
{
    private const ABOUT = [
        "header" => "Überschrift mit dem Datum von heute.",
        "briefing" => "Die KI fasst Wetter, Termine und alles andere auf dem Bon in ein paar Sätzen zusammen.",
        "weather" => "Das Wetter von heute für deinen Ort, mit Regenrisiko und Sonnenzeiten.",
        "planes" => "Welche Flugzeuge gerade in deiner Nähe fliegen, mit Radarbild und Strecke.",
        "calendar" => "Deine Termine aus den Kalendern, die du in den Einstellungen hinterlegt hast.",
        "news" => "Die neuesten Schlagzeilen aus einem RSS-Feed deiner Wahl.",
        "web" => "Holt Daten von einer Internetadresse, zum Beispiel einen Witz.",
        "spotify" => "Jeden Tag ein Lied aus deinen Lieblingssongs, mit Cover und Code zum Scannen.",
        "checklist" => "Kästchen zum Abhaken, eine Zeile pro Punkt.",
        "message" => "Dein eigener Text. Andere Dienste können über Platzhalter Werte einsetzen.",
        "countdown" => "Zählt die Tage bis zu einem Datum.",
        "ai" => "Die KI schreibt bei jedem Druck etwas Neues nach deinem Wunsch.",
        "sudoku" => "Ein neues Sudoku in drei Schwierigkeiten.",
        "crossword" => "Ein neues Kreuzworträtsel, mit KI auch zu deinem Thema.",
        "maze" => "Ein Labyrinth, in dem die Katze ihren Fisch sucht.",
        "medat" => "Aufgaben für den Medizin-Aufnahmetest: KFF und BMS.",
        "animal" => "Eine gezeichnete Katze oder ein Hund mit Spruch.",
        "qr" => "Ein QR-Code für einen Link, ein WLAN oder einen Text.",
    ];

    /** @return array<array{type: string, label: string, icon: string, ai: bool, about: string, blocks: array}> */
    public static function all(): array
    {
        $list = [];
        foreach (Blocks::types() as $type => $info) {
            if (isset(self::ABOUT[$type])) {
                $list[] = ["type" => $type, "label" => $info["label"], "icon" => $info["icon"], "ai" => !empty($info["ai"]), "about" => Lang::t(self::ABOUT[$type]), "blocks" => self::blocks($type)];
            }
        }
        return $list;
    }

    private static function blocks(string $type): array
    {
        $blocks = [["type" => $type]];
        if ($type === "countdown") {
            $blocks[0]["options"] = ["label" => Lang::t("Neujahr"), "date" => ((int) date("Y") + 1)."-01-01"];
        }
        if ($type === "briefing") {
            $blocks[] = ["type" => "weather"]; // Without another block there is nothing to talk about
        }
        return Blocks::clean($blocks);
    }

    /** One example, or the list of all blocks for "overview". @return array{0: string, 1: callable}|null name and what draws the PNG */
    private static function find(int $user_id, string $type, string $link): ?array
    {
        if ($type === "overview") {
            return [Lang::t("Alle Bausteine"), fn() => self::overview($user_id, $link)];
        }
        $sample = array_column(self::all(), null, "type")[$type] ?? null;
        return $sample ? [Lang::t("Test: %s", $sample["label"]), fn() => Blocks::render($user_id, $sample["blocks"])["png"]] : null;
    }

    /** @return bool|null null for an unknown type */
    public static function print(int $user_id, int $printer_id, string $type, string $link): ?bool
    {
        $sample = self::find($user_id, $type, $link);
        return $sample ? Printer::send($user_id, $printer_id, ...$sample) : null;
    }

    /** The same picture a test print would give, as PNG. @return string|null null for an unknown type */
    public static function preview(int $user_id, string $type, string $link): ?string
    {
        $sample = self::find($user_id, $type, $link);
        return $sample ? $sample[1]() : null;
    }

    public static function overview(int $user_id, string $link): string
    {
        return Lang::forUser($user_id, function () use ($link) {
            $c = new Canvas();
            $c->text(Lang::t("Alle Bausteine"), 24, true, "center");
            $c->text(Lang::t("Daraus baust du deine Bons"), 13, false, "center");
            $c->space(8);
            $c->rule();
            foreach (self::all() as $sample) {
                $c->text($sample["label"].($sample["ai"] ? " *" : ""), 14, true);
                $c->text($sample["about"], 11);
                $c->space(8);
            }
            $c->text("* ".Lang::t("nutzt die KI"), 10);
            $c->space(4);
            $c->rule();
            $c->text(Lang::t("Ansehen und einzeln testen:"), 12, false, "center");
            $c->space(6);
            $c->qr($link, 150);
            $c->space(4);
            return $c->png();
        });
    }
}
