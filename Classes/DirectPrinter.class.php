<?php
use Bon\Canvas;
use Bon\Face;
use Bon\Lang;
use Bon\System;

/**
 * Printers that ask printerclub for prints themselves (device/printerclub_printer.py).
 * The first methods are the same as in Deviceli, the others belong to the API for the devices.
 */
class DirectPrinter
{
    public const PREFIX = "direct:";
    private const ONLINE_SECONDS = 45;
    /** How long a print waits for a printer that is off */
    public const WAIT_SECONDS = 7200;
    private const MAX_WAITING = 20;
    private const MAX_ATTEMPTS = 3;
    /** A device that does not report back within this time gets the print again */
    private const PRINT_SECONDS = 180;
    private const MAX_UNPAIRED = 300;
    /** No characters that look alike on paper */
    private const CODE_CHARS = "ABCDEFGHJKMNPQRSTUVWXYZ23456789";

    private static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = Databases::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    // --- same as Deviceli ----------------------------------------------------

    public function printText($printer_uri, $text, $from = "printerclub")
    {
        $c = new Canvas();
        $c->text((string) $from, 11);
        $c->space(4);
        $c->rule();
        $c->text(mb_substr((string) $text, 0, 5000), 15);
        return $this->add($printer_uri, $c->png(), self::WAIT_SECONDS);
    }

    /** HTML needs a browser to draw it, only device.li has one */
    public function printHtml($printer_uri, $html, $from = "printerclub")
    {
        return false;
    }

    public function printImage($printer_uri, $image_data, $mime_type, $from = "printerclub", int $wait = self::WAIT_SECONDS)
    {
        if (!in_array($mime_type, ["image/png", "image/gif", "image/jpeg"])) {
            return false;
        }
        $png = self::forPaper($image_data);
        return $png !== null && $this->add($printer_uri, $png, $wait);
    }

    /** @return array|null null when the printer is unknown */
    public function getStatus($printer_uri)
    {
        $seen = self::query("SELECT last_seen FROM devices WHERE device_id = ?", [self::id($printer_uri)])->fetchColumn();
        return $seen === false ? null : ["status" => time() - $seen <= self::ONLINE_SECONDS ? "online" : "offline"];
    }

    private static function id(string $printer_uri): int
    {
        return (int) substr($printer_uri, strlen(self::PREFIX));
    }

    /** Prints something without a face above it */
    public function printPlain(string $printer_uri, string $png): bool
    {
        return $this->add($printer_uri, $png, 600, true);
    }

    private function add(string $printer_uri, string $png, int $wait, bool $plain = false): bool
    {
        $device_id = self::id($printer_uri);
        $exists = self::query("SELECT 1 FROM devices WHERE device_id = ?", [$device_id])->fetchColumn();
        $waiting = self::query("SELECT COUNT(*) FROM device_jobs WHERE device_id = ? AND expires_at > ?", [$device_id, time()])->fetchColumn();
        if (!$exists || $waiting >= self::MAX_WAITING) {
            return false;
        }
        $stmt = Databases::pdo()->prepare("INSERT INTO device_jobs (device_id, image, expires_at, plain) VALUES (?, ?, ?, ?)");
        $stmt->bindValue(1, $device_id, PDO::PARAM_INT);
        $stmt->bindValue(2, $png, PDO::PARAM_LOB);
        $stmt->bindValue(3, time() + $wait, PDO::PARAM_INT);
        $stmt->bindValue(4, (int) $plain, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /** Black and white, 384 dots wide. Bons already are and stay as they are. */
    private static function forPaper(string $data): ?string
    {
        $size = @getimagesizefromstring($data);
        if (!$size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > 40000000) {
            return null;
        }
        $image = @imagecreatefromstring($data);
        if (!$image) {
            return null;
        }
        if ($size[0] === Canvas::WIDTH && !imageistruecolor($image) && imagecolorstotal($image) <= 2) {
            return $data;
        }
        $c = new Canvas();
        $c->y = 0;
        $c->photo($image, Canvas::WIDTH, 0, 4000);
        return $c->png();
    }

    // --- pairing -------------------------------------------------------------

    /**
     * A new device introduces itself. Its first print is the code for the website.
     * @return array|null token and code, null when too many devices wait for their owner
     */
    public static function register(string $model, string $language, string $link): ?array
    {
        $now = time();
        // Whoever holds a code but no longer asks for prints has to start again
        self::query("DELETE FROM devices WHERE printer_id IS NULL AND last_seen < ?", [$now - 3600]);
        if (self::query("SELECT COUNT(*) FROM devices WHERE printer_id IS NULL")->fetchColumn() >= self::MAX_UNPAIRED) {
            return null;
        }
        $code = "";
        for ($i = 0; $i < 8; $i++) {
            $code .= ($i === 4 ? "-" : "").self::CODE_CHARS[random_int(0, strlen(self::CODE_CHARS) - 1)];
        }
        $token = bin2hex(random_bytes(32));
        self::query("INSERT INTO devices (token_hash, pair_code, model, last_seen) VALUES (?, ?, ?, ?)",
            [hash("sha256", $token), $code, mb_substr(mb_scrub($model, "UTF-8"), 0, 50), $now]);
        $uri = self::PREFIX.self::device($token)["device_id"];

        $before = Lang::$code;
        Lang::set($language);
        try {
            (new self())->add($uri, System::pairing($code, $link), 86400);
        } finally {
            Lang::$code = $before;
        }
        return ["token" => $token, "code" => $code];
    }

    /** @return int|null number of the new printer, null for an unknown code */
    public static function pair(int $user_id, string $name, string $code): ?int
    {
        $code = preg_replace('/[^A-Z0-9]/', "", strtoupper($code));
        if (strlen($code) !== 8) {
            return null;
        }
        $code = substr($code, 0, 4)."-".substr($code, 4);
        $pdo = Databases::pdo();
        $pdo->beginTransaction();
        try {
            $device_id = self::query("SELECT device_id FROM devices WHERE pair_code = ? AND printer_id IS NULL AND last_seen > ?", [$code, time() - 3600])->fetchColumn();
            if ($device_id === false) {
                $pdo->rollBack();
                return null;
            }
            // The code came out of the printer, so there is nothing left to verify
            self::query("INSERT INTO printers (friendly_name, printer_uri, owner_id, verified) VALUES (?, ?, ?, 1)", [mb_substr($name, 0, 200), self::PREFIX.$device_id, $user_id]);
            $printer_id = (int) $pdo->lastInsertId();
            self::query("INSERT INTO user_printer (user_id, printer_id, owner) VALUES (?, ?, 1)", [$user_id, $printer_id]);
            // Two people with the same code: only the first one gets the printer
            if (self::query("UPDATE devices SET printer_id = ?, pair_code = NULL WHERE device_id = ? AND printer_id IS NULL", [$printer_id, $device_id])->rowCount() !== 1) {
                $pdo->rollBack();
                return null;
            }
            $pdo->commit();
        } catch (Throwable $err) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $err;
        }
        (new self())->add(self::PREFIX.$device_id, System::welcome($user_id, $name), self::WAIT_SECONDS);
        return $printer_id;
    }

    // --- called by the devices -----------------------------------------------

    public static function device(string $token): ?array
    {
        return self::query("SELECT * FROM devices WHERE token_hash = ?", [hash("sha256", $token)])->fetch() ?: null;
    }

    /** @return array|null the next print with job_id and image */
    public static function next(array $device): ?array
    {
        $now = time();
        if ($now - $device["last_seen"] >= 15) {
            self::query("UPDATE devices SET last_seen = ? WHERE device_id = ?", [$now, $device["device_id"]]);
        }
        $job = self::query(
            "SELECT job_id, image, plain, attempts, taken_at FROM device_jobs
             WHERE device_id = ? AND expires_at > ? AND attempts < ? AND (taken_at IS NULL OR taken_at < ?) ORDER BY job_id LIMIT 1",
            [$device["device_id"], $now, self::MAX_ATTEMPTS, $now - self::PRINT_SECONDS]
        )->fetch();
        if (!$job) {
            return null;
        }
        $taken = self::query("UPDATE device_jobs SET taken_at = ?, attempts = attempts + 1 WHERE job_id = ? AND attempts = ?", [$now, $job["job_id"], $job["attempts"]]);
        if ($taken->rowCount() !== 1) {
            return null;
        }
        // Only now, so a changed setting also counts for prints that are already waiting
        if ($device["face"] !== null && !$job["plain"]) {
            $job["image"] = Face::above($job["image"], $device);
        }
        return $job;
    }

    /** The device reports what happened to a print */
    public static function finish(array $device, int $job_id, bool $printed): void
    {
        if ($printed) {
            self::query("DELETE FROM device_jobs WHERE job_id = ? AND device_id = ?", [$job_id, $device["device_id"]]);
        } else {
            self::query("UPDATE device_jobs SET taken_at = NULL WHERE job_id = ? AND device_id = ?", [$job_id, $device["device_id"]]);
        }
    }

    /** Called every minute. Tells the owner about prints that never made it to paper. */
    public static function cleanUp(int $now): array
    {
        $lost = self::query(
            "SELECT device_jobs.job_id, device_jobs.device_id, printers.owner_id, printers.friendly_name FROM device_jobs
             JOIN devices ON devices.device_id = device_jobs.device_id
             LEFT JOIN printers ON printers.printer_id = devices.printer_id
             WHERE expires_at <= ? OR (attempts >= ? AND (taken_at IS NULL OR taken_at < ?))",
            [$now, self::MAX_ATTEMPTS, $now - self::PRINT_SECONDS]
        )->fetchAll();
        $printers = [];
        foreach ($lost as $job) {
            self::query("DELETE FROM device_jobs WHERE job_id = ?", [$job["job_id"]]);
            if ($job["owner_id"] !== null) {
                $printers[$job["device_id"]] = $job + ["count" => 0];
            }
        }
        foreach ($printers as $device_id => $printer) {
            $count = count(array_filter($lost, fn($job) => $job["device_id"] === $device_id));
            Lang::forUser((int) $printer["owner_id"], fn() => self::query(
                "INSERT INTO notifications (user_id, title, message, class, icon) VALUES (?, ?, ?, 'bg-danger', 'print-outline')",
                [$printer["owner_id"], Lang::t("Nicht gedruckt"), Lang::t("%s war nicht erreichbar oder konnte nicht drucken. Verworfene Drucke: %d", $printer["friendly_name"], $count)]
            ));
        }
        return array_map(fn($printer) => "Printer {$printer["friendly_name"]}: print given up", array_values($printers));
    }
}
