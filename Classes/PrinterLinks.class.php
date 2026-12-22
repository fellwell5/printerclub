<?php
use Bon\Lang;

/** Public links of a printer. Whoever knows one can print without an account, until the owner switches it off. */
class PrinterLinks
{
    public const MAX_PER_PRINTER = 20;

    private static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = Databases::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    private static function tidy(array $row): array
    {
        return [
            "link_id" => (int) $row["link_id"],
            "public_id" => $row["public_id"],
            "name" => $row["name"],
            "active" => (bool) $row["active"],
            "prints" => (int) $row["prints"],
            "last_print" => $row["last_print"] === null ? null : FancyTS::time((int) $row["last_print"]),
        ];
    }

    /** @return array|null the printer, null when it belongs to somebody else */
    public static function ownPrinter(int $user_id, int $printer_id): ?array
    {
        return self::query("SELECT printers.*, users.display_name FROM printers JOIN users ON users.user_id = printers.owner_id
            WHERE printer_id = ? AND owner_id = ?", [$printer_id, $user_id])->fetch() ?: null;
    }

    public static function all(int $printer_id): array
    {
        return array_map([self::class, "tidy"], self::query("SELECT * FROM printer_links WHERE printer_id = ? ORDER BY link_id", [$printer_id])->fetchAll());
    }

    public static function get(int $printer_id, int $link_id): ?array
    {
        $row = self::query("SELECT * FROM printer_links WHERE printer_id = ? AND link_id = ?", [$printer_id, $link_id])->fetch();
        return $row ? self::tidy($row) : null;
    }

    /** The link a guest came with. Links that are switched off do not exist for guests. */
    public static function open(string $public_id): ?array
    {
        return self::query("SELECT link_id, printer_id, name FROM printer_links WHERE public_id = ? AND active = 1", [$public_id])->fetch() ?: null;
    }

    public static function add(int $printer_id, string $name): array
    {
        $name = self::name($name);
        if (count(self::all($printer_id)) >= self::MAX_PER_PRINTER) {
            throw new InvalidArgumentException(Lang::t("Mehr als %d Links gehen nicht.", self::MAX_PER_PRINTER));
        }
        self::query("INSERT INTO printer_links (printer_id, public_id, name) VALUES (?, ?, ?)", [$printer_id, strtoupper(bin2hex(random_bytes(8))), $name]);
        return self::get($printer_id, (int) Databases::pdo()->lastInsertId());
    }

    public static function setActive(int $printer_id, int $link_id, bool $active): void
    {
        self::query("UPDATE printer_links SET active = ? WHERE printer_id = ? AND link_id = ?", [(int) $active, $printer_id, $link_id]);
    }

    public static function rename(int $printer_id, int $link_id, string $name): void
    {
        self::query("UPDATE printer_links SET name = ? WHERE printer_id = ? AND link_id = ?", [self::name($name), $printer_id, $link_id]);
    }

    public static function delete(int $printer_id, int $link_id): void
    {
        self::query("DELETE FROM printer_links WHERE printer_id = ? AND link_id = ?", [$printer_id, $link_id]);
    }

    public static function countPrint(int $link_id): void
    {
        self::query("UPDATE printer_links SET prints = prints + 1, last_print = ? WHERE link_id = ?", [time(), $link_id]);
    }

    private static function name(string $name): string
    {
        $name = mb_substr(trim(mb_scrub($name, "UTF-8")), 0, 40);
        if ($name === "") {
            throw new InvalidArgumentException(Lang::t("Gib dem Link einen Namen."));
        }
        return $name;
    }
}
