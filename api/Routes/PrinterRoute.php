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


$app->group('/printer', function (RouteCollectorProxy $group) {
    $group->get('[/]', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");
        
        $output = ["user_id" => $user_id, "printers" => []];
        $result = $db->query("SELECT `printers`.*, `users`.`display_name`, `printer_public`.`public_id` FROM `user_printer`
            JOIN `printers` ON
            `user_printer`.`printer_id`=`printers`.`printer_id`
            LEFT JOIN `printer_public` ON
                `user_printer`.`printer_id`=`printer_public`.`printer_id`
            JOIN `users` ON
            `printers`.`owner_id`=`users`.`user_id`
            WHERE `user_printer`.`user_id`=$user_id;"
        );
        while ($row = $result->fetch_assoc()) {
            $output["printers"][$row["printer_id"]] = [
                "printer_id" => intval($row["printer_id"]),
                "friendly_name" => $row["friendly_name"],
                "printer_uri" => $row["printer_uri"],
                "owner_id" => intval($row["owner_id"]),
                "owner_name" => $row["display_name"],
                "verified" => boolval($row["verified"]),
                "shared" => boolval(!($user_id == $row["owner_id"])),
                "public" => boolval(!is_null($row["public_id"])),
                "public_id" => (is_null($row["public_id"]) ? null:$row["public_id"]),
                "created_at" => $row["created_at"],
                "updated_at" => $row["updated_at"]
            ];
        }

        $json = json_encode($output);
        $response->getBody()->write($json);
        return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
        
    })->setName('printer-list');

    $group->post('[/]', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $params = (array) $request->getParsedBody();
        if (empty($params["friendly_name"])) {
            throw new HttpBadRequestException($request, "Required POST field friendly_name is empty or not set.");
        }
        if (empty($params["printer_uri"])) {
            throw new HttpBadRequestException($request, "Required POST field printer_uri is empty or not set.");
        }
        $friendly_name = $db->real_escape_string($params["friendly_name"]);
        $printer_uri = $db->real_escape_string($params["printer_uri"]);

        $host = parse_url($printer_uri, PHP_URL_HOST);
        $allowed_device_server = explode("|", $_ENV["ALLOWED_DEVICE_SERVER"]);
        if (!in_array($host, $allowed_device_server)) {
            throw new HttpBadRequestException($request, $t->t("Device server %s is not allowed", $host));
        }

        $deviceli = new Deviceli;
        $status = $deviceli->getStatus($printer_uri);

        if (is_null($status)) {
            throw new HttpBadRequestException($request, $t->t("Printer does not exist"));
        }

        $result = $db->query("INSERT INTO `printers`
            (`friendly_name`, `printer_uri`, `owner_id`) VALUES 
            ('$friendly_name','$printer_uri',$user_id);"
        );
        if (!$result) {
            throw new HttpInternalServerErrorException($request, $t->t("Database error"));
        }
        $printer_id = $db->insert_id;

        $result = $db->query("INSERT INTO `user_printer`
            (`user_id`, `printer_id`, `owner`) VALUES 
            ($user_id,$printer_id,1);"
        );
        if (!$result) {
            throw new HttpInternalServerErrorException($request, $t->t("Database error"));
        }

        $data = random_bytes(16);
        $verification_code = strtoupper(vsprintf('%s-%s', str_split(bin2hex($data), 3)));
        
        $result = $db->query("INSERT INTO `printer_verification`
            (`printer_id`, `verification_code`) VALUES 
            ($printer_id,'$verification_code');"
        );
        if (!$result) {
            throw new HttpInternalServerErrorException($request, $t->t("Database error"));
        }
        
        $output = ["user_id" => $user_id, "printer_id" => $printer_id];

        $json = json_encode($output);
        $response->getBody()->write($json);
        return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(201);
    })->setName('printer-add');

    $group->get('/{id:[0-9]+}', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["id"]);
        
        $result = $db->query("SELECT `printers`.*, `users`.`display_name`, `printer_public`.`public_id` FROM `user_printer`
            JOIN `printers` ON
                `user_printer`.`printer_id`=`printers`.`printer_id`
            LEFT JOIN `printer_public` ON
                `user_printer`.`printer_id`=`printer_public`.`printer_id`
            JOIN `users` ON
                `printers`.`owner_id`=`users`.`user_id`
            WHERE `user_printer`.`user_id`=$user_id AND `user_printer`.`printer_id`=$printer_id;"
        );
        
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            $output = [
                "printer_id" => intval($row["printer_id"]),
                "friendly_name" => $row["friendly_name"],
                "printer_uri" => $row["printer_uri"],
                "owner_id" => intval($row["owner_id"]),
                "owner_name" => $row["display_name"],
                "verified" => boolval($row["verified"]),
                "shared" => boolval(!($user_id == $row["owner_id"])),
                "public" => boolval(!is_null($row["public_id"])),
                "public_id" => (is_null($row["public_id"]) ? null:$row["public_id"]),
                "created_at" => $row["created_at"],
                "updated_at" => $row["updated_at"]
            ];

            $json = json_encode($output);
            $response->getBody()->write($json);
            return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(200);
        } else {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('printer-getbyid');

    $group->put('/{id:[0-9]+}', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["id"]);
        
        $result = $db->query("SELECT `printers`.* FROM `printers`
        WHERE `printers`.`owner_id`=$user_id AND `printers`.`printer_id`=$printer_id;"
        );

        if ($result->num_rows != 1) {
            throw new HttpNotFoundException($request, $t->t("The item you searched for was not found.")."\n".$t->t("Do you have permissions to view this item?"));
        }

        $fields = [];

        $params = (array) $request->getParsedBody();
        if (!empty($params["friendly_name"])) {
            $fields["friendly_name"] = $db->real_escape_string($params["friendly_name"]);
        }
        
        $query = "UPDATE `printers` SET";
        $comma = " ";
        foreach($fields as $key => $val) {
            if(!empty($val)) {
                $query .= $comma."`".$key."` = '".trim($val)."'";
                $comma = ", ";
            }
        }
        $query .= " WHERE `printers`.`printer_id` = $printer_id;";

        $result = $db->query($query);
        if ($result) {
            return $response->withStatus(204);
        } else {
            throw new HttpInternalServerErrorException($request, $t->t("Database Error"));
        }
    })->setName('printer-putbyid');

    $group->delete('/{id:[0-9]+}', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["id"]);
        
        $result = $db->query("SELECT `user_printer`.* FROM `user_printer`
        WHERE `user_printer`.`user_id`=$user_id AND `user_printer`.`printer_id`=$printer_id;"
        );
        
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            if ($row["owner"]) {
                $query = "DELETE FROM `printers` WHERE `printers`.`owner_id`=$user_id AND `printers`.`printer_id`=$printer_id;";
            } else {
                $query = "DELETE FROM `user_printer` WHERE `user_printer`.`user_id`=$user_id AND `user_printer`.`printer_id`=$printer_id;";
            }
            $result = $db->query($query);
            if (!$result) {
                throw new HttpInternalServerErrorException($request, $t->t("Database error"));
            }
            
            return $response->withStatus(204);
        } else {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('printer-delete');

    $group->get('/{id:[0-9]+}/printcode', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["id"]);
        
        $result = $db->query("SELECT `printers`.*, `printer_verification`.`verification_code`, `users`.`language` FROM `user_printer`
        JOIN `printers` ON
            `user_printer`.`printer_id`=`printers`.`printer_id`
        JOIN `printer_verification` ON
            `user_printer`.`printer_id`=`printer_verification`.`printer_id`
        JOIN `users` ON
            `user_printer`.`user_id`=`users`.`user_id`
        WHERE `user_printer`.`user_id`=$user_id AND `user_printer`.`printer_id`=$printer_id;"
        );
        
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();

            $t->setLanguage($row["language"]);

            if($row["verified"] == 1){
                throw new HttpBadRequestException($request, $t->t("Printer is already verified"));
            }

            $verify_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/verify/$printer_id";

            $png = Bon\System::verification($user_id, $row["friendly_name"], $row["verification_code"], $verify_link);

            $deviceli = new Deviceli;
            $printed = $deviceli->printImage($row["printer_uri"], $png, "image/png");

            if($printed){
                $result = $db->query("INSERT INTO `print_log`
                    (`user_id`, `printer_id`, `printed`) VALUES 
                    ($user_id, $printer_id,'printer_verification_code');"
                );
                if (!$result) {
                    throw new HttpInternalServerErrorException($request, $t->t("Database error"));
                }
            }

            $output = ["printer_id" => $printer_id, "verification_code_printed" => $printed];

            $json = json_encode($output);
            $response->getBody()->write($json);
            return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(200);
        } else {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('printer-printcode');

    $group->post('/{id:[0-9]+}/verify', function ($request, $response, array $args) {
        global $t;
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["id"]);
        
        $result = $db->query("SELECT `printers`.*, `printer_verification`.`verification_code` FROM `user_printer`
            JOIN `printers` ON
                `user_printer`.`printer_id`=`printers`.`printer_id`
            JOIN `printer_verification` ON
                `user_printer`.`printer_id`=`printer_verification`.`printer_id`
            WHERE `user_printer`.`user_id`=$user_id AND `user_printer`.`printer_id`=$printer_id;"
        );
        
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();

            if($row["verified"] == 1){
                throw new HttpBadRequestException($request, $t->t("Printer is already verified"));
            }

            $params = (array) $request->getParsedBody();
            if (empty($params["verification_code"])) {
                throw new HttpBadRequestException($request, "Required POST field verification_code is empty or not set.");
            }

            $verification_code = strtoupper($params["verification_code"]);

            $output = ["printer_id" => $printer_id, "verification_code" => $verification_code];
            if($verification_code == strtoupper($row["verification_code"])){
                $output["verified"] = true;

                $result = $db->query("UPDATE `printer_verification` SET `verified`=1,`verified_user_id`=$user_id WHERE `printer_verification`.`printer_id`=$printer_id;");
                if (!$result) {
                    throw new HttpInternalServerErrorException($request, $t->t("Database error"));
                }

                $result = $db->query("UPDATE `printers` SET `verified`=1 WHERE `printers`.`printer_id`=$printer_id;");
                if (!$result) {
                    throw new HttpInternalServerErrorException($request, $t->t("Database error"));
                }
            } else {
                throw new HttpBadRequestException($request, $t->t("Your verification code is not correct"));
            }

            $json = json_encode($output);
            $response->getBody()->write($json);
            return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(200);
        } else {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('printer-verify');

    $group->get('/{id:[0-9]+}/status', function ($request, $response, array $args) {
        global $t;

        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["id"]);
        
        $result = $db->query("SELECT `printers`.* FROM `user_printer`
        JOIN `printers` ON
            `user_printer`.`printer_id`=`printers`.`printer_id`
        WHERE `user_printer`.`user_id`=$user_id AND `user_printer`.`printer_id`=$printer_id;"
        );
        
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();

            $deviceli = new Deviceli;
            $status = $deviceli->getStatus($row["printer_uri"]);

            $status["printer_id"] = $printer_id;

            $json = json_encode($status);
            $response->getBody()->write($json);
            return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(200);
        } else {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('printer-status');

    $group->get('/{printer_id:[0-9]+}/share', function ($request, $response, array $args) {
        global $t;

        $db = Databases::db();
        $owner_id = $request->getAttribute("loggedin_user");

        $printer_id = intval($args["printer_id"]);
        
        $output = ["printer_id" => $printer_id, "shared" => []];
        
        $result = $db->query("SELECT `user_printer`.*, `users`.`display_name`, `users`.`profile_picture` FROM `user_printer`
        JOIN `printers` ON
            `user_printer`.`printer_id`=`printers`.`printer_id`
        JOIN `users` ON
            `user_printer`.`user_id`=`users`.`user_id`
        WHERE `printers`.`owner_id`=$owner_id AND `user_printer`.`printer_id`=$printer_id AND `user_printer`.`owner`=0;"
        );

        while ($row = $result->fetch_assoc()) {
            $output["shared"][intval($row["user_id"])] = [
                "user_id" => intval($row["user_id"]),
                "user_name" => $row["display_name"],
                "profile_picture" => $row["profile_picture"],
                "shared_at" => $row["created_at"]
            ];
        }

        $json = json_encode($output);
        $response->getBody()->write($json);
        return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
    })->setName('printer-shares');

    $group->put('/{printer_id:[0-9]+}/share/{share_id:[0-9]+}', function ($request, $response, array $args) {
        global $t;

        $db = Databases::db();
        $owner_id = $request->getAttribute("user_id");

        $printer_id = intval($args["printer_id"]);
        $share_id = intval($args["share_id"]);

        $result = $db->query("SELECT `users`.* FROM `users`
        WHERE `users`.`user_id`=$share_id;"
        );
        if ($result->num_rows != 1) {
            throw new HttpNotFoundException($request, $t->t("The item you searched for was not found."));
        }
        $row_share = $result->fetch_assoc();
        
        $result = $db->query("SELECT `printers`.*, `users`.`display_name` as `owner_name` FROM `printers`
        JOIN `users` ON
            `printers`.`owner_id`=`users`.`user_id`
        WHERE `printers`.`owner_id`=$owner_id AND `printers`.`printer_id`=$printer_id;"
        );
        
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();

            $result = $db->query("INSERT INTO `user_printer`
                (`user_id`, `printer_id`, `owner`) VALUES 
                ($share_id,$printer_id,0);"
            );
            if (!$result) {
                if ($db->errno == 1062) {
                    return $response->withStatus(304);
                }
                throw new HttpInternalServerErrorException($request, $t->t("Database error"));
            }

            $t->setLanguage($row_share["language"]);
            $title = $db->real_escape_string($t->t('Printer shared'));
            $message = $db->real_escape_string($t->t('%s shared the printer "%s" with you', [$row["owner_name"], $row["friendly_name"]]));
            $t->setLanguage($request->getAttribute("request_language"));
            
            $db->query("INSERT INTO `notifications`
            (`user_id`, `title`, `message`, `class`, `icon`) VALUES 
            (".$share_id.",'$title','$message','bg-success','share-social-outline');"
            );

            return $response->withStatus(204);
        } else {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('printer-addshare');

    $group->delete('/{printer_id:[0-9]+}/share/{share_id:[0-9]+}', function ($request, $response, array $args) {
        global $t;

        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["printer_id"]);
        $share_id = intval($args["share_id"]);

        $result = $db->query("SELECT `users`.* FROM `users`
        WHERE `users`.`user_id`=$share_id;"
        );
        if ($result->num_rows != 1) {
            $row_share = ["language" => "en"];
        } else {
            $row_share = $result->fetch_assoc();
        }
        
        $result = $db->query("SELECT `user_printer`.*, `printers`.`friendly_name`, `printers`.`owner_id`, `users`.`display_name` as `owner_name` FROM `user_printer`
        JOIN `printers` ON
            `user_printer`.`printer_id`=`printers`.`printer_id`
        JOIN `users` ON
            `printers`.`owner_id`=`users`.`user_id`
        WHERE (`printers`.`owner_id`=$user_id OR `user_printer`.`user_id`=$user_id) AND `user_printer`.`printer_id`=$printer_id AND `user_printer`.`user_id`=$share_id;"
        );
        
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();

            $result = $db->query("DELETE FROM `user_printer` WHERE `user_printer`.`user_id`=$share_id AND `user_printer`.`printer_id`=$printer_id AND `user_printer`.`owner`=0;");
            if (!$result) {
                throw new HttpInternalServerErrorException($request, $t->t("Database error"));
            }
            
            if ($user_id == intval($row["owner_id"])) {
                $t->setLanguage($row_share["language"]);
                $title = $db->real_escape_string($t->t('Printer sharing stopped'));
                $message = $db->real_escape_string($t->t('%s stopped sharing the printer "%s" with you', [$row["owner_name"], $row["friendly_name"]]));
                $t->setLanguage($request->getAttribute("request_language"));
                
                $db->query("INSERT INTO `notifications`
                (`user_id`, `title`, `message`, `class`, `icon`) VALUES 
                (".$share_id.",'$title','$message','bg-warning','arrow-undo-outline');"
                );
            }

            return $response->withStatus(204);
        } else {
            throw new HttpNotFoundException($request, $t->t("The item you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('printer-deleteshare');
    
    $group->put('/{printer_id:[0-9]+}/public', function ($request, $response, array $args) {
        global $t;

        $db = Databases::db();
        $owner_id = $request->getAttribute("user_id");

        $printer_id = intval($args["printer_id"]);
        
        $result = $db->query("SELECT `printers`.* FROM `printers`
        WHERE `printers`.`owner_id`=$owner_id AND `printers`.`printer_id`=$printer_id;"
        );
        
        if ($result->num_rows == 1) {
            $result = $db->query("SELECT `printer_public`.* FROM `printer_public`
            WHERE `printer_public`.`printer_id`=$printer_id;"
            );
            if ($result->num_rows == 1) {
                $row = $result->fetch_assoc();

                $public_id = $row["public_id"];
                $created_at = $row["created_at"];
                $http_code = 200;
            } else {
                $data = random_bytes(16);
                $public_id = strtoupper(vsprintf('%s', str_split(bin2hex($data), 8)));
                $created_at = date("Y-m-d H:i:s");
                $http_code = 201;

                $result = $db->query("INSERT INTO `printer_public`
                    (`printer_id`, `public_id`) VALUES 
                    ($printer_id,'$public_id');"
                );
                if (!$result) {
                    throw new HttpInternalServerErrorException($request, $t->t("Database error"));
                }
            }

            $output = ["printer_id" => $printer_id, "public_id" => $public_id, "created_at" => $created_at];

            $json = json_encode($output);
            $response->getBody()->write($json);
            return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus($http_code);
        } else {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('printer-addpublic');

    $group->get('/{printer_id:[0-9]+}/public', function ($request, $response, array $args) {
        global $t;

        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["printer_id"]);
        
        $result = $db->query("SELECT `printers`.*, `users`.`display_name`, `printer_public`.`public_id` FROM `user_printer`
        JOIN `printers` ON
            `user_printer`.`printer_id`=`printers`.`printer_id`
        LEFT JOIN `printer_public` ON
            `user_printer`.`printer_id`=`printer_public`.`printer_id`
        JOIN `users` ON
            `printers`.`owner_id`=`users`.`user_id`
        WHERE `user_printer`.`user_id`=$user_id AND `user_printer`.`printer_id`=$printer_id AND `printer_public`.`public_id` IS NOT NULL;"
        );
        
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            $output = ["printer_id" => $printer_id, "public_id" => $row["public_id"], "created_at" => $row["created_at"]];

            
            if (!empty($request->getQueryParam("printcode")) && $request->getQueryParam("printcode")) {
                $public_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/public/$row[public_id]";
                $png = Bon\System::publicLink($user_id, $row["friendly_name"], $row["display_name"], $public_link);

                $deviceli = new Deviceli;
                $printed = $deviceli->printImage($row["printer_uri"], $png, "image/png");
                $output["printed"] = $printed;
                
                if ($printed) {
                    $result = $db->query("INSERT INTO `print_log`
                        (`user_id`, `printer_id`, `printed`) VALUES 
                        ($user_id, $printer_id,'printer_public_code');"
                    );
                    if (!$result) {
                        throw new HttpInternalServerErrorException($request, $t->t("Database error"));
                    }
                }
            }

            $json = json_encode($output);
            $response->getBody()->write($json);
            return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(200);
        } else {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found or is not public."));
        }
    })->setName('printer-getpublicbyid');

    $group->delete('/{printer_id:[0-9]+}/public', function ($request, $response, array $args) {
        global $t;

        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        $printer_id = intval($args["printer_id"]);
        
        $result = $db->query("SELECT `printer_public`.*,`printers`.`owner_id` FROM `printer_public`
        JOIN `printers` ON
            `printer_public`.`printer_id`=`printers`.`printer_id`
        WHERE `printers`.`owner_id`=$user_id AND `printer_public`.`printer_id`=$printer_id;"
        );
        
        if ($result->num_rows == 1) {
            $result = $db->query("DELETE FROM `printer_public` WHERE `printer_public`.`printer_id`=$printer_id;");
            if (!$result) {
                throw new HttpInternalServerErrorException($request, $t->t("Database error"));
            }

            return $response->withStatus(204);
        } else {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('printer-deletepublic');
})->add($mw_force_login);