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
