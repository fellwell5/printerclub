<?php
namespace Bon;

/**
 * Every user brings an own Spotify app. The login uses PKCE, so only its client id is needed and no secret.
 * Spotify forbids own listening statistics and handing its content to an AI, so neither happens here.
 */
class Spotify
{
    /** @var callable|null fn(string $url, ?array $form, array $headers): array, replaces the network in tests */
    public static $transport = null;
    /** @var callable|null fn(string $url): string */
    public static $download = null;

    private static function call(string $url, ?array $form = null, array $headers = []): array
    {
        return self::$transport ? (self::$transport)($url, $form, $headers) : Http::json($url, $form, $headers, 15, true);
    }

    private static function query(string $sql, array $params): \PDOStatement
    {
        $stmt = \Databases::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    private static function row(int $user_id): ?array
    {
        return self::query("SELECT * FROM connections WHERE user_id = ? AND service = 'spotify'", [$user_id])->fetch() ?: null;
    }

    /** @return array{connected: bool, until: int}|null */
    public static function status(int $user_id): ?array
    {
        $row = self::row($user_id);
        // Spotify ends every connection 180 days after the login
        return $row ? ["connected" => $row["refresh_token"] !== "", "until" => (int) $row["connected_at"] + 180 * 86400] : null;
    }

    public static function loginUrl(string $client_id, string $redirect, string $state, string $verifier): string
    {
        return "https://accounts.spotify.com/authorize?".http_build_query([
            "client_id" => $client_id, "response_type" => "code", "redirect_uri" => $redirect, "state" => $state, "scope" => "user-library-read",
            "code_challenge_method" => "S256", "code_challenge" => rtrim(strtr(base64_encode(hash("sha256", $verifier, true)), "+/", "-_"), "="),
        ]);
    }

    public static function connect(int $user_id, string $client_id, string $code, string $verifier, string $redirect): void
    {
        $t = self::call("https://accounts.spotify.com/api/token", [
            "grant_type" => "authorization_code", "code" => $code, "redirect_uri" => $redirect, "client_id" => $client_id, "code_verifier" => $verifier,
        ]);
        self::disconnect($user_id);
        self::query("INSERT INTO connections (user_id, service, client_id, access_token, refresh_token, expires_at, connected_at) VALUES (?, 'spotify', ?, ?, ?, ?, ?)",
            [$user_id, $client_id, $t["access_token"], $t["refresh_token"], time() + (int) $t["expires_in"], time()]);
    }

    public static function disconnect(int $user_id): void
    {
        self::query("DELETE FROM connections WHERE user_id = ? AND service = 'spotify'", [$user_id]);
    }

    private static function token(int $user_id): string
    {
        $row = self::row($user_id);
        if (!$row) {
            throw new Notice(Lang::t("Verbinde zuerst Spotify in den Einstellungen."));
        }
        if ($row["refresh_token"] === "") {
            throw new Notice(Lang::t("Spotify muss in den Einstellungen neu verbunden werden."));
        }
        if ((int) $row["expires_at"] > time() + 60) {
            return $row["access_token"];
        }
        try {
            $t = self::call("https://accounts.spotify.com/api/token", ["grant_type" => "refresh_token", "refresh_token" => $row["refresh_token"], "client_id" => $row["client_id"]]);
        } catch (\RuntimeException $err) {
            if ($err->getCode() !== 400) {
                throw $err; // Spotify is down, the login is still good
            }
            // Each refresh token works once. Maybe the preview and the timetable refreshed at the same moment.
            $new = self::row($user_id);
            if ($new && $new["refresh_token"] !== $row["refresh_token"] && $new["refresh_token"] !== "") {
                return $new["access_token"];
            }
            self::query("UPDATE connections SET access_token = '', refresh_token = '' WHERE user_id = ? AND service = 'spotify' AND refresh_token = ?", [$user_id, $row["refresh_token"]]);
            throw new Notice(Lang::t("Spotify muss in den Einstellungen neu verbunden werden."));
        }
        self::query("UPDATE connections SET access_token = ?, refresh_token = ?, expires_at = ? WHERE user_id = ? AND service = 'spotify'",
            [$t["access_token"], $t["refresh_token"] ?? $row["refresh_token"], time() + (int) $t["expires_in"], $user_id]);
        return $t["access_token"];
    }

    /** One of the liked songs, the same one all day. @return array{uri: string, title: string, artist: string, cover: string} */
    public static function songOfTheDay(int $user_id, \DateTimeImmutable $now): array
    {
        $day = $now->format("Y-m-d");
        $cache = json_decode((string) (self::row($user_id)["cache"] ?? ""), true);
        if (($cache["day"] ?? "") === $day) {
            return $cache["song"];
        }
        $headers = ["Authorization: Bearer ".self::token($user_id)];
        $get = fn(int $offset) => self::call("https://api.spotify.com/v1/me/tracks?limit=1&offset=".$offset, null, $headers);
        $total = (int) ($get(0)["total"] ?? 0);
        // Removed and local songs have no usable data, so try a few
        for ($try = 0; $try < 4 && $total > 0; $try++) {
            $track = $get(random_int(0, $total - 1))["items"][0]["track"] ?? [];
            if (preg_match('/^spotify:track:[A-Za-z0-9]+$/', $track["uri"] ?? "")) {
                $song = [
                    "uri" => $track["uri"], "title" => (string) $track["name"], "artist" => implode(", ", array_column($track["artists"] ?? [], "name")),
                    "cover" => (string) ($track["album"]["images"][0]["url"] ?? ""),
                ];
                self::query("UPDATE connections SET cache = ? WHERE user_id = ? AND service = 'spotify'", [json_encode(["day" => $day, "song" => $song], JSON_INVALID_UTF8_SUBSTITUTE), $user_id]);
                return $song;
            }
        }
        throw new Notice(Lang::t("In deinen Lieblingssongs bei Spotify ist noch nichts gespeichert."));
    }

    public static function picture(string $url): \GdImage
    {
        $data = self::$download ? (self::$download)($url) : Http::userUrl($url);
        $size = @getimagesizefromstring($data);
        $picture = $size && $size[0] <= 2000 && $size[1] <= 2000 ? @imagecreatefromstring($data) : false;
        if (!$picture) {
            throw new \RuntimeException("Not a picture");
        }
        return $picture;
    }

    /** @param int $width at least 256, the white border around the code is removed */
    public static function code(string $uri, int $width): \GdImage
    {
        $code = self::picture("https://scannables.scdn.co/uri/plain/png/ffffff/black/".$width."/".$uri);
        imagepalettetotruecolor($code);
        return imagecropauto($code, IMG_CROP_THRESHOLD, 0.1, 0xFFFFFF) ?: $code;
    }
}
