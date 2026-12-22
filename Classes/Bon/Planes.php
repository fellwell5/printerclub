<?php
namespace Bon;

/** Aircraft near a place, from the open network adsb.lol. Its data is under the ODbL, so the print names the source. */
class Planes
{
    /** @var callable|null fn(string $url): array, replaces the network in tests */
    public static $fetch = null;

    private const AIRLINES = [
        "AUA" => "Austrian", "DLH" => "Lufthansa", "RYR" => "Ryanair", "WZZ" => "Wizz Air", "WMT" => "Wizz Air", "WUK" => "Wizz Air", "EZY" => "easyJet", "EJU" => "easyJet", "EZS" => "easyJet",
        "SWR" => "SWISS", "BAW" => "British Airways", "AFR" => "Air France", "KLM" => "KLM", "UAE" => "Emirates", "QTR" => "Qatar Airways", "ETD" => "Etihad", "THY" => "Turkish Airlines", "PGT" => "Pegasus",
        "SXS" => "SunExpress", "EWG" => "Eurowings", "CFG" => "Condor", "TUI" => "TUIfly", "LOT" => "LOT", "SAS" => "SAS", "FIN" => "Finnair", "TAP" => "TAP", "IBE" => "Iberia", "VLG" => "Vueling",
        "ITY" => "ITA Airways", "BEL" => "Brussels Airlines", "AEE" => "Aegean", "ROT" => "TAROM", "CTN" => "Croatia Airlines", "ASL" => "Air Serbia", "AIC" => "Air India", "SIA" => "Singapore Airlines",
        "THA" => "Thai Airways", "CPA" => "Cathay Pacific", "EVA" => "EVA Air", "ETH" => "Ethiopian", "MSR" => "EgyptAir", "ELY" => "El Al", "RJA" => "Royal Jordanian", "SVA" => "Saudia", "FDB" => "flydubai",
        "UAL" => "United", "DAL" => "Delta", "AAL" => "American Airlines", "ACA" => "Air Canada", "BCS" => "DHL", "DHK" => "DHL", "GEC" => "Lufthansa Cargo", "FDX" => "FedEx", "UPS" => "UPS", "CLX" => "Cargolux",
        "NJE" => "NetJets", "OAW" => "Helvetic", "BTI" => "airBaltic", "AUI" => "Ukraine International", "CES" => "China Eastern", "CCA" => "Air China", "OMA" => "Oman Air", "KAC" => "Kuwait Airways",
    ];
    private const TYPES = [
        "A19N" => "Airbus A319neo", "A20N" => "Airbus A320neo", "A21N" => "Airbus A321neo", "A318" => "Airbus A318", "A319" => "Airbus A319", "A320" => "Airbus A320", "A321" => "Airbus A321", "A332" => "Airbus A330-200",
        "A333" => "Airbus A330-300", "A339" => "Airbus A330neo", "A343" => "Airbus A340", "A346" => "Airbus A340-600", "A359" => "Airbus A350-900", "A35K" => "Airbus A350-1000", "A388" => "Airbus A380", "BCS1" => "Airbus A220-100",
        "BCS3" => "Airbus A220-300", "B737" => "Boeing 737-700", "B738" => "Boeing 737-800", "B739" => "Boeing 737-900", "B38M" => "Boeing 737 MAX 8", "B39M" => "Boeing 737 MAX 9", "B744" => "Boeing 747-400", "B748" => "Boeing 747-8",
        "B752" => "Boeing 757", "B763" => "Boeing 767", "B772" => "Boeing 777-200", "B77L" => "Boeing 777-200LR", "B77W" => "Boeing 777-300ER", "B788" => "Boeing 787-8", "B789" => "Boeing 787-9", "B78X" => "Boeing 787-10",
        "E170" => "Embraer 170", "E75L" => "Embraer 175", "E190" => "Embraer 190", "E195" => "Embraer 195", "E290" => "Embraer 190-E2", "E295" => "Embraer 195-E2", "DH8D" => "Dash 8", "AT76" => "ATR 72", "CRJ9" => "CRJ-900",
        "EC35" => "Eurocopter EC135", "EC45" => "Eurocopter EC145", "C172" => "Cessna 172", "PC12" => "Pilatus PC-12", "PC24" => "Pilatus PC-24", "DA40" => "Diamond DA40", "DA42" => "Diamond DA42",
    ];
    /** The source has English names of cities */
    private const CITIES = [
        "Vienna" => "Wien", "Munich" => "München", "Zurich" => "Zürich", "Cologne" => "Köln", "Nuremberg" => "Nürnberg", "Hanover" => "Hannover", "Geneva" => "Genf", "Rome" => "Rom", "Milan" => "Mailand", "Venice" => "Venedig",
        "Naples" => "Neapel", "Napoli" => "Neapel", "Florence" => "Florenz", "Prague" => "Prag", "Warsaw" => "Warschau", "Krakow" => "Krakau", "Athens" => "Athen", "Lisbon" => "Lissabon", "Brussels" => "Brüssel", "Copenhagen" => "Kopenhagen",
        "Belgrade" => "Belgrad", "Bucharest" => "Bukarest", "Cairo" => "Kairo", "Nice" => "Nizza", "Singapore" => "Singapur", "Beijing" => "Peking", "Seville" => "Sevilla",
    ];

    private static function fetch(string $url, int $timeout = 10): array
    {
        return self::$fetch ? (self::$fetch)($url) : Http::json($url, null, [], $timeout);
    }

    /** @return array nearest first, km and direction as seen from the place */
    public static function near(float $lat, float $lon, int $km, int $count): array
    {
        $answer = self::fetch(sprintf("https://api.adsb.lol/v2/point/%.3f/%.3f/%d", $lat, $lon, (int) ceil($km / 1.852)));
        $list = [];
        foreach (is_array($answer["ac"] ?? null) ? $answer["ac"] : [] as $a) {
            $height = $a["alt_baro"] ?? null;
            // Not on the ground, not stale, and not one whose owner asked for privacy (flags 4 and 8)
            if (!is_numeric($height) || !is_numeric($a["lat"] ?? null) || !is_numeric($a["lon"] ?? null) || ($a["seen_pos"] ?? 0) > 60 || (int) ($a["dbFlags"] ?? 0) & 12) {
                continue;
            }
            $clean = fn($v) => preg_match('/^[A-Z0-9-]{2,10}$/', $v = trim((string) $v)) ? $v : "";
            $away = self::distance($lat, $lon, (float) $a["lat"], (float) $a["lon"]);
            $name = $clean($a["flight"] ?? "") ?: $clean($a["r"] ?? "");
            if ($away > $km || $name === "") {
                continue;
            }
            $type = $clean($a["t"] ?? "");
            $list[] = [
                "name" => $name, "airline" => preg_match('/^[A-Z]{3}\d/', $name) ? self::AIRLINES[substr($name, 0, 3)] ?? "" : "", "type" => self::TYPES[$type] ?? $type,
                "height" => (int) round(max(0, $height) * 0.3048, -2), "km" => $away, "bearing" => self::bearing($lat, $lon, (float) $a["lat"], (float) $a["lon"]),
                "track" => is_numeric($a["track"] ?? null) ? (float) $a["track"] : null, "lat" => (float) $a["lat"], "lon" => (float) $a["lon"],
            ];
        }
        usort($list, fn($a, $b) => $a["km"] <=> $b["km"]);
        return array_map(fn($p) => $p + ["route" => $p["airline"] === "" ? null : self::route($p)], array_slice($list, 0, $count));
    }

    /** @return string[]|null from and to. Callsigns are used again for other routes, so the aircraft has to be on the way. */
    private static function route(array $plane): ?array
    {
        try {
            $airports = self::fetch("https://vrs-standing-data.adsb.lol/routes/".substr($plane["name"], 0, 2)."/".$plane["name"].".json", 4)["_airports"] ?? [];
        } catch (\RuntimeException $err) {
            return null; // Many flights have no known route
        }
        $best = null;
        for ($i = 0; $i + 1 < count($airports); $i++) {
            [$a, $b] = [$airports[$i], $airports[$i + 1]];
            $leg = self::distance($a["lat"], $a["lon"], $b["lat"], $b["lon"]);
            $detour = self::distance($a["lat"], $a["lon"], $plane["lat"], $plane["lon"]) + self::distance($plane["lat"], $plane["lon"], $b["lat"], $b["lon"]) - $leg;
            if ($detour < 150 + 0.15 * $leg && ($best === null || $detour < $best[0])) {
                $best = [$detour, array_map(fn($p) => mb_substr(Lang::$code === "de" ? self::CITIES[$p["location"]] ?? $p["location"] : $p["location"], 0, 30), [$a, $b])];
            }
        }
        return $best[1] ?? null;
    }

    public static function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;
        return 12742 * asin(min(1, sqrt($a)));
    }

    /** Direction in degrees, 0 is north and 90 is east */
    public static function bearing(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $d = deg2rad($lon2 - $lon1);
        [$a, $b] = [deg2rad($lat1), deg2rad($lat2)];
        return fmod(rad2deg(atan2(sin($d) * cos($b), cos($a) * sin($b) - sin($a) * cos($b) * cos($d))) + 360, 360);
    }

    public static function direction(float $bearing): string
    {
        return Lang::t(["Norden", "Nordosten", "Osten", "Südosten", "Süden", "Südwesten", "Westen", "Nordwesten"][(int) round($bearing / 45) % 8]);
    }
}
