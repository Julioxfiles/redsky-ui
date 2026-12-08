<?php
declare(strict_types=1);

/**
 * RedSky UI - Search Panel
 *
 * Global application search panel.
 * Resource-specific search forms are injected
 * into this panel by their respective views.
 *
 * @package RedSky.UI
 * @file search.php
 */
?>

<aside
    id="application-search-panel"
    class="search-panel"
    aria-label="Application search"
>

    <!-- Search Panel Content -->
    <div class="search-panel-inner">

        <header class="search-panel-header">

            <span class="search-panel-title">
                <?= htmlspecialchars($searchTitle ?? 'Search', ENT_QUOTES, 'UTF-8') ?>
            </span>

        </header>

        <!-- Resource-specific search form -->
        <div class="search-panel-content">
            <?= $searchContent ?? '' ?>
        </div>

    </div>

    <!-- Search Panel Toggle -->
    <button
        type="button"
        class="search-panel-toggle"
        aria-label="Hide search panel"
        aria-expanded="true"
        aria-controls="application-search-panel"
        data-tooltip="Hide search panel"
    >
        &lt;
    </button>

</aside>
