<?php
require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

define("TITLE", "Bons");
require_once "functions/header.php";
?>
<link rel="stylesheet" href="/assets/css/bons.css">

    <div id="page">
        <div id="bonImport" class="section mt-3 d-none"></div>

        <div id="bonList">
            <div class="section mt-3">
                <div class="card"><div class="card-body">
                    <h5 class="card-title"><?php echo e(tr("Was soll dein Drucker drucken?")); ?></h5>
                    <div class="form-group">
                        <label class="label" for="wish"><?php echo e(tr("Beschreib es in einem Satz, die KI baut den Bon")); ?></label>
                        <textarea id="wish" class="form-control" rows="2" maxlength="600" placeholder="<?php echo e(tr("Werktags um 7 mein Tag mit Wetter, Kalender und einem Sudoku")); ?>"></textarea>
                    </div>
                    <button type="button" id="designBtn" class="btn btn-primary btn-block"><?php echo e(tr("Mit KI bauen")); ?></button>
                    <p id="aiMissing" class="text-muted mt-2 mb-0 d-none"><?php echo e(tr("Die KI ist noch nicht eingerichtet (OPENROUTER_API_KEY fehlt).")); ?></p>
                </div></div>
            </div>
            <div class="section mt-3">
                <div class="section-title"><?php echo e(tr("Mit einer Vorlage beginnen")); ?></div>
                <div id="starters" class="bon-chips"></div>
                <a href="/app-blocks.php" class="btn btn-link text-primary btn-sm mt-2"><?php echo e(tr("Alle Bausteine ansehen und testen")); ?></a>
            </div>
            <div class="section mt-3">
                <div class="section-title"><?php echo e(tr("Meine Bons")); ?></div>
                <div id="bons"></div>
            </div>
            <div class="section mt-3 mb-4">
                <div class="card"><div class="card-body">
                    <h5 class="card-title"><?php echo e(tr("Home Assistant")); ?></h5>
                    <p id="presenceState" class="mb-2"></p>
                    <div class="form-group">
                        <label class="label" for="presencePerson"><?php echo e(tr("Deine Person in Home Assistant")); ?></label>
                        <input id="presencePerson" class="form-control" placeholder="person.anna" autocapitalize="none" spellcheck="false">
                    </div>
                    <div id="presenceSetup"></div>
                    <button type="button" id="presenceBtn" class="btn btn-outline-primary btn-sm"></button>
                </div></div>
            </div>
        </div>

        <div id="bonEditor" class="section mt-3 mb-4 d-none">
            <div class="bon-editor">
                <div>
                    <button type="button" id="backBtn" class="btn btn-link text-primary btn-sm mb-2"><?php echo e(tr("← Alle Bons")); ?></button>
                    <div class="card mb-3"><div class="card-body">
                        <div class="form-group">
                            <label class="label" for="bonName"><?php echo e(tr("Name")); ?></label>
                            <input id="bonName" class="form-control" maxlength="80">
                        </div>
                        <div class="form-group">
                            <label class="label" for="bonPrinter"><?php echo e(tr("Drucker")); ?></label>
                            <select id="bonPrinter" class="form-control"></select>
                        </div>
                    </div></div>

                    <div id="blocks"></div>
                    <div class="section-title"><?php echo e(tr("Baustein hinzufügen")); ?></div>
                    <div id="palette" class="bon-chips mb-3"></div>

                    <div class="card mb-3"><div class="card-body">
                        <h5 class="card-title"><?php echo e(tr("Wann?")); ?></h5>
                        <select id="mode" class="form-control" aria-label="<?php echo e(tr("Zeitplan")); ?>">
                            <option value="off"><?php echo e(tr("Nur wenn ich auf Drucken tippe")); ?></option>
                            <option value="daily"><?php echo e(tr("Zu einer festen Uhrzeit")); ?></option>
                            <option value="surprise"><?php echo e(tr("Als Überraschung untertags")); ?></option>
                        </select>
                        <div id="dailyFields" class="mt-2">
                            <label><?php echo e(tr("Uhrzeit")); ?> <input type="time" id="time" class="form-control"></label>
                            <div id="days" class="bon-days"></div>
                        </div>
                        <div id="surpriseFields" class="mt-2">
                            <label><?php echo e(tr("Etwa alle")); ?> <input type="number" id="every" min="1" max="30" class="form-control"> <?php echo e(tr("Tage")); ?></label>
                            <label><?php echo e(tr("zwischen")); ?> <input type="time" id="from" min="07:00" max="21:00" class="form-control"></label>
                            <label><?php echo e(tr("und")); ?> <input type="time" id="to" min="08:00" max="22:00" class="form-control"></label>
                        </div>
                        <label id="homeField" class="mt-2"><input type="checkbox" id="onlyHome"> <?php echo e(tr("Nur drucken, wenn ich zuhause bin (Home Assistant)")); ?></label>
                    </div></div>

                    <div class="card mb-3"><div class="card-body">
                        <h5 class="card-title"><?php echo e(tr("Von anderen Diensten auslösen")); ?></h5>
                        <p class="text-muted"><?php echo e(tr("IFTTT, Zapier, Home Assistant, GitHub oder dein iPhone können diesen Bon drucken und eigene Werte mitschicken. Nachts wartet der Druck bis 7 Uhr.")); ?></p>
                        <button type="button" id="hookOn" class="btn btn-outline-primary btn-block"><?php echo e(tr("Speichern und Auslöser einschalten")); ?></button>
                        <div id="hookBox" class="d-none">
                            <label class="label" for="hookUrl"><?php echo e(tr("Geheime Adresse")); ?></label>
                            <input id="hookUrl" class="form-control" readonly>
                            <div class="bon-item mt-2">
                                <button type="button" id="hookCopy" class="btn btn-primary btn-sm"><?php echo e(tr("Kopieren")); ?></button>
                                <button type="button" id="hookTest" class="btn btn-outline-primary btn-sm"><?php echo e(tr("Test auslösen")); ?></button>
                                <button type="button" id="hookOff" class="btn btn-link text-danger btn-sm"><?php echo e(tr("Ausschalten")); ?></button>
                            </div>
                            <label class="label mt-2" for="hookService"><?php echo e(tr("Anleitung für")); ?></label>
                            <select id="hookService" class="form-control"></select>
                            <pre id="hookHelp" class="bon-code mt-2"></pre>
                        </div>
                    </div></div>
                </div>

                <div class="bon-side">
                    <div class="bon-paper"><img id="preview" alt="<?php echo e(tr("Vorschau des Bons")); ?>"></div>
                    <p id="previewState" class="text-muted text-center" role="status"></p>
                    <button type="button" id="saveBtn" class="btn btn-primary btn-block"><?php echo e(tr("Speichern")); ?></button>
                    <button type="button" id="printBtn" class="btn btn-success btn-block"><?php echo e(tr("Speichern und drucken")); ?></button>
                    <button type="button" id="liveBtn" class="btn btn-outline-primary btn-block"><?php echo e(tr("Vorschau mit KI")); ?></button>
                </div>
            </div>
        </div>
    </div>

<?php require_once "functions/footer.php"; ?>
<script src="/assets/js/common.js"></script>
<script src="/assets/js/bons.js"></script>
