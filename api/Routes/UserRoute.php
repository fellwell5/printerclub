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


$app->group('/user', function (RouteCollectorProxy $group) {
    global $mw_force_login;
    $group->get('[/]', function ($request, $response, array $args) {
        $json = json_encode(["message" => "naaa, it's better when you don't view all the users... try /user/me"]);
        $response->getBody()->write($json);
        return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(200);
    })->setName('user');

    
    $group->get('/me', function ($request, $response, array $args) {
        $user_id = $request->getAttribute("user_id");
        return $response->withRedirect('/api/user/'.$user_id);
    })->setName('user-me');
    
    $group->get('/{id:[0-9]+}', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");
        if ($user_id != intval($args["id"])) {
            throw new HttpNotFoundException($request, $t->t("The item you searched for was not found.")."\n".$t->t("Do you have permissions to view this item?"));
        }

        $result = $db->query("SELECT `users`.* FROM `users`
            WHERE `users`.`user_id`=$user_id;"
        );
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();

            $json = json_encode($row);
            $response->getBody()->write($json);
            return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(200);
        } else {
            throw new HttpNotFoundException($request, $t->t("The item you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('user-getbyid');
    
    $group->get('/find', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();

        $email = $request->getQueryParam("email");
        if (empty($email) || !is_string($email)) {
            throw new HttpBadRequestException($request, "Required query field email is empty or not set.");
        }
        $email = $db->real_escape_string($email);

        // Only what is needed to share a printer, never the whole record
        $result = $db->query("SELECT `user_id`, `display_name`, `profile_picture` FROM `users` WHERE `email` = '$email';");
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();

            $json = json_encode($row);
            $response->getBody()->write($json);
            return $response
                    ->withHeader('Content-Type', 'application/json')
                    ->withStatus(200);
        } else {
            throw new HttpNotFoundException($request, $t->t("The item you searched for was not found."));
        }
    })->setName('user-find');

    $group->put('/{id:[0-9]+}', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");
        if ($user_id != intval($args["id"])) {
            throw new HttpNotFoundException($request, $t->t("The item you searched for was not found.")."\n".$t->t("Do you have permissions to view this item?"));
        }

        $fields = [];

        $params = (array) $request->getParsedBody();
        if (!empty($params["display_name"])) {
            $fields["display_name"] = $db->real_escape_string($params["display_name"]);
        }
        if (!empty($params["language"])) {
            $fields["language"] = $db->real_escape_string($params["language"]);
        }
        if (!empty($params["profile_picture"])) {
            $fields["profile_picture"] = $db->real_escape_string($params["profile_picture"]);
        }
        
        $query = "UPDATE `users` SET";
        $comma = " ";
        foreach($fields as $key => $val) {
            if(!empty($val)) {
                $query .= $comma."`".$key."` = '".trim($val)."'";
                $comma = ", ";
            }
        }
        $query .= " WHERE `users`.`user_id` = $user_id;";

        $result = $db->query($query);
        if ($result) {
            return $response->withStatus(204);
        } else {
            throw new HttpInternalServerErrorException($request, $t->t("Database Error"));
        }
    })->setName('user-putbyid');

    $group->delete('/{id:[0-9]+}', function ($request, $response, array $args) {
        global $t;
        
        $db = Databases::db();
        $user_id = $request->getAttribute("user_id");

        if ($user_id != intval($args["id"])) {
            throw new HttpNotFoundException($request, $t->t("The item you searched for was not found.")."\n".$t->t("Do you have permissions to view this item?"));
        }
        
        $result = $db->query("SELECT `users`.* FROM `users` WHERE `users`.`user_id`=$user_id;");
        
        if ($result->num_rows == 1) {
            $result = $db->query("DELETE FROM `users` WHERE `users`.`user_id`=$user_id;");
            if ($result) {
                return $response->withStatus(204);
            } else {
                throw new HttpInternalServerErrorException($request, $db->error);
                throw new HttpInternalServerErrorException($request, $t->t("Database error"));
            }

        } else {
            throw new HttpNotFoundException($request, $t->t("The printer you searched for was not found.")."\n".$t->t("Do you have permissions to view this printer?"));
        }
    })->setName('user-deletebyid');
})->add($mw_force_login);