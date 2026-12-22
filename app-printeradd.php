<?php
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

$cl = new Checklogin();

use DElfimov\Translate\Translate;
use DElfimov\Translate\Loader\PhpFilesLoader;
$t = new Translate(
    new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
    ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
);
$t->setLanguage($_SESSION["User_Language"]);

define("SHOW_BOTTOM_MENU", false);
define("SHOW_SIDEBAR_MENU", false);
define("GO_BACK", true);
require_once "functions/header.php";
?>

    <div id="page">

        <div class="section mt-3 text-center">
            <h1><?php echo $t->t("Add Printer"); ?></h1>
        </div>
        <div class="section mb-5 p-3">
            <form>
                <div class="card">
                    <div class="card-body">
                        <div class="form-group">
                            <div>
                                <label class="label" for="displayname"><?php echo $t->t("Displayname"); ?></label>
                                <input type="text" class="form-control" id="displayname" placeholder="Printiboy" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <div>
                                <label class="label" for="printeruri"><?php echo $t->t("Printer URL"); ?></label>
                                <input type="text" class="form-control" id="printeruri" placeholder="https://device.li/xxxxxxxxxxxxxxx" required>
                            </div>
                        </div>       
                    </div>
                </div>



                <div class="form-buttons">
                    <button type="button" id="addButton" class="btn btn-primary btn-block btn-lg"><?php echo $t->t("Add"); ?></button>
                    <a href="/app-printers.php" id="nextButton" class="btn btn-success btn-block btn-lg d-none"><?php echo $t->t("Next"); ?></a>
                </div>

            </form>
        </div>

    </div>

<?php
    require_once "functions/footer.php";
?>
<script>

    function disableInputs(disable){
        if(disable){
            $("input").attr("readonly", "readonly");
            $("#addButton").removeClass("btn-primary").addClass("btn-secondary").attr("disabled", "disabled")
            .html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>');
        }else{
            $("input").removeAttr("readonly");
            $("#addButton").removeClass("btn-secondary").addClass("btn-primary").removeAttr("disabled")
            .html('<?php echo $t->t("Add"); ?>');
        }
    }

    $("input[required]").focus(function() {
        $(this).removeClass("border-danger text-danger");
    });

    function checkInputs(){
        let nok = false;
        $("input[required]").each(function(){
            if($(this).val() == ""){
                $(this).addClass("border-danger text-danger");
                $(this).select();
                nok = true;
            }
        });

        return nok;
    }

    $(document).ready(function() {
        $("#addButton").click(function (event) {
            $("input").blur();

            if(checkInputs()){
                return;
            }
            disableInputs(true);

            $.post( "/api/printer/", {friendly_name: $("#displayname").val(), printer_uri: $("#printeruri").val()}, function(data){
                $.get( "/api/printer/"+data.printer_id+"/printcode", function(data){
                    if(data.verification_code_printed){
                        $("body").toastbox({
                            position: "center",
                            icon: "checkmark-circle-outline",
                            icon_class: "text-success",
                            taptoclose: true,
                            autoclose: 2000,
                            closebtn: false,
                            text: "<?php echo $t->t("Added"); ?>"
                        });
                        $("#addButton").addClass("d-none");
                        $("#nextButton").removeClass("d-none").attr("href", "/verify/"+data.printer_id);
                    }else{
                        disableInputs(false);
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
                    disableInputs(false);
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
        });
    });
</script>