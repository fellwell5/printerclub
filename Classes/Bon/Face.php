<?php
namespace Bon;

/** Faces for the window of a case. Drawn in code, so they fit every size. */
class Face
{
    public const KINDS = [
        "happy" => "Fröhlich", "wink" => "Zwinkernd", "cool" => "Cool", "love" => "Verliebt", "sleepy" => "Müde",
        "surprised" => "Überrascht", "moustache" => "Mit Schnurrbart", "cat" => "Katze", "robot" => "Roboter",
    ];
    public const DOTS_PER_MM = 8;
    /** Drawn larger and made smaller afterwards, this way curves are smooth */
    private const SCALE = 3;

    private \GdImage $img;
    private int $black = 0x000000;
    private int $white = 0xFFFFFF;

    private function __construct(private int $w, private int $h)
    {
        $this->img = imagecreatetruecolor($w, $h);
        imagefill($this->img, 0, 0, $this->white);
    }

    /** @param string $kind one of KINDS, everything else is a surprise */
    public static function draw(string $kind, int $width, int $height): \GdImage
    {
        if (!isset(self::KINDS[$kind])) {
            $kind = array_rand(self::KINDS);
        }
        $face = new self($width * self::SCALE, $height * self::SCALE);
        $face->$kind();
        $small = imagecreatetruecolor($width, $height);
        imagecopyresampled($small, $face->img, 0, 0, 0, 0, $width, $height, $face->w, $face->h);
        $out = imagecreate($width, $height);
        imagecolorallocate($out, 255, 255, 255);
        $black = imagecolorallocate($out, 0, 0, 0);
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ((imagecolorat($small, $x, $y) & 0xFF) < 128) {
                    imagesetpixel($out, $x, $y, $black);
                }
            }
        }
        return $out;
    }

    /**
     * Puts the face above a print. The paper then stops with the face in the window and the end of the print at the tear edge.
     * @param array $device with face, face_width, face_top, face_bottom and tear_edge
     */
    public static function above(string $png, array $device): string
    {
        $print = @imagecreatefromstring($png);
        if (!$print) {
            return $png;
        }
        $dots = fn($key) => (int) $device[$key] * self::DOTS_PER_MM;
        $face = self::draw($device["face"], $dots("face_width"), $dots("face_bottom") - $dots("face_top"));
        $out = imagecreate(Canvas::WIDTH, $dots("tear_edge") + imagesy($print));
        imagecolorallocate($out, 255, 255, 255);
        imagecolorallocate($out, 0, 0, 0);
        imagecopy($out, $face, intdiv(Canvas::WIDTH - imagesx($face), 2), $dots("face_top"), 0, 0, imagesx($face), imagesy($face));
        imagecopy($out, $print, 0, $dots("tear_edge"), 0, 0, imagesx($print), imagesy($print));
        return self::png($out);
    }

    public static function png(\GdImage $image): string
    {
        ob_start();
        imagepng($image);
        return ob_get_clean();
    }

    /** A ruler. Whoever sees it in the case reads off where the window and the tear edge are. */
    public static function ruler(int $length): string
    {
        $c = new Canvas();
        $middle = intdiv(Canvas::WIDTH, 2);
        for ($mm = 0; $mm <= $length; $mm++) {
            $y = $mm * self::DOTS_PER_MM;
            $half = $mm % 10 === 0 ? 70 : ($mm % 5 === 0 ? 46 : 26);
            imagefilledrectangle($c->img, $middle - $half, $y, $middle + $half, $y + 1, $c->black);
            if ($mm % 10 === 0) {
                $label = (string) $mm;
                foreach ([$middle - 82 - Canvas::textWidth($label, 15, true), $middle + 82] as $x) {
                    imagettftext($c->img, 15, 0, $x, $y + ($mm === 0 ? 17 : 8), $c->black, Canvas::font(true), $label);
                }
            }
        }
        $c->y = $length * self::DOTS_PER_MM + 40;
        $c->text(Lang::t("Maßband für dein Gehäuse"), 16, true, "center");
        $c->space(6);
        $c->text(Lang::t("Lass das Papier im Drucker und lies die Millimeter ab: oben im Fenster, unten im Fenster und an der Abreißkante."), 13, false, "center");
        return $c->png();
    }

    // --- drawing, all positions as a share of width and height --------------------

    private function size(float $share): int
    {
        return max(1, (int) round($share * min($this->w, $this->h)));
    }

    private function dot(float $x, float $y, float $width, ?float $height = null, bool $white = false): void
    {
        imagefilledellipse($this->img, (int) ($x * $this->w), (int) ($y * $this->h), $this->size($width), $this->size($height ?? $width), $white ? $this->white : $this->black);
    }

    /** @param array $points x and y in turns */
    private function shape(array $points, bool $white = false): void
    {
        $pixels = [];
        foreach ($points as $i => $value) {
            $pixels[] = (int) round($value * ($i % 2 ? $this->h : $this->w));
        }
        imagefilledpolygon($this->img, $pixels, $white ? $this->white : $this->black);
    }

    /** A thick line through a curve with one bend */
    private function line(float $x1, float $y1, float $bx, float $by, float $x2, float $y2, float $thick = 0.03, bool $white = false): void
    {
        for ($i = 0; $i <= 240; $i++) {
            $t = $i / 240;
            $u = 1 - $t;
            $this->dot($u * $u * $x1 + 2 * $u * $t * $bx + $t * $t * $x2, $u * $u * $y1 + 2 * $u * $t * $by + $t * $t * $y2, $thick, null, $white);
        }
    }

    private function eyes(float $size = 0.075, float $y = 0.54): void
    {
        $this->dot(0.32, $y, $size, $size * 1.25);
        $this->dot(0.68, $y, $size, $size * 1.25);
    }

    private function smile(float $width = 0.17, float $deep = 0.12, float $y = 0.73): void
    {
        $this->line(0.5 - $width, $y, 0.5, $y + 2 * $deep, 0.5 + $width, $y);
    }

    private function cheeks(): void
    {
        foreach ([0.16, 0.84] as $x) {
            for ($i = -1; $i <= 1; $i++) {
                $this->line($x + $i * 0.035 + 0.012, 0.65, $x + $i * 0.035, 0.67, $x + $i * 0.035 - 0.012, 0.69, 0.012);
            }
        }
    }

    private function happy(): void
    {
        // A quiff that is combed to the side
        $this->shape([0, 0, 1, 0, 1, 0.34, 0.95, 0.2, 0.75, 0.24, 0.5, 0.31, 0.25, 0.32, 0.07, 0.28, 0, 0.42]);
        for ($i = 0; $i < 5; $i++) {
            $this->line(0.1 + $i * 0.13, 0.27 - $i * 0.012, 0.42 + $i * 0.1, 0.2 - $i * 0.03, 0.62 + $i * 0.08, 0.02, 0.014, true);
        }
        $this->eyes();
        $this->cheeks();
        $this->smile();
    }

    private function wink(): void
    {
        // Long hair with a parting
        $this->shape([0, 0, 1, 0, 1, 1, 0.9, 1, 0.91, 0.5, 0.8, 0.33, 0.6, 0.23, 0.42, 0.14, 0.3, 0.27, 0.12, 0.38, 0.09, 0.6, 0.1, 1, 0, 1]);
        $this->line(0.42, 0.14, 0.38, 0.06, 0.4, 0, 0.014, true);
        $this->dot(0.34, 0.54, 0.075, 0.095);
        $this->line(0.6, 0.55, 0.68, 0.49, 0.76, 0.55);
        $this->line(0.36, 0.73, 0.52, 0.93, 0.68, 0.71);
        $this->dot(0.24, 0.68, 0.02);
        $this->dot(0.76, 0.68, 0.02);
    }

    private function cool(): void
    {
        // Spikes and sunglasses
        $this->shape([0, 0, 1, 0, 1, 0.3, 0.92, 0.18, 0.84, 0.31, 0.74, 0.17, 0.64, 0.31, 0.54, 0.17, 0.44, 0.31, 0.34, 0.17, 0.24, 0.31, 0.12, 0.18, 0, 0.32]);
        $this->line(0.04, 0.44, 0.5, 0.44, 0.96, 0.44, 0.035);
        $this->shape([0.13, 0.44, 0.46, 0.44, 0.44, 0.57, 0.37, 0.62, 0.23, 0.62, 0.15, 0.57]);
        $this->shape([0.54, 0.44, 0.87, 0.44, 0.85, 0.57, 0.77, 0.62, 0.63, 0.62, 0.56, 0.57]);
        $this->line(0.2, 0.55, 0.23, 0.51, 0.28, 0.49, 0.02, true);
        $this->line(0.61, 0.55, 0.64, 0.51, 0.69, 0.49, 0.02, true);
        $this->line(0.38, 0.79, 0.56, 0.87, 0.67, 0.75);
    }

    private function love(): void
    {
        // Curls and hearts
        $this->shape([0, 0, 1, 0, 1, 0.2, 0, 0.2]);
        for ($i = 0; $i < 7; $i++) {
            $this->dot($i / 6, 0.07 + 0.05 * abs($i - 3) / 3, 0.27);
            $this->dot($i / 6, 0.2 + 0.07 * abs($i - 3) / 3, 0.17);
        }
        foreach ([0.32, 0.68] as $x) {
            $this->dot($x - 0.037, 0.51, 0.09);
            $this->dot($x + 0.037, 0.51, 0.09);
            $this->shape([$x - 0.078, 0.528, $x + 0.078, 0.528, $x, 0.62]);
        }
        $this->cheeks();
        $this->smile(0.16, 0.13, 0.74);
    }

    private function sleepy(): void
    {
        // A nightcap
        $this->shape([0, 0.24, 0.12, 0, 0.9, 0, 0.97, 0.1, 1, 0.24]);
        foreach ([0.24, 0.45, 0.66] as $x) {
            $this->shape([$x, 0, $x + 0.08, 0, $x + 0.05, 0.24, $x - 0.05, 0.24], true);
        }
        imagefilledrectangle($this->img, 0, (int) (0.24 * $this->h), $this->w, (int) (0.33 * $this->h), $this->white);
        $this->line(0, 0.25, 0.5, 0.25, 1, 0.25, 0.025);
        $this->line(0, 0.34, 0.5, 0.34, 1, 0.34, 0.025);
        $this->line(0.23, 0.55, 0.32, 0.63, 0.41, 0.55);
        $this->line(0.59, 0.55, 0.68, 0.63, 0.77, 0.55);
        $this->dot(0.5, 0.79, 0.11, 0.13);
        $this->dot(0.5, 0.79, 0.05, 0.07, true);
        foreach ([[0.78, 0.76, 0.07], [0.88, 0.66, 0.045]] as [$x, $y, $s]) {
            $this->line($x, $y, $x + $s / 2, $y, $x + $s, $y, 0.02);
            $this->line($x + $s, $y, $x + $s / 2, $y + $s / 2, $x, $y + $s, 0.02);
            $this->line($x, $y + $s, $x + $s / 2, $y + $s, $x + $s, $y + $s, 0.02);
        }
    }

    private function surprised(): void
    {
        // Three hairs that stand up
        $this->line(0.5, 0.3, 0.5, 0.15, 0.5, 0.04, 0.035);
        $this->line(0.44, 0.3, 0.42, 0.14, 0.28, 0.08, 0.035);
        $this->line(0.56, 0.3, 0.58, 0.14, 0.72, 0.08, 0.035);
        foreach ([0.31, 0.69] as $x) {
            $this->dot($x, 0.52, 0.2);
            $this->dot($x, 0.52, 0.15, null, true);
            $this->dot($x, 0.52, 0.07);
        }
        $this->line(0.22, 0.37, 0.3, 0.32, 0.38, 0.36, 0.025);
        $this->line(0.62, 0.36, 0.7, 0.32, 0.78, 0.37, 0.025);
        $this->dot(0.5, 0.79, 0.15, 0.19);
    }

    private function moustache(): void
    {
        // Round glasses, side hair and a big moustache
        $this->shape([0, 0.1, 0.1, 0.16, 0.12, 0.35, 0.07, 0.5, 0, 0.55]);
        $this->shape([1, 0.1, 0.9, 0.16, 0.88, 0.35, 0.93, 0.5, 1, 0.55]);
        $this->line(0.36, 0.1, 0.5, 0.03, 0.66, 0.11, 0.02);
        foreach ([0.31, 0.69] as $x) {
            $this->dot($x, 0.42, 0.28);
            $this->dot($x, 0.42, 0.23, null, true);
            $this->dot($x, 0.43, 0.065, 0.08);
        }
        $this->line(0.44, 0.41, 0.5, 0.37, 0.56, 0.41, 0.025);
        $this->shape([0.5, 0.65, 0.6, 0.62, 0.72, 0.65, 0.8, 0.71, 0.9, 0.66, 0.85, 0.77, 0.72, 0.8, 0.58, 0.77, 0.5, 0.71, 0.42, 0.77, 0.28, 0.8, 0.15, 0.77, 0.1, 0.66, 0.2, 0.71, 0.28, 0.65, 0.4, 0.62]);
        $this->line(0.43, 0.86, 0.5, 0.9, 0.57, 0.86, 0.025);
    }

    private function cat(): void
    {
        $this->shape([0.04, 0.02, 0.36, 0.2, 0.08, 0.42]);
        $this->shape([0.96, 0.02, 0.64, 0.2, 0.92, 0.42]);
        $this->shape([0.1, 0.12, 0.25, 0.21, 0.12, 0.31], true);
        $this->shape([0.9, 0.12, 0.75, 0.21, 0.88, 0.31], true);
        $this->line(0.36, 0.2, 0.5, 0.16, 0.64, 0.2, 0.03);
        foreach ([0.43, 0.5, 0.57] as $x) {
            $this->line($x, 0.2, $x, 0.25, $x, 0.3, 0.025);
        }
        foreach ([0.31, 0.69] as $x) {
            $this->dot($x, 0.52, 0.13, 0.16);
            $this->dot($x + 0.02, 0.495, 0.04, null, true);
        }
        $this->shape([0.44, 0.65, 0.56, 0.65, 0.5, 0.71]);
        $this->line(0.5, 0.71, 0.48, 0.83, 0.36, 0.78, 0.025);
        $this->line(0.5, 0.71, 0.52, 0.83, 0.64, 0.78, 0.025);
        foreach ([1, -1] as $side) {
            $x = fn(float $far) => 0.5 + $side * $far;
            $this->line($x(0.24), 0.7, $x(0.36), 0.67, $x(0.47), 0.65, 0.016);
            $this->line($x(0.24), 0.74, $x(0.36), 0.75, $x(0.47), 0.75, 0.016);
            $this->line($x(0.24), 0.78, $x(0.36), 0.82, $x(0.47), 0.85, 0.016);
        }
    }

    private function robot(): void
    {
        $this->line(0.5, 0.06, 0.5, 0.14, 0.5, 0.22, 0.025);
        $this->dot(0.5, 0.06, 0.1);
        $box = function (float $x1, float $y1, float $x2, float $y2, bool $white = false) {
            $this->shape([$x1, $y1, $x2, $y1, $x2, $y2, $x1, $y2], $white);
        };
        $box(0.08, 0.2, 0.92, 0.95);
        $box(0.115, 0.23, 0.885, 0.92, true);
        $box(0, 0.45, 0.08, 0.68);
        $box(0.92, 0.45, 1, 0.68);
        foreach ([0.31, 0.69] as $x) {
            $box($x - 0.11, 0.35, $x + 0.11, 0.56);
            $box($x - 0.03, 0.4, $x + 0.05, 0.47, true);
        }
        $box(0.25, 0.68, 0.75, 0.82);
        for ($i = 0; $i < 5; $i++) {
            $box(0.27 + $i * 0.095, 0.7, 0.345 + $i * 0.095, 0.8, true);
        }
    }
}
