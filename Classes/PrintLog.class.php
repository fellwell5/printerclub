<?php
class PrintLog
{
    public static function add(?int $user_id, int $printer_id, string $printed, ?string $from_name = null, ?string $description = null, ?array $link = null): void
    {
        // Shows the owner which public link a message came through
        if ($link !== null) {
            $description = trim("Link: ".$link["name"].($description === null ? "" : " - ".$description));
            PrinterLinks::countPrint((int) $link["link_id"]);
        }
        // print_log is utf8mb3 and rejects emojis
        $clean = fn(?string $text, int $length) => $text === null ? null
            : mb_substr(preg_replace('/[\x{10000}-\x{10FFFF}]/u', "", mb_scrub($text, "UTF-8")), 0, $length);
        $stmt = Databases::pdo()->prepare(
            "INSERT INTO print_log (user_id, printer_id, printed, from_name, description) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $user_id,
            $printer_id,
            $printed,
            $clean($from_name, 50),
            $clean($description, 75),
        ]);
    }
}
