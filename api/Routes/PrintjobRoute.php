<?php
use Slim\Routing\RouteCollectorProxy;
use Slim\Exception\HttpNotFoundException;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpInternalServerErrorException;

use DElfimov\Translate\Translate;
use DElfimov\Translate\Loader\PhpFilesLoader;



$t = new Translate(
    new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
    ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
);


$app->group('/printjob', function (RouteCollectorProxy $group) {
    $group->get('[/]', function ($request, $response, array $args) {
        
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $offset = (!empty($request->getQueryParam("offset"))) ? intval($request->getQueryParam("offset")) : 0;
        $limit = (!empty($request->getQueryParam("limit"))) ? intval($request->getQueryParam("limit")) : 25;

        if (!empty($request->getQueryParam("page"))) {
            $page = intval($request->getQueryParam("page"));
            $offset = $page * 25;
            $limit = 25;
        } else {
            $page = 0;
        }

        $output = ["user_id" => $user_id, "page" => $page, "offset" => $offset, "limit" => $limit, "entries" => null, "printjobs" => []];

        $result = $db->query("SELECT `print_log`.*, `printers`.`friendly_name`, `users`.`display_name` FROM `print_log`
            LEFT JOIN `user_printer` ON
                `user_printer`.`printer_id`=`print_log`.`printer_id` AND `user_printer`.`user_id`=$user_id
            LEFT JOIN `users` ON
                `print_log`.`user_id`=`users`.`user_id`
            LEFT JOIN `printers` ON
                `print_log`.`printer_id`=`printers`.`printer_id`
            WHERE (`user_printer`.`user_id` IS NOT NULL OR (`print_log`.`printer_id` IS NULL AND `print_log`.`user_id`=$user_id))
            ORDER BY `print_log`.`printed_at` DESC, `print_log`.`print_log_id` DESC
            LIMIT $offset,$limit;"
        );
        while ($row = $result->fetch_assoc()) {
            $ts = strtotime($row["printed_at"]);
            $output["printjobs"][] = [
                "print_log_id" => $row["print_log_id"],
                "printed" => $row["printed"],
                "printer_id" => $row["printer_id"],
                "printer_name" => $row["friendly_name"] ?? tr("Gelöschter Drucker"),
                "user_id" => $row["user_id"],
                "from_name" => (is_null($row["user_id"]) ? $row["from_name"] : $row["display_name"]),
                "description" => $row["description"],
                "printed_at" => $row["printed_at"],
                "datetime" => date("d.m.Y H:i:s", $ts),
                "fancydays" => FancyTS::days($ts)
            ];
        }

        $json = json_encode($output);
        $response->getBody()->write($json);
        return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
    })->setName('printjob-list');

    $group->get('/{id:[0-9]+}', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");
        
        $print_log_id = intval($args["id"]);

        $result = $db->query("SELECT `print_log`.*, `printers`.`friendly_name`, `users`.`display_name` FROM `print_log`
            LEFT JOIN `user_printer` ON
                `user_printer`.`printer_id`=`print_log`.`printer_id` AND `user_printer`.`user_id`=$user_id
            LEFT JOIN `users` ON
                `print_log`.`user_id`=`users`.`user_id`
            LEFT JOIN `printers` ON
                `print_log`.`printer_id`=`printers`.`printer_id`
            WHERE (`user_printer`.`user_id` IS NOT NULL OR (`print_log`.`printer_id` IS NULL AND `print_log`.`user_id`=$user_id)) AND `print_log`.`print_log_id`=$print_log_id;"
        );
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            
            $ts = strtotime($row["printed_at"]);
            $output = [
                "print_log_id" => $row["print_log_id"],
                "printed" => $row["printed"],
                "printer_id" => $row["printer_id"],
                "printer_name" => $row["friendly_name"] ?? tr("Gelöschter Drucker"),
                "user_id" => $row["user_id"],
                "from_name" => (is_null($row["user_id"]) ? $row["from_name"] : $row["display_name"]),
                "description" => $row["description"],
                "printed_at" => $row["printed_at"],
                "datetime" => date("d.m.Y H:i:s", $ts),
                "fancydays" => FancyTS::days($ts)
            ];

            $json = json_encode($output);
            $response->getBody()->write($json);
            return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(200);
        } else {
            throw new HttpNotFoundException($request, $t->t("The item you searched for was not found.")."\n".$t->t("Do you have permissions to view this item?"));
        }
    })->setName('printjob-getbyid');
})->add($mw_force_login);