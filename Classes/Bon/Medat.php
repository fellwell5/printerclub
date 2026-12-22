<?php
namespace Bon;

/**
 * Practice for the Austrian entrance exam for medicine (MedAT). The exam is in German, so the tasks always are too.
 * Every task: ["text" => string, "options" => 4 strings (or shapes), "answer" => 0 to 4, "why" => string]. Answer 4 is always "none of them".
 */
class Medat
{
    public const KFF = ["Zahlenfolgen", "Wortflüssigkeit", "Implikationen", "Gedächtnis", "Figuren"];
    /** Subject => [weight in the exam, areas to vary the questions] */
    public const BMS = [
        "Biologie" => [40, ["Zellorganellen", "Zellmembran und Transport", "Mitose und Meiose", "Mendelsche Genetik", "Proteinbiosynthese", "Herz und Kreislauf", "Atmung", "Verdauung", "Niere", "Nervensystem", "Hormone", "Immunsystem", "Blut", "Sinnesorgane", "Muskel und Skelett", "Fortpflanzung und Embryologie", "Evolution", "Ökologie"]],
        "Chemie" => [24, ["Atombau", "Periodensystem", "chemische Bindungen", "Stöchiometrie", "Säuren und Basen", "pH-Wert und Puffer", "Redoxreaktionen", "chemisches Gleichgewicht", "funktionelle Gruppen", "Kohlenhydrate", "Aminosäuren und Proteine", "Fette", "Nukleinsäuren", "Stoffwechselchemie"]],
        "Physik" => [18, ["Kinematik", "Kraft und Newton", "Arbeit, Energie und Leistung", "Druck und Strömung", "Schwingungen und Wellen", "Optik", "Wärmelehre", "Stromkreis und Widerstand", "Elektrisches Feld", "Magnetismus", "Atomphysik und Radioaktivität", "Einheiten"]],
        "Mathematik" => [12, ["Gleichungen", "lineare und quadratische Funktionen", "Potenzen und Logarithmen", "Prozentrechnung", "Geometrie", "Trigonometrie", "Vektoren", "Differenzieren", "Wahrscheinlichkeit und Statistik", "Einheiten umrechnen"]],
    ];
    public const NONE = "Keine der Antworten ist richtig.";

    private const WORDS = "ABENTEUER ACHTERBAHN AMEISENHAUFEN APOTHEKE ARZTPRAXIS AUFZUG BADEWANNE BAUMHAUS BIBLIOTHEK BLUTDRUCK BRIEFTASCHE BUCHSTABE DACHBODEN DIAGNOSE EICHHORN EINLADUNG ERDBEERE FAHRKARTE FEUERWEHR FLUGZEUG FREIHEIT GARTENZAUN GEBURTSTAG GEDANKE GEHIRN GELENK GEWITTER GITARRE HANDSCHUH HAUSTIER HEIZUNG HIMMELBETT HOCHZEIT IMPFUNG KALENDER KARTOFFEL KLINIK KNOCHEN KOMPASS KRANKENHAUS KREUZUNG KUGELSCHREIBER LANDKARTE LEUCHTTURM MEDIZIN MIKROSKOP MITTAGESSEN MORGENSTERN MUSKELKATER NACHBAR NARKOSE NETZHAUT OPERATION ORCHESTER PATIENT PFLASTER PINGUIN POSTKARTE REGENBOGEN REZEPT RUCKSACK SANDBURG SCHNECKE SCHREIBTISCH SKELETT SONNENBLUME SPAZIERGANG SPRITZE STETHOSKOP STUDIUM TASCHENLAMPE TEPPICH THERAPIE TREPPENHAUS URLAUB VERBAND VORHANG WASSERFALL WERKZEUG WINTERSCHLAF WISSENSCHAFT WOCHENENDE ZEITUNG ZITRONE ZWIEBEL";

    /** @return array{cards: array, tasks: array} */
    public static function kff(string $kind, int $count): array
    {
        if ($kind === "Gedächtnis") {
            return self::memory($count);
        }
        $make = ["Zahlenfolgen" => "sequence", "Wortflüssigkeit" => "word", "Implikationen" => "implication", "Figuren" => "figure"][$kind];
        $tasks = [];
        while (count($tasks) < $count) {
            $task = self::{$make}();
            $tasks[json_encode($task["text"].$task["why"])] = $task;
        }
        return ["cards" => [], "tasks" => array_values($tasks)];
    }

    /** Mixes the right answer with wrong ones. In one of five tasks the right one is missing. */
    private static function options($right, array $wrong): array
    {
        $none = random_int(1, 5) === 1 && count($wrong) >= 4;
        $wrong = array_slice($wrong, 0, $none ? 4 : 3);
        $options = $none ? $wrong : [...$wrong, $right];
        shuffle($options);
        return ["options" => $options, "answer" => $none ? 4 : array_search($right, $options, true)];
    }

    // --- number sequences: seven are given, the next two are wanted ---

    public static function sequence(): array
    {
        do {
            [$n, $why] = self::numbers(random_int(1, 5));
        } while (max(array_map("abs", $n)) > 5000 || count(array_unique($n)) < 6);
        $right = $n[7]." / ".$n[8];
        $wrong = [];
        $step = max(1, abs($n[8] - $n[7]));
        while (count($wrong) < 4) {
            $a = $n[7] + [0, 0, 1, -1, 2, -2, 10][random_int(0, 6)];
            $b = $n[8] + [0, 1, -1, 2, -3, 10, $step][random_int(0, 6)];
            if ($a." / ".$b !== $right) {
                $wrong[$a." / ".$b] = $a." / ".$b;
            }
        }
        return ["text" => implode(", ", array_slice($n, 0, 7)).", ?, ?", "why" => $right." (".$why.")"] + self::options($right, array_values($wrong));
    }

    private static function numbers(int $rule): array
    {
        $r = fn(int $a, int $b) => random_int($a, $b);
        $n = [$r(2, 15)];
        if ($rule === 1) { // Three operations in turn
            [$a, $b, $c] = [$r(2, 12), $r(2, 3), $r(2, 15)];
            for ($i = 0; $i < 8; $i++) {
                $n[] = [$n[$i] + $a, $n[$i] * $b, $n[$i] - $c][$i % 3];
            }
            return [$n, "abwechselnd +$a, ×$b, −$c"];
        }
        if ($rule === 2) { // The difference grows
            [$d, $g] = [$r(2, 9), $r(2, 7)];
            for ($i = 0; $i < 8; $i++) {
                $n[] = $n[$i] + $d + $i * $g;
            }
            return [$n, "Abstand beginnt bei +$d und wächst jedes Mal um $g"];
        }
        if ($rule === 3) { // Two sequences in turn
            [$a, $b, $start] = [$r(3, 12), $r(2, 3), $r(2, 7)];
            $n[] = $start;
            for ($i = 2; $i < 9; $i++) {
                $n[] = $i % 2 ? $n[$i - 2] * $b : $n[$i - 2] + $a;
            }
            return [$n, "zwei Folgen im Wechsel: +$a und ×$b"];
        }
        if ($rule === 4) { // Sum of the two before
            $c = $r(-4, 6);
            $n[] = $r(5, 14);
            for ($i = 2; $i < 9; $i++) {
                $n[] = $n[$i - 2] + $n[$i - 1] + $c;
            }
            return [$n, "Summe der beiden Zahlen davor".($c ? ($c > 0 ? " +$c" : " −".-$c) : "")];
        }
        [$a, $b] = [$r(2, 3), $r(1, 9)]; // Multiply and add
        for ($i = 0; $i < 8; $i++) {
            $n[] = $n[$i] * $a - $b;
        }
        return [$n, "jedes Mal ×$a und −$b"];
    }

    // --- word fluency: which letter does the noun begin with? ---

    public static function word(): array
    {
        $words = explode(" ", self::WORDS);
        do {
            $word = $words[array_rand($words)];
            $others = array_values(array_diff(array_unique(str_split($word)), [$word[0]]));
        } while (count($others) < 4);
        do {
            $mixed = str_shuffle($word);
        } while ($mixed === $word || $mixed[0] === $word[0]);
        shuffle($others);
        return ["text" => implode(" ", str_split($mixed)), "why" => $word] + self::options($word[0], $others);
    }

    // --- implications: two premises about three groups ---

    private const GROUPS = ["Ärzte", "Bäcker", "Blumen", "Brillen", "Drucker", "Enten", "Fische", "Gitarren", "Igel", "Kakteen", "Katzen", "Lampen", "Musiker", "Pinguine", "Pilze", "Radfahrer", "Schwimmer", "Sterne", "Tänzer", "Vulkane", "Wolken", "Zwerge"];
    private const FORMS = ["Alle %s sind %s.", "Keine %s sind %s.", "Einige %s sind %s.", "Einige %s sind keine %s."];

    /** Is a statement true in a world? A world has a bit for each of the 8 areas of three circles that has somebody in it. */
    private static function holds(array $s, int $world): bool
    {
        [$form, $a, $b] = $s;
        $both = $only = false;
        for ($area = 0; $area < 8; $area++) {
            if ($world >> $area & 1 && $area >> $a & 1) {
                $area >> $b & 1 ? $both = true : $only = true;
            }
        }
        return [!$only, !$both, $both, $only][$form];
    }

    /** @param bool $filled count only worlds in which every group has members */
    public static function follows(array $premises, array $conclusion, bool $filled): bool
    {
        for ($world = 0; $world < 256; $world++) {
            if ($filled && !(($world & 0b10101010) && ($world & 0b11001100) && ($world & 0b11110000))) {
                continue;
            }
            if (self::holds($premises[0], $world) && self::holds($premises[1], $world) && !self::holds($conclusion, $world)) {
                return false;
            }
        }
        return true;
    }

    public static function implication(): array
    {
        $names = array_map(fn($i) => self::GROUPS[$i], (array) array_rand(self::GROUPS, 3));
        shuffle($names);
        $say = fn($s) => sprintf(self::FORMS[$s[0]], $names[$s[1]], $names[$s[2]]);
        $wantNone = random_int(1, 5) === 1;
        while (true) {
            // Group 1 links groups 0 and 2
            $premises = [[random_int(0, 3), ...(random_int(0, 1) ? [0, 1] : [1, 0])], [random_int(0, 3), ...(random_int(0, 1) ? [1, 2] : [2, 1])]];
            $right = $wrong = [];
            foreach ([0, 1, 2, 3] as $form) {
                foreach ([[$form, 0, 2], [$form, 2, 0]] as $s) {
                    // Whether "all" says that there are any is disputed, so such conclusions are never offered
                    if (self::follows($premises, $s, false)) {
                        $right[] = $s;
                    } elseif (!self::follows($premises, $s, true)) {
                        $wrong[] = $s;
                    }
                }
            }
            if ($wantNone === !$right && count($wrong) >= 4) {
                break;
            }
        }
        shuffle($wrong);
        $options = $wantNone ? array_slice($wrong, 0, 4) : [$right[array_rand($right)], ...array_slice($wrong, 0, 3)];
        $first = $options[0];
        shuffle($options);
        $answer = $wantNone ? 4 : array_search($first, $options, true);
        return ["text" => $say($premises[0])."\n".$say($premises[1]), "options" => array_map($say, $options), "answer" => $answer, "why" => $wantNone ? "nichts davon folgt zwingend" : $say($first)];
    }

    // --- memory: allergy cards ---

    private static function memory(int $count): array
    {
        $pick = function (array $from, int $n): array {
            shuffle($from);
            return array_slice($from, 0, $n);
        };
        $names = $pick(["BELOTA", "DORVEK", "FANILU", "GRUMEL", "HESTAN", "JOLIRA", "KAVENO", "LUMBRA", "MIRTOS", "NELUKA", "OSTRIV", "PALUNE", "RIVOSA", "SELMOR", "TUVANI", "ZORELA"], 8);
        $lands = $pick(["Belgien", "Chile", "Dänemark", "Estland", "Finnland", "Ghana", "Island", "Japan", "Kanada", "Marokko", "Norwegen", "Peru", "Portugal", "Vietnam"], 8);
        $months = $pick(["Jänner", "Februar", "März", "April", "Mai", "Juni", "Juli", "August", "September", "Oktober", "November", "Dezember"], 8);
        $all = ["Pollen", "Nüsse", "Milch", "Latex", "Penicillin", "Hausstaub", "Katzenhaare", "Soja", "Erdbeeren", "Nickel", "Bienengift", "Sellerie"];
        $cards = [];
        for ($i = 0; $i < 4; $i++) {
            $cards[] = [
                "Name" => $names[$i], "Geburtstag" => random_int(1, 28).". ".$months[$i], "Medikamente" => random_int(0, 1) ? "ja" : "nein",
                "Blutgruppe" => ["A", "B", "AB", "0"][random_int(0, 3)], "Allergien" => implode(", ", $pick($all, random_int(1, 3))),
                "Ausweisnummer" => (string) (random_int(1, 2) * 10000 * ($i + 1) + random_int(1000, 9999)), "Land" => $lands[$i],
            ];
        }
        $questions = [];
        foreach ($cards as $i => $card) {
            $other = fn(string $key) => array_column(array_diff_key($cards, [$i => 1]), $key);
            $questions[] = ["Welche Blutgruppe hat die Person mit der Ausweisnummer ".$card["Ausweisnummer"]."?", $card["Blutgruppe"], array_values(array_diff(["A", "B", "AB", "0"], [$card["Blutgruppe"]]))];
            $questions[] = ["Aus welchem Land stammt der Ausweis von ".$card["Name"]."?", $card["Land"], [...$other("Land"), $lands[4 + $i]]];
            $questions[] = ["Wie heißt die Person, die am ".$card["Geburtstag"]." Geburtstag hat?", $card["Name"], [...$other("Name"), $names[4 + $i]]];
            $questions[] = ["Welche Ausweisnummer hat ".$card["Name"]."?", $card["Ausweisnummer"], [...$other("Ausweisnummer"), (string) ($card["Ausweisnummer"] + 100)]];
            $questions[] = ["Wann hat die Person aus dem Land ".$card["Land"]." Geburtstag?", $card["Geburtstag"], [...$other("Geburtstag"), random_int(1, 28).". ".$months[4 + $i]]];
        }
        $tasks = array_map(fn($q) => ["text" => $q[0], "why" => $q[1]] + self::options($q[1], $q[2]), $pick($questions, $count));
        return ["cards" => $cards, "tasks" => $tasks];
    }

    // --- figures: which shape do the pieces make? ---

    private const SHAPES = ["Dreieck" => 3, "Quadrat" => 4, "Fünfeck" => 5, "Sechseck" => 6, "Achteck" => 8, "Halbkreis" => 0, "Viertelkreis" => 0, "Kreis" => 48];

    /** Corners of a shape around 0, all shapes have the same area of 10000 */
    public static function shape(string $name): array
    {
        $p = [];
        if ($name === "Halbkreis" || $name === "Viertelkreis") {
            $end = $name === "Halbkreis" ? M_PI : M_PI / 2;
            for ($i = 0; $i <= 24; $i++) {
                $p[] = [cos($i * $end / 24), sin($i * $end / 24)];
            }
            if ($name === "Viertelkreis") {
                $p[] = [0, 0];
            }
        } else {
            $n = self::SHAPES[$name];
            for ($i = 0; $i < $n; $i++) {
                $p[] = [cos(2 * M_PI * ($i + 0.5) / $n + M_PI / 2), sin(2 * M_PI * ($i + 0.5) / $n + M_PI / 2)];
            }
        }
        $f = sqrt(10000 / self::area($p));
        return self::centre(array_map(fn($c) => [$c[0] * $f, $c[1] * $f], $p));
    }

    public static function area(array $p): float
    {
        $sum = 0;
        foreach ($p as $i => $a) {
            $b = $p[($i + 1) % count($p)];
            $sum += $a[0] * $b[1] - $b[0] * $a[1];
        }
        return abs($sum) / 2;
    }

    /** Moves the middle of the bounding box to 0 */
    private static function centre(array $p): array
    {
        $x = (min(array_column($p, 0)) + max(array_column($p, 0))) / 2;
        $y = (min(array_column($p, 1)) + max(array_column($p, 1))) / 2;
        return array_map(fn($c) => [$c[0] - $x, $c[1] - $y], $p);
    }

    /** Cuts a convex piece along a line through a point. @return array[] two pieces */
    private static function cut(array $p, array $point, float $angle): array
    {
        $side = fn($c) => ($c[0] - $point[0]) * sin($angle) - ($c[1] - $point[1]) * cos($angle);
        $parts = [[], []];
        foreach ($p as $i => $a) {
            $b = $p[($i + 1) % count($p)];
            [$sa, $sb] = [$side($a), $side($b)];
            $parts[$sa >= 0 ? 0 : 1][] = $a;
            if (($sa >= 0) !== ($sb >= 0)) {
                $t = $sa / ($sa - $sb);
                $parts[0][] = $parts[1][] = [$a[0] + $t * ($b[0] - $a[0]), $a[1] + $t * ($b[1] - $a[1])];
            }
        }
        return $parts;
    }

    public static function figure(): array
    {
        $names = array_keys(self::SHAPES);
        shuffle($names);
        $right = $names[0];
        $pieces = [self::shape($right)];
        $wanted = random_int(3, 5);
        while (count($pieces) < $wanted) {
            // Always cut the biggest piece, and not into slivers
            usort($pieces, fn($a, $b) => self::area($b) <=> self::area($a));
            $big = $pieces[0];
            $middle = [array_sum(array_column($big, 0)) / count($big), array_sum(array_column($big, 1)) / count($big)];
            $parts = self::cut($big, [$middle[0] + random_int(-12, 12), $middle[1] + random_int(-12, 12)], random_int(0, 314) / 100);
            if (count($parts[0]) > 2 && count($parts[1]) > 2 && min(self::area($parts[0]), self::area($parts[1])) > 0.3 * self::area($big)) {
                array_splice($pieces, 0, 1, $parts);
            }
        }
        shuffle($pieces);
        $pieces = array_map(function ($p) {
            $a = random_int(0, 628) / 100;
            return self::centre(array_map(fn($c) => [$c[0] * cos($a) - $c[1] * sin($a), $c[0] * sin($a) + $c[1] * cos($a)], $p));
        }, $pieces);
        return ["text" => "Welche Figur ergeben diese Teile?", "why" => $right, "pieces" => $pieces] + self::options($right, array_slice($names, 1));
    }

    // --- knowledge questions from the AI ---

    private static function schema(array $item): array
    {
        $object = fn(array $p) => ["type" => "object", "additionalProperties" => false, "required" => array_keys($p), "properties" => $p];
        return $object(["fragen" => ["type" => "array", "items" => $object($item)]]);
    }

    /** One call writes the questions, a second one solves them without the key. Only questions with the same answer are printed. */
    public static function bms(int $user_id, string $subject, int $count, string $theme): array
    {
        $plan = [];
        for ($i = 0; $i < $count + 2; $i++) {
            $name = $subject;
            if ($subject === "BMS gemischt") {
                $dice = random_int(1, array_sum(array_column(self::BMS, 0)));
                foreach (self::BMS as $name => [$weight]) {
                    if (($dice -= $weight) <= 0) {
                        break;
                    }
                }
            }
            $areas = self::BMS[$name][1];
            $plan[] = ($i + 1).". ".$name.($theme === "" ? ", Bereich ".$areas[array_rand($areas)] : "");
        }
        $string = ["type" => "string"];
        $answer = Ai::ask($user_id, "Du schreibst Übungsfragen auf Deutsch für den Basiskenntnistest (BMS) des österreichischen MedAT, auf Maturaniveau. "
            ."Jede Frage hat genau eine richtige und drei eindeutig falsche, aber plausible Antworten. Keine Antworten wie „alle genannten“. Frage höchstens 200 Zeichen, Antworten höchstens 70 Zeichen. "
            ."Mathematik und Physik müssen ohne Taschenrechner lösbar sein. Nur reiner Text, Formeln mit Unicode wie H₂O oder x². erklaerung: ein Satz, höchstens 160 Zeichen.",
            "Schreibe diese ".count($plan)." Fragen:\n".implode("\n", $plan).($theme === "" ? "" : "\nThema aller Fragen: ".$theme),
            self::schema(["frage" => $string, "richtig" => $string, "falsch" => ["type" => "array", "items" => $string], "erklaerung" => $string]));
        $tasks = [];
        foreach ($answer["fragen"] ?? [] as $q) {
            $options = [(string) $q["richtig"], ...array_slice(array_map("strval", $q["falsch"]), 0, 3)];
            if (count(array_unique($options)) === 4) {
                shuffle($options);
                $tasks[] = ["text" => (string) $q["frage"], "options" => $options, "answer" => array_search((string) $q["richtig"], $options, true), "why" => (string) $q["erklaerung"]];
            }
        }
        if (!$tasks) {
            throw new \RuntimeException("No usable MedAT questions");
        }
        $list = implode("\n\n", array_map(fn($t, $i) => ($i + 1).". ".$t["text"]."\n".self::lettered($t["options"]), $tasks, array_keys($tasks)));
        $check = Ai::ask($user_id, "Du prüfst Übungsfragen für den MedAT. Löse jede Frage sorgfältig selbst. antwort ist A, B, C oder D. "
            ."Ist keine Antwort richtig, sind mehrere richtig oder ist die Frage unklar, dann ist antwort ein X.", $list,
            self::schema(["nummer" => ["type" => "integer"], "antwort" => ["type" => "string", "enum" => ["A", "B", "C", "D", "X"]]]));
        $solved = array_column($check["fragen"] ?? [], "antwort", "nummer");
        $good = array_filter($tasks, fn($t, $i) => ($solved[$i + 1] ?? "") === "ABCD"[$t["answer"]], ARRAY_FILTER_USE_BOTH);
        if (!$good) {
            throw new \RuntimeException("No MedAT question passed the check");
        }
        return ["cards" => [], "tasks" => array_slice(array_values($good), 0, $count)];
    }

    public static function lettered(array $options): string
    {
        return implode("\n", array_map(fn($o, $i) => "ABCDE"[$i].") ".$o, $options, array_keys($options)));
    }
}
