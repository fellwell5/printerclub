<?php
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

$cl = new Checklogin();
$db = Databases::db();

use DElfimov\Translate\Translate;
use DElfimov\Translate\Loader\PhpFilesLoader;
$t = new Translate(
    new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
    ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
);
$t->setLanguage($_SESSION["User_Language"]);

$user_id = intval($_SESSION["user_id"]);
$printer_id = intval($_GET["id"]);

$result = $db->query("SELECT `printers`.*, `printer_verification`.`verification_code` FROM `user_printer`
    JOIN `printers` ON
        `user_printer`.`printer_id`=`printers`.`printer_id`
    JOIN `printer_verification` ON
        `user_printer`.`printer_id`=`printer_verification`.`printer_id`
    WHERE `user_printer`.`user_id`=$user_id AND `user_printer`.`printer_id`=$printer_id;"
);

if ($result->num_rows != 1) {
    $_SESSION["alert"] = [];
    $_SESSION["alert"]["set"] = true;
    $_SESSION["alert"]["type"] = "danger";
    $_SESSION["alert"]["title"] = $t->t("Error")."!";
    $_SESSION["alert"]["text"] = $t->t("The printer you searched for was not found.")."<br>".$t->t("Do you have permissions to view this printer?");
    header("Location: ../app-printers.php");
    exit();
}

$printer_row = $result->fetch_assoc();

define("SHOW_SIDEBAR_MENU", false);
define("SHOW_BOTTOM_MENU", false);
define("GO_BACK", true);
require_once "functions/header.php";

if($printer_row["verified"]){
?>
<div id="page">

<div class="section">
    <div class="message-page mt-5 mb-5">
        <div class="round-icon mb-4 bg-success">
            <ion-icon name="checkmark-outline"></ion-icon>
        </div>
        <h2 class="mb-3"><?php echo $t->t("Verified"); ?></h2>
        <p><?php echo $t->t("Printer is already verified"); ?></p>
    </div>
</div>

</div>
<?php
    require_once "functions/footer.php";
    exit();
}
?>
    <div id="page">

        <div class="section mt-3 text-center">
            <h1><?php echo $t->t("Enter verification code"); ?></h1>
            <h4><?php echo $t->t("Enter the 7 digit verification code which has been printed on your printer"); ?></h4>
        </div>
        <div class="section mb-5 p-3">
            <div class="code-row">
                <input type="text" class="form-control verification-input" id="code1" placeholder="•••" maxlength="3" autocomplete="off" aria-label="1">
                <span>-</span>
                <input type="text" class="form-control verification-input" id="code2" placeholder="•••" maxlength="3" autocomplete="off" aria-label="2">
            </div>
            <div class="section mt-3 text-center">
                <p><a href="#" id="resendVerification"><?php echo $t->t("Resend verification code"); ?>?</a></p>
            </div>

            <div class="form-buttons">
                <button type="button" id="verifyButton" class="btn btn-primary btn-block btn-lg"><?php echo $t->t("Verify"); ?></button>
                <a href="/app-printers.php" id="nextButton" class="btn btn-success btn-block btn-lg d-none"><?php echo $t->t("Next"); ?></a>
            </div>
        </div>

    </div>

<?php
    require_once "functions/footer.php";
?>
<script>
    const printer_id = <?php echo $printer_id; ?>;

    function disableInputs(disable){
        if(disable){
            $("#verifyButton").removeClass("btn-primary").addClass("btn-secondary").attr("disabled", "disabled")
            .html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>');
            $(".verification-input").attr("readonly", "readonly");
        }else{
            $("#verifyButton").removeClass("btn-secondary").addClass("btn-primary").removeAttr("disabled")
            .html('<?php echo $t->t("Verify"); ?>');
            $(".verification-input").removeAttr("readonly");
        }
    }

    function verifyCode(){
        disableInputs(true);
        const code = $("#code1").val()+"-"+$("#code2").val();

        if(!code.match(/^[a-zA-Z0-9]{3}-[[a-zA-Z0-9]{3}$/)){
            disableInputs(false);

            $("body").toastbox({
                position: "center",
                icon: "close-circle-outline",
                icon_class: "text-danger",
                text: "<?php echo $t->t("Your verification code is not correct"); ?>"
            });

            return;
        }
        $.post( "/api/printer/"+printer_id+"/verify", {verification_code: code}, function(data){
            $("body").toastbox({
                position: "center",
                icon: "checkmark-circle-outline",
                icon_class: "text-success",
                taptoclose: true,
                autoclose: 2000,
                closebtn: false,
                text: "<?php echo $t->t("Verified"); ?>"
            });

            $("#verifyButton").addClass("d-none");
            $("#nextButton").removeClass("d-none");
        }, "json")
        .fail(function(xhr) {
            disableInputs(false);
            $("#code1,#code2").val("");
            $("#code1").select();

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
    };

    $(document).ready(function() {
        $("#code1").on("keyup", function() {
            var maxLength = $(this).attr("maxlength");
            if(maxLength == $(this).val().length) {
                $("#code2").select();
            }
        });

        $("#code2").on("keyup", function() {
            var maxLength = $(this).attr("maxlength");
            if(maxLength == $(this).val().length) {
                verifyCode();
                $("#code2").blur();
            }
        });

        $("#verifyButton").click(function(){
            verifyCode();
            $("#code2").blur();
        });

        $("#resendVerification").click(function (event) {
            event.preventDefault();
            if($(this).is("[disabled]")){
                return;
            }
            $(this).addClass("text-secondary").attr("disabled", "disabled");
            setTimeout(function(){
                $("#resendVerification").removeClass("text-secondary").removeAttr("disabled");
            }, 10000);

            $.get( "/api/printer/"+printer_id+"/printcode", function(data){
                if(data.verification_code_printed){
                    $("body").toastbox({
                        position: "center",
                        icon: "checkmark-circle-outline",
                        icon_class: "text-success",
                        taptoclose: true,
                        autoclose: 2000,
                        closebtn: false,
                        text: "<?php echo $t->t("Printjob has been started"); ?>"
                    });
                }else{
                    $("body").toastbox({
                        position: "center",
                        icon: "close-circle-outline",
                        icon_class: "text-danger",
                        taptoclose: true,
                        autoclose: 2000,
                        closebtn: false,
                        text: "<?php echo $t->t("Printjob couldn't been started"); ?>"
                    });
                }
            }, "json")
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
        });
    });
</script>