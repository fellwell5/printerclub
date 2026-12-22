<?php
    require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";
    
    define("GO_BACK", true);
    require_once "functions/header.php";
?>

    <div id="page">

        <div class="section">

            <ul class="menu-list ">
                <?php
                    $result = $db->query("SELECT * FROM `notifications` WHERE `user_id`=".$_SESSION["user_id"]." ORDER BY `created_at` DESC;");
                    while ($row = $result->fetch_assoc()) {
                        $ts = strtotime($row["created_at"]);
                        ?>
                            <li class="<?php echo (!$row["read"]) ? "active":""; ?>">
                                <<?php echo (!$row["read"]) ? "a href=\"functions/read_notification.php?id=".$row["notification_id"]."\"":"div"; ?>  class="menu-item">
                                    <div class="menu-icon <?php echo $row["class"]; ?>">
                                        <ion-icon name="<?php echo $row["icon"]; ?>"></ion-icon>
                                    </div>
                                    <div class="menu-text">
                                        <div>
                                            <div class="mb-1"><strong><?php echo e($row["title"]); ?></strong></div>
                                            <div class="small mb-1"><?php echo e($row["message"]); ?></div>
                                            <div class="small"><?php echo FancyTS::time($ts)." &bull; ".date("d.m.Y H:i:s", $ts); ?></div>
                                        </div>
                                    </div>
                                    <?php echo (!$row["read"]) ? "<span class=\"badge badge-primary badge-empty\"></span>":""; ?>
                                </<?php echo (!$row["read"]) ? "a":"div"; ?>>
                            </li>
                        <?php
                    }
                ?>
            </ul>

        </div>

    </div>
    
<?php
  require_once "functions/footer.php";
?>