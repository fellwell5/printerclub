<?php
namespace Bon;

class Printer
{
    /** @var callable|null fn(string $uri, string $png): bool, replaces the real printer in tests */
    public static $send = null;
    /** @var callable|null fn(string $uri): bool */
    public static $online = null;

    /** @param array $data values for placeholders, sent by a trigger */
    public static function print(array $bon, array $data = []): bool
    {
        return $bon["printer_id"] !== null && self::send($bon["user_id"], $bon["printer_id"], $bon["name"], function () use ($bon, $data) {
            $result = Blocks::render($bon["user_id"], $bon["blocks"], true, null, $data);
            foreach ($result["errors"] as $error) {
                error_log("printerclub bon ".$bon["bon_id"].": ".$error);
            }
            return $result["png"];
        });
    }

    /** @param callable $draw returns the PNG */
    public static function send(int $user_id, int $printer_id, string $name, callable $draw): bool
    {
        $printer = Store::printer($user_id, $printer_id);
        if (!$printer || !self::isOnline($printer["printer_uri"])) {
            return false; // Checked before drawing, so an offline printer costs no AI requests
        }
        $png = $draw();
        $sent = self::$send
            ? (self::$send)($printer["printer_uri"], $png)
            : \PrinterConnection::to($printer["printer_uri"])->printImage($printer["printer_uri"], $png, "image/png", "printerclub", 600);
        if ($sent) {
            try {
                \PrintLog::add($user_id, $printer_id, "bon", "printerclub", $name);
            } catch (\PDOException $err) {
                error_log("printerclub log: ".$err->getMessage()); // Already on paper, so it must not count as failed
            }
        }
        return (bool) $sent;
    }

    private static function isOnline(string $uri): bool
    {
        return self::$online ? (self::$online)($uri) : (\PrinterConnection::to($uri)->getStatus($uri)["status"] ?? "") === "online";
    }

    /** Called every minute by bin/print-due.php */
    public static function runDue(int $now): array
    {
        $log = [];
        foreach (Store::due($now) as $bon) {
            $say = function (string $text) use (&$log, $bon) {
                $log[] = "Bon {$bon["bon_id"]}: $text";
            };
            $schedule = $bon["schedule"];
            if ($now > $bon["run_until"]) {
                Store::reschedule($bon, ...(Schedule::next($schedule, $now) ?? [null, null]));
                $say("missed, planned again");
                continue;
            }
            if ($schedule["only_home"] && !(Store::presence($bon["user_id"])["is_home"] ?? false)) {
                continue; // Waits until you are home or the time window ends
            }
            // Take the job first, so two runs never print the same Bon twice
            $retry = $now + 600;
            if (!Store::reschedule($bon, $retry, $bon["run_until"])) {
                continue;
            }
            $bon["next_run_at"] = $retry;
            try {
                $printed = self::print($bon);
            } catch (\Throwable $err) {
                $printed = false;
                $say($err->getMessage());
            }
            if ($printed) {
                Store::reschedule($bon, ...(Schedule::next($schedule, $now) ?? [null, null]));
            }
            $say($printed ? "printed" : "not printed, next try in 10 minutes");
        }
        return array_merge($log, self::runJobs($now));
    }

    /** Prints what other services have triggered */
    private static function runJobs(int $now): array
    {
        $log = [];
        foreach (Store::dueJobs($now) as $job) {
            $name = "Bon {$job["bon_id"]}, trigger {$job["job_id"]}: ";
            if ($now > $job["run_until"]) {
                Store::moveJob($job, null);
                $log[] = $name."expired";
                continue;
            }
            // Retries can reach into the night as well
            if (Schedule::daytime($now) !== $now) {
                Store::moveJob($job, Schedule::daytime($now));
                continue;
            }
            $bon = Store::get((int) $job["user_id"], (int) $job["bon_id"]);
            if (!$bon || ($bon["schedule"]["only_home"] && !(Store::presence($bon["user_id"])["is_home"] ?? false))) {
                continue;
            }
            if (!Store::moveJob($job, $now + 600)) {
                continue;
            }
            $job["run_at"] = $now + 600;
            try {
                $printed = self::print($bon, json_decode($job["data"], true) ?: []);
            } catch (\Throwable $err) {
                $printed = false;
                $log[] = $name.$err->getMessage();
            }
            if ($printed) {
                Store::moveJob($job, null);
            }
            $log[] = $name.($printed ? "printed" : "not printed, next try in 10 minutes");
        }
        return $log;
    }
}
