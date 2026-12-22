<?php
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

use DElfimov\Translate\Translate;
use DElfimov\Translate\Loader\PhpFilesLoader;

$cl = new Checklogin;

$t = new Translate(
    new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
    ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
);
$language = $t->getLanguage(true);
$_SESSION["User_Language"] = $language;

$db = Databases::db();

$userInfo = $cl->userInfo;

$auth0_sub = $db->real_escape_string($userInfo["sub"]);

$email = $db->real_escape_string($userInfo["email"]);
$name = $db->real_escape_string($userInfo["name"]);
$display_name = (array_key_exists("given_name", $userInfo)) ? $db->real_escape_string($userInfo["given_name"]) : $name;
$picture = $db->real_escape_string($userInfo["picture"]);

$result = $db->query("SELECT * FROM `users` WHERE `auth0_sub` = '$auth0_sub';");
if ($result->num_rows != 1) {
    $db->query("INSERT INTO `users`
    (`email`, `auth0_sub`, `name`, `display_name`, `profile_picture`, `language`) VALUES 
    ('$email','$auth0_sub','$name','$display_name','$picture','$language');"
    );

    $user_id = $db->insert_id;
    
    $title = $db->real_escape_string($t->t('welcome_notification_title'));
    $message = $db->real_escape_string($t->t('welcome_notification_message'));
    
    $db->query("INSERT INTO `notifications`
    (`user_id`, `title`, `message`, `class`, `icon`) VALUES 
    (".$user_id.",'$title','$message','bg-success','happy-outline');"
    );
} else {
    $row = $result->fetch_assoc();
    if ($email != $row["email"] || $name != $row["name"] || $picture != $row["profile_picture"]) {
        
        $db->query(
            "UPDATE `users` SET `email`='$email',`name`='$name',`profile_picture`='$picture' WHERE `user_id`=".$row["user_id"].";"
        );
    }
    $user_id = $row["user_id"];
    // The language chosen in the settings wins over the one of the browser, prints use it too
    $_SESSION["User_Language"] = $row["language"] ?: $language;
}

session_regenerate_id(true);
$_SESSION["user_id"] = intval($user_id);

header("Location: /app-index.php");
exit();