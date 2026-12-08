/**
 * RedSky UI - Navigation Toggle
 *
 * Controls the visibility of the application sidebar.
 *
 * Collapses or expands the navigation shell to release
 * or reclaim its space within the application workspace.
 *
 * Updates the toggle button symbol and accessibility
 * attributes according to the navigation visibility state.
 *
 * @package RedSky.UI
 * @file navigation-toggle.js
 */

document.addEventListener('DOMContentLoaded', () => {

    const navigationShell = document.querySelector('.aside-navigation-shell');
    const navigation = document.querySelector('.aside-navigation-area');
    const toggleButton = document.querySelector('.aside-navigation-toggle');

    if (!navigationShell || !navigation || !toggleButton) {
        return;
    }

    const COLLAPSED_CLASS = 'is-hidden';

    /**
     * Hide application navigation.
     */
    const hideNavigation = () => {

        navigationShell.classList.add(COLLAPSED_CLASS);
        navigation.classList.add(COLLAPSED_CLASS);

        toggleButton.textContent = '>';

        toggleButton.setAttribute('aria-expanded', 'false');
        toggleButton.setAttribute('aria-label', 'Show navigation');
        toggleButton.setAttribute('data-tooltip', 'Show navigation');

    };

    /**
     * Show application navigation.
     */
    const showNavigation = () => {

        navigationShell.classList.remove(COLLAPSED_CLASS);
        navigation.classList.remove(COLLAPSED_CLASS);

        toggleButton.textContent = '<';

        toggleButton.setAttribute('aria-expanded', 'true');
        toggleButton.setAttribute('aria-label', 'Hide navigation');
        toggleButton.setAttribute('data-tooltip', 'Hide navigation');

    };

    /**
     * Toggle navigation visibility.
     */
    toggleButton.addEventListener('click', () => {

        const isHidden = navigationShell.classList.contains(COLLAPSED_CLASS);

        if (isHidden) {
            showNavigation();
        } else {
            hideNavigation();
        }

    });

    /**
     * Synchronize initial button state.
     */
    if (navigationShell.classList.contains(COLLAPSED_CLASS)) {
        hideNavigation();
    } else {
        showNavigation();
    }

});