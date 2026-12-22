<?php
namespace Bon;

/** Texts from a language model through OpenRouter, with a daily limit per user. */
class Ai
{
    /** @var callable|null replaces the network call in tests */
    public static $transport = null;

    public static function available(): bool
    {
        return self::$transport !== null || !empty($_ENV["OPENROUTER_API_KEY"]);
    }

    /** @return string|array text, or the decoded object when a JSON schema is given */
    public static function ask(int $user_id, string $system, string $prompt, ?array $schema = null)
    {
        if (!self::available()) {
            throw new \RuntimeException("OPENROUTER_API_KEY is not set");
        }
        if (!Store::countAi($user_id, (int) ($_ENV["AI_DAILY_LIMIT"] ?? 25))) {
            throw new \RuntimeException("Daily AI limit reached");
        }
        $body = [
            "model" => $_ENV["OPENROUTER_MODEL"] ?? "anthropic/claude-opus-5.6",
            "max_tokens" => 8000,
            "reasoning" => ["effort" => "low"],
            "messages" => [["role" => "system", "content" => $system], ["role" => "user", "content" => $prompt]],
        ];
        if ($schema !== null) {
            $body["response_format"] = ["type" => "json_schema", "json_schema" => ["name" => "answer", "strict" => true, "schema" => $schema]];
        }
        $answer = self::$transport
            ? (self::$transport)($body)
            : Http::json("https://openrouter.ai/api/v1/chat/completions", $body, ["Authorization: Bearer ".$_ENV["OPENROUTER_API_KEY"]], 60);
        $choice = $answer["choices"][0] ?? [];
        $text = trim((string) ($choice["message"]["content"] ?? ""));
        if (($choice["finish_reason"] ?? "") !== "stop" || $text === "") {
            throw new \RuntimeException("No usable AI answer (".($choice["finish_reason"] ?? $answer["error"]["message"] ?? "empty").")");
        }
        if ($schema === null) {
            return $text;
        }
        $data = json_decode($text, true);
        if (!is_array($data)) {
            throw new \RuntimeException("AI answer is not valid JSON");
        }
        return $data;
    }
}
