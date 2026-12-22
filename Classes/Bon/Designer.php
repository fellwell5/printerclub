<?php
namespace Bon;

/** Turns a wish in plain words into a Bon. */
class Designer
{
    public static function design(int $user_id, string $wish): array
    {
        $catalog = [];
        foreach (Blocks::types() as $type => $info) {
            $fields = [];
            foreach ($info["fields"] as $key => $f) {
                if ($f["type"] === "calendars") {
                    continue; // Empty means all calendars of the user
                }
                $fields[] = $key." (".$f["label"].(isset($f["options"]) ? ": ".implode("|", $f["options"]) : "").($f["type"] === "check" ? ": true|false" : "").($f["type"] === "date" ? ": JJJJ-MM-TT" : "").")";
            }
            $catalog[] = "- $type = ".$info["label"].", Felder: ".implode(", ", $fields);
        }
        $string = ["type" => "string"];
        $object = fn(array $p) => ["type" => "object", "additionalProperties" => false, "required" => array_keys($p), "properties" => $p];
        $answer = Ai::ask($user_id,
            "Du stellst Druckvorlagen (\"Bons\") für einen kleinen Bondrucker zusammen. Verwende nur diese Bausteine:\n".implode("\n", $catalog)
            ."\nRegeln: 2 bis 7 Bausteine in sinnvoller Reihenfolge, name und alle Texte auf ".Lang::name().". Lass ein Feld weg, wenn du den Wert nicht kennst, zum Beispiel den Ort. "
            ."Trage nur Webadressen ein, die im Wunsch stehen. Gibt es keinen passenden Baustein, nimm \"ai\" mit einem genauen prompt. "
            ."mode: daily = feste Uhrzeit, surprise = zufällig untertags etwa alle every Tage, off = kein Zeitplan. days: 1 = Montag bis 7 = Sonntag.",
            "Heute ist ".date("Y-m-d").". Wunsch: ".mb_substr($wish, 0, 600),
            $object([
                "name" => $string,
                "blocks" => ["type" => "array", "items" => $object([
                    "type" => ["type" => "string", "enum" => array_keys(Blocks::types())],
                    "options" => ["type" => "array", "items" => $object(["key" => $string, "value" => $string])],
                ])],
                "schedule" => $object([
                    "mode" => ["type" => "string", "enum" => ["off", "daily", "surprise"]],
                    "time" => $string,
                    "days" => ["type" => "array", "items" => ["type" => "integer"]],
                    "every" => ["type" => "integer"],
                    "only_home" => ["type" => "boolean"],
                ]),
            ]));
        $blocks = array_map(fn($b) => ["type" => $b["type"] ?? "", "options" => array_column($b["options"] ?? [], "value", "key")], $answer["blocks"] ?? []);
        $blocks = Blocks::clean($blocks);
        if (!$blocks) {
            throw new \RuntimeException("The AI found no matching blocks");
        }
        return ["name" => mb_substr((string) ($answer["name"] ?? Lang::t("Mein Bon")), 0, 80), "blocks" => $blocks, "schedule" => Schedule::clean($answer["schedule"] ?? [])];
    }
}
