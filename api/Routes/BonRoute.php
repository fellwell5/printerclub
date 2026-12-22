<?php
use Bon\Blocks;
use Bon\Designer;
use Bon\Lang;
use Bon\Samples;
use Bon\Printer;
use Bon\Schedule;
use Bon\Store;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

$app->addBodyParsingMiddleware();

$bon_json = function ($response, $data, int $status = 200) {
    $response->getBody()->write(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE));
    return $response->withHeader("Content-Type", "application/json")->withStatus($status);
};

$app->group('/bon', function (RouteCollectorProxy $group) use ($bon_json) {
    $find = function ($request, array $args): array {
        $bon = Store::get(intval($request->getAttribute("user_id")), intval($args["id"]));
        if (!$bon) {
            throw new HttpNotFoundException($request, Lang::t("Bon nicht gefunden."));
        }
        return $bon;
    };
    $save = function ($request, ?int $bon_id): array {
        $user_id = intval($request->getAttribute("user_id"));
        $p = (array) $request->getParsedBody();
        try {
            $id = Store::save($user_id, $bon_id, is_string($p["name"] ?? null) ? $p["name"] : "",
                empty($p["printer_id"]) ? null : intval($p["printer_id"]), (array) ($p["blocks"] ?? []), (array) ($p["schedule"] ?? []));
        } catch (InvalidArgumentException $err) {
            throw new HttpBadRequestException($request, $err->getMessage());
        }
        return Store::get($user_id, $id);
    };

    // The address is a secret, so only its server name goes back to the browser
    $calendars = fn(int $user_id): array => array_map(fn($c) => [
        "calendar_id" => $c["calendar_id"],
        "name" => $c["name"],
        "host" => (string) parse_url($c["url"], PHP_URL_HOST),
    ], Store::calendars($user_id));

    $group->get('/calendar', fn($request, $response) => $bon_json($response, $calendars(intval($request->getAttribute("user_id")))));
    $group->post('/calendar', function ($request, $response) use ($bon_json) {
        $p = (array) $request->getParsedBody();
        try {
            $events = Store::addCalendar(intval($request->getAttribute("user_id")), is_string($p["name"] ?? null) ? $p["name"] : "", is_string($p["url"] ?? null) ? $p["url"] : "");
        } catch (InvalidArgumentException $err) {
            throw new HttpBadRequestException($request, $err->getMessage());
        }
        return $bon_json($response, ["events" => $events], 201);
    });
    $group->delete('/calendar/{id:[0-9]+}', function ($request, $response, array $args) {
        if (!Store::deleteCalendar(intval($request->getAttribute("user_id")), intval($args["id"]))) {
            throw new HttpNotFoundException($request, Lang::t("Kalender nicht gefunden."));
        }
        return $response->withStatus(204);
    });

    $group->get('[/]', function ($request, $response) use ($bon_json, $calendars) {
        $user_id = intval($request->getAttribute("user_id"));
        return $bon_json($response, [
            "bons" => Store::all($user_id),
            "types" => Blocks::types(),
            "printers" => Store::printers($user_id),
            "presence" => Store::presence($user_id),
            "ai" => Bon\Ai::available(),
            "calendars" => $calendars($user_id),
        ]);
    });
    $group->post('[/]', fn($request, $response) => $bon_json($response, $save($request, null), 201));
    $group->put('/{id:[0-9]+}', fn($request, $response, array $args) => $bon_json($response, $save($request, intval($args["id"]))));

    $group->delete('/{id:[0-9]+}', function ($request, $response, array $args) use ($find) {
        Store::delete(intval($request->getAttribute("user_id")), $find($request, $args)["bon_id"]);
        return $response->withStatus(204);
    });

    $group->post('/preview', function ($request, $response) {
        session_write_close(); // Otherwise previews wait for each other
        $p = (array) $request->getParsedBody();
        $result = Blocks::render(intval($request->getAttribute("user_id")), Blocks::clean($p["blocks"] ?? []), !empty($p["live"]));
        $response->getBody()->write($result["png"]);
        return $response->withHeader("Content-Type", "image/png");
    });

    $group->get('/sample', fn($request, $response) => $bon_json($response, [
        "samples" => Samples::all(),
        "printers" => Store::printers(intval($request->getAttribute("user_id"))),
    ]));
    $blocks_page = fn(): string => (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off" ? "https" : "http")."://".$_SERVER["HTTP_HOST"]."/app-blocks.php";
    $group->post('/sample/preview', function ($request, $response) use ($blocks_page) {
        session_write_close();
        $p = (array) $request->getParsedBody();
        $png = Samples::preview(intval($request->getAttribute("user_id")), is_string($p["type"] ?? null) ? $p["type"] : "", $blocks_page());
        if ($png === null) {
            throw new HttpBadRequestException($request, "Unknown block");
        }
        $response->getBody()->write($png);
        return $response->withHeader("Content-Type", "image/png");
    });
    $group->post('/sample/print', function ($request, $response) use ($bon_json, $blocks_page) {
        session_write_close();
        $p = (array) $request->getParsedBody();
        $printed = Samples::print(intval($request->getAttribute("user_id")), intval($p["printer_id"] ?? 0), is_string($p["type"] ?? null) ? $p["type"] : "", $blocks_page());
        if ($printed === null) {
            throw new HttpBadRequestException($request, "Unknown block");
        }
        return $bon_json($response, ["printed" => $printed]);
    });

    $group->post('/{id:[0-9]+}/print', function ($request, $response, array $args) use ($bon_json, $find) {
        return $bon_json($response, ["printed" => Printer::print($find($request, $args))]);
    });

    $group->put('/{id:[0-9]+}/share', function ($request, $response, array $args) use ($bon_json, $find) {
        $on = !empty(((array) $request->getParsedBody())["on"]);
        return $bon_json($response, ["share_code" => Store::share(intval($request->getAttribute("user_id")), $find($request, $args)["bon_id"], $on)]);
    });

    $group->put('/{id:[0-9]+}/hook', function ($request, $response, array $args) use ($bon_json, $find) {
        $on = !empty(((array) $request->getParsedBody())["on"]);
        return $bon_json($response, ["hook_token" => Store::hook(intval($request->getAttribute("user_id")), $find($request, $args)["bon_id"], $on)]);
    });

    $shared = function ($request, array $args): array {
        $bon = Store::byShareCode($args["code"]);
        if (!$bon) {
            throw new HttpNotFoundException($request, Lang::t("Diese Vorlage gibt es nicht mehr."));
        }
        return ["name" => $bon["name"], "blocks" => Blocks::withoutPrivate($bon["blocks"]), "schedule" => ["mode" => "off"] + $bon["schedule"]];
    };
    $group->get('/shared/{code:[0-9a-f]{16}}', fn($request, $response, array $args) => $bon_json($response, $shared($request, $args)));

    $group->post('/design', function ($request, $response) use ($bon_json) {
        $wish = ((array) $request->getParsedBody())["wish"] ?? "";
        if (!is_string($wish) || trim($wish) === "") {
            throw new HttpBadRequestException($request, Lang::t("Bitte beschreibe deinen Bon."));
        }
        try {
            return $bon_json($response, Designer::design(intval($request->getAttribute("user_id")), $wish));
        } catch (RuntimeException $err) {
            error_log("printerclub design: ".$err->getMessage());
            throw new HttpBadRequestException($request, Lang::t("Die KI ist gerade nicht verfügbar oder das Tageslimit ist erreicht."));
        }
    });

    $group->post('/presence-token', function ($request, $response) use ($bon_json) {
        return $bon_json($response, ["token" => Store::newPresenceToken(intval($request->getAttribute("user_id")))], 201);
    });
})->add($mw_force_login);

// Home Assistant reports here. The secret is sent as a header, so it does not end up in access logs.
$app->post('/presence', function ($request, $response) use ($bon_json) {
    $token = preg_replace('/^Bearer\s+/i', "", $request->getHeaderLine("X-Presence-Token"));
    $home = ((array) $request->getParsedBody())["home"] ?? null;
    if (!is_scalar($home)) {
        throw new HttpBadRequestException($request, "Field home is missing.");
    }
    // Older setups send true or false, newer ones the state of the person
    $state = is_string($home) && filter_var($home, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === null ? $home : null;
    $home = filter_var($home, FILTER_VALIDATE_BOOLEAN) || $home === "home";
    if ($token === "" || !Store::setHome($token, $home, $state)) {
        return $bon_json($response, ["error" => "Unknown token"], 401);
    }
    return $bon_json($response, ["home" => $home]);
});

// Other services (IFTTT, Zapier, GitHub ...) print here. The token is part of the address, because many of them cannot send headers.
$app->post('/hook/{token:[0-9a-f]{32}}', function ($request, $response, array $args) use ($bon_json) {
    $body = (string) $request->getBody();
    if (strlen($body) > 200000) {
        return $bon_json($response, ["error" => "Too much data"], 413);
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        $form = $request->getParsedBody();
        $data = is_array($form) && $form ? $form : ["text" => is_scalar($data) ? $data : $body];
    }
    if (strlen(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE)) > 60000) {
        return $bon_json($response, ["error" => "Too much data"], 413);
    }
    $run_at = Store::queue($args["token"], $data, time());
    if ($run_at === null) {
        return $bon_json($response, ["error" => "Unknown address"], 404);
    }
    if ($run_at === false) {
        return $bon_json($response, ["error" => "Too many prints, try again later"], 429);
    }
    return $bon_json($response, ["queued" => true, "not_before" => date(DATE_ATOM, $run_at)], 202);
});
