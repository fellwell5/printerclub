<?php
    $logged_in = $cl->isLoggedIn();
    $current_page = basename($_SERVER["SCRIPT_FILENAME"]);
    $menu_link = function (string $page, string $icon, string $label) use ($current_page) {
        $active = $current_page === $page ? ' class="active" aria-current="page"' : "";
        echo '<a href="/'.$page.'"'.$active.'><ion-icon name="'.$icon.'"></ion-icon> <span>'.e($label).'</span></a>';
    };

    if ($logged_in && (!defined("SHOW_BOTTOM_MENU") || SHOW_BOTTOM_MENU)) { ?>
    <nav class="tabbar">
        <?php
            $menu_link("app-index.php", "home-outline", tr("Start"));
            $menu_link("app-bons.php", "receipt-outline", "Bons");
            $menu_link("app-printers.php", "print-outline", $t->t("My Printers"));
        ?>
    </nav>
    <?php }

    if (!defined("SHOW_SIDEBAR_MENU") || SHOW_SIDEBAR_MENU) { ?>
    <div class="modal fade drawer" id="menuPanel" tabindex="-1" role="dialog" aria-label="<?php echo e(tr("Menü")); ?>">
        <div class="modal-dialog" role="document">
            <nav class="modal-content">
                <button type="button" class="close" data-dismiss="modal" aria-label="<?php echo e(tr("Schließen")); ?>"><ion-icon name="close-outline"></ion-icon></button>
                <?php if ($logged_in) { ?>
                    <div class="drawer-user">
                        <?php echo avatar($display_name, $cl->userInfo["picture"] ?? null); ?>
                        <div><strong><?php echo e($display_name); ?></strong><?php if ($display_name !== $cl->userInfo["email"]) { ?><br><small><?php echo e($cl->userInfo["email"]); ?></small><?php } ?></div>
                    </div>
                    <?php
                        $menu_link("app-bons.php", "receipt-outline", "Bons");
                        $menu_link("app-blocks.php", "albums-outline", tr("Alle Bausteine"));
                        $menu_link("app-printers.php", "print-outline", $t->t("My Printers"));
                        $menu_link("app-ideas.php", "bulb-outline", tr("Ideen"));
                        $menu_link("app-settings.php", "settings-outline", $t->t("Settings"));
                        $menu_link("app-logout.php", "log-out-outline", $t->t("Logout"));
                } else {
                    $menu_link("app-index.php", "log-in-outline", $t->t("Login"));
                } ?>
            </nav>
        </div>
    </div>
    <?php } ?>

    <script src="/assets/js/lib/jquery-3.4.1.min.js"></script>
    <script src="/assets/js/lib/popper.min.js"></script>
    <script src="/assets/js/lib/bootstrap.min.js"></script>
    <script src="https://unpkg.com/ionicons@5.0.0/dist/ionicons.js"></script>
    <script src="/assets/js/toast.js"></script>
    <script>
        $(".go-back").on("click", () => history.back());
    </script>
</body>
</html>
