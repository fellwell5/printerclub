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

  define("TITLE", $t->t("Printers"));
  require_once "functions/header.php";
?>

    <div id="page">

        <div class="section mt-3">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><?php echo $t->t("Printers"); ?></h5>
                    <p class="card-text">
                      <?php echo $t->t("Here you can see all your managed and shared printers."); ?>
                    </p>
                </div>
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

        <div class="section mt-3">
          <div class="section-title"><?php echo $t->t("Printers"); ?></div>
          <a href="app-printeradd.php" class="btn btn-primary btn-block"><?php echo $t->t("Add"); ?></a>
        </div>
        <div class="section mt-3">
            <div class="card">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col"><?php echo $t->t("Displayname"); ?></th>
                                <th scope="col"><?php echo $t->t("Managed by"); ?></th>
                                <th scope="col"><?php echo tr("Verbindung"); ?></th>
                                <th scope="col"><?php echo $t->t("Verified"); ?></th>
                                <th scope="col"><?php echo $t->t("Status"); ?></th>
                                <th scope="col"></th>
                            </tr>
                        </thead>
                        <tbody>
                          <?php
                            $result = $db->query("SELECT `printers`.*, `users`.`display_name`, (SELECT COUNT(*) FROM `printer_links` WHERE `printer_links`.`printer_id`=`printers`.`printer_id` AND `printer_links`.`active`=1) AS `links` FROM `user_printer`
                              JOIN `printers` ON
                                `user_printer`.`printer_id`=`printers`.`printer_id`
                              JOIN `users` ON
                                `printers`.`owner_id`=`users`.`user_id`
                              WHERE `user_printer`.`user_id`=".$_SESSION["user_id"].";"
                            );
                            while ($row = $result->fetch_assoc()) {
                              ?>
                                <tr>
                                    <td scope="row"><?php echo "<strong>".e($row["friendly_name"])."</strong>";
                                    if ($row["owner_id"] == $_SESSION["user_id"]) {
                                      $user_printer_result = $db->query("SELECT `user_printer`.* FROM `user_printer`
                                        WHERE `user_printer`.`printer_id`=".$row["printer_id"].";"
                                      );
                                      if ($user_printer_result->num_rows > 1) {
                                          echo " <div class=\"tag openSharedPrinterSheet\" data-printerid=\"".$row["printer_id"]."\">
                                          <i class=\"tag-icon bg-warning\">
                                          <ion-icon name=\"share-social-outline\" role=\"img\"></ion-icon>
                                          </i>
                                          <span>".($user_printer_result->num_rows-1)."</span>
                                          </div>";
                                        }
                                      }?></td>
                                    <td><?php echo e($row["display_name"]);
                                    if ($row["owner_id"] == $_SESSION["user_id"]) {
                                      echo "<div class=\"tag tag-plain ml-1 mb-1\">
                                          <span>".$t->t("You")."</span>
                                      </div>";
                                    }?></td>
                                    <td><?php
                                    if (PrinterConnection::isDirect($row["printer_uri"])) {
                                      echo e(tr("Direkte Verbindung"));
                                    } elseif ($row["owner_id"] == $_SESSION["user_id"]) {
                                      echo "<a href=\"".e($row["printer_uri"])."\" target=\"_blank\" rel=\"noopener\">".e($row["printer_uri"])."</a>";
                                    } else {
                                      $printer_uri = "https://device.li/".substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyz', ceil(20/strlen($x)) )),1,20);
                                      echo "<a href=\"#\" onclick=\"return false;\" class=\"is_blurred\">".$printer_uri."</a>";
                                    }?></td>
                                    <td><?php if ($row["verified"]) {
                                        echo "<div class=\"tag\">
                                        <i class=\"tag-icon bg-success\">
                                        <ion-icon name=\"checkmark-outline\" role=\"img\"></ion-icon>
                                        </i>
                                        <span>".$t->t("Verified")."</span>
                                        </div>";
                                      } else {
                                        echo "<a href=\"/verify/".$row["printer_id"]."\"><div class=\"tag\">
                                        <i class=\"tag-icon bg-danger\">
                                        <ion-icon name=\"close-outline\" role=\"img\"></ion-icon>
                                        </i>
                                        <span>".$t->t("Verify")."</span>
                                        </div></a>";
                                    }?></td>
                                    <td><?php
                                      $status = PrinterConnection::to($row["printer_uri"])->getStatus($row["printer_uri"]);
                                      if (is_null($status)) {
                                        echo "<div class=\"tag\">
                                        <i class=\"tag-icon bg-secondary\">
                                        <ion-icon name=\"rainy-outline\" role=\"img\"></ion-icon>
                                        </i>
                                        <span>".$t->t("Not available")."</span>
                                        </div>";
                                      } elseif ($status["status"] == "online") {
                                        echo "<div class=\"tag\">
                                        <i class=\"tag-icon bg-success\">
                                        <ion-icon name=\"cloud-outline\" role=\"img\"></ion-icon>
                                        </i>
                                        <span>Online</span>
                                        </div>";
                                      } else {
                                        echo "<div class=\"tag\">
                                        <i class=\"tag-icon bg-danger\">
                                        <ion-icon name=\"cloud-offline-outline\" role=\"img\"></ion-icon>
                                        </i>
                                        <span>Offline</span>
                                        </div>";
                                    }?></td>
                                    <td><?php
                                      $own = $row["owner_id"] == $_SESSION["user_id"];
                                      echo "<button type=\"button\" class=\"btn btn-icon ".($row["links"] > 0 ? "btn-primary" : "btn-secondary")." mr-2 open_links_btn\" data-printerid=\"".$row["printer_id"]."\" aria-label=\"".e(tr("Öffentliche Links"))."\"".($own ? "" : " disabled").">
                                          <ion-icon name=\"globe-outline\"></ion-icon>
                                      </button>";
                                      if ($row["owner_id"] == $_SESSION["user_id"]) {
                                        echo "<button type=\"button\" class=\"btn btn-icon btn-warning mr-2 edit_printer_btn\" data-printerid=\"".$row["printer_id"]."\">
                                            <ion-icon name=\"create-outline\" role=\"img\" aria-label=\"".$t->t("Edit")."\"></ion-icon>
                                        </button>";
                                      } else {
                                        echo "<button class=\"btn btn-icon btn-secondary mr-2\" disabled>
                                            <ion-icon name=\"create-outline\" role=\"img\"></ion-icon>
                                        </button>";
                                      }
                                    ?>
                                    <button type="button" class="btn btn-icon btn-danger delete_printer_btn" data-printerid="<?php echo $row["printer_id"]; ?>">
                                        <ion-icon name="trash-outline" aria-label="<?php echo $t->t("Delete"); ?>"></ion-icon>
                                    </button></td>
                                </tr>
                              <?php
                                }
                              ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deletePrinterDialog" data-backdrop="static" tabindex="-1"
        role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $t->t("Delete Printer"); ?></h5>
                </div>
                <div class="modal-body">
                  <p><?php echo $t->t("Do you really want to delete that printer?"); ?></p>
                  <p><strong id="deletePrinterName"></strong></p>
                </div>
                <div class="modal-footer">
                    <div>
                        <button type="button" class="btn btn-link text-danger" id="delete_printer_confirm">
                            <ion-icon name="trash-outline"></ion-icon>
                            <?php echo $t->t("Delete"); ?>
                        </button>
                        <button type="button" class="btn btn-link text-primary" data-dismiss="modal">
                            <?php echo $t->t("Cancel"); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade sheet" id="SharedPrinterSheet" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $t->t("Shares"); ?></h5>
                </div>
                <div class="modal-body">
                    <ul class="sheet-list" id="SharedPrinterSheetUL">
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addSharedUserDialog" data-backdrop="static" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $t->t("Add User"); ?></h5>
                </div>
                <form>
                    <div class="modal-body text-left mb-3">
                        <div class="form-group">
                            <div>
                                <label class="label" for="userEmailText"><?php echo $t->t("E-Mail Address"); ?></label>
                                <input type="email" class="form-control" id="userEmailText">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <div>
                            <button type="button" class="btn btn-link text-secondary" data-dismiss="modal"><?php echo $t->t("Cancel"); ?></button>
                            <button type="button" class="btn btn-link text-primary" id="addUserPrinterBtn"><?php echo $t->t("Add"); ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade sheet" id="editPrinterSheet" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPrinterName"></h5>
                </div>
                <div class="modal-body">
                    <ul class="sheet-list">
                      <li id="changeDisplayNameBtn">
                          <a href="#" class="btn sheet-item" data-dismiss="modal" data-toggle="modal" data-target="#changeDisplaynameDialog">
                              <span><ion-icon name="text-outline"></ion-icon> <?php echo $t->t("Change Displayname"); ?></span>
                          </a>
                      </li>
                      <li class="open_links_btn" id="openLinksFromEdit" data-dismiss="modal">
                          <a href="#" class="btn sheet-item">
                              <span><ion-icon name="globe-outline"></ion-icon> <?php echo e(tr("Öffentliche Links")); ?></span>
                          </a>
                      </li>
                      <li id="openCase" data-dismiss="modal">
                          <a href="#" class="btn sheet-item">
                              <span><ion-icon name="happy-outline"></ion-icon> <?php echo e(tr("Gesicht und Knöpfe")); ?></span>
                          </a>
                      </li>
                      <li class="openSharedPrinterSheet" id="openSharedPrinterSheetFromEdit" data-dismiss="modal">
                          <a href="#" class="btn sheet-item">
                              <span><ion-icon name="person-add-outline"></ion-icon> <?php echo $t->t("Add User"); ?></span>
                          </a>
                      </li>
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
                                <input type="text" class="form-control" id="changeDisplaynameText">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <div>
                            <button type="button" class="btn btn-link text-secondary" data-dismiss="modal"><?php echo $t->t("Cancel"); ?></button>
                            <button type="button" class="btn btn-link text-primary" id="changeDisplaynameConfirm"><?php echo $t->t("Change"); ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <div class="modal fade" id="linksDialog" tabindex="-1" role="dialog" aria-labelledby="linksTitle">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="linksTitle"><?php echo e(tr("Öffentliche Links")); ?></h5>
                </div>
                <div class="modal-body">
                    <p><?php echo e(tr("Wer einen Link kennt, kann ohne Konto drucken. Gib jeder Gruppe einen eigenen, dann schaltest du bei Spam nur diesen aus.")); ?></p>
                    <ul id="linkList" class="list-unstyled"></ul>
                    <form id="linkForm">
                        <label class="label" for="linkName"><?php echo e(tr("Neuer Link für")); ?></label>
                        <input id="linkName" class="form-control mb-2" maxlength="40" placeholder="<?php echo e(tr("Discord, Freunde, Familie …")); ?>" required>
                        <button type="submit" id="linkAdd" class="btn btn-primary btn-block"><?php echo e(tr("Link erstellen")); ?></button>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal"><?php echo e(tr("Schließen")); ?></button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="caseDialog" tabindex="-1" role="dialog" aria-labelledby="caseTitle">
        <div class="modal-dialog" role="document">
            <form class="modal-content" id="caseForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="caseTitle"><?php echo e(tr("Gesicht und Knöpfe")); ?></h5>
                </div>
                <div class="modal-body">
                    <p><?php echo e(tr("Hat dein Gehäuse vorne ein Fenster, bleibt nach jedem Druck ein Gesicht darin stehen. Kommt das Papier oben heraus und hängt frei, schalte das Gesicht aus.")); ?></p>
                    <div id="caseFaces" class="face-list" role="radiogroup" aria-label="<?php echo e(tr("Gesicht")); ?>"></div>
                    <fieldset id="caseSizes" class="mt-3">
                        <legend class="label"><?php echo e(tr("Maße deines Gehäuses in Millimetern")); ?></legend>
                        <p class="small text-muted"><?php echo e(tr("Druck das Maßband, lass es im Drucker und lies die Zahlen ab.")); ?></p>
                        <button type="button" id="caseRuler" class="btn btn-secondary btn-sm mb-2"><?php echo e(tr("Maßband drucken")); ?></button>
                        <div class="form-row">
                            <?php foreach (PrinterCase::sizes() as $key => [$label, $min, $max]) { ?>
                            <div class="form-group col-6">
                                <label class="label" for="case_<?php echo $key; ?>"><?php echo e($label); ?></label>
                                <input type="number" class="form-control" id="case_<?php echo $key; ?>" name="<?php echo $key; ?>" min="<?php echo $min; ?>" max="<?php echo $max; ?>" step="1" required>
                            </div>
                            <?php } ?>
                        </div>
                    </fieldset>
                    <?php foreach ([1, 2] as $number) { ?>
                    <div class="form-group">
                        <label class="label" for="case_button_<?php echo $number; ?>"><?php echo e(tr("Knopf %d druckt", $number)); ?></label>
                        <select class="form-control" id="case_button_<?php echo $number; ?>" name="button_<?php echo $number; ?>"></select>
                    </div>
                    <?php } ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal"><?php echo e(tr("Schließen")); ?></button>
                    <button type="button" class="btn btn-link" id="caseTest"><?php echo e(tr("Speichern und testen")); ?></button>
                    <button type="submit" class="btn btn-primary" id="caseSave"><?php echo e(tr("Speichern")); ?></button>
                </div>
            </form>
        </div>
    </div>

<?php
  require_once "functions/footer.php";
?>
<script>
    $(document).ready(function(){
        $(".edit_printer_btn").click(function(){
          let printer_id = $(this).data("printerid");

          $.ajax({
              dataType: "json" ,
              url: "/api/printer/"+printer_id,
              type: 'GET',
              success: function(data) {
                $("#editPrinterName").text(data.friendly_name);

                $("#changeDisplaynameConfirm").data("printerid", data.printer_id);
                $("#changeDisplaynameText").val(data.friendly_name);

                $("#openLinksFromEdit").data("printerid", printer_id);
                $("#openCase").data("printerid", printer_id).toggle(String(data.printer_uri).startsWith("direct:"));
                $("#openSharedPrinterSheetFromEdit").data("printerid", printer_id);
                $("#editPrinterSheet").modal("show");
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
        });

        $(".delete_printer_btn").click(function(){
          let printer_id = $(this).data("printerid");

          $.ajax({
              dataType: "json" ,
              url: "/api/printer/"+printer_id,
              type: 'GET',
              success: function(data) {
                $("#deletePrinterName").text(data.friendly_name);
                $("#delete_printer_confirm").data("printerid", data.printer_id);
                $("#deletePrinterDialog").modal("show");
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
        });

        $("#delete_printer_confirm").click(function(){
          let printer_id = $(this).data("printerid");

          $.ajax({
              dataType: "json" ,
              url: "/api/printer/"+printer_id,
              type: 'DELETE',
              success: function() {
                location.reload();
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
        });

        $("#changeDisplaynameConfirm").click(function(){
          let printer_id = $(this).data("printerid");
          if($("#changeDisplaynameText").val() == ""){
              return;
          }
          
          $("#changeDisplaynameConfirm").attr("disabled", "disabled")
          .html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>');
          $("#changeDisplaynameText").attr("readonly", "readonly");

          $.ajax({
              dataType: "json" ,
              url: "/api/printer/"+printer_id,
              type: 'PUT',
              data: {
                friendly_name: $("#changeDisplaynameText").val()
              },
              success: function() {
                location.reload();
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

        $(".openSharedPrinterSheet").click(function(){
          let printer_id = $(this).data("printerid");

          $.ajax({
              dataType: "json" ,
              url: "/api/printer/"+printer_id+"/share",
              type: 'GET',
              success: function(data) {
                $.each(data.shared, function( index, value ) {
                  let item = "<li>"+
                    "<div class=\"btn sheet-item menu-item\">"+
                    "<img src=\""+$("<div>").text(value.profile_picture).html().replace(/"/g, "&quot;")+"\" alt=\"image\" class=\"image\" width=\"25px\">"+
                    "<div class=\"menu-text\">"+
                    "<div>"+$("<div>").text(value.user_name).html()+"</div>"+
                    "<span class=\"text-danger removeSharedPrinterBtn\" data-printerid=\""+printer_id+"\" data-userid=\""+value.user_id+
                    "\"></ion-icon> <?php echo $t->t("Remove"); ?></span>"+
                    "</div>"+
                    "</div>"+
                    "</li>";
                  $("#SharedPrinterSheetUL").append(item);
                });
                
                let item = "<li class=\"sheet-divider\"></li>"+
                  "<li>"+
                  "<div class=\"btn sheet-item text-primary\" id=\"addSharedPrinterBtn\" data-printerid=\""+printer_id+"\">"+
                  "<span><ion-icon name=\"add-outline\"></ion-icon> <?php echo $t->t("Add"); ?></span>"+
                  "</div>"+
                  "</li>"+
                  "<li>"+
                  "<div class=\"btn sheet-item text-secondary\" data-dismiss=\"modal\">"+
                  "<span><?php echo $t->t("Cancel"); ?></span>"+
                  "</div>"+
                  "</li>";
                $("#SharedPrinterSheetUL").append(item);

                $('#SharedPrinterSheet').modal('show');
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

          $('#SharedPrinterSheet').on('click', '#addSharedPrinterBtn', function() {
            let printer_id = $(this).data("printerid");
            $("#SharedPrinterSheet").modal("hide");
            $("#addSharedUserDialog").modal("show");
            $("#addUserPrinterBtn").data("printerid", printer_id);
          });

          $('#addUserPrinterBtn').click(function() {
            let printer_id = $(this).data("printerid");
            let email = $("#userEmailText").val();

            if(email == ""){
              return;
            }
            
            $("#addUserPrinterBtn").attr("disabled", "disabled")
            .html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>');
            $("#userEmailText").attr("readonly", "readonly");

            $.ajax({
                dataType: "json" ,
                url: "/api/user/find",
                type: 'GET',
                data: {
                  email: email
                },
                success: function(data) {
                  if(data.user_id == window.printerclub.user_id){
                    $("#addUserPrinterBtn").removeAttr("disabled").html('<?php echo $t->t("Add"); ?>');
                    $("#userEmailText").removeAttr("readonly");
                    $("body").toastbox({
                        position: "bottom",
                        icon: "close-circle-outline",
                        icon_class: "text-danger",
                        taptoclose: true,
                        autoclose: 3000,
                        closebtn: false,
                        text: "<?php echo $t->t("This is already your printer"); ?>"
                    });
                    return;
                  }
                  $.ajax({
                    dataType: "json" ,
                    url: "/api/printer/"+printer_id+"/share/"+data.user_id,
                    type: 'PUT',
                    success: function(data) {
                      location.reload();
                    }
                  })
                  .fail(function(xhr) {
                      $("#addUserPrinterBtn").removeAttr("disabled").html('<?php echo $t->t("Add"); ?>');
                      $("#userEmailText").removeAttr("readonly");
                      json = xhr.responseJSON;

                      $("body").toastbox({
                          position: "bottom",
                          icon: "close-circle-outline",
                          icon_class: "text-danger",
                          taptoclose: true,
                          autoclose: 3000,
                          closebtn: false,
                          text: json.error.description
                      });
                  });
                }
            })
            .fail(function(xhr) {
                $("#addUserPrinterBtn").removeAttr("disabled").html('<?php echo $t->t("Add"); ?>');
                $("#userEmailText").removeAttr("readonly");
                json = xhr.responseJSON;

                $("body").toastbox({
                    position: "bottom",
                    icon: "close-circle-outline",
                    icon_class: "text-danger",
                    taptoclose: true,
                    autoclose: 3000,
                    closebtn: false,
                    text: json.error.description
                });
            });
          });
        
          $('#SharedPrinterSheet').on('click', '.removeSharedPrinterBtn', function() {
            let printer_id = $(this).data("printerid");
            let user_id = $(this).data("userid");

            if($(this).is("disabled")){
              return;
            }

            $(".removeSharedPrinterBtn").attr("readonly", "readonly");
            $(this).html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>');
            $.ajax({
                dataType: "json",
                url: "/api/printer/"+printer_id+"/share/"+user_id,
                type: 'DELETE',
                success: function() {
                  location.reload();
                }
            })
            .fail(function(xhr) {
                $(".removeSharedPrinterBtn").removeAttr("readonly").html("<?php echo $t->t("Remove"); ?>");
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
        
          $("#SharedPrinterSheet").on("hidden.bs.modal", function (e) {
              // Reset on modal hidden
              $("#SharedPrinterSheetUL").html("");
          });
      });
    });
</script>
<script src="/assets/js/common.js"></script>
<script src="/assets/js/links.js"></script>
<script src="/assets/js/case.js"></script>
