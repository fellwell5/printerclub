<?php
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

$cl = new Checklogin(); // Sends guests to the login before the query needs their id

$db = Databases::db();
$result = $db->query(
    "SELECT `users`.* FROM `users`
    WHERE `user_id`=".$_SESSION["user_id"].";"
);
$user_row = $result->fetch_assoc();

if(isset($_GET["lang_changed"])){
    $_SESSION["User_Language"] = $user_row["language"];
    header("Location: app-settings.php");
    exit();
}

require_once "functions/header.php";

use DElfimov\Translate\Translate;
use DElfimov\Translate\Loader\PhpFilesLoader;
$t = new Translate(
    new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
    ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
);
$t->setLanguage($_SESSION["User_Language"]);
?>

    <link rel="stylesheet" href="/assets/css/bons.css">
    <div id="page">
        
        <div class="section mt-4 text-center">
            <div>
                <img src="<?php echo e($cl->userInfo["picture"]); ?>" alt="<?php echo e($cl->userInfo["name"]); ?>">
            </div>
            <?php
                if (!empty($_SESSION["alert"]["set"])) {
                    echo "<div class='alert alert-".$_SESSION["alert"]["type"]." mb-1 alert-dismissable' role='alert'>";
                    echo "<button type='button' class='close' data-dismiss='alert' aria-label='Schließen'>";
                    echo "<ion-icon name='close-outline'></ion-icon>";
                    echo "</button>";
                    echo "<strong>".$_SESSION["alert"]["title"]."</strong> ".$_SESSION["alert"]["text"];
                    echo "</div>";
                    if (!empty($_SESSION["alert"]["console"])) {
                        $console = str_replace("'", "\'", $_SESSION["alert"]["console"]);
                        echo "<script>console.log('@@@ Fehlermeldung ".date("d.m.Y H:i:s")." @@@ ".$console."');</script>";
                    }
                    $_SESSION["alert"] = [];
                }
            ?>
        </div>


        <div class="list-title mt-2"><?php echo $t->t("Profile"); ?>-<?php echo $t->t("Settings"); ?></div>
        <ul class="menu-list">
            <li>
                <a href="#" class="menu-item" data-toggle="modal" data-target="#changeDisplaynameDialog">
                    <div class="menu-text">
                        <div><?php echo $t->t("Displayname"); ?></div>
                        <span class="text-muted" id="DisplaynameSpan"><?php
                            echo e($user_row["display_name"]);
                        ?></span>
                    </div>
                </a>
            </li>
            <div class="modal fade" id="changeDisplaynameDialog" data-backdrop="static" tabindex="-1" role="dialog">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title text-primary"><?php echo $t->t("Change Displayname"); ?></h5>
                        </div>
                        <form>
                            <div class="modal-body text-left mb-3">

                                <div class="form-group">
                                    <div>
                                        <label class="label" for="text1"><?php echo $t->t("Displayname"); ?></label>
                                        <input type="text" class="form-control" id="changeDisplaynameText" value="<?php echo e($user_row["display_name"]); ?>">
                                    </div>
                                </div>

                            </div>
                            <div class="modal-footer">
                                <div>
                                    <button type="button" class="btn btn-link text-secondary" data-dismiss="modal"><?php echo $t->t("Cancel"); ?></button>
                                    <button type="button" class="btn btn-link text-primary" id="changeDisplaynameButton"><?php echo $t->t("Change"); ?></button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <li>
                <div class="menu-item">
                    <div class="menu-text">
                        <div><?php echo $t->t("E-Mail Address"); ?></div>
                        <span class="text-muted"><?php echo e($user_row["email"]); ?></span>
                    </div>
                </div>
            </li>
            <li>
                <a href="#" class="menu-item" data-toggle="modal" data-target="#changeLanguageSheet">
                    <div class="menu-text">
                        <div><?php echo $t->t("Default")." ".$t->t("Language"); ?></div>
                        <span class="text-muted"><?php echo locale_get_display_name($user_row["language"], $user_row["language"]); ?></span>
                    </div>
                </a>
            </li>
            <script>
                function changeLanguage(lang){
                    if(lang == ""){
                        return;
                    }

                    $.ajax({
                        dataType: "json" ,
                        url: "/api/user/"+window.printerclub.user_id,
                        type: 'PUT',
                        data: {
                            language: lang
                        },
                        success: function() {
                            location.href = "app-settings.php?lang_changed";
                        }
                    })
                    .fail(function(xhr) {
                        json = xhr.responseJSON;

                        $("body").toastbox({
                            position: "center",
                            icon: "close-circle-outline",
                            icon_class: "text-danger",
                            taptoclose: true,
                            autoclose: 2000,
                            closebtn: false,
                            text: json.error.description
                        });
                    });
                }
            </script>
            <div class="modal fade sheet" id="changeLanguageSheet" tabindex="-1" role="dialog">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><?php echo $t->t("Change Language"); ?></h5>
                        </div>
                        <div class="modal-body">
                            <ul class="sheet-list">
                                <?php
                                    $available_languages = explode("|", $_ENV["AVAILABALE_LANGUAGE"]);
                                    sort($available_languages);
                                    foreach($available_languages as $lang){
                                        ?>
                                            <li>
                                                <a href="javascript:changeLanguage('<?php echo $lang; ?>');" class="btn sheet-item">
                                                    <span><?php
                                                    echo "<ion-icon name=\"".(($lang == $user_row["language"]) ?
                                                    "radio-button-on-outline":"radio-button-off-outline")."\"></ion-icon>";
                                                    echo locale_get_display_name($lang, $lang);
                                                    ?></span>
                                                </a>
                                            </li>
                                        <?php
                                    }
                                ?>
                                <li class="sheet-divider"></li>
                                <li>
                                    <a href="#" class="btn sheet-item text-primary" data-dismiss="modal">
                                        <span><?php echo $t->t("Cancel"); ?></span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </ul>

        <div class="list-title mt-2" id="kalender"><?php echo e(tr("Kalender für deine Bons")); ?></div>
        <div class="section mb-3"><div class="card"><div class="card-body">
            <ul id="calendarList" class="list-unstyled mb-2"></ul>
            <form id="calendarForm">
                <div class="form-group">
                    <label class="label" for="calendarName"><?php echo e(tr("Name")); ?></label>
                    <input id="calendarName" class="form-control" maxlength="40" placeholder="<?php echo e(tr("Privat, Arbeit, Familie …")); ?>" required>
                </div>
                <div class="form-group">
                    <label class="label" for="calendarUrl"><?php echo e(tr("Geheime iCal-Adresse")); ?></label>
                    <input id="calendarUrl" class="form-control" maxlength="2000" autocomplete="off" placeholder="https://…/basic.ics" required>
                </div>
                <p class="text-muted"><?php echo e(tr("In Google Kalender: Einstellungen, dein Kalender, „Privatadresse im iCal-Format“.")); ?></p>
                <button type="submit" id="calendarAdd" class="btn btn-primary btn-block"><?php echo e(tr("Kalender hinzufügen")); ?></button>
            </form>
            <p id="calendarState" class="mt-2 mb-0" role="status"></p>
        </div></div></div>

        <div class="list-title mt-2" id="dienste"><?php echo e(tr("Dienste verbinden")); ?></div>
        <div class="section mb-3"><div class="card"><div class="card-body">
            <h5 class="card-title">Spotify</h5>
            <p id="spotifyState" class="mb-2" role="status"></p>
            <div id="spotifySetup">
                <p class="text-muted"><?php echo e(tr("Du verwendest deine eigene Spotify-App. Dafür braucht dein Konto Spotify Premium.")); ?></p>
                <ol class="pl-3">
                    <li><?php echo e(tr("Lege im Spotify-Dashboard eine App an und wähle „Web API“:")); ?> <a href="https://developer.spotify.com/dashboard" target="_blank" rel="noopener">developer.spotify.com/dashboard</a></li>
                    <li><?php echo e(tr("Trage dort genau diese Redirect-URI ein:")); ?>
                        <input id="spotifyRedirect" class="form-control" aria-label="Redirect URI" readonly>
                        <button type="button" id="spotifyCopy" class="btn btn-outline-primary btn-sm"><?php echo e(tr("Kopieren")); ?></button></li>
                    <li><?php echo e(tr("Kopiere die Client-ID hierher. Das Client-Secret brauchst du nicht.")); ?></li>
                </ol>
                <form id="spotifyForm">
                    <div class="form-group">
                        <label class="label" for="spotifyClient"><?php echo e(tr("Client-ID")); ?></label>
                        <input id="spotifyClient" class="form-control" maxlength="64" autocomplete="off" required>
                    </div>
                    <button type="submit" id="spotifyOn" class="btn btn-primary btn-block"><?php echo e(tr("Mit Spotify verbinden")); ?></button>
                </form>
                <p class="text-muted mt-2 mb-0"><?php echo e(tr("printerclub liest nur deine Lieblingssongs.")); ?></p>
            </div>
            <button type="button" id="spotifyOff" class="btn btn-link text-danger btn-sm d-none"><?php echo e(tr("Spotify trennen")); ?></button>
        </div></div></div>

        <div class="list-title mt-2"><?php echo $t->t("Security"); ?></div>
        <ul class="menu-list mb-3">
            <?php if(substr($cl->userInfo["sub"] ?? "", 0, 5) == "auth0"){ ?>
                <li>
                    <a href="#" class="menu-item" data-toggle="modal" data-target="#changePasswordDialog">
                        <div class="menu-text">
                            <div><?php echo $t->t("Change Password"); ?></div>
                        </div>
                    </a>
                </li>
                <div class="modal fade" id="changePasswordDialog" data-backdrop="static" tabindex="-1" role="dialog">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><?php echo $t->t("Change Password"); ?></h5>
                            </div>
                            <div class="modal-body">
                                <?php echo $t->t("Do you really want to change your password?"); ?>
                            </div>
                            <div class="modal-footer">
                                <div>
                                    <button type="button" class="btn btn-link text-secondary" data-dismiss="modal"><?php echo $t->t("Cancel"); ?></button>
                                    <a href="functions/passwordchange.php" target="_blank" class="btn btn-link text-primary"><?php echo $t->t("Change"); ?></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } ?>
            <script>
                window.delete_account = false;
                function deleteAccount(){
                    if(!window.delete_account){
                        return;
                    }
                    $.ajax({
                        dataType: "json" ,
                        url: "/api/user/"+window.printerclub.user_id,
                        type: 'DELETE',
                        success: function() {
                            location.href = "app-logout.php";
                        }
                    })
                    .fail(function(xhr) {
                        json = xhr.responseJSON;

                        $("body").toastbox({
                            position: "center",
                            icon: "close-circle-outline",
                            icon_class: "text-danger",
                            taptoclose: true,
                            autoclose: 2000,
                            closebtn: false,
                            text: json.error.description
                        });
                    });
                }
            </script>
            <li>
                <a href="#" class="menu-item" data-toggle="modal" data-target="#deleteAccountDialog">
                    <div class="menu-icon bg-danger">
                        <ion-icon name="trash-outline" aria-label="Konto löschen"></ion-icon>
                    </div>
                    <div class="menu-text">
                        <div class="text-danger"><?php echo $t->t('Delete Account'); ?></div>
                    </div>
                </a>
            </li>
            <div class="modal fade" id="deleteAccountDialog" data-backdrop="static" tabindex="-1" role="dialog">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title text-danger"><?php echo $t->t('Delete Account'); ?></h5>
                        </div>
                        <form>
                            <div class="modal-body text-left mb-3">

                                <div class="form-group">
                                    <div>
                                        <label class="label" for="text1"><?php echo $t->t('Confirm'); ?></label>
                                        <input type="text" class="form-control" id="deleteAccountConfirm" value="">
                                    </div>
                                    <div class="field-help"><?php echo $t->t('Enter the word "%s" and confirm the deletion of your account.', strtoupper($t->t('Delete'))); ?></div>
                                </div>

                            </div>
                            <div class="modal-footer">
                                <div>
                                    <button type="button" class="btn btn-link text-danger" id="deleteAccountButton" onclick="location.href='javascript:deleteAccount();';" disabled><?php echo $t->t('Confirm'); ?></button>
                                    <button type="button" class="btn btn-link text-primary" data-dismiss="modal"><?php echo $t->t('Cancel'); ?></button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <li>
                <a href="app-logout.php" class="menu-item">
                    <div class="menu-text">
                        <div><?php echo $t->t("Logout"); ?></div>
                    </div>
                </a>
            </li>
        </ul>
        

    </div>

<?php
  require_once "functions/footer.php";
?>
<script>
    $(document).ready(function(){

        $("#changeDisplaynameButton").click(function(){
            if($("#changeDisplaynameText").val() == ""){
                return;
            }
            
            $("#changeDisplaynameButton").attr("disabled", "disabled")
            .html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>');
            $("#changeDisplaynameText").attr("readonly", "readonly");

            $.ajax({
                dataType: "json" ,
                url: "/api/user/"+window.printerclub.user_id,
                type: 'PUT',
                data: {
                    display_name: $("#changeDisplaynameText").val()
                },
                success: function() {
                    $("#changeDisplaynameButton").removeAttr("disabled").html('<?php echo $t->t("Change"); ?>');
                    $("#changeDisplaynameText").removeAttr("readonly");
                    $('#changeDisplaynameDialog').modal('hide');
                    $("#DisplaynameSpan").text($("#changeDisplaynameText").val());
                    $("body").toastbox({
                        position: "center",
                        icon: "checkmark-circle-outline",
                        icon_class: "text-success",
                        taptoclose: true,
                        autoclose: 2000,
                        closebtn: false,
                        text: "<?php echo $t->t("Changed"); ?>"
                    });
                }
            })
            .fail(function(xhr) {
                $("#changeDisplaynameButton").removeAttr("disabled").html('<?php echo $t->t("Change"); ?>');
                $("#changeDisplaynameText").removeAttr("readonly");
                json = xhr.responseJSON;

                $("body").toastbox({
                    position: "center",
                    icon: "close-circle-outline",
                    icon_class: "text-danger",
                    taptoclose: true,
                    autoclose: 2000,
                    closebtn: false,
                    text: json.error.description
                });
            });
        });

        // Konto löschen - Funktion
        $("#deleteAccountConfirm").keyup(function(){
            //confirm with "löschen"
            if($(this).val().toLowerCase().includes("<?php echo strtolower($t->t('Delete')); ?>")){
                $(this).addClass("border-success").removeClass("border-danger");
                $("#deleteAccountButton").removeAttr("disabled");
                
                window.delete_account = true;
            }else{
                $(this).addClass("border-danger").removeClass("border-success");
                $("#deleteAccountButton").attr("disabled", "disabled");
                
                window.delete_account = false;
            }
        });
        $("#deleteAccountDialog").on("hidden.bs.modal", function (e) {
            // Reset on modal hidden
            $("#deleteAccountConfirm").val("").removeClass("border-danger border-success");
            $("#deleteAccountButton").attr("disabled", "disabled");
            
            window.delete_account = false;
        });
    });
</script>
<script src="/assets/js/common.js"></script>
<script src="/assets/js/calendars.js"></script>
<script src="/assets/js/services.js"></script>
