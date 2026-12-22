<?php
$root = dirname(__DIR__);
if (PHP_SAPI === "cli") {
    $_SERVER["DOCUMENT_ROOT"] = $_SERVER["DOCUMENT_ROOT"] ?: $root;
} elseif (!Bon\System::isDeviceRequest()) {
    session_start(["cookie_httponly" => true, "cookie_samesite" => "Lax"]);
}

$dotenv = Dotenv\Dotenv::createImmutable($root);
$dotenv->safeLoad();
date_default_timezone_set(Bon\Schedule::zone()->getName());

/** Text of the Bon pages in the language of the visitor, German is the source */
function tr(string $german, ...$values): string
{
    return Bon\Lang::t($german, ...$values);
}

/** Escapes a value for HTML text and quoted attributes. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

/** First letters of the first and the last word, for people without a picture. */
function initials(string $name): string
{
    $words = preg_split('/[^\p{L}\p{N}]+/u', explode("@", $name)[0], -1, PREG_SPLIT_NO_EMPTY) ?: ["?"];
    $letters = mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : "");
    return mb_strtoupper($letters);
}

/** Round picture. The initials below it stay visible when there is no picture or it cannot be loaded. */
function avatar(string $name, ?string $picture, string $class = ""): string
{
    $image = $picture ? '<img src="'.e($picture).'" alt="" referrerpolicy="no-referrer" onerror="this.remove()">' : "";
    return '<span class="'.e(trim("avatar ".$class)).'" aria-hidden="true">'.e(initials($name)).$image.'</span>';
}

/** Encodes a value for use inside an inline <script>. */
function js($value): string
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

if (PHP_SAPI !== "cli" && empty($_SESSION["User_Language"])) {
    $t = new DElfimov\Translate\Translate(
        new DElfimov\Translate\Loader\PhpFilesLoader($root."/translations"),
        ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
    );
    $_SESSION["User_Language"] = $t->getLanguage(true);
}
if (PHP_SAPI !== "cli") {
    Bon\Lang::set($_SESSION["User_Language"]);
}
