<?php
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

define("TITLE", tr("Alle Bausteine"));
require_once "functions/header.php";
?>
<link rel="stylesheet" href="/assets/css/bons.css">

    <div id="page">
        <div class="section mt-3">
            <div class="card"><div class="card-body">
                <p><?php echo e(tr("Hier siehst du jeden Baustein mit einem Beispiel und kannst ihn ansehen oder zum Testen drucken.")); ?></p>
                <div class="form-group">
                    <label class="label" for="testPrinter"><?php echo e(tr("Drucker")); ?></label>
                    <select id="testPrinter" class="form-control"></select>
                </div>
                <button type="button" id="overviewBtn" class="btn btn-outline-primary btn-block"><?php echo e(tr("Übersicht als Liste drucken")); ?></button>
                <button type="button" id="overviewPreviewBtn" class="btn btn-outline-secondary btn-block"><?php echo e(tr("Übersicht ansehen")); ?></button>
            </div></div>
        </div>
        <div id="samples" class="section mt-3 mb-4 bon-samples"></div>
    </div>

    <dialog id="previewDialog" class="bon-dialog" aria-labelledby="previewTitle">
        <h3 id="previewTitle"></h3>
        <div class="bon-dialog-paper">
            <img id="previewImage" alt="<?php echo e(tr("Vorschau des Bons")); ?>" hidden>
            <p id="previewState" class="text-muted text-center" role="status"></p>
        </div>
        <div class="bon-dialog-buttons">
            <button type="button" id="previewPrint" class="btn btn-primary btn-sm"><?php echo e(tr("Testdruck")); ?></button>
            <button type="button" id="previewAgain" class="btn btn-outline-primary btn-sm"><?php echo e(tr("Neu zeichnen")); ?></button>
            <button type="button" id="previewClose" class="btn btn-outline-secondary btn-sm"><?php echo e(tr("Schließen")); ?></button>
        </div>
    </dialog>

<?php require_once "functions/footer.php"; ?>
<script src="/assets/js/common.js"></script>
<script src="/assets/js/blocks.js"></script>
