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

require_once "functions/header.php";
?>
    <?php
        $user_id = intval($_SESSION["user_id"]);
        $count = fn(string $sql): int => intval($db->query($sql)->fetch_assoc()["total"]);
        $printers = $count("SELECT COUNT(*) AS `total` FROM `user_printer` WHERE `user_id`=$user_id;");
        $printed = $count("SELECT COUNT(*) AS `total` FROM `user_printer` JOIN `print_log` ON `print_log`.`printer_id`=`user_printer`.`printer_id` WHERE `user_printer`.`user_id`=$user_id;");
        $planned = count(array_filter(Bon\Store::all($user_id), fn($bon) => $bon["next_run_at"] !== null));
    ?>
    <main id="page">
        <div class="section">
            <?php if ($printers === 0) { ?>
                <p class="alert alert-primary"><a href="/app-printers.php"><?php echo $t->t('Get started and add your first printer :)'); ?></a></p>
            <?php } ?>
            <div class="row">
                <?php foreach ([[$t->t('Printed Jobs'), $printed], [$t->t('Printers'), $printers], [$t->t('Active Actions'), $planned]] as [$label, $total]) { ?>
                    <div class="col-4"><div class="stat"><strong><?php echo $total; ?></strong> <?php echo $label; ?></div></div>
                <?php } ?>
            </div>
        </div>

        <div class="section mb-3">
            <div class="section-heading">
                <h2><?php echo $t->t('My Printers'); ?></h2>
                <a href="/app-printers.php"><?php echo $t->t('Show all'); ?></a>
            </div>
            <div class="row">
                <?php
                    $result = $db->query("SELECT `printers`.*, `users`.`display_name`, `printer_public`.`public_id` FROM `user_printer`
                        JOIN `printers` ON
                        `user_printer`.`printer_id`=`printers`.`printer_id`
                        LEFT JOIN `printer_public` ON
                            `user_printer`.`printer_id`=`printer_public`.`printer_id`
                        JOIN `users` ON
                        `printers`.`owner_id`=`users`.`user_id`
                        WHERE `user_printer`.`user_id`=".$_SESSION["user_id"]."
                        ORDER BY `user_printer`.`created_at` DESC
                        LIMIT 0,4;"
                    );
                    while ($row = $result->fetch_assoc()) {
                        ?>
                            <div class="col-6 col-md-3 mb-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo e($row["friendly_name"]); ?></h5>
                                        <h6 class="card-subtitle mb-2"><?php echo e($row["display_name"]); ?></h6>
                                        <a href="/print/<?php echo $row["printer_id"]; ?>" class="btn btn-block btn-primary btn-lg"><?php echo $t->t("Print"); ?></a>
                                    </div>
                                </div>
                            </div>
                        <?php
                    }
                ?>

            </div>
        </div>

        <div class="section">
            <div class="section-heading">
                <h2><?php echo $t->t('Printed Jobs'); ?></h2>
                <a href="/app-printjobs.php"><?php echo $t->t('Show all'); ?></a>
            </div>
            <div id="jobContainer"></div>
        </div>
        <footer class="page-end"><?php echo $t->t('footer_copyright', [date("Y")]); ?></footer>
    </main>
<?php
  require_once "functions/footer.php";
?>
<script src="/assets/js/loadPrintjobs.js"></script>
<script>
    $(() => loadItemLimit());
</script>
