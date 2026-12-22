<?php
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

use Auth0\SDK\API\Management;

use DElfimov\Translate\Translate;
use DElfimov\Translate\Loader\PhpFilesLoader;
$t = new Translate(
    new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
    ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
);
$t->setLanguage($_SESSION["User_Language"]);

$cl = new Checklogin();

$userid = $cl->userInfo["sub"];

if(substr($userid, 0, 5) != "auth0"){
    $_SESSION["alert"] = [];
    $_SESSION["alert"]["set"] = true;
    $_SESSION["alert"]["type"] = "danger";
    $_SESSION["alert"]["title"] = $t->t("Error")."!";
    $_SESSION["alert"]["text"] = $t->t("Your IDP doesn't support changing your password").".";
    header("Location: ../app-settings.php");
    exit();
}

$mgmt_access_token = $cl->getMgmtAccessToken();
$mgmt_api = new Management($mgmt_access_token, $_ENV["Auth0_Domain"]);

try {
    $results = $mgmt_api->Tickets()->createPasswordChangeTicket($userid, $result_url = $_ENV["Auth0_RedirectURI"]);
} catch (Exception $e) {
    $_SESSION["alert"] = [];
    $_SESSION["alert"]["set"] = true;
    $_SESSION["alert"]["type"] = "danger";
    $_SESSION["alert"]["title"] = $t->t("Error")."!";
    $_SESSION["alert"]["text"] = $t->t("Error while performing your request").".<br>".$t->t("Try again or contact an administrator").".";
    $_SESSION["alert"]["console"] = (string) $e->getResponse()->getBody(true);
    header("Location: ../app-settings.php");
    exit();
}
http_response_code(200);

if(isset($results["ticket"])){
    header("Location: ".$results["ticket"]);
    exit();
}else{
    $_SESSION["alert"] = [];
    $_SESSION["alert"]["set"] = true;
    $_SESSION["alert"]["type"] = "danger";
    $_SESSION["alert"]["title"] = $t->t("Error")."!";
    $_SESSION["alert"]["text"] = $t->t("Error while performing your request").".<br>".$t->t("Try again or contact an administrator").".";
    $_SESSION["alert"]["console"] = json_encode($results);
    header("Location: ../app-settings.php");
    exit();
}