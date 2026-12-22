<?php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Routing\RouteContext;
use Slim\Factory\AppFactory;
use Slim\Exception\HttpNotFoundException;
use Slim\Exception\HttpForbiddenException;
use DElfimov\Translate\Translate;
use DElfimov\Translate\Loader\PhpFilesLoader;

require realpath($_SERVER["DOCUMENT_ROOT"]).'/vendor/autoload.php';
require "ErrorHandler.php";

$t = new Translate(
    new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
    ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
);

// Instantiate App
$app = AppFactory::create();

$app->setBasePath('/api');

// Add error middleware
$is_development = ($_ENV["ENVIRONMENT"] == "development");
$errorMiddleware = $app->addErrorMiddleware($is_development, true, true);

// Get the default error handler and register my custom error renderer.
$errorHandler = $errorMiddleware->getDefaultErrorHandler();
$errorHandler->registerErrorRenderer('application/json', JsonErrorHandler::class);
//$errorHandler->forceContentType('application/json');


$app->add(function (Request $request, RequestHandler $handler) {
    global $t;
    if (Bon\System::isDeviceRequest()) {
        return $handler->handle($request); // Asks every few seconds and has no login
    }
    $cl = new Checklogin($ignore_login = true);
    
    $request = $request->withAttribute("loggedin", $cl->isLoggedIn())
        ->withAttribute("user_id", $cl->getUserID())
        ->withAttribute("loggedin_user", $cl->getUserID())
        ->withAttribute("request_language", $t->getLanguage());
    
    $response = $handler->handle($request);
    return $response;
});

$mw_force_login = function (Request $request, RequestHandler $handler) {

    if (!$request->getAttribute("loggedin")) {
        throw new HttpForbiddenException($request);
        $responseFactory = new \Slim\Psr7\Factory\ResponseFactory();
        $response = $responseFactory->createResponse(401);
        return $response->withStatus(401);
    }

    $response = $handler->handle($request);
    return $response;
};

$mw_printing = function (Request $request, RequestHandler $handler) {
    global $t;
    
    $db = Databases::db();
    $user_id = intval($request->getAttribute("user_id"));
    
    $routeContext = RouteContext::fromRequest($request);
    $route = $routeContext->getRoute();
    
    $printer_id = intval($route->getArgument('id'));

    $result = $db->query("SELECT `printers`.*, `printer_public`.`public_id` FROM `printers`
        LEFT JOIN `printer_public` ON
            `printers`.`printer_id`=`printer_public`.`printer_id`
        WHERE `printers`.`printer_id`=$printer_id;"
    );

    if ($result->num_rows != 1) {
        throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found."));
    }
    $printer_row = $result->fetch_assoc();
    // Guests have to know the secret public_id, the printer number alone can be guessed
    $params = (array) $request->getParsedBody();
    $public_id = is_string($params["public_id"] ?? null) ? $params["public_id"] : "";
    $has_public_link = !is_null($printer_row["public_id"]) && hash_equals($printer_row["public_id"], $public_id);
    if (!$has_public_link) {
        $result = $db->query("SELECT `user_printer`.* FROM `user_printer`
            WHERE `user_printer`.`printer_id`=$printer_id AND `user_printer`.`user_id`=$user_id;"
        );
        if ($result->num_rows != 1) {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    }
    
    if (!$printer_row["verified"]) {
        throw new HttpForbiddenException($request, $t->t("This printer has not been verified yet."));
    }

    $request = $request->withAttribute("printer", $printer_row);

    $response = $handler->handle($request);
    return $response;
};

// Add routes
$app->get('/', function (Request $request, Response $response) {
    $response->getBody()->write('Hello, here is printerclub.');
    return $response;
});

$app->get('/hello/{name}', function (Request $request, Response $response, $args) {
    $response->getBody()->write("Hello user, ".$request->getAttribute('user_id'));
    return $response;
});


require "routes.php";

$app->run();