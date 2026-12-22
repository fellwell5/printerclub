<?php
use Slim\Exception\HttpBadRequestException;
use Slim\Routing\RouteCollectorProxy;

$device_json = function ($response, array $data, int $status = 200) {
    $response->getBody()->write(json_encode($data));
    return $response->withHeader("Content-Type", "application/json")->withStatus($status);
};

// Printers with a direct connection ask here for prints. They have no login, their secret is sent as a header.
$app->group('/device', function (RouteCollectorProxy $group) use ($device_json) {
    $group->post('', function ($request, $response) use ($device_json) {
        $params = (array) $request->getParsedBody();
        $text = fn($key) => is_string($params[$key] ?? null) ? $params[$key] : "";
        $link = (($_SERVER["HTTPS"] ?? "") === "on" ? "https" : "http")."://".$_SERVER["HTTP_HOST"]."/app-printeradd.php";
        $device = DirectPrinter::register($text("model"), $text("language") ?: $_ENV["DEFAULT_LANGUAGE"], $link);
        return $device ? $device_json($response, $device, 201) : $device_json($response, ["error" => "Too many new printers, try again later"], 429);
    });

    $group->get('/next', function ($request, $response) use ($device_json) {
        $device = DirectPrinter::device($request->getHeaderLine("X-Device-Token"));
        if (!$device) {
            return $device_json($response, ["error" => "Unknown printer"], 401);
        }
        $job = DirectPrinter::next($device);
        if (!$job) {
            return $response->withStatus(204);
        }
        $response->getBody()->write($job["image"]);
        return $response->withHeader("Content-Type", "image/png")
            ->withHeader("Cache-Control", "no-store")
            ->withHeader("X-Job-Id", (string) $job["job_id"]);
    });

    $group->post('/jobs/{id:[0-9]+}', function ($request, $response, array $args) use ($device_json) {
        $device = DirectPrinter::device($request->getHeaderLine("X-Device-Token"));
        if (!$device) {
            return $device_json($response, ["error" => "Unknown printer"], 401);
        }
        $printed = ((array) $request->getParsedBody())["printed"] ?? null;
        if (!is_bool($printed)) {
            throw new HttpBadRequestException($request, "Field printed must be true or false.");
        }
        DirectPrinter::finish($device, (int) $args["id"], $printed);
        return $response->withStatus(204);
    });

    $group->post('/button', function ($request, $response) use ($device_json) {
        $device = DirectPrinter::device($request->getHeaderLine("X-Device-Token"));
        if (!$device) {
            return $device_json($response, ["error" => "Unknown printer"], 401);
        }
        $button = ((array) $request->getParsedBody())["button"] ?? null;
        if ($button !== 1 && $button !== 2) {
            throw new HttpBadRequestException($request, "Field button must be 1 or 2.");
        }
        return $device_json($response, ["printed" => PrinterCase::press($device, $button)]);
    });
});

// The owner types in the code that came out of the printer
$app->post('/printer/direct', function ($request, $response) use ($device_json) {
    $params = (array) $request->getParsedBody();
    $name = is_string($params["friendly_name"] ?? null) ? trim($params["friendly_name"]) : "";
    $code = is_string($params["code"] ?? null) ? $params["code"] : "";
    if ($name === "") {
        throw new HttpBadRequestException($request, tr("Gib deinem Drucker einen Namen."));
    }
    $printer_id = DirectPrinter::pair(intval($request->getAttribute("user_id")), $name, $code);
    if ($printer_id === null) {
        throw new HttpBadRequestException($request, tr("Diesen Code gibt es nicht. Läuft das Programm am Drucker noch?"));
    }
    return $device_json($response, ["printer_id" => $printer_id], 201);
})->add($mw_force_login);
