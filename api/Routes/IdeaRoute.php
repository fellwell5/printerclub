<?php
use Bon\Ideas;
use Bon\Lang;
use Slim\Exception\HttpBadRequestException;
use Slim\Routing\RouteCollectorProxy;

$app->group('/idea', function (RouteCollectorProxy $group) use ($bon_json) {
    $list = fn($request) => Ideas::all(intval($request->getAttribute("user_id")));

    $group->get('[/]', fn($request, $response) => $bon_json($response, $list($request)));
    $group->post('[/]', function ($request, $response) use ($bon_json, $list) {
        $p = (array) $request->getParsedBody();
        try {
            Ideas::add(intval($request->getAttribute("user_id")), is_string($p["title"] ?? null) ? $p["title"] : "", is_string($p["text"] ?? null) ? $p["text"] : "");
        } catch (InvalidArgumentException $err) {
            throw new HttpBadRequestException($request, $err->getMessage());
        }
        return $bon_json($response, $list($request), 201);
    });
    $group->put('/{id:[0-9]+}/vote', function ($request, $response, array $args) use ($bon_json, $list) {
        if (!Ideas::vote(intval($request->getAttribute("user_id")), intval($args["id"]), !empty(((array) $request->getParsedBody())["on"]))) {
            throw new HttpBadRequestException($request, Lang::t("Über diese Idee kann man nicht mehr abstimmen."));
        }
        return $bon_json($response, $list($request));
    });
    $group->delete('/{id:[0-9]+}', function ($request, $response, array $args) use ($bon_json, $list) {
        if (!Ideas::delete(intval($request->getAttribute("user_id")), intval($args["id"]))) {
            throw new HttpBadRequestException($request, Lang::t("Diese Idee hat schon Stimmen von anderen und bleibt deshalb stehen."));
        }
        return $bon_json($response, $list($request));
    });
})->add($mw_force_login);
