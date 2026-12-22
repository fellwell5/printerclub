<?php
namespace Bon;

/** Texts of the Bon pages and of the printed Bons. German is the source, translations/en/bons.php has the English texts. */
class Lang
{
    public static string $code = "de";
    private static ?array $texts = null;

    public static function set(?string $code): void
    {
        self::$code = str_starts_with(strtolower((string) $code), "de") ? "de" : "en";
    }

    /** @return array<string, string> empty for German */
    public static function texts(): array
    {
        self::$texts ??= require dirname(__DIR__, 2)."/translations/en/bons.php";
        return self::$code === "en" ? self::$texts : [];
    }

    public static function t(string $german, ...$values): string
    {
        $text = self::texts()[$german] ?? $german;
        return $values ? vsprintf($text, $values) : $text;
    }

    /** Runs something in the language the user has chosen, for example from the timetable */
    public static function forUser(int $user_id, callable $work)
    {
        $before = self::$code;
        $stmt = \Databases::pdo()->prepare("SELECT language FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        self::set($stmt->fetchColumn() ?: $before);
        try {
            return $work();
        } finally {
            self::$code = $before;
        }
    }

    public static function locale(): string
    {
        return self::$code === "de" ? "de_AT" : "en_GB";
    }

    /** For orders to the AI */
    public static function name(): string
    {
        return self::$code === "de" ? "Deutsch" : "Englisch";
    }
}
