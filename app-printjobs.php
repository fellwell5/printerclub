<?php
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

use DElfimov\Translate\Translate;
use DElfimov\Translate\Loader\PhpFilesLoader;
$t = new Translate(
    new PhpFilesLoader(realpath($_SERVER["DOCUMENT_ROOT"])."/translations"),
    ["default" => $_ENV["DEFAULT_LANGUAGE"], "available" => explode("|", $_ENV["AVAILABALE_LANGUAGE"])]
);
$t->setLanguage($_SESSION["User_Language"]);

define("TITLE", $t->t("Printed Jobs"));
require_once "functions/header.php";
?>
    <div id="page">
		<div id="jobContainer">
		</div>

        <div class="section mt-3 mb-3">
            <button id="loadMore" class="btn btn-primary btn-block btn-lg"><?php echo $t->t("Load more"); ?>...</button>
        </div>


    </div>

<?php
    require_once "functions/footer.php";
?>
<script src="/assets/js/loadPrintjobs.js" type="text/javascript"></script>
<script>
	$(document).ready(function(){

		$(document).on("click", "#loadMore", function(){
			loadMore();
		});

		/*$(window).scroll(function() {
			if($(window).scrollTop() + $(window).height() > $(document).height() - 150) {
				loadMore();
			}
		});*/
		
		loadMore();
	});
</script>