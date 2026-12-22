<?php
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

$db = Databases::db();

if (!empty($_GET["id"])) {
    $id = intval($_GET["id"]);

    $result = $db->query("UPDATE `notifications` SET `read`=1 WHERE `notification_id`=$id AND `user_id` = ".$_SESSION["user_id"].";");
}

header("Location: ../app-notifications.php");
exit();