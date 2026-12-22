<?php
namespace Bon;

class Puzzles
{
    // --- Sudoku -----------------------------------------------------------

    /** @return array{0: int[], 1: int[]} puzzle (0 = empty) with exactly one solution, and the solution */
    public static function sudoku(int $clues): array
    {
        $solution = array_fill(0, 81, 0);
        self::solve($solution, 1, true);
        $puzzle = $solution;
        $cells = range(0, 80);
        shuffle($cells);
        $left = 81;
        foreach ($cells as $cell) {
            if ($left <= $clues) {
                break;
            }
            $value = $puzzle[$cell];
            $puzzle[$cell] = 0;
            $copy = $puzzle;
            if (self::solve($copy, 2) === 1) {
                $left--;
            } else {
                $puzzle[$cell] = $value;
            }
        }
        return [$puzzle, $solution];
    }

    /** Counts solutions up to $limit. With $limit 1 the solution stays in $grid. */
    public static function solve(array &$grid, int $limit, bool $random = false): int
    {
        $best = null;
        $options = [];
        for ($i = 0; $i < 81; $i++) {
            if ($grid[$i] !== 0) {
                continue;
            }
            $used = 0;
            $row = intdiv($i, 9);
            $col = $i % 9;
            $box = intdiv($row, 3) * 27 + intdiv($col, 3) * 3;
            for ($k = 0; $k < 9; $k++) {
                $used |= 1 << $grid[$row * 9 + $k] | 1 << $grid[$k * 9 + $col] | 1 << $grid[$box + intdiv($k, 3) * 9 + $k % 3];
            }
            $free = [];
            for ($n = 1; $n <= 9; $n++) {
                if (!($used & 1 << $n)) {
                    $free[] = $n;
                }
            }
            if ($best === null || count($free) < count($options)) {
                $best = $i;
                $options = $free;
                if (count($free) < 2) {
                    break;
                }
            }
        }
        if ($best === null) {
            return 1;
        }
        if ($random) {
            shuffle($options);
        }
        $found = 0;
        foreach ($options as $n) {
            $grid[$best] = $n;
            $found += self::solve($grid, $limit - $found, $random);
            if ($found >= $limit) {
                return $found;
            }
        }
        $grid[$best] = 0;
        return $found;
    }

    // --- Maze -------------------------------------------------------------

    /** @return int[][] open directions per cell as bits: 1 up, 2 right, 4 down, 8 left */
    public static function maze(int $cols, int $rows): array
    {
        $maze = array_fill(0, $rows, array_fill(0, $cols, 0));
        $steps = [[1, 0, -1, 4], [2, 1, 0, 8], [4, 0, 1, 1], [8, -1, 0, 2]];
        $stack = [[0, 0]];
        while ($stack) {
            [$x, $y] = end($stack);
            shuffle($steps);
            $moved = false;
            foreach ($steps as [$bit, $dx, $dy, $back]) {
                $nx = $x + $dx;
                $ny = $y + $dy;
                if (isset($maze[$ny][$nx]) && $maze[$ny][$nx] === 0) {
                    $maze[$y][$x] |= $bit;
                    $maze[$ny][$nx] |= $back;
                    $stack[] = [$nx, $ny];
                    $moved = true;
                    break;
                }
            }
            if (!$moved) {
                array_pop($stack);
            }
        }
        return $maze;
    }

    // --- Crossword --------------------------------------------------------

    public static function normalize(string $word): string
    {
        $word = strtr(mb_strtoupper(trim($word)), ["Ä" => "AE", "Ö" => "OE", "Ü" => "UE", "ß" => "SS", "ẞ" => "SS"]);
        return preg_match('/^[A-Z]{3,}$/', $word) ? $word : "";
    }

    /**
     * Places as many words as fit, each one crossing another.
     * @param array<array{0: string, 1: string}> $pairs word and clue
     * @return array{size: array{0: int, 1: int}, cells: array, words: array}
     */
    public static function crossword(array $pairs, int $size = 13, int $target = 10): array
    {
        $words = [];
        foreach ($pairs as [$word, $clue]) {
            $word = self::normalize($word);
            if ($word !== "" && strlen($word) <= $size) {
                $words[$word] = $clue;
            }
        }
        $best = [];
        for ($try = 0; $try < 25; $try++) {
            $keys = array_keys($words);
            shuffle($keys);
            $keys = array_slice($keys, 0, $target * 4);
            usort($keys, fn($a, $b) => strlen($b) <=> strlen($a));
            $placed = self::arrange($keys, $size, $target);
            if (count($placed) > count($best)) {
                $best = $placed;
            }
            if (count($best) >= $target) {
                break;
            }
        }
        if (!$best) {
            throw new \RuntimeException("No usable crossword words");
        }

        $minX = min(array_column($best, 1));
        $minY = min(array_column($best, 2));
        $cells = [];
        $starts = [];
        foreach ($best as [$word, $x, $y, $down]) {
            $x -= $minX;
            $y -= $minY;
            $starts[$y * 100 + $x][] = [$word, $x, $y, $down];
            for ($i = 0; $i < strlen($word); $i++) {
                $cells[$y + ($down ? $i : 0)][$x + ($down ? 0 : $i)] = $word[$i];
            }
        }
        ksort($starts);
        $list = [];
        $number = 0;
        foreach ($starts as $group) {
            $number++;
            foreach ($group as [$word, $x, $y, $down]) {
                $list[] = ["number" => $number, "word" => $word, "clue" => $words[$word], "x" => $x, "y" => $y, "down" => $down];
            }
        }
        $width = max(array_map(fn($row) => max(array_keys($row)), $cells)) + 1;
        return ["size" => [$width, max(array_keys($cells)) + 1], "cells" => $cells, "words" => $list];
    }

    private static function arrange(array $words, int $size, int $target): array
    {
        $grid = [];
        $placed = [];
        foreach ($words as $word) {
            if (count($placed) >= $target) {
                break;
            }
            $length = strlen($word);
            $spots = [];
            if (!$placed) {
                $spots[] = [0, intdiv($size - $length, 2), intdiv($size, 2), false];
            } else {
                for ($y = 0; $y < $size; $y++) {
                    for ($x = 0; $x < $size; $x++) {
                        foreach ([false, true] as $down) {
                            $crossings = self::fits($grid, $word, $x, $y, $down, $size);
                            if ($crossings > 0) {
                                $spots[] = [$crossings * 10 + random_int(0, 9), $x, $y, $down];
                            }
                        }
                    }
                }
                rsort($spots);
            }
            if (!$spots) {
                continue;
            }
            [, $x, $y, $down] = $spots[0];
            for ($i = 0; $i < $length; $i++) {
                $grid[$y + ($down ? $i : 0)][$x + ($down ? 0 : $i)] = $word[$i];
            }
            $placed[] = [$word, $x, $y, $down];
        }
        return $placed;
    }

    /** @return int number of crossings, 0 when the word does not fit */
    private static function fits(array $grid, string $word, int $x, int $y, bool $down, int $size): int
    {
        $length = strlen($word);
        [$dx, $dy] = $down ? [0, 1] : [1, 0];
        if ($x + $dx * $length > $size || $y + $dy * $length > $size) {
            return 0;
        }
        if (isset($grid[$y - $dy][$x - $dx]) || isset($grid[$y + $dy * $length][$x + $dx * $length])) {
            return 0;
        }
        $crossings = 0;
        for ($i = 0; $i < $length; $i++) {
            $cx = $x + $dx * $i;
            $cy = $y + $dy * $i;
            if (isset($grid[$cy][$cx])) {
                if ($grid[$cy][$cx] !== $word[$i]) {
                    return 0;
                }
                $crossings++;
            } elseif (isset($grid[$cy + $dx][$cx + $dy]) || isset($grid[$cy - $dx][$cx - $dy])) {
                return 0; // would touch a neighbouring word
            }
        }
        return $crossings < $length ? $crossings : 0;
    }

    public const WORDS_EN = [
        ["Kitten", "Small cat"], ["Puppy", "Small dog"], ["Coffee", "Morning essential"], ["Printer", "You are holding its work"],
        ["Paper", "It comes from a roll here"], ["Thames", "River through London"], ["London", "Capital of the UK"], ["Mozart", "Composed The Magic Flute"],
        ["Sun", "Our nearest star"], ["Moon", "It orbits the Earth"], ["Penguin", "Bird in a tuxedo"], ["Hedgehog", "Prickly garden guest"],
        ["Owl", "Bird of the night"], ["Rain", "Reason for umbrellas"], ["Snow", "White winter cover"], ["Pretzel", "Knotted baked snack"],
        ["Tomato", "Red fruit in a salad"], ["Apple", "It is said to have hit Newton"], ["Pear", "Green fruit with a slim top"], ["Guitar", "Instrument with six strings"],
        ["Piano", "It has 88 keys"], ["Drum", "You hit it and it stays friendly"], ["Anchor", "It holds the ship"], ["Island", "Land with water all around"],
        ["Mountain", "Opposite of valley"], ["Glacier", "River of ice"], ["Rocket", "It flies into space"], ["Mars", "The red planet"],
        ["Saturn", "Planet with rings"], ["Comet", "It has a tail in the sky"], ["Bicycle", "Two wheels, no engine"], ["Tandem", "Bike for two"],
        ["Station", "Trains stop here"], ["Suitcase", "Travel mate with a handle"], ["Tent", "Mobile home of cloth"], ["Compass", "It points north"],
        ["Map", "It helps you find the way"], ["Chess", "Game of kings"], ["Dice", "They have six sides"], ["Puzzle", "Picture in many pieces"],
        ["Domino", "Tile that likes to fall"], ["Book", "Full of pages"], ["Glasses", "They help you see"], ["Lamp", "It makes the room bright"],
        ["Candle", "Wax with a wick"], ["Oven", "Place for baking"], ["Cinnamon", "Spice on apple pie"], ["Honey", "Sweet work of bees"],
        ["Bee", "Busy honey maker"], ["Ant", "Tiny but very strong"], ["Elephant", "Animal with a trunk"], ["Giraffe", "Animal with a very long neck"],
        ["Tiger", "Big striped cat"], ["Dolphin", "Clever sea mammal"], ["Octopus", "It has eight arms"], ["Fox", "Said to be sly"],
        ["Otter", "Holds paws while sleeping"], ["Tulip", "Flower linked with Holland"], ["Rose", "Flower with thorns"], ["Cactus", "Prickly house plant"],
        ["Oak", "Tree with acorns"], ["Autumn", "Season of colourful leaves"], ["Summer", "Warmest season"], ["Monday", "Start of the working week"],
        ["Clock", "It shows the time"], ["Pyramid", "Building of the pharaohs"], ["Volcano", "Mountain that spits fire"], ["Radio", "Music without pictures"],
    ];

    public const WORDS = [
        ["Kater", "Schnurrt oder folgt auf die Party"], ["Welpe", "Hund im Kleinformat"], ["Kaffee", "Morgens unverzichtbar"],
        ["Drucker", "Du hältst gerade sein Werk in der Hand"], ["Papier", "Wird hier von der Rolle bedruckt"], ["Donau", "Fluss durch Wien und Linz"],
        ["Wien", "Hauptstadt Österreichs"], ["Mozart", "Komponierte die Zauberflöte"], ["Sonne", "Unser nächster Stern"],
        ["Mond", "Begleiter der Erde"], ["Pinguin", "Vogel im Frack"], ["Igel", "Stacheliger Gartengast"], ["Eule", "Nachtaktiver Vogel"],
        ["Regen", "Darum gibt es Schirme"], ["Schnee", "Weiße Winterpracht"], ["Brezel", "Verschlungenes Laugengebäck"], ["Knoedel", "Runde Beilage zum Braten"],
        ["Tomate", "Rot, rund, in Österreich Paradeiser"], ["Apfel", "Fiel angeblich auf Newton"], ["Birne", "Obst oder Leuchtmittel"],
        ["Gitarre", "Instrument mit sechs Saiten"], ["Klavier", "Hat 88 Tasten"], ["Trommel", "Wird geschlagen und bleibt freundlich"],
        ["Anker", "Hält das Schiff"], ["Insel", "Land, rundum Wasser"], ["Berg", "Gegenteil von Tal"], ["Gletscher", "Eisstrom im Gebirge"],
        ["Rakete", "Fliegt ins All"], ["Mars", "Der rote Planet"], ["Saturn", "Planet mit Ringen"], ["Komet", "Himmelskörper mit Schweif"],
        ["Fahrrad", "Zwei Räder, kein Motor"], ["Tandem", "Fahrrad für zwei"], ["Ampel", "Zeigt Rot, Gelb und Grün"], ["Bahnhof", "Hier halten Züge"],
        ["Koffer", "Reisebegleiter mit Griff"], ["Zelt", "Mobiles Zuhause aus Stoff"], ["Kompass", "Zeigt nach Norden"], ["Karte", "Hilft beim Finden oder beim Spielen"],
        ["Schach", "Spiel der Könige"], ["Wuerfel", "Hat sechs Seiten"], ["Puzzle", "Legespiel aus vielen Teilen"], ["Domino", "Spielstein, der gerne umfällt"],
        ["Buch", "Voller Seiten"], ["Brille", "Sehhilfe auf der Nase"], ["Lampe", "Macht es hell"], ["Kerze", "Wachs mit Docht"],
        ["Ofen", "Hier wird gebacken"], ["Zimt", "Gewürz auf Milchreis"], ["Honig", "Süßes Werk der Bienen"], ["Biene", "Fleißige Honigmacherin"],
        ["Ameise", "Winzig, aber sehr stark"], ["Elefant", "Tier mit Rüssel"], ["Giraffe", "Tier mit sehr langem Hals"], ["Tiger", "Gestreifte Großkatze"],
        ["Delfin", "Kluger Meeressäuger"], ["Oktopus", "Hat acht Arme"], ["Fuchs", "Gilt als schlau"], ["Otter", "Hält beim Schlafen gerne Pfötchen"],
        ["Tulpe", "Blume, die man mit Holland verbindet"], ["Rose", "Blume mit Dornen"], ["Kaktus", "Stachelige Zimmerpflanze"], ["Eiche", "Baum mit Eicheln"],
        ["Herbst", "Jahreszeit der bunten Blätter"], ["Sommer", "Wärmste Jahreszeit"], ["Montag", "Beginn der Arbeitswoche"], ["Uhr", "Zeigt die Zeit"],
        ["Pyramide", "Bauwerk der Pharaonen"], ["Vulkan", "Berg, der Feuer spuckt"], ["Euro", "Währung in Österreich"], ["Radio", "Musik zum Hören ohne Bild"],
        ["Kino", "Popcorn und große Leinwand"], ["Tango", "Tanz aus Argentinien"], ["Walzer", "Tanz im Dreivierteltakt"], ["Oper", "Gesungenes Theater"],
        ["Seife", "Macht Hände sauber"], ["Kissen", "Weiche Unterlage für den Kopf"], ["Decke", "Oben im Zimmer oder warm am Sofa"], ["Socke", "Verschwindet gern in der Wäsche"],
        ["Schal", "Hält den Hals warm"], ["Knopf", "Schließt das Hemd"], ["Nadel", "Findet man schwer im Heuhaufen"], ["Leiter", "Führt Sprosse für Sprosse nach oben"],
        ["Roboter", "Maschine mit Eigenleben"], ["Linux", "Betriebssystem mit Pinguin"], ["Python", "Schlange und Programmiersprache"], ["Himbeere", "Frucht, auf Englisch Raspberry"],
    ];
}
