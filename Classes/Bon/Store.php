<?php
namespace Bon;

use Databases;

class Store
{
    public const MAX_PER_USER = 30;

    private static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = Databases::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    private static function decode(array $row): array
    {
        $row["blocks"] = Blocks::clean(json_decode($row["blocks"], true));
        $row["schedule"] = Schedule::clean(json_decode($row["schedule"], true));
        foreach (["bon_id", "user_id", "printer_id", "next_run_at", "run_until"] as $key) {
            $row[$key] = $row[$key] === null ? null : (int) $row[$key];
        }
        return $row;
    }

    public static function all(int $user_id): array
    {
        return array_map([self::class, "decode"], self::query("SELECT * FROM bons WHERE user_id = ? ORDER BY bon_id", [$user_id])->fetchAll());
    }

    public static function get(int $user_id, int $bon_id): ?array
    {
        $row = self::query("SELECT * FROM bons WHERE user_id = ? AND bon_id = ?", [$user_id, $bon_id])->fetch();
        return $row ? self::decode($row) : null;
    }

    public static function byShareCode(string $code): ?array
    {
        $row = self::query("SELECT * FROM bons WHERE share_code = ?", [$code])->fetch();
        return $row ? self::decode($row) : null;
    }

    /** @return int id of the bon */
    public static function save(int $user_id, ?int $bon_id, string $name, ?int $printer_id, array $blocks, array $schedule): int
    {
        $blocks = Blocks::clean($blocks);
        $schedule = Schedule::clean($schedule);
        $name = mb_substr(trim(mb_scrub($name, "UTF-8")), 0, 80) ?: Lang::t("Mein Bon");
        if ($printer_id !== null && !self::printer($user_id, $printer_id)) {
            throw new \InvalidArgumentException("Printer not found or not verified");
        }
        $old = $bon_id === null ? null : self::get($user_id, $bon_id);
        if ($old && $old["schedule"] === $schedule && ($old["next_run_at"] !== null) === ($printer_id !== null && $schedule["mode"] !== "off")) {
            $next = [$old["next_run_at"], $old["run_until"]]; // Editing the content must not move the surprise
        } else {
            $next = $printer_id === null ? null : Schedule::next($schedule, time(), true);
        }
        $values = [$name, $printer_id, json_encode($blocks), json_encode($schedule), $next[0] ?? null, $next[1] ?? null];
        if ($bon_id !== null) {
            if (!$old) {
                throw new \InvalidArgumentException("Bon not found");
            }
            self::query("UPDATE bons SET name = ?, printer_id = ?, blocks = ?, schedule = ?, next_run_at = ?, run_until = ? WHERE bon_id = ? AND user_id = ?", [...$values, $bon_id, $user_id]);
            return $bon_id;
        }
        if ((int) self::query("SELECT COUNT(*) FROM bons WHERE user_id = ?", [$user_id])->fetchColumn() >= self::MAX_PER_USER) {
            throw new \InvalidArgumentException("Too many bons");
        }
        self::query("INSERT INTO bons (name, printer_id, blocks, schedule, next_run_at, run_until, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)", [...$values, $user_id]);
        return (int) Databases::pdo()->lastInsertId();
    }

    public static function delete(int $user_id, int $bon_id): bool
    {
        return self::query("DELETE FROM bons WHERE user_id = ? AND bon_id = ?", [$user_id, $bon_id])->rowCount() === 1;
    }

    public static function share(int $user_id, int $bon_id, bool $on): ?string
    {
        $bon = self::get($user_id, $bon_id);
        if (!$bon) {
            throw new \InvalidArgumentException("Bon not found");
        }
        $code = $on ? ($bon["share_code"] ?? bin2hex(random_bytes(8))) : null;
        self::query("UPDATE bons SET share_code = ? WHERE bon_id = ?", [$code, $bon_id]);
        return $code;
    }

    /** A verified printer this user may print on */
    public static function printer(int $user_id, int $printer_id): ?array
    {
        return self::query(
            "SELECT printers.* FROM printers JOIN user_printer ON user_printer.printer_id = printers.printer_id
             WHERE user_printer.user_id = ? AND printers.printer_id = ? AND printers.verified = 1",
            [$user_id, $printer_id]
        )->fetch() ?: null;
    }

    public static function printers(int $user_id): array
    {
        return self::query(
            "SELECT printers.printer_id, printers.friendly_name FROM printers JOIN user_printer ON user_printer.printer_id = printers.printer_id
             WHERE user_printer.user_id = ? AND printers.verified = 1 ORDER BY printers.friendly_name",
            [$user_id]
        )->fetchAll();
    }

    // --- timetable ---------------------------------------------------------

    public static function due(int $now): array
    {
        return array_map([self::class, "decode"], self::query("SELECT * FROM bons WHERE next_run_at <= ? ORDER BY next_run_at", [$now])->fetchAll());
    }

    /** Moves the due time. Returns false when another process or an edit was faster. */
    public static function reschedule(array $bon, ?int $next, ?int $until): bool
    {
        return self::query("UPDATE bons SET next_run_at = ?, run_until = ? WHERE bon_id = ? AND next_run_at = ?", [$next, $until, $bon["bon_id"], $bon["next_run_at"]])->rowCount() === 1;
    }

    // --- calendars -----------------------------------------------------------

    public const MAX_CALENDARS = 10;

    public static function calendars(int $user_id): array
    {
        return array_map(fn($row) => ["calendar_id" => (int) $row["calendar_id"]] + $row,
            self::query("SELECT calendar_id, name, url FROM calendars WHERE user_id = ? ORDER BY calendar_id", [$user_id])->fetchAll());
    }

    /** Reads the calendar once before saving, so typing errors show up at once. Returns the number of events in the next 7 days. */
    public static function addCalendar(int $user_id, string $name, string $url): int
    {
        $name = mb_substr(trim(mb_scrub($name, "UTF-8")), 0, 40);
        $url = trim($url);
        if ($name === "" || $url === "" || strlen($url) > 2000) {
            throw new \InvalidArgumentException(Lang::t("Bitte gib einen Namen und die Adresse ein."));
        }
        if (count(self::calendars($user_id)) >= self::MAX_CALENDARS) {
            throw new \InvalidArgumentException(Lang::t("Mehr als %d Kalender gehen nicht.", self::MAX_CALENDARS));
        }
        try {
            $events = Blocks::events(Http::userUrl($url), new \DateTimeImmutable("now", Schedule::zone()), 7);
        } catch (\Throwable $err) {
            throw new \InvalidArgumentException(Lang::t("Unter dieser Adresse ist kein Kalender lesbar. Du brauchst die geheime iCal-Adresse, sie beginnt mit https:// oder webcal://."));
        }
        self::query("INSERT INTO calendars (user_id, name, url) VALUES (?, ?, ?)", [$user_id, $name, $url]);
        return count($events);
    }

    public static function deleteCalendar(int $user_id, int $calendar_id): bool
    {
        return self::query("DELETE FROM calendars WHERE user_id = ? AND calendar_id = ?", [$user_id, $calendar_id])->rowCount() === 1;
    }

    // --- triggers from other services ------------------------------------------

    public const HOOKS_PER_DAY = 50;
    public const HOOKS_WAITING = 20;

    public static function hook(int $user_id, int $bon_id, bool $on): ?string
    {
        $bon = self::get($user_id, $bon_id);
        if (!$bon) {
            throw new \InvalidArgumentException("Bon not found");
        }
        $token = $on ? ($bon["hook_token"] ?? bin2hex(random_bytes(16))) : null;
        self::query("UPDATE bons SET hook_token = ? WHERE bon_id = ?", [$token, $bon_id]);
        if (!$on) {
            self::query("DELETE FROM print_jobs WHERE bon_id = ? AND run_at IS NOT NULL", [$bon_id]);
        }
        return $token;
    }

    /** Queues a print. Returns the planned time, null for an unknown token, false when the limit is reached. */
    public static function queue(string $token, array $data, int $now): int|null|false
    {
        $bon_id = self::query("SELECT bon_id FROM bons WHERE hook_token = ?", [$token])->fetchColumn();
        if ($bon_id === false) {
            return null;
        }
        self::query("DELETE FROM print_jobs WHERE run_at IS NULL AND queued_at < ?", [$now - 86400]);
        $count = self::query("SELECT COUNT(*) AS today, COUNT(run_at) AS waiting FROM print_jobs WHERE bon_id = ? AND queued_at > ?", [$bon_id, $now - 86400])->fetch();
        if ($count["today"] >= self::HOOKS_PER_DAY || $count["waiting"] >= self::HOOKS_WAITING) {
            return false;
        }
        $run_at = Schedule::daytime($now);
        self::query("INSERT INTO print_jobs (bon_id, data, queued_at, run_at, run_until) VALUES (?, ?, ?, ?, ?)",
            [$bon_id, json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE), $now, $run_at, $run_at + 86400]);
        return $run_at;
    }

    public static function dueJobs(int $now): array
    {
        return self::query("SELECT print_jobs.*, bons.user_id FROM print_jobs JOIN bons ON bons.bon_id = print_jobs.bon_id WHERE run_at <= ? ORDER BY queued_at, job_id LIMIT 30", [$now])->fetchAll();
    }

    /** Same idea as reschedule(): only one process gets the job. Null means finished. */
    public static function moveJob(array $job, ?int $run_at): bool
    {
        return self::query("UPDATE print_jobs SET run_at = ?, data = ? WHERE job_id = ? AND run_at = ?",
            [$run_at, $run_at === null ? "" : $job["data"], $job["job_id"], $job["run_at"]])->rowCount() === 1;
    }

    // --- presence ------------------------------------------------------------

    public static function presence(int $user_id): ?array
    {
        $row = self::query("SELECT is_home, changed_at, state FROM presence WHERE user_id = ?", [$user_id])->fetch();
        return $row ? ["is_home" => (bool) $row["is_home"], "changed_at" => $row["changed_at"] === null ? null : (int) $row["changed_at"], "state" => $row["state"]] : null;
    }

    /** Creates a new secret, the old one stops working. Only its hash is stored. */
    public static function newPresenceToken(int $user_id): string
    {
        $token = bin2hex(random_bytes(24));
        self::query("DELETE FROM presence WHERE user_id = ?", [$user_id]);
        self::query("INSERT INTO presence (user_id, token_hash, is_home) VALUES (?, ?, 0)", [$user_id, hash("sha256", $token)]);
        return $token;
    }

    /** @param string|null $state what Home Assistant calls it, for example "not_home" or "unknown" */
    public static function setHome(string $token, bool $home, ?string $state = null): bool
    {
        $hash = hash("sha256", $token);
        if (!self::query("SELECT 1 FROM presence WHERE token_hash = ?", [$hash])->fetch()) {
            return false;
        }
        self::query("UPDATE presence SET is_home = ?, changed_at = ?, state = ? WHERE token_hash = ?", [(int) $home, time(), $state === null ? null : mb_substr(preg_replace('/[\x00-\x1F]|[\x{10000}-\x{10FFFF}]/u', "", mb_scrub($state, "UTF-8")), 0, 40), $hash]);
        return true;
    }

    // --- AI limit ------------------------------------------------------------

    public static function countAi(int $user_id, int $limit): bool
    {
        $day = (new \DateTime("now", Schedule::zone()))->format("Y-m-d");
        $update = fn() => self::query("UPDATE ai_usage SET requests = requests + 1 WHERE user_id = ? AND day = ? AND requests < ?", [$user_id, $day, $limit])->rowCount() === 1;
        if ($update()) {
            return true;
        }
        try {
            self::query("INSERT INTO ai_usage (user_id, day, requests) VALUES (?, ?, 0)", [$user_id, $day]);
        } catch (\PDOException $err) {
            // The row exists already
        }
        return $update();
    }
}
