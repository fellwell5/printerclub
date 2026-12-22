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
                        <fieldset class="form-group">
                            <legend class="label"><?php echo e(tr("Wie ist der Drucker verbunden?")); ?></legend>
                            <div class="custom-control custom-radio mb-1">
                                <input type="radio" class="custom-control-input" name="connection" id="viaDeviceli" value="deviceli" checked>
                                <label class="custom-control-label" for="viaDeviceli"><?php echo e(tr("Über device.li")); ?></label>
                            </div>
                            <div class="custom-control custom-radio">
                                <input type="radio" class="custom-control-input" name="connection" id="viaDirect" value="direct">
                                <label class="custom-control-label" for="viaDirect"><?php echo e(tr("Direkt mit printerclub")); ?></label>
                            </div>
                        </fieldset>
                        <div class="form-group" id="deviceliField">
                            <label class="label" for="printeruri"><?php echo $t->t("Printer URL"); ?></label>
                            <input type="url" class="form-control" id="printeruri" placeholder="https://device.li/xxxxxxxxxxxxxxx">
                        </div>
                        <div class="form-group d-none" id="directField">
                            <label class="label" for="paircode"><?php echo e(tr("Code vom Ausdruck")); ?></label>
                            <input type="text" class="form-control" id="paircode" placeholder="ABCD-2345" maxlength="9" autocomplete="off" autocapitalize="characters" spellcheck="false">
                            <div class="small mt-2">
                                <?php echo e(tr("Der Code kommt aus dem Drucker, sobald das Programm am Raspberry Pi zum ersten Mal läuft.")); ?>
                                <a href="https://github.com/fellwell5/printerclub/tree/main/device" target="_blank" rel="noopener"><?php echo e(tr("Zur Anleitung")); ?></a>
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

    function showConnection(){
        const direct = $("#viaDirect").prop("checked");
        $("#directField").toggleClass("d-none", !direct);
        $("#deviceliField").toggleClass("d-none", direct);
        $("#paircode").prop("required", direct);
        $("#printeruri").prop("required", !direct);
    }

    function showToast(good, text){
        $("body").toastbox({
            position: "center",
            icon: good ? "checkmark-circle-outline" : "close-circle-outline",
            icon_class: good ? "text-success" : "text-danger",
            taptoclose: true,
            autoclose: good ? 2000 : 4000,
            closebtn: false,
            text: text
        });
    }

    function addDirect(){
        $.post("/api/printer/direct", {friendly_name: $("#displayname").val(), code: $("#paircode").val()}, function(){
            showToast(true, <?php echo js(tr("Verbunden. Gleich kommt ein Gruß aus dem Drucker.")); ?>);
            $("#addButton").addClass("d-none");
            $("#nextButton").removeClass("d-none");
        }, "json").fail(function(xhr){
            disableInputs(false);
            showToast(false, xhr.responseJSON?.error?.description ?? <?php echo js(tr("Das hat nicht geklappt.")); ?>);
        });
    }

    $("input").focus(function() {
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
        $("input[name=connection]").change(showConnection);
        showConnection();
        $("#addButton").click(function (event) {
            $("input").blur();

            if(checkInputs()){
                return;
            }
            disableInputs(true);

            if($("#viaDirect").prop("checked")){
                addDirect();
                return;
            }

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