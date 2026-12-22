<?php
use Bon\Lang;
use Bon\Spotify;
use Slim\Exception\HttpBadRequestException;
use Slim\Routing\RouteCollectorProxy;

$app->group('/connect/spotify', function (RouteCollectorProxy $group) use ($bon_json) {
    $redirect = fn() => (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off" ? "https" : "http")."://".$_SERVER["HTTP_HOST"]."/api/connect/spotify/callback";

    $group->get('[/]', fn($request, $response) => $bon_json($response, [
        "redirect_uri" => $redirect(),
        "status" => Spotify::status(intval($request->getAttribute("user_id"))),
    ]));
    $group->post('[/]', function ($request, $response) use ($bon_json, $redirect) {
        $client_id = ((array) $request->getParsedBody())["client_id"] ?? "";
        if (!is_string($client_id) || !preg_match('/^[0-9a-zA-Z]{20,64}$/', $client_id = trim($client_id))) {
            throw new HttpBadRequestException($request, Lang::t("Das sieht nicht nach einer Client-ID aus. Kopiere sie aus deiner Spotify-App."));
        }
        $_SESSION["spotify_login"] = ["client_id" => $client_id, "state" => bin2hex(random_bytes(16)), "verifier" => bin2hex(random_bytes(40))];
        return $bon_json($response, ["url" => Spotify::loginUrl($client_id, $redirect(), $_SESSION["spotify_login"]["state"], $_SESSION["spotify_login"]["verifier"])]);
    });
    $group->delete('[/]', function ($request, $response) {
        Spotify::disconnect(intval($request->getAttribute("user_id")));
        return $response->withStatus(204);
    });
    $group->get('/callback', function ($request, $response) use ($redirect) {
        $q = $request->getQueryParams();
        $login = $_SESSION["spotify_login"] ?? null;
        unset($_SESSION["spotify_login"]); // Works once
        $result = "error";
        if ($login && is_string($q["state"] ?? null) && hash_equals($login["state"], $q["state"]) && is_string($q["code"] ?? null)) {
            try {
                Spotify::connect(intval($request->getAttribute("user_id")), $login["client_id"], $q["code"], $login["verifier"], $redirect());
                $result = "ok";
            } catch (RuntimeException $err) {
                error_log("printerclub spotify: ".$err->getMessage());
            }
        }
        return $response->withHeader("Location", "/app-settings.php?spotify=".$result."#dienste")->withStatus(302);
    });
})->add($mw_force_login);
