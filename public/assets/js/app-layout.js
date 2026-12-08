/**
 * RedSky UI - Application Layout
 *
 * Controls general application layout interactions,
 * including the interface font-size panel.
 *
 * @package RedSky.UI
 * @file app-layout.js
 */

document.addEventListener('DOMContentLoaded', () => {

    /*
     * Font size elements
     */

    const toggleButton = document.getElementById('font-size-toggle');
    const panel = document.getElementById('font-size-panel');
    const slider = document.getElementById('font-size-slider');
    const sizeLabel = document.getElementById('font-size-value');

    const smallButton = document.getElementById('font-size-small');
    const mediumButton = document.getElementById('font-size-medium');

    /*
     * Validate required elements
     */

    if (
        !toggleButton ||
        !panel ||
        !slider ||
        !sizeLabel
    ) {
        return;
    }

    const html = document.documentElement;

    const STORAGE_KEY = 'redsky-interface-font-size';

    const MIN_SIZE = 12;
    const MAX_SIZE = 16;

    /*
     * Get size label
     */

    const getSizeLabel = (size) => {

        if (size <= 12) {
            return 'Small';
        }

        if (size <= 14) {
            return 'Medium';
        }

        return 'Large';
    };

    /*
     * Apply font size
     */

    const applyFontSize = (size, save = true) => {

        size = Math.min(
            MAX_SIZE,
            Math.max(MIN_SIZE, Number(size))
        );

        html.style.fontSize = `${size}px`;

        slider.value = size;

        sizeLabel.textContent = getSizeLabel(size);

        if (save) {
            localStorage.setItem(STORAGE_KEY, String(size));
        }
    };

    /*
     * Open and close panel
     */

    const openPanel = () => {

        panel.hidden = false;

        toggleButton.setAttribute('aria-expanded', 'true');
    };

    const closePanel = () => {

        panel.hidden = true;

        toggleButton.setAttribute('aria-expanded', 'false');
    };

    const togglePanel = () => {

        if (panel.hidden) {
            openPanel();
        } else {
            closePanel();
        }
    };

    /*
     * Load saved font size
     */

    const savedSize = localStorage.getItem(STORAGE_KEY);

    applyFontSize(
        savedSize !== null ? savedSize : slider.value,
        false
    );

    /*
     * Toggle button
     */

    toggleButton.addEventListener('click', (event) => {

        event.stopPropagation();

        togglePanel();
    });

    /*
     * Slider
     */

    slider.addEventListener('input', () => {

        applyFontSize(slider.value);
    });

    /*
     * Small button
     */

    if (smallButton) {

        smallButton.addEventListener('click', () => {

            applyFontSize(12);
        });
    }

    /*
     * Medium button
     */

    if (mediumButton) {

        mediumButton.addEventListener('click', () => {

            applyFontSize(14);
        });
    }

    /*
     * Close panel when clicking outside
     */

    document.addEventListener('click', (event) => {

        if (
            !panel.hidden &&
            !panel.contains(event.target) &&
            !toggleButton.contains(event.target)
        ) {
            closePanel();
        }
    });

    /*
     * Close panel with Escape
     */

    document.addEventListener('keydown', (event) => {

        if (event.key === 'Escape' && !panel.hidden) {
            closePanel();
            toggleButton.focus();
        }
    });

});