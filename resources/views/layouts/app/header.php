<?php
declare(strict_types=1);

/**
 * RedSky UI - Application Header
 *
 * Contains:
 * - Application branding.
 * - Notifications button.
 * - User profile button.
 * - Theme toggle.
 * - Font size control.
 */
?>

<header class="application-header">

    <div class="application-header-brand">

        <span class="application-logo">RedSky</span>

        <span class="application-name">
            <?= htmlspecialchars(
                $applicationName ?? 'Application',
                ENT_QUOTES,
                'UTF-8'
            ) ?>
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