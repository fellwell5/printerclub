<?php
namespace Bon;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** A strip of thermal paper: 384 dots wide, as long as needed, black or white only. */
class Canvas
{
    public const WIDTH = 384;
    public const MARGIN = 8;
    private const MAX_HEIGHT = 8000;

    public $img;
    public int $y = 12;
    public int $black;
    public int $white;

    public function __construct()
    {
        $this->img = imagecreatetruecolor(self::WIDTH, self::MAX_HEIGHT);
        $this->black = imagecolorallocate($this->img, 0, 0, 0);
        $this->white = imagecolorallocate($this->img, 255, 255, 255);
        imagefill($this->img, 0, 0, $this->white);
    }

    public static function font(bool $bold = false): string
    {
        return dirname(__DIR__, 2)."/assets/fonts/DejaVuSans".($bold ? "-Bold" : "").".ttf";
    }

    public static function textWidth(string $text, float $size, bool $bold = false): int
    {
        $box = imagettfbbox($size, 0, self::font($bold), $text);
        return $box[2] - $box[0];
    }

    /** The font has no emoji, they would print as empty boxes. */
    public static function clean(string $text): string
    {
        $text = mb_scrub($text, "UTF-8");
        return trim(preg_replace('/[\x{1F000}-\x{1FAFF}\x{FE0F}\x{200D}]|[^\P{C}\n]/u', "", $text));
    }

    /** @return string[] */
    public static function wrap(string $text, float $size, bool $bold, int $width): array
    {
        $lines = [];
        foreach (explode("\n", $text) as $paragraph) {
            $line = "";
            foreach (preg_split('/\s+/u', trim($paragraph)) as $word) {
                // Break words that are wider than the paper, for example links
                while (self::textWidth($word, $size, $bold) > $width) {
                    if ($line !== "") {
                        $lines[] = $line;
                        $line = "";
                    }
                    $cut = mb_strlen($word) - 1;
                    while ($cut > 1 && self::textWidth(mb_substr($word, 0, $cut), $size, $bold) > $width) {
                        $cut--;
                    }
                    $lines[] = mb_substr($word, 0, $cut);
                    $word = mb_substr($word, $cut);
                }
                $next = $line === "" ? $word : $line." ".$word;
                if (self::textWidth($next, $size, $bold) > $width) {
                    $lines[] = $line;
                    $next = $word;
                }
                $line = $next;
            }
            $lines[] = $line;
        }
        return $lines;
    }

    public function text(string $text, float $size = 14, bool $bold = false, string $align = "left", int $indent = 0): void
    {
        $left = self::MARGIN + $indent;
        $width = self::WIDTH - self::MARGIN - $left;
        $height = (int) round($size * 1.75);
        foreach (self::wrap(self::clean($text), $size, $bold, $width) as $line) {
            if ($this->y + $height > self::MAX_HEIGHT - 60) {
                return;
            }
            $free = $width - self::textWidth($line, $size, $bold);
            $x = $left + ($align === "center" ? intdiv($free, 2) : ($align === "right" ? $free : 0));
            imagettftext($this->img, $size, 0, $x, $this->y + (int) round($size * 1.3), $this->black, self::font($bold), $line);
            $this->y += $height;
        }
    }

    public function title(string $text): void
    {
        $text = mb_strtoupper(self::clean($text));
        $width = min(self::textWidth($text, 13, true) + 20, self::WIDTH - 2 * self::MARGIN);
        imagefilledrectangle($this->img, self::MARGIN, $this->y, self::MARGIN + $width, $this->y + 27, $this->black);
        imagettftext($this->img, 13, 0, self::MARGIN + 10, $this->y + 20, $this->white, self::font(true), $text);
        $this->y += 38;
    }

    /** A title over the whole width */
    public function bar(string $text): void
    {
        $text = self::shorten(mb_strtoupper($text), 13, true, self::WIDTH - 2 * self::MARGIN - 12, 1)[0] ?? "";
        imagefilledrectangle($this->img, self::MARGIN, $this->y, self::WIDTH - self::MARGIN - 1, $this->y + 27, $this->black);
        imagettftext($this->img, 13, 0, intdiv(self::WIDTH - self::textWidth($text, 13, true), 2), $this->y + 20, $this->white, self::font(true), $text);
        $this->y += 36;
    }

    /** @return string[] at most so many lines, the last one ends with … when text is missing */
    public static function shorten(string $text, float $size, bool $bold, int $width, int $max): array
    {
        $lines = self::wrap(self::clean($text), $size, $bold, $width);
        if (count($lines) > $max) {
            $lines = array_slice($lines, 0, $max);
            $last = $lines[$max - 1];
            while ($last !== "" && self::textWidth(rtrim($last)."…", $size, $bold) > $width) {
                $last = mb_substr($last, 0, -1);
            }
            $lines[$max - 1] = rtrim($last)."…";
        }
        return $lines;
    }

    public function space(int $pixels = 12): void
    {
        $this->y += $pixels;
    }

    public function rule(): void
    {
        for ($x = self::MARGIN; $x < self::WIDTH - self::MARGIN; $x += 8) {
            imagefilledrectangle($this->img, $x, $this->y, $x + 3, $this->y + 1, $this->black);
        }
        $this->y += 16;
    }

    /** Places another image, centred unless $left is given. */
    public function image($source, ?int $left = null): void
    {
        $w = imagesx($source);
        $h = imagesy($source);
        imagecopy($this->img, $source, $left ?? intdiv(self::WIDTH - $w, 2), $this->y, 0, 0, $w, $h);
        $this->y += $h;
    }

    public function qr(string $content, int $width): void
    {
        $matrix = (new QRCode(new QROptions(["addQuietzone" => false])))->addByteSegment($content)->getQRMatrix();
        $size = $matrix->getSize();
        $dot = max(1, intdiv($width, $size));
        $left = intdiv(self::WIDTH - $size * $dot, 2);
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix->check($x, $y)) {
                    imagefilledrectangle($this->img, $left + $x * $dot, $this->y + $y * $dot, $left + ($x + 1) * $dot - 1, $this->y + ($y + 1) * $dot - 1, $this->black);
                }
            }
        }
        $this->y += $size * $dot;
    }

    /** Big white text on black, for codes that have to be read from paper */
    public function stamp(string $text): void
    {
        $width = self::textWidth($text, 34, true) + 48;
        $left = intdiv(self::WIDTH - $width, 2);
        imagefilledrectangle($this->img, $left, $this->y, $left + $width, $this->y + 68, $this->black);
        imagerectangle($this->img, $left + 4, $this->y + 4, $left + $width - 4, $this->y + 64, $this->white);
        imagettftext($this->img, 34, 0, $left + 24, $this->y + 51, $this->white, self::font(true), $text);
        $this->y += 69;
    }

    /** Places a photo, its greys become a pattern of dots (Floyd-Steinberg). */
    public function photo(\GdImage $source, int $width, ?int $left = null, int $max = 500): void
    {
        $height = min($max, (int) round(imagesy($source) * $width / imagesx($source)));
        $out = imagecreatetruecolor($width, $height);
        imagefill($out, 0, 0, 0xFFFFFF);
        imagecopyresampled($out, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
        $carry = array_fill(0, $height + 1, array_fill(-1, $width + 2, 0.0));
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $c = imagecolorat($out, $x, $y);
                $grey = 0.3 * ($c >> 16 & 255) + 0.59 * ($c >> 8 & 255) + 0.11 * ($c & 255);
                // Paper prints darker than a screen shows
                $value = 255 * pow($grey / 255, 0.75) + $carry[$y][$x];
                $white = $value >= 128;
                $rest = $value - ($white ? 255 : 0);
                $carry[$y][$x + 1] += $rest * 7 / 16;
                $carry[$y + 1][$x - 1] += $rest * 3 / 16;
                $carry[$y + 1][$x] += $rest * 5 / 16;
                $carry[$y + 1][$x + 1] += $rest / 16;
                imagesetpixel($out, $x, $y, $white ? 0xFFFFFF : 0);
            }
        }
        $this->image($out, $left);
    }

    public function png(): string
    {
        $height = min($this->y + 12, self::MAX_HEIGHT);
        $out = imagecreate(self::WIDTH, $height);
        imagecolorallocate($out, 255, 255, 255);
        $black = imagecolorallocate($out, 0, 0, 0);
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < self::WIDTH; $x++) {
                if ((imagecolorat($this->img, $x, $y) & 0xFF) < 150) {
                    imagesetpixel($out, $x, $y, $black);
                }
            }
        }
        ob_start();
        imagepng($out);
        return ob_get_clean();
    }
}
