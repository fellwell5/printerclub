<?php
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

$case_json = function ($response, array $data) {
    $response->getBody()->write(json_encode($data));
    return $response->withHeader("Content-Type", "application/json");
};

// Only the owner changes the case of a printer
$case_device = function ($request, array $args): array {
    $printer_id = intval($args["printer_id"]);
    if (!PrinterLinks::ownPrinter(intval($request->getAttribute("user_id")), $printer_id)) {
        throw new HttpNotFoundException($request, tr("Diesen Drucker gibt es nicht."));
    }
    $device = PrinterCase::device($printer_id);
    if (!$device) {
        throw new HttpBadRequestException($request, tr("Gesicht und Knöpfe gibt es nur bei Druckern mit direkter Verbindung."));
    }
    return $device;
};

$app->group('/printer/{printer_id:[0-9]+}/case', function (RouteCollectorProxy $group) use ($case_json, $case_device) {
    $group->get('', function ($request, $response, array $args) use ($case_json, $case_device) {
        return $case_json($response, PrinterCase::show($case_device($request, $args), intval($request->getAttribute("user_id"))));
    });

    $group->put('', function ($request, $response, array $args) use ($case_device) {
        try {
            PrinterCase::save($case_device($request, $args), intval($request->getAttribute("user_id")), (array) $request->getParsedBody());
        } catch (InvalidArgumentException $err) {
            throw new HttpBadRequestException($request, $err->getMessage());
        }
        return $response->withStatus(204);
    });

    $group->post('/{what:ruler|face}', function ($request, $response, array $args) use ($case_json, $case_device) {
        $device = $case_device($request, $args);
        return $case_json($response, ["printed" => $args["what"] === "ruler" ? PrinterCase::printRuler($device) : PrinterCase::printFace($device)]);
    });
})->add($mw_force_login);

// Pictures for the selection
$app->get('/face/{kind:[a-z]+}', function ($request, $response, array $args) {
    if (!isset(Bon\Face::KINDS[$args["kind"]])) {
        throw new HttpNotFoundException($request);
    }
    $response->getBody()->write(Bon\Face::png(Bon\Face::draw($args["kind"], 168, 180)));
    return $response->withHeader("Content-Type", "image/png")->withHeader("Cache-Control", "private, max-age=86400");
})->add($mw_force_login);
