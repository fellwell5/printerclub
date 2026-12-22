<?php
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

$link_json = function ($response, $data, int $status = 200) {
    $response->getBody()->write(json_encode($data));
    return $response->withHeader("Content-Type", "application/json")->withStatus($status);
};

// Only the owner of a printer sees and changes its public links
$link_printer = function ($request, array $args): array {
    $printer = PrinterLinks::ownPrinter(intval($request->getAttribute("user_id")), intval($args["printer_id"]));
    if (!$printer) {
        throw new HttpNotFoundException($request, tr("Diesen Drucker gibt es nicht."));
    }
    return $printer;
};
$link_find = function ($request, array $args) use ($link_printer): array {
    $link_printer($request, $args);
    $link = PrinterLinks::get(intval($args["printer_id"]), intval($args["link_id"]));
    if (!$link) {
        throw new HttpNotFoundException($request, tr("Diesen Link gibt es nicht."));
    }
    return $link;
};

$app->group('/printer/{printer_id:[0-9]+}/links', function (RouteCollectorProxy $group) use ($link_json, $link_printer, $link_find) {
    $group->get('', function ($request, $response, array $args) use ($link_json, $link_printer) {
        $link_printer($request, $args);
        return $link_json($response, PrinterLinks::all(intval($args["printer_id"])));
    });

    $group->post('', function ($request, $response, array $args) use ($link_json, $link_printer) {
        $link_printer($request, $args);
        $name = ((array) $request->getParsedBody())["name"] ?? "";
        try {
            return $link_json($response, PrinterLinks::add(intval($args["printer_id"]), is_string($name) ? $name : ""), 201);
        } catch (InvalidArgumentException $err) {
            throw new HttpBadRequestException($request, $err->getMessage());
        }
    });

    $group->put('/{link_id:[0-9]+}', function ($request, $response, array $args) use ($link_json, $link_find) {
        $link = $link_find($request, $args);
        $params = (array) $request->getParsedBody();
        $printer_id = intval($args["printer_id"]);
        try {
            if (is_string($params["name"] ?? null)) {
                PrinterLinks::rename($printer_id, $link["link_id"], $params["name"]);
            }
        } catch (InvalidArgumentException $err) {
            throw new HttpBadRequestException($request, $err->getMessage());
        }
        if (is_bool($params["active"] ?? null)) {
            PrinterLinks::setActive($printer_id, $link["link_id"], $params["active"]);
        }
        return $link_json($response, PrinterLinks::get($printer_id, $link["link_id"]));
    });

    $group->delete('/{link_id:[0-9]+}', function ($request, $response, array $args) use ($link_find) {
        PrinterLinks::delete(intval($args["printer_id"]), $link_find($request, $args)["link_id"]);
        return $response->withStatus(204);
    });

    // Prints the link as a QR code on the printer itself
    $group->post('/{link_id:[0-9]+}/print', function ($request, $response, array $args) use ($link_json, $link_printer, $link_find) {
        $printer = $link_printer($request, $args);
        $link = $link_find($request, $args);
        if (!$printer["verified"] || !$link["active"]) {
            throw new HttpBadRequestException($request, tr("Dieser Link ist gerade nicht aktiv."));
        }
        $user_id = intval($request->getAttribute("user_id"));
        $address = (($_SERVER["HTTPS"] ?? "") === "on" ? "https" : "http")."://".$_SERVER["HTTP_HOST"]."/public/".$link["public_id"];
        $png = Bon\System::publicLink($user_id, $printer["friendly_name"], $printer["display_name"], $address);
        $printed = (bool) PrinterConnection::to($printer["printer_uri"])->printImage($printer["printer_uri"], $png, "image/png");
        if ($printed) {
            PrintLog::add($user_id, intval($printer["printer_id"]), "printer_public_code");
        }
        return $link_json($response, ["printed" => $printed]);
    });
})->add($mw_force_login);
