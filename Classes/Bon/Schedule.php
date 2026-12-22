<?php
namespace Bon;

/** When a Bon is printed. Pure date logic, no database. */
class Schedule
{
    public static function zone(): \DateTimeZone
    {
        return new \DateTimeZone($_ENV["TIMEZONE"] ?? "Europe/Vienna");
    }

    public static function clean($s): array
    {
        $s = is_array($s) ? $s : [];
        $time = fn($key, $default) => is_string($s[$key] ?? null) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s[$key]) ? $s[$key] : $default;
        $days = array_values(array_unique(array_filter(array_map("intval", array_filter((array) ($s["days"] ?? []), "is_scalar")), fn($d) => $d >= 1 && $d <= 7)));
        sort($days);
        // Surprises never come at night
        $from = max("07:00", min("21:00", $time("from", "09:00")));
        $to = min("22:00", max("08:00", $time("to", "20:00")));
        return [
            "mode" => in_array($s["mode"] ?? "", ["daily", "surprise"], true) ? $s["mode"] : "off",
            "time" => $time("time", "07:00"),
            "days" => $days ?: [1, 2, 3, 4, 5, 6, 7],
            "from" => $from,
            "to" => $to > $from ? $to : "22:00",
            "every" => max(1, min(30, (int) (is_scalar($s["every"] ?? null) ? $s["every"] : 3))),
            "only_home" => filter_var($s["only_home"] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /** The given moment, or 07:00 when it is night */
    public static function daytime(int $now): int
    {
        $time = (new \DateTimeImmutable("@".$now))->setTimezone(self::zone());
        $hour = (int) $time->format("G");
        if ($hour >= 7 && $hour < 22) {
            return $now;
        }
        return $time->modify($hour >= 22 ? "+1 day" : "+0 day")->setTime(7, 0)->getTimestamp();
    }

    /** @return array{0: int, 1: int}|null due time and the moment it is too late, as timestamps */
    public static function next(array $s, int $now, bool $first = false): ?array
    {
        $today = (new \DateTimeImmutable("@".$now))->setTimezone(self::zone())->setTime(0, 0);
        $at = function (\DateTimeImmutable $day, string $time) {
            [$h, $m] = array_map("intval", explode(":", $time));
            return $day->setTime($h, $m)->getTimestamp();
        };
        if ($s["mode"] === "daily") {
            for ($i = 0; $i <= 7; $i++) {
                $day = $today->modify("+$i days");
                $due = $at($day, $s["time"]);
                if ($due > $now && in_array((int) $day->format("N"), $s["days"], true)) {
                    return [$due, min($due + 3 * 3600, max($due + 900, $at($day, "22:00")))];
                }
            }
        }
        if ($s["mode"] === "surprise") {
            // On average every N days, but never predictable
            $offset = random_int(1, 2 * $s["every"] - 1) - ($first ? 1 : 0);
            $day = $today->modify("+$offset days");
            $start = max($at($day, $s["from"]), $now + 60);
            if ($start >= $at($day, $s["to"])) {
                $day = $day->modify("+1 day");
                $start = $at($day, $s["from"]);
            }
            return [random_int($start, $at($day, $s["to"]) - 1), $at($day, $s["to"])];
        }
        return null;
    }
}
