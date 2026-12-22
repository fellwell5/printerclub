<?php
use Bon\Lang;
use Bon\Schedule;

/** Points in time for people */
class FancyTS
{
    /** "vor 3 Stunden" */
    public static function time(int $timestamp): string
    {
        $seconds = max(0, time() - $timestamp);
        foreach ([[86400, "vor einem Tag", "vor %d Tagen"], [3600, "vor einer Stunde", "vor %d Stunden"], [60, "vor einer Minute", "vor %d Minuten"]] as [$length, $one, $many]) {
            $count = intdiv($seconds, $length);
            if ($count > 0) {
                return $count === 1 ? Lang::t($one) : Lang::t($many, $count);
            }
        }
        return Lang::t("gerade eben");
    }

    /** "Heute", "Gestern" or the date */
    public static function days(int $timestamp): string
    {
        $day = (new DateTimeImmutable("@".$timestamp))->setTimezone(Schedule::zone());
        $today = new DateTimeImmutable("today", Schedule::zone());
        if ($day >= $today) {
            return Lang::t("Heute");
        }
        if ($day >= $today->modify("-1 day")) {
            return Lang::t("Gestern");
        }
        return IntlDateFormatter::formatObject($day, Lang::$code === "de" ? "EEEE, dd.MM.yyyy" : "EEEE, d MMMM yyyy", Lang::$code);
    }
}
