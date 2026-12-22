<?php
namespace Bon;

/** Playful cats and puppies, drawn from simple shapes so they stay crisp on thermal paper. */
class Animals
{
    private const SCALE = 3;
    private const W = 360;
    private const H = 200;

    public const SCENES = [
        "yarn" => ["cat", "Heute wird das Wollknäuel besiegt."],
        "sleep" => ["cat", "Fünf Minuten noch. Oder fünf Stunden."],
        "peek" => ["cat", "Ich sehe, dass du einen Snack hast."],
        "box" => ["cat", "Wenn ich passe, sitze ich."],
        "ball" => ["dog", "Wirfst du? Wirfst du? WIRFST DU?"],
        "bone" => ["dog", "Bester Fund des Tages. Bisher."],
        "nap" => ["dog", "Träumt von sehr langsamen Eichhörnchen."],
        "friends" => ["both", "Beste Freunde. Meistens."],
    ];

    private $img;
    private int $black;
    private int $white;

    /** @return array{0: \GdImage, 1: string} picture and caption */
    public static function scene(string $kind = "any", ?string $name = null): array
    {
        $names = array_keys(array_filter(self::SCENES, fn($s) => $kind === "any" || $s[0] === $kind || $s[0] === "both"));
        $name = $name ?? $names[array_rand($names)];
        $painter = new self();
        $painter->{$name}();
        $out = imagecreatetruecolor(self::W, self::H);
        imagecopyresampled($out, $painter->img, 0, 0, 0, 0, self::W, self::H, self::W * self::SCALE, self::H * self::SCALE);
        return [$out, Lang::t(self::SCENES[$name][1])];
    }

    private function __construct()
    {
        $this->img = imagecreatetruecolor(self::W * self::SCALE, self::H * self::SCALE);
        $this->black = imagecolorallocate($this->img, 0, 0, 0);
        $this->white = imagecolorallocate($this->img, 255, 255, 255);
        imagefill($this->img, 0, 0, $this->white);
    }

    // --- shapes -----------------------------------------------------------

    private function dot(float $x, float $y, float $rx, float $ry, bool $black = true): void
    {
        $s = self::SCALE;
        imagefilledellipse($this->img, (int) ($x * $s), (int) ($y * $s), (int) (2 * $rx * $s), (int) (2 * $ry * $s), $black ? $this->black : $this->white);
    }

    /** White shape with a black outline */
    private function blob(float $x, float $y, float $rx, float $ry, float $line = 3): void
    {
        $this->dot($x, $y, $rx, $ry);
        $this->dot($x, $y, $rx - $line, $ry - $line, false);
    }

    private function poly(array $points, bool $black = true): void
    {
        imagefilledpolygon($this->img, array_map(fn($p) => (int) ($p * self::SCALE), $points), $black ? $this->black : $this->white);
    }

    /** Round pen along a quadratic curve */
    private function curve(float $x1, float $y1, float $cx, float $cy, float $x2, float $y2, float $line = 3): void
    {
        for ($t = 0; $t <= 1; $t += 0.004) {
            $u = 1 - $t;
            $this->dot($u * $u * $x1 + 2 * $u * $t * $cx + $t * $t * $x2, $u * $u * $y1 + 2 * $u * $t * $cy + $t * $t * $y2, $line / 2, $line / 2);
        }
    }

    private function write(string $text, float $x, float $y, float $size): void
    {
        imagettftext($this->img, $size * self::SCALE, 0, (int) ($x * self::SCALE), (int) ($y * self::SCALE), $this->black, Canvas::font(true), $text);
    }

    // --- body parts -------------------------------------------------------

    private function face(float $x, float $y, float $r, bool $asleep, float $look = 0): void
    {
        foreach ([-1, 1] as $side) {
            $ex = $x + $side * $r * 0.4;
            if ($asleep) {
                $this->curve($ex - $r * 0.16, $y, $ex, $y + $r * 0.18, $ex + $r * 0.16, $y);
            } else {
                $this->dot($ex, $y, $r * 0.15, $r * 0.19);
                $this->dot($ex + $r * 0.05 + $look, $y - $r * 0.07, $r * 0.055, $r * 0.065, false);
            }
        }
    }

    private function catHead(float $x, float $y, float $r, bool $asleep = false, float $look = 0): void
    {
        foreach ([-1, 1] as $s) {
            $this->poly([$x + $s * $r * 0.95, $y - $r * 0.25, $x + $s * $r * 0.86, $y - $r * 1.25, $x + $s * $r * 0.15, $y - $r * 0.8]);
            $this->poly([$x + $s * $r * 0.8, $y - $r * 0.4, $x + $s * $r * 0.77, $y - $r * 1.02, $x + $s * $r * 0.32, $y - $r * 0.74], false);
        }
        $this->blob($x, $y, $r, $r * 0.86);
        foreach ([-0.22, 0, 0.22] as $stripe) {
            $this->curve($x + $stripe * $r, $y - $r * 0.8, $x + $stripe * $r, $y - $r * 0.65, $x + $stripe * $r * 0.9, $y - $r * ($stripe == 0 ? 0.44 : 0.54));
        }
        $this->face($x, $y, $r, $asleep, $look);
        $this->poly([$x - $r * 0.09, $y + $r * 0.22, $x + $r * 0.09, $y + $r * 0.22, $x, $y + $r * 0.33]);
        foreach ([-1, 1] as $s) {
            $this->curve($x, $y + $r * 0.32, $x + $s * $r * 0.08, $y + $r * 0.5, $x + $s * $r * 0.22, $y + $r * 0.38, 2.2);
            foreach ([0.18, 0.32] as $w) {
                $this->curve($x + $s * $r * 0.62, $y + $r * $w, $x + $s * $r, $y + $r * ($w - 0.04), $x + $s * $r * 1.32, $y + $r * ($w * 1.5 - 0.12), 1.6);
            }
        }
    }

    private function dogHead(float $x, float $y, float $r, bool $asleep = false, bool $tongue = true): void
    {
        $this->blob($x, $y, $r * 0.95, $r * 0.92);
        foreach ([-1, 1] as $s) {
            $this->dot($x + $s * $r * 0.98, $y + $r * 0.02, $r * 0.29, $r * 0.66);
        }
        // Patch around one eye
        $this->dot($x + $r * 0.4, $y - $r * 0.06, $r * 0.34, $r * 0.38);
        $this->dot($x + $r * 0.4, $y - $r * 0.06, $r * 0.26, $r * 0.3, false);
        if ($tongue) {
            $this->blob($x + $r * 0.06, $y + $r * 0.7, $r * 0.16, $r * 0.24, 2.4);
        }
        $this->blob($x, $y + $r * 0.38, $r * 0.42, $r * 0.31, 2.6);
        $this->dot($x, $y + $r * 0.24, $r * 0.17, $r * 0.12);
        $this->curve($x, $y + $r * 0.34, $x, $y + $r * 0.45, $x, $y + $r * 0.5, 2.2);
        $this->curve($x - $r * 0.18, $y + $r * 0.48, $x, $y + $r * 0.6, $x + $r * 0.18, $y + $r * 0.48, 2.2);
        $this->face($x, $y - $r * 0.08, $r, $asleep);
    }

    private function sitting(float $x, float $y, bool $cat): void
    {
        if ($cat) {
            $this->curve($x + 30, $y + 38, $x + 82, $y + 40, $x + 62, $y - 12, 9);
        } else {
            $this->curve($x + 30, $y + 30, $x + 62, $y + 22, $x + 60, $y - 6, 9);
            $this->curve($x + 72, $y - 8, $x + 80, $y + 4, $x + 74, $y + 14, 2);
        }
        $this->blob($x, $y + 12, 40, 42);
        foreach ([-1, 1] as $s) {
            $this->blob($x + $s * 27, $y + 46, 17, 10);
            $this->blob($x + $s * 10, $y + 47, 11, 9);
        }
    }

    private function floor(): void
    {
        for ($x = 14; $x < self::W - 14; $x += 14) {
            $this->curve($x, 190, $x + 3, 190, $x + 7, 190, 2);
        }
    }

    // --- scenes -----------------------------------------------------------

    private function yarn(): void
    {
        $this->floor();
        $this->sitting(108, 132, true);
        $this->catHead(108, 74, 44, false, 2);
        $this->blob(264, 156, 33, 33);
        foreach ([-20, -7, 7, 20] as $o) {
            $this->curve(264 + $o - 8, 156 - 25, 264 + $o + 14, 156, 264 + $o - 8, 156 + 25, 2);
        }
        $this->curve(236, 142, 264, 164, 292, 142, 2);
        $this->curve(290, 176, 340, 200, 322, 158, 2.4);
        $this->curve(322, 158, 312, 130, 344, 134, 2.4);
        $this->curve(140, 146, 176, 118, 214, 128, 17);
        $this->curve(140, 146, 176, 118, 214, 128, 11.5);
        for ($t = 0; $t <= 1; $t += 0.01) {
            $u = 1 - $t;
            $this->dot($u * $u * 136 + 2 * $u * $t * 176 + $t * $t * 214, $u * $u * 148 + 2 * $u * $t * 118 + $t * $t * 128, 5.8, 5.8, false);
        }
    }

    private function sleep(): void
    {
        $this->floor();
        $this->blob(200, 138, 104, 52);
        foreach ([215, 235, 255] as $x) {
            $this->curve($x, 92, $x + 8, 104, $x + 4, 118, 4);
        }
        $this->catHead(120, 136, 44, true);
        $this->curve(296, 156, 280, 196, 180, 180, 13);
        $this->write("z", 178, 66, 13);
        $this->write("z", 200, 46, 18);
        $this->write("Z", 228, 30, 24);
    }

    private function peek(): void
    {
        $this->catHead(180, 128, 66, false, 3);
        $this->poly([0, 160, self::W, 160, self::W, 200, 0, 200], false);
        $this->poly([14, 158, self::W - 14, 158, self::W - 14, 162, 14, 162]);
        foreach ([-1, 1] as $s) {
            $x = 180 + $s * 92;
            $this->blob($x, 160, 21, 15);
            foreach ([-7, 0, 7] as $toe) {
                $this->curve($x + $toe, 164, $x + $toe, 168, $x + $toe, 171, 2);
            }
        }
    }

    private function box(): void
    {
        $this->floor();
        $this->curve(236, 104, 292, 84, 262, 34, 10);
        $this->catHead(174, 78, 46);
        $this->poly([92, 108, 262, 108, 250, 190, 104, 190]);
        $this->poly([96, 112, 258, 112, 247, 187, 107, 187], false);
        $this->poly([92, 108, 60, 128, 64, 131, 97, 113]);
        $this->poly([262, 108, 294, 128, 290, 131, 257, 113]);
        foreach ([-1, 1] as $s) {
            $this->blob(174 + $s * 32, 111, 14, 10);
        }
        $this->write(Lang::t("KATZE"), 137, 158, 17);
    }

    private function ball(): void
    {
        $this->floor();
        $this->sitting(122, 132, false);
        $this->dogHead(122, 74, 46);
        $this->blob(268, 162, 26, 26);
        $this->curve(248, 146, 270, 162, 250, 180, 2.4);
        $this->curve(288, 146, 266, 162, 286, 180, 2.4);
        foreach ([[250, 112], [268, 104], [286, 112]] as [$x, $y]) {
            $this->curve($x, $y, $x, $y + 6, $x, $y + 13, 2.4);
        }
    }

    private function bone(): void
    {
        $this->floor();
        $this->sitting(180, 136, false);
        $this->dogHead(180, 76, 48, false, false);
        foreach ([false, true] as $inner) {
            $r = $inner ? 7.5 : 10.5;
            foreach ([-1, 1] as $s) {
                $this->dot(180 + $s * 50, 99, $r, $r, !$inner);
                $this->dot(180 + $s * 50, 113, $r, $r, !$inner);
            }
            $h = $inner ? 5 : 8;
            $this->poly([130, 106 - $h, 230, 106 - $h, 230, 106 + $h, 130, 106 + $h], !$inner);
        }
    }

    private function nap(): void
    {
        $this->floor();
        $this->blob(208, 146, 100, 42);
        $this->dot(238, 128, 34, 18);
        $this->curve(300, 134, 334, 128, 330, 104, 9);
        $this->dogHead(118, 142, 44, true, false);
        $this->blob(170, 182, 22, 9);
        $this->write("z", 176, 78, 13);
        $this->write("z", 198, 56, 18);
        $this->write("Z", 226, 38, 24);
    }

    private function friends(): void
    {
        $this->floor();
        $this->sitting(250, 132, false);
        $this->sitting(112, 132, true);
        $this->catHead(116, 76, 42);
        $this->dogHead(246, 74, 44);
        foreach ([[176, 32], [186, 32]] as [$x, $y]) {
            $this->dot($x, $y, 6, 6);
        }
        $this->poly([170.5, 35, 191.5, 35, 181, 48]);
    }
}
