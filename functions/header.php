<?php
    $installation_name = ($_ENV["ENVIRONMENT"] == "development" || $_ENV["ENVIRONMENT"] == "staging") ? $_ENV["Installation_Name"] : "Printerclub";
    $page_title = defined("TITLE") ? TITLE." - $installation_name" : "$installation_name";

    $ignore_login = (defined("LOGIN_REQUIRED") && !LOGIN_REQUIRED);
    $cl = new Checklogin($ignore_login);

    $db = Databases::db();

    use DElfimov\Translate\Translate;
    use DElfimov\Translate\Loader\PhpFilesLoader;
    $t = new Translate(
        new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
        ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
    );
    $t->setLanguage($_SESSION["User_Language"]);

    $window_printerclub = [
        "user_id" => (isset($_SESSION["user_id"]) ? $_SESSION["user_id"] : null),
        "texts" => (object) Bon\Lang::texts(),
        "intl" => [
            "loadMore" => $t->t("Load more"),
            "noMoreEntries" => $t->t("No more entries"),
            "guest" => $t->t("Guest")
        ]
    ];
?>
<!doctype html>
<html lang="<?php echo $_SESSION["User_Language"]; ?>">
<head>
    <meta charset="utf-8">
    <title><?php echo e($page_title); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#ffcb2e" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#20232c" media="(prefers-color-scheme: dark)">
    <meta name="description" content="Printerclub is a site where you can let your little printer print interesting things for your daily use.">
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="/assets/css/lib/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="icon" type="image/svg+xml" href="/assets/img/logo.svg">
    <link rel="apple-touch-icon" href="/assets/img/logo-icon.png">
    <script>
        window.printerclub = <?php echo js($window_printerclub); ?>;
    </script>
</head>
<body>
    <header class="topbar">
        <?php if (defined("GO_BACK") && GO_BACK) { ?>
            <button type="button" class="topbar-button go-back" aria-label="<?php echo e(tr("Zurück")); ?>"><ion-icon name="chevron-back-outline"></ion-icon></button>
        <?php } else { ?>
            <button type="button" class="topbar-button" data-toggle="modal" data-target="#menuPanel" aria-label="<?php echo e(tr("Menü")); ?>"><ion-icon name="menu-outline"></ion-icon></button>
        <?php } ?>
        <a href="/app-index.php" class="topbar-name"><img src="/assets/img/logo.svg" alt="" width="34" height="34"> printerclub</a>
        <?php if ($cl->isLoggedIn()) {
            $display_name = $db->query("SELECT `display_name` FROM `users` WHERE `user_id`=".intval($_SESSION["user_id"]).";")->fetch_assoc()["display_name"] ?? "";
            $display_name = trim($display_name) !== "" ? $display_name : $cl->userInfo["name"];
            $unread = $db->query("SELECT COUNT(*) AS `unread` FROM `notifications` WHERE `user_id`=".intval($_SESSION["user_id"])." AND `read`=0;")->fetch_assoc()["unread"];
            ?>
            <a href="/app-notifications.php" class="topbar-button" aria-label="<?php echo e(tr("Benachrichtigungen")); ?>">
                <ion-icon name="notifications-outline"></ion-icon>
                <?php if ($unread > 0) { ?><span class="badge badge-danger"><?php echo intval($unread); ?></span><?php } ?>
            </a>
            <a href="/app-settings.php" class="topbar-button" aria-label="<?php echo e($t->t("Settings")); ?>"><?php echo avatar($display_name, $cl->userInfo["picture"] ?? null); ?></a>
        <?php } ?>
    </header>
