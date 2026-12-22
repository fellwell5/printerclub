<?php
/**
 * Client for the device.li print API
 * @category API
 * @package printerclub
 * @author Matthias Schaffer <@fellwell5>
 */
class Deviceli
{
    public function printText($printer_uri, $text, $from = "printerclub")
    {
        return $this->send($printer_uri, $text, "text/plain", $from);
    }

    public function printHtml($printer_uri, $html, $from = "printerclub")
    {
        return $this->send($printer_uri, $html, "text/html", $from);
    }

    public function printImage($printer_uri, $image_data, $mime_type, $from = "printerclub")
    {
        if (!in_array($mime_type, ["image/png", "image/gif", "image/jpeg"])) {
            return false;
        }
        return $this->send($printer_uri, $image_data, $mime_type, $from);
    }

    /** @return array|null Decoded status, null when the printer is unknown */
    public function getStatus($printer_uri)
    {
        return $this->request($printer_uri, []);
    }

    /** @return bool|null true when sent, null when the server gave no valid answer */
    private function send($printer_uri, $body, $mime_type, $from)
    {
        $answer = $this->request($printer_uri."?from=".rawurlencode($from), [
            CURLOPT_POST => 1,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ["Content-Type: ".$mime_type],
        ]);
        return is_null($answer) ? null : ($answer["status"] ?? null) == "sent";
    }

    private function request($url, array $options)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, $options + [
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
        ]);
        $result = curl_exec($ch);
        if (curl_errno($ch)) {
            throw new Exception("Error: ".curl_error($ch));
        }
        $answer = json_decode($result, true);
        return is_array($answer) ? $answer : null;
    }
}
