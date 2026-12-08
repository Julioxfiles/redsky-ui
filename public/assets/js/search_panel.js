
/**
 * RedSky UI - Search Panel Toggle
 *
 * Controls the visibility of the global search panel.
 *
 * @package RedSky.UI
 * @file search-panel.js
 */

document.addEventListener('DOMContentLoaded', () => {

    const panel = document.querySelector('.search-panel');
    const toggleButton = document.querySelector('.search-panel-toggle');

    if (!panel || !toggleButton) {
        return;
    }

    const COLLAPSED_CLASS = 'is-hidden';

    /**
     * Hide search panel.
     */
    const hidePanel = () => {

        panel.classList.add(COLLAPSED_CLASS);

        toggleButton.textContent = '>';

        toggleButton.setAttribute('aria-expanded', 'false');
        toggleButton.setAttribute('aria-label', 'Show search panel');
        toggleButton.setAttribute('data-tooltip', 'Show search panel');

    };

    /**
     * Show search panel.
     */
    const showPanel = () => {

        panel.classList.remove(COLLAPSED_CLASS);

        toggleButton.textContent = '<';

        toggleButton.setAttribute('aria-expanded', 'true');
        toggleButton.setAttribute('aria-label', 'Hide search panel');
        toggleButton.setAttribute('data-tooltip', 'Hide search panel');

    };

    /**
     * Toggle panel visibility.
     */
    toggleButton.addEventListener('click', () => {

        const isHidden = panel.classList.contains(COLLAPSED_CLASS);

        if (isHidden) {
            showPanel();
        } else {
            hidePanel();
        }

    });

});
