<?php
declare(strict_types=1);

/**
 * RedSky UI - Application Layout
 *
 * Main application layout.
 * Loads all application sections.
 */
?>

<div class="application-layout">

    <?php require __DIR__ . '/app/header.php'; ?>

    <div class="application-workspace">

        <?php require __DIR__ . '/app/aside-navigation.php'; ?>

        <?php require __DIR__ . '/app/search_panel.php'; ?>

        <?php //require __DIR__ . '/app/content.php'; ?>

    </div>

    <?php //require __DIR__ . '/app/footer.php'; ?>

    <?php //require __DIR__ . '/app/floating-menu.php'; ?>

</div>