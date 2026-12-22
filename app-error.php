<?php
define("LOGIN_REQUIRED", false);
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

    $status = (isset($_GET["status"])) ? $_GET["status"] : 500;
    switch($status){
        case 400:
        define("TITLE", "Falsche Anforderung an den Server");
        $message = "<p>Die Anforderung welche von Ihnen an den Server gestellt wurde kann so nicht verarbeitet werden.</p>";
        break;
    case 401:
    case 403:
        define("TITLE", "Keine Berechtigung");
        $message = "<p>Sie haben nicht die Berechtigung die von Ihnen aufgerufene Seite zu öffnen.</p>";
        break;
    case 404:
        define("TITLE", "Seite nicht gefunden");
        $message = "<p>Die von Ihnen aufgerufene Seite wurde nicht gefunden.</p><p>Eventuell gibt es diese Seite nicht mehr.</p>";
        break;
    case 500:
    case 503:
        define("TITLE", "Serverfehler");
        $message = "<p>Es gibt zur Zeit leider ein Problem mit unserem Webserver, bitte probieren Sie es später erneut.</p>";
        break;
    default:
        define("TITLE", "Fehler");
        $message = "<p>Leider stehen uns zur Zeit keine näheren Informationen über den Fehler zur Verfügung.</p>";
    }

    define("SHOW_BOTTOM_MENU", false);
    define("SHOW_SIDEBAR_MENU", false);
    define("GO_BACK", true);
    require_once "functions/header.php";
?>

    <main id="page">
        <div class="section message-page">
            <h1><?php echo intval($status); ?></h1>
            <h2><?php echo TITLE; ?></h2>
            <?php echo $message; ?>
            <button type="button" class="btn btn-outline-primary go-back">Zurück</button>
            <button type="button" class="btn btn-primary" onclick="location.reload()">Erneut versuchen</button>
        </div>
    </main>
<?php
    require_once "functions/footer.php";
?>
