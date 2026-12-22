<?php
namespace Bon;

class Http
{
    /** Fetches JSON from a fixed, trusted API. */
    public static function json(string $url, ?array $post = null, array $headers = [], int $timeout = 15, bool $form = false): array
    {
        $options = [CURLOPT_TIMEOUT => $timeout, CURLOPT_HTTPHEADER => $headers];
        if ($post !== null) {
            $options[CURLOPT_POSTFIELDS] = $form ? http_build_query($post) : json_encode($post, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            $options[CURLOPT_HTTPHEADER][] = "Content-Type: ".($form ? "application/x-www-form-urlencoded" : "application/json");
        }
        $data = json_decode(self::run($url, $options), true);
        if (!is_array($data)) {
            throw new \RuntimeException("Invalid answer");
        }
        return $data;
    }

    /** Fetches an address a user typed in. Only public https servers, so nobody can reach our own network. */
    public static function userUrl(string $url, int $maxBytes = 3000000): string
    {
        $url = preg_replace('#^webcal://#i', "https://", trim($url));
        for ($hop = 0; $hop < 4; $hop++) {
            $parts = parse_url($url);
            if (strtolower($parts["scheme"] ?? "") !== "https" || empty($parts["host"]) || ($parts["port"] ?? 443) !== 443 || isset($parts["user"])) {
                throw new \RuntimeException("Only https addresses are allowed");
            }
            $ip = self::publicIp($parts["host"]);
            $body = "";
            $location = null;
            self::run($url, [
                CURLOPT_TIMEOUT => 20,
                // Use exactly the address that was checked
                CURLOPT_RESOLVE => [$parts["host"].":443:".$ip],
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$location) {
                    if (stripos($line, "location:") === 0) {
                        $location = trim(substr($line, 9));
                    }
                    return strlen($line);
                },
                CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, $maxBytes) {
                    $body .= $chunk;
                    return strlen($body) > $maxBytes ? 0 : strlen($chunk);
                },
            ], $status);
            if ($status < 300) {
                return $body;
            }
            if ($location === null) {
                break;
            }
            $url = strpos($location, "/") === 0 ? "https://".$parts["host"].$location : $location;
        }
        throw new \RuntimeException("Could not follow address");
    }

    public static function publicIp(string $host): string
    {
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new \RuntimeException("Address is not public");
        }
        return $ip;
    }

    private static function run(string $url, array $options, ?int &$status = null): string
    {
        $ch = curl_init($url);
        // Order matters: RETURNTRANSFER after WRITEFUNCTION would switch the write function off
        curl_setopt_array($ch, array_replace([
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_USERAGENT => "printerclub",
        ], $options));
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($body === false) {
            throw new \RuntimeException("Request failed: ".curl_error($ch));
        }
        if ($status >= 400 || $status === 0) {
            throw new \RuntimeException("Server answered with status ".$status, $status);
        }
        return is_string($body) ? $body : "";
    }
}
