<?php
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

define("TITLE", tr("Ideen"));
require_once "functions/header.php";
?>
<link rel="stylesheet" href="/assets/css/bons.css">

    <div id="page">
        <div class="section mt-3">
            <div class="card"><div class="card-body">
                <h5 class="card-title"><?php echo e(tr("Was soll printerclub noch können?")); ?></h5>
                <form id="ideaForm">
                    <div class="form-group">
                        <label class="label" for="ideaTitle"><?php echo e(tr("Deine Idee")); ?></label>
                        <input id="ideaTitle" class="form-control" maxlength="100" placeholder="<?php echo e(tr("Zum Beispiel: Abfahrten an meiner Haltestelle")); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="label" for="ideaText"><?php echo e(tr("Beschreibung (optional)")); ?></label>
                        <textarea id="ideaText" class="form-control" rows="2" maxlength="1000"></textarea>
                    </div>
                    <p class="text-muted"><?php echo e(tr("Alle können Ideen lesen und abstimmen. Dein Name wird nicht angezeigt.")); ?></p>
                    <button type="submit" id="ideaAdd" class="btn btn-primary btn-block"><?php echo e(tr("Idee vorschlagen")); ?></button>
                </form>
            </div></div>
        </div>
        <div class="section mt-3 mb-4">
            <div class="section-title"><?php echo e(tr("Rangliste")); ?></div>
            <div id="ideas"></div>
        </div>
    </div>

<?php require_once "functions/footer.php"; ?>
<script src="/assets/js/common.js"></script>
<script src="/assets/js/ideas.js"></script>
