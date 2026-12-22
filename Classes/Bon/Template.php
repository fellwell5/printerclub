<?php
namespace Bon;

/** Fills placeholders like {{user.name}} or {{items.0.title}} with values from outside. */
class Template
{
    public static function fill(string $text, array $data): string
    {
        return preg_replace_callback('/\{\{\s*([^{}]{1,120}?)\s*\}\}/u', fn($m) => self::value($data, $m[1]), $text) ?? $text;
    }

    public static function value(array $data, string $path): string
    {
        $value = $data;
        // A key may contain dots itself, so the whole name wins
        if (array_key_exists($path, $data)) {
            $value = $data[$path];
        } else {
            foreach (explode(".", $path) as $key) {
                if (!is_array($value) || !array_key_exists($key, $value)) {
                    return "";
                }
                $value = $value[$key];
            }
        }
        if (is_array($value)) {
            $value = implode(", ", array_filter($value, "is_scalar"));
        }
        if (is_bool($value)) {
            return $value ? "ja" : "nein";
        }
        return mb_substr(trim(mb_scrub((string) $value, "UTF-8")), 0, 1500);
    }
}
