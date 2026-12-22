<?php
  define("LOGIN_REQUIRED", false);
  require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

  $db = Databases::db();
  $cl = new Checklogin(true);

  use DElfimov\Translate\Translate;
  use DElfimov\Translate\Loader\PhpFilesLoader;
  $t = new Translate(
      new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
      ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
  );

  if ($cl->isLoggedIn()) {
    $user_id = $_SESSION["user_id"];

    $result = $db->query("SELECT `users`.* FROM `users` WHERE `users`.`user_id`=$user_id;");
    if ($result->num_rows != 1) {
      header("Location: /app-index.php");
      exit();
    }
    $user_row = $result->fetch_assoc();
  } else {
    $user_id = null;
  }
  $t->setLanguage($_SESSION["User_Language"]);

  if (isset($_GET["printer_id"])) {
    $printer_id = intval($_GET["printer_id"]);

    if (is_null($user_id)) {
      header("Location: /app-index.php");
      exit();
    }

    $result = $db->query("SELECT `printers`.*, `users`.`display_name`, `printer_public`.`public_id` FROM `user_printer`
    JOIN `printers` ON
        `user_printer`.`printer_id`=`printers`.`printer_id`
    LEFT JOIN `printer_public` ON
        `user_printer`.`printer_id`=`printer_public`.`printer_id`
    JOIN `users` ON
        `printers`.`owner_id`=`users`.`user_id`
    WHERE `user_printer`.`user_id`=$user_id AND `user_printer`.`printer_id`=$printer_id;"
    );
    if ($result->num_rows != 1) {
      $_SESSION["alert"] = [];
      $_SESSION["alert"]["set"] = true;
      $_SESSION["alert"]["type"] = "danger";
      $_SESSION["alert"]["title"] = $t->t("Error")."!";
      $_SESSION["alert"]["text"] = $t->t("The printer you searched for was not found.");
      header("Location: /app-index.php");
      exit();
    }
    $row = $result->fetch_assoc();
  }

  if (isset($_GET["public_id"])) {
    $public_id = $db->real_escape_string($_GET["public_id"]);

    $result = $db->query("SELECT `printers`.*, `users`.`display_name`, `printer_public`.`public_id` FROM `printers`
        LEFT JOIN `printer_public` ON
            `printers`.`printer_id`=`printer_public`.`printer_id`
        JOIN `users` ON
            `printers`.`owner_id`=`users`.`user_id`
        WHERE `printer_public`.`public_id`='$public_id';"
    );
    if ($result->num_rows != 1) {
      require_once "functions/header.php";
      ?>
      <div id="page">
        <div class="section">
            <div class="message-page mt-5 mb-5">
                <div class="round-icon mb-4">
                    <ion-icon name="search-outline"></ion-icon>
                </div>
                <h2 class="mb-3"><?php echo $t->t("Not found"); ?></h2>
                <p><?php echo $t->t("The printer you searched for was not found or is not public."); ?></p>
            </div>
        </div>
      </div>
      <?php
      require_once "functions/footer.php";
      exit();
    }
    $row = $result->fetch_assoc();
    $printer_id = $row["printer_id"];
  }
  
  $printer_status = PrinterConnection::to($row["printer_uri"])->getStatus($row["printer_uri"]);

  define("TITLE", $row["friendly_name"]);
  require_once "functions/header.php";
?>

  <div id="page">
    <div class="section mt-3">
      <div class="row">
        <div class="col-12 col-md-6">
          <div class="card">
            <div class="card-body">
              <h5 class="card-title"><?php echo $t->t("Send a message"); ?></h5>
              <h6 class="card-subtitle mb-2"><?php
                echo $t->t(
                    "Send a message to printer %s from %s.", 
                    ["<strong>".e($row["friendly_name"])."</strong>", "<strong>".e($row["display_name"])."</strong>"]
                );
              ?></h6>
              <?php
                if (is_null($printer_status)) {
                  echo "<div class=\"tag\">
                  <i class=\"tag-icon bg-secondary\">
                  <ion-icon name=\"rainy-outline\" role=\"img\"></ion-icon>
                  </i>
                  <span>".$t->t("Not available")."</span>
                  </div>";
                } elseif ($printer_status["status"] == "online") {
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
              }?>
            </div>
          </div>
          <div class="card mt-4">
            <div class="card-body">
              <div class="form-group">
                <?php if (is_null($user_id)) { ?>
                <div class="mb-4">
                  <label class="label" for="name"><?php echo $t->t("Name"); ?></label>
                  <input type="text" class="form-control" id="name" placeholder="<?php echo $t->t("Enter your name"); ?>"  <?php
                  echo ($printer_status["status"] == "offline")?"disabled":""; ?>>
                </div>
                <?php } ?>
                <div class="mb-2">
                  <label class="label" for="message"><?php echo $t->t("Message"); ?></label>
                  <input type="text" class="form-control" id="message" placeholder="<?php echo $t->t("Enter your message"); ?>"  <?php
                  echo ($printer_status["status"] == "offline")?"disabled":""; ?>>
                </div>
                <div class="or-line mb-2">
                  <span><?php echo $t->t("Or"); ?></span>
                </div>
                <div class="mb-2 d-none" id="removeImageUpload">
                  <button type="button" class="btn btn-secondary btn-block">
                    <ion-icon name="close-circle"></ion-icon> <?php echo $t->t("Remove picture"); ?>
                  </button>
                </div>
                <div class="picture-upload mb-4">
                    <input type="file" id="fileuploadInput" accept=".png, .jpg, .jpeg, .gif">
                    <label for="fileuploadInput"><ion-icon name="image-outline"></ion-icon> <span id="fileuploadName"><?php echo $t->t("Upload a picture"); ?></span></label>
                </div>
                <div>
                  <button type="button" class="btn btn-primary btn-block" id="sendMessage" <?php
                  echo ($printer_status["status"] == "offline")?"disabled":""; ?>><?php echo $t->t("Send"); ?></button>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-6 mt-5 mt-md-0">
          <div class="paper">
            <div id="headerText" class="paper-head">
              <?php echo date("H:i")." | ".date("d-M-Y") ." | ". e(is_null($user_id) ? "printerclub" : $user_row["display_name"]); ?>
            </div>
            <div id="previewText" class="slabText">
              <span class="hint"><?php echo $t->t("Enter your message"); ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

<?php
require_once "functions/footer.php";
?>
<script src="/assets/js/lib/dom-to-image.min.js" type="text/javascript"></script>
<script src="/assets/js/lib/jquery.slabtext.min.js" type="text/javascript"></script>
<script>
  $(document).ready(function(){
    const printer_id = <?php echo $printer_id; ?>;
    const default_previewtext = '<span class="hint"><?php echo $t->t("Enter your message"); ?></span>';
    let name = <?php echo js(is_null($user_id) ? "printerclub" : $user_row["display_name"]); ?>;
    const public_id = <?php echo js(isset($_GET["public_id"]) ? $row["public_id"] : null); ?>;


    function disableInputs(disable){
      if(disable){
        $("#sendMessage").removeClass("btn-primary").addClass("btn-secondary").attr("disabled", "disabled")
        .html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>');
        $("input").attr("readonly", "readonly");
      }else{
        $("#sendMessage").removeClass("btn-secondary").addClass("btn-primary").removeAttr("disabled")
        .html('<?php echo $t->t("Send"); ?>');
        $("input").removeAttr("readonly");
      }
    }

    function setHeader(){
      const now = new Date();
      const two = (n) => String(n).padStart(2, "0");
      const month = now.toLocaleString("en", { month: "short" });
      $("#headerText").text(`${two(now.getHours())}:${two(now.getMinutes())} | ${two(now.getDate())}-${month}-${now.getFullYear()} | ${name}`);
    }

    setInterval(function(){
      setHeader();
    }, 1000);

    function uploadBlob(blob){
      var fd = new FormData();
        fd.append('from', name);
        fd.append('image', blob);
        if(public_id){ fd.append('public_id', public_id); }

        $.ajax({
          url: "/api/print/"+printer_id+"/image",
          type: 'POST',
          data: fd,
          processData: false,
          contentType: false,
          headers: {          
            Accept: "application/json"
          },
          success: function(data) {
            disableInputs(false);
            if(data.printed){
				$("#message").val("");
				$("#fileuploadInput").val(null).trigger("change");
				$("#previewText").html(default_previewtext);
              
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
          }
        })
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

			setTimeout(function(){
				location.reload();
			}, 2000);
        });
    }

    $("#sendMessage").click(function(){
		let text = $("#message").val();
		let input = document.getElementById('fileuploadInput');
		if(text == "" && !input.files[0]){
		$("#message").select();
			return;
		}

		disableInputs(true);
		if(text != ""){
			var previewText = document.getElementById('previewText');
			domtoimage.toBlob(previewText)
			.then(function (blob) {
				uploadBlob(blob);
			})
			.catch(function (error) {
				disableInputs(false);
				console.error('oops, something went wrong!', error);
			});
		}else if(input.files[0]){
			uploadBlob(input.files[0]);
		}else{
			$("body").toastbox({
				position: "center",
				icon: "close-circle-outline",
				icon_class: "text-danger",
				taptoclose: true,
				autoclose: 2000,
				closebtn: false,
				text: "<?php echo $t->t("No content"); ?>"
			});
		}
    });

    $("#name").keyup(function(){
      if("" == $("#name").val()){
        name = "printerclub";
      }else{
        name = $("#name").val();
      }
      setHeader();
    });

    $("#message").keyup(function(){
      let text = $("#message").val();
      $("#previewText").text(text).slabText();
    });

    $("#fileuploadInput").change(function (){
		$("#message").val("");

		let input = document.getElementById('fileuploadInput');
		$("#fileuploadName").text(input.files[0] ? input.files[0].name : <?php echo js($t->t("Upload a picture")); ?>);
		if (!input.files[0]) {
			$("#removeImageUpload").addClass("d-none");
			$("#message").removeAttr("disabled");
			return;
		}
		$("#removeImageUpload").removeClass("d-none");
		$("#message").attr("disabled", "disabled");

		let dataUrl = URL.createObjectURL(event.target.files[0]);
		var img = new Image();
		img.src = dataUrl;
		img.width = $(".paper").width() - 30; // -30 padding
		$("#previewText").html(img);
     });

    $("#removeImageUpload").click(function(){
      $("#fileuploadInput").val(null).trigger("change");
      $("#previewText").html(default_previewtext);
    });
  });
</script>