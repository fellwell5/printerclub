<?php
use Bon\Canvas;
use Bon\Face;
use Bon\Lang;
use Bon\Printer;
use Bon\Store;

/** The case around a printer with a direct connection: a window for a face and up to two buttons */
class PrinterCase
{
    private const LONGEST = 200;
    /** Protects from a stuck or impatient button */
    private const PRESS_SECONDS = 5;

    private static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = Databases::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** @return array<string, array{0: string, 1: int, 2: int}> label, smallest and largest value in millimetres */
    public static function sizes(): array
    {
        return [
            "face_width" => [Lang::t("Breite des Gesichts"), 15, 48],
            "face_top" => [Lang::t("Fenster oben bei"), 0, self::LONGEST],
            "face_bottom" => [Lang::t("Fenster unten bei"), 15, self::LONGEST],
            "tear_edge" => [Lang::t("Abreißkante bei"), 15, self::LONGEST],
        ];
    }

    /** @return array|null null when the printer does not have a direct connection */
    public static function device(int $printer_id): ?array
    {
        return self::query("SELECT * FROM devices WHERE printer_id = ?", [$printer_id])->fetch() ?: null;
    }

    public static function show(array $device, int $user_id): array
    {
        $faces = array_map([Lang::class, "t"], Face::KINDS);
        $actions = ["" => Lang::t("Nichts"), "face" => Lang::t("Neues Gesicht")];
        foreach (Store::all($user_id) as $bon) {
            $actions["bon:".$bon["bon_id"]] = $bon["name"];
        }
        $result = ["face" => $device["face"], "faces" => $faces, "actions" => $actions];
        foreach (array_keys(self::sizes()) as $key) {
            $result[$key] = (int) $device[$key];
        }
        foreach (["button_1", "button_2"] as $key) {
            $result[$key] = isset($actions[$device[$key]]) ? $device[$key] : "";
        }
        return $result;
    }

    /** @throws InvalidArgumentException with a text for the user */
    public static function save(array $device, int $user_id, array $new): void
    {
        $face = $new["face"] ?? null;
        if ($face !== null && $face !== "random" && !(is_string($face) && isset(Face::KINDS[$face]))) {
            throw new InvalidArgumentException(Lang::t("Dieses Gesicht gibt es nicht."));
        }
        $values = ["face" => $face];
        foreach (self::sizes() as $key => [$label, $min, $max]) {
            $value = filter_var($new[$key] ?? null, FILTER_VALIDATE_INT);
            if ($value === false || $value < $min || $value > $max) {
                throw new InvalidArgumentException(Lang::t("%s: bitte eine Zahl von %d bis %d.", $label, $min, $max));
            }
            $values[$key] = $value;
        }
        if ($values["face_bottom"] - $values["face_top"] < 15) {
            throw new InvalidArgumentException(Lang::t("Das Fenster muss mindestens 15 mm hoch sein."));
        }
        if ($values["tear_edge"] < $values["face_bottom"]) {
            throw new InvalidArgumentException(Lang::t("Die Abreißkante muss unter dem Fenster liegen."));
        }
        $actions = self::show($device, $user_id)["actions"];
        foreach (["button_1", "button_2"] as $key) {
            $values[$key] = $new[$key] ?? "";
            if (!is_string($values[$key]) || !isset($actions[$values[$key]])) {
                throw new InvalidArgumentException(Lang::t("Diesen Bon gibt es nicht."));
            }
        }
        $set = implode(", ", array_map(fn($key) => "$key = ?", array_keys($values)));
        self::query("UPDATE devices SET $set WHERE device_id = ?", [...array_values($values), $device["device_id"]]);
    }

    public static function printRuler(array $device): bool
    {
        return (new DirectPrinter())->printPlain(DirectPrinter::PREFIX.$device["device_id"], Face::ruler(self::LONGEST));
    }

    /** An almost empty print, the face comes with every print */
    public static function printFace(array $device): bool
    {
        if ($device["face"] === null) {
            return false;
        }
        $c = new Canvas();
        $c->y = 0;
        return (new DirectPrinter())->printImage(DirectPrinter::PREFIX.$device["device_id"], $c->png(), "image/png", "printerclub", 600);
    }

    /** Somebody pressed a button on the case. Prints at any time, because whoever presses is awake. */
    public static function press(array $device, int $button): bool
    {
        $now = time();
        $first = self::query("UPDATE devices SET pressed_at = ?, last_seen = ? WHERE device_id = ? AND pressed_at <= ?",
            [$now, $now, $device["device_id"], $now - self::PRESS_SECONDS]);
        $action = $device["button_".$button];
        if ($first->rowCount() !== 1 || $device["printer_id"] === null || $action === "") {
            return false;
        }
        if ($action === "face") {
            return self::printFace($device);
        }
        $owner = (int) self::query("SELECT owner_id FROM printers WHERE printer_id = ?", [$device["printer_id"]])->fetchColumn();
        $bon = Store::get($owner, (int) substr($action, strlen("bon:")));
        return $bon !== null && Lang::forUser($owner, fn() => Printer::print(["printer_id" => (int) $device["printer_id"]] + $bon));
    }
}
