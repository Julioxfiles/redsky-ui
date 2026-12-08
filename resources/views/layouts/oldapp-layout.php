<?php
declare(strict_types=1);

/**
 * RedSky UI - Application Layout
 *
 * Main application interface.
 * Rendered inside layouts/app.php.
 */

?>

<div class="application-layout">

    <!-- Application Header -->
    <header class="application-header">

        <div class="application-header-brand">
            <span class="application-logo">RedSky</span>
            <span class="application-name">
                <?= htmlspecialchars($applicationName ?? 'Application', ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>

        <div class="application-header-actions">

            <button
                type="button"
                class="header-action-button"
                aria-label="Notifications"
                data-tooltip="Notifications"
            >
                <i class="fa-solid fa-bell"></i>
            </button>

            <button
                type="button"
                class="header-action-button"
                aria-label="User profile"
                data-tooltip="User profile"
            >
                <i class="fa-solid fa-user"></i>
            </button>

            <!-- Keep this ID for the existing theme JavaScript -->
            <button
                type="button"
                id="theme-toggle"
                class="header-action-button"
                aria-label="Change theme"
                data-tooltip="Switch dark / light theme"
            >
                <i class="fa-solid fa-sun theme-icon-light"></i>
                <i class="fa-solid fa-moon theme-icon-dark"></i>
            </button>

            <!-- Font Size Control -->
            <div class="font-size-control">

                <button
                    type="button"
                    id="font-size-toggle"
                    class="header-action-button"
                    aria-label="Font size"
                    aria-expanded="false"
                    aria-controls="font-size-panel"
                    data-tooltip="Change interface size"
                >
                    <i class="fa-solid fa-text-height"></i>
                </button>

                <div
                    id="font-size-panel"
                    class="font-size-panel"
                    hidden
                >
                    <div class="font-size-panel-header">
                        <span>Interface size</span>
                        <strong id="font-size-value">Small</strong>
                    </div>

                    <div class="font-size-slider-container">

                        <span class="font-size-small-label">A</span>

                        <input
                            type="range"
                            id="font-size-slider"
                            min="12"
                            max="16"
                            step="1"
                            value="12"
                            aria-label="Interface font size"
                        >

                        <span class="font-size-large-label">A</span>

                    </div>

                    <div class="font-size-panel-footer">
                        <button
                            type="button"
                            id="font-size-small"
                        >
                            Small
                        </button>

                        <button
                            type="button"
                            id="font-size-medium"
                        >
                            Medium
                        </button>
                    </div>

                </div>

            </div>

        </div>

    </header>


    <!-- Application Workspace -->
    <div class="application-workspace">

        <!-- Navigation Area -->
        <aside class="navigation-area">

            <div class="navigation-area-header">
                Navigation
            </div>

            <nav class="navigation-menu">

                <a href="/redsky/redsky-ui/public/home"
                   class="navigation-item active"
                   data-tooltip="Dashboard">

                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>

                </a>

                <a href="#"
                   class="navigation-item"
                   data-tooltip="Customers">

                    <i class="fa-solid fa-users"></i>
                    <span>Customers</span>

                </a>

                <a href="#"
                   class="navigation-item"
                   data-tooltip="Properties">

                    <i class="fa-solid fa-building"></i>
                    <span>Properties</span>

                </a>

                <a href="#"
                   class="navigation-item"
                   data-tooltip="Contracts">

                    <i class="fa-solid fa-file-contract"></i>
                    <span>Contracts</span>

                </a>

                <a href="#"
                   class="navigation-item"
                   data-tooltip="Payments">

                    <i class="fa-solid fa-money-bill"></i>
                    <span>Payments</span>

                </a>

                <a href="#"
                   class="navigation-item"
                   data-tooltip="Reports">

                    <i class="fa-solid fa-chart-line"></i>
                    <span>Reports</span>

                </a>

            </nav>

        </aside>


        <!-- Search and Filters Area -->
        <aside class="search-area">

            <div class="search-area-header">
                <h2>Search</h2>
            </div>

            <div class="search-area-content">

                <div class="search-field">

                    <label for="application-search">
                        Search records
                    </label>

                    <input
                        type="search"
                        id="application-search"
                        name="search"
                        placeholder="Enter search terms..."
                    >

                </div>

                <div class="search-filters">

                    <h3>Filters</h3>

                    <div class="filter-field">

                        <label for="filter-status">
                            Status
                        </label>

                        <select id="filter-status" name="status">
                            <option value="">All statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>

                    </div>

                    <div class="filter-field">

                        <label for="filter-date">
                            Date
                        </label>

                        <input
                            type="date"
                            id="filter-date"
                            name="date"
                        >

                    </div>

                    <button
                        type="button"
                        class="filter-submit-button"
                    >
                        Apply filters
                    </button>

                </div>

            </div>

        </aside>


        <!-- Main Content Area -->
        <main class="content-area">

            <div class="content-area-header">

                <div class="content-heading">

                    <h1>
                        <?= htmlspecialchars($title ?? 'Dashboard', ENT_QUOTES, 'UTF-8') ?>
                    </h1>

                    <p class="content-description">
                        Manage your application information.
                    </p>

                </div>

                <div class="content-view-options">

                    <button
                        type="button"
                        class="view-option-button active"
                        aria-label="Card view"
                        data-tooltip="Card view"
                    >
                        <i class="fa-solid fa-grip"></i>
                    </button>

                    <button
                        type="button"
                        class="view-option-button"
                        aria-label="Table view"
                        data-tooltip="Table view"
                    >
                        <i class="fa-solid fa-table"></i>
                    </button>

                </div>

            </div>

            <div class="content-body">
                <?= $content ?? '' ?>
            </div>

        </main>

    </div>


    <!-- Application Footer -->
    <footer class="application-footer">

        <span>RedSky UI</span>

        <span>Application Workspace</span>

    </footer>


    <!-- Floating Menu Button -->
    <div class="floating-menu-container">

        <button
            type="button"
            id="floating-menu-button"
            class="floating-menu-button"
            aria-label="Toggle navigation"
            aria-expanded="false"
            data-tooltip="Toggle navigation"
        >
            <span></span>
            <span></span>
            <span></span>
        </button>

    </div>

</div>
