/**
 * PostStick component controller.
 *
 * Handles:
 * - Dragging and resizing.
 * - Creating and closing notes.
 * - Light and dark themes.
 * - Predefined note colors.
 * - Formatting editable content.
 * - Image insertion.
 * - Persistent note state and content.
 * - Restoration of dynamically created notes.
 *
 * @package RedSky\Html\Components\Widgets\PostStick
 */

const COMPONENT_SELECTOR = '[data-redsky-component="post-stick"]';

const STORAGE_PREFIX = 'redsky-post-stick-';
const STORAGE_INDEX_KEY = 'redsky-post-stick-index';

const COLORS = {
    yellow: '#FFF4A8',
    pink: '#FFDCE5',
    blue: '#D8ECFF',
    green: '#DCF5D8',
    purple: '#EADFFF',
    gray: '#E8E8E8'
};

const MIN_WIDTH = 240;
const MIN_HEIGHT = 180;

const MAX_IMAGE_SIZE = 2 * 1024 * 1024;

const ALLOWED_TAGS = new Set([
    'A',
    'B',
    'BLOCKQUOTE',
    'BR',
    'DIV',
    'EM',
    'I',
    'IMG',
    'LI',
    'OL',
    'P',
    'S',
    'SPAN',
    'STRIKE',
    'STRONG',
    'U',
    'UL'
]);

const resizeObservers = new WeakMap();
const saveTimeouts = new WeakMap();

/* ==========================================================
   STORAGE
   ========================================================== */

/**
 * Returns a unique identifier for a PostStick.
 *
 * @returns {string}
 */
function generatePostStickId() {
    if (typeof crypto !== 'undefined' &&
        typeof crypto.randomUUID === 'function') {
        return `post-stick-${crypto.randomUUID()}`;
    }

    return `post-stick-${Date.now()}-${Math.random()
        .toString(36)
        .slice(2, 10)}`;
}

/**
 * Ensures that a PostStick has an identifier.
 *
 * @param {HTMLElement} element
 * @returns {string}
 */
function ensurePostStickId(element) {
    if (!element.id) {
        element.id = generatePostStickId();
    }

    return element.id;
}

/**
 * Returns the storage key for a PostStick.
 *
 * @param {HTMLElement} element
 * @returns {string}
 */
function getStorageKey(element) {
    return `${STORAGE_PREFIX}${ensurePostStickId(element)}`;
}

/**
 * Reads a PostStick state from localStorage.
 *
 * @param {HTMLElement} element
 * @returns {Object|null}
 */
function readPostStickState(element) {
    try {
        const savedState = localStorage.getItem(
            getStorageKey(element)
        );

        if (!savedState) {
            return null;
        }

        const state = JSON.parse(savedState);

        if (!state || typeof state !== 'object') {
            return null;
        }

        return state;

    } catch (error) {
        console.warn(
            'PostStick: unable to read saved state.',
            error
        );

        return null;
    }
}

/**
 * Returns the list of dynamically created note identifiers.
 *
 * @returns {string[]}
 */
function getCreatedPostStickIds() {
    try {
        const stored = localStorage.getItem(
            STORAGE_INDEX_KEY
        );

        if (!stored) {
            return [];
        }

        const ids = JSON.parse(stored);

        return Array.isArray(ids)
            ? ids.filter(id => typeof id === 'string')
            : [];

    } catch (error) {
        console.warn(
            'PostStick: unable to read note index.',
            error
        );

        return [];
    }
}

/**
 * Saves the list of dynamically created note identifiers.
 *
 * @param {string[]} ids
 * @returns {void}
 */
function saveCreatedPostStickIds(ids) {
    try {
        const uniqueIds = [...new Set(ids)];

        localStorage.setItem(
            STORAGE_INDEX_KEY,
            JSON.stringify(uniqueIds)
        );

    } catch (error) {
        console.warn(
            'PostStick: unable to save note index.',
            error
        );
    }
}

/**
 * Adds a dynamically created note to the storage index.
 *
 * @param {string} id
 * @returns {void}
 */
function registerCreatedPostStick(id) {
    const ids = getCreatedPostStickIds();

    if (!ids.includes(id)) {
        ids.push(id);
        saveCreatedPostStickIds(ids);
    }
}

/**
 * Removes a dynamically created note from the storage index.
 *
 * @param {string} id
 * @returns {void}
 */
function unregisterCreatedPostStick(id) {
    const ids = getCreatedPostStickIds();

    saveCreatedPostStickIds(
        ids.filter(existingId => existingId !== id)
    );
}

/* ==========================================================
   CONTENT SANITIZATION
   ========================================================== */

/**
 * Determines whether an image source is safe.
 *
 * @param {string} source
 * @returns {boolean}
 */
function isSafeImageSource(source) {
    return /^(https?:\/\/|data:image\/(?:png|jpeg|gif|webp);base64,)/i
        .test(source.trim());
}

/**
 * Determines whether a link destination is safe.
 *
 * @param {string} url
 * @returns {boolean}
 */
function isSafeLink(url) {
    const value = url.trim();

    return /^(https?:\/\/|mailto:|tel:|\/|\.\/|\.\.\/|#)/i
        .test(value);
}

/**
 * Sanitizes editable HTML before saving or restoring it.
 *
 * @param {string} html
 * @returns {string}
 */
function sanitizePostStickContent(html) {
    const template = document.createElement('template');

    template.innerHTML = html;

    const elements = template.content.querySelectorAll('*');

    elements.forEach(element => {
        const tagName = element.tagName;

        if (!ALLOWED_TAGS.has(tagName)) {
            if ([
                'SCRIPT',
                'STYLE',
                'IFRAME',
                'OBJECT',
                'EMBED',
                'FORM'
            ].includes(tagName)) {
                element.remove();
            } else {
                element.replaceWith(
                    document.createTextNode(element.textContent || '')
                );
            }

            return;
        }

        [...element.attributes].forEach(attribute => {
            const name = attribute.name.toLowerCase();

            if (
                tagName === 'A' &&
                ['href', 'title', 'target'].includes(name)
            ) {
                if (
                    name === 'href' &&
                    !isSafeLink(attribute.value)
                ) {
                    element.removeAttribute(attribute.name);
                }

                return;
            }

            if (
                tagName === 'IMG' &&
                ['src', 'alt', 'width', 'height'].includes(name)
            ) {
                if (
                    name === 'src' &&
                    !isSafeImageSource(attribute.value)
                ) {
                    element.remove();
                    return;
                }

                return;
            }

            element.removeAttribute(attribute.name);
        });

        if (tagName === 'A' && element.target === '_blank') {
            element.rel = 'noopener noreferrer';
        }
    });

    return template.innerHTML;
}

/* ==========================================================
   THEME AND COLOR
   ========================================================== */

/**
 * Resolves a predefined color or hexadecimal color.
 *
 * @param {string} color
 * @returns {string|null}
 */
function resolvePostStickColor(color) {
    const value = String(color).trim().toLowerCase();

    if (Object.hasOwn(COLORS, value)) {
        return COLORS[value];
    }

    if (/^#(?:[a-f0-9]{3}|[a-f0-9]{6})$/i.test(value)) {
        return value;
    }

    return null;
}

/**
 * Applies a color to a PostStick.
 *
 * @param {HTMLElement} element
 * @param {string} color
 * @returns {boolean}
 */
function setPostStickColor(element, color) {
    const value = String(color).trim().toLowerCase();
    const resolvedColor = resolvePostStickColor(value);

    if (!resolvedColor) {
        return false;
    }

    element.dataset.postStickColor = value;

    element.style.setProperty(
        '--post-stick-accent',
        resolvedColor
    );

    const menu = element.querySelector(
        '[data-post-stick-color-menu]'
    );

    if (menu) {
        menu.querySelectorAll(
            '[data-post-stick-color-option]'
        ).forEach(button => {
            const selected =
                button.dataset.postStickColorOption === value;

            button.setAttribute(
                'aria-pressed',
                selected ? 'true' : 'false'
            );
        });
    }

    schedulePostStickSave(element);

    return true;
}

/**
 * Applies a theme to a PostStick.
 *
 * @param {HTMLElement} element
 * @param {string} theme
 * @returns {boolean}
 */
function setPostStickTheme(element, theme) {
    const value = String(theme).trim().toLowerCase();

    if (!['light', 'dark'].includes(value)) {
        return false;
    }

    element.dataset.postStickTheme = value;

    schedulePostStickSave(element);

    return true;
}

/* ==========================================================
   STATE PERSISTENCE
   ========================================================== */

/**
 * Collects the current state of a PostStick.
 *
 * @param {HTMLElement} element
 * @returns {Object}
 */
function collectPostStickState(element) {
    const rect = element.getBoundingClientRect();

    const title = element.querySelector('.post-stick-title');
    const content = element.querySelector(
        '[data-post-stick-content]'
    );

    return {
        id: ensurePostStickId(element),

        left: rect.left,
        top: rect.top,

        width: rect.width,
        height: rect.height,

        title: title?.textContent || 'New note',

        content: content
            ? sanitizePostStickContent(content.innerHTML)
            : '',

        theme: element.dataset.postStickTheme || 'light',

        color: element.dataset.postStickColor || 'yellow',

        created: element.dataset.postStickCreated === 'true',

        closed: false
    };
}

/**
 * Saves the current state of a PostStick.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function savePostStick(element) {
    if (!element.isConnected) {
        return;
    }

    try {
        const state = collectPostStickState(element);

        localStorage.setItem(
            getStorageKey(element),
            JSON.stringify(state)
        );

        if (state.created) {
            registerCreatedPostStick(state.id);
        }

    } catch (error) {
        console.warn(
            'PostStick: unable to save state.',
            error
        );
    }
}

/**
 * Schedules a delayed save.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function schedulePostStickSave(element) {
    const previousTimeout = saveTimeouts.get(element);

    if (previousTimeout) {
        clearTimeout(previousTimeout);
    }

    const timeout = setTimeout(() => {
        savePostStick(element);
        saveTimeouts.delete(element);
    }, 250);

    saveTimeouts.set(element, timeout);
}

/**
 * Restores a previously saved PostStick state.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function restorePostStick(element) {
    const state = readPostStickState(element);

    if (!state) {
        return;
    }

    if (state.closed === true) {
        element.remove();
        return;
    }

    if (
        typeof state.left === 'number' &&
        typeof state.top === 'number'
    ) {
        element.style.left = `${state.left}px`;
        element.style.top = `${state.top}px`;

        element.style.right = 'auto';
        element.style.bottom = 'auto';
    }

    if (
        typeof state.width === 'number' &&
        typeof state.height === 'number'
    ) {
        element.style.width = `${Math.max(
            MIN_WIDTH,
            state.width
        )}px`;

        element.style.height = `${Math.max(
            MIN_HEIGHT,
            state.height
        )}px`;
    }

    if (typeof state.title === 'string') {
        const title = element.querySelector('.post-stick-title');

        if (title) {
            title.textContent = state.title;
        }
    }

    if (typeof state.content === 'string') {
        const content = element.querySelector(
            '[data-post-stick-content]'
        );

        if (content) {
            content.innerHTML = sanitizePostStickContent(
                state.content
            );
        }
    }

    if (typeof state.theme === 'string') {
        setPostStickTheme(element, state.theme);
    }

    if (typeof state.color === 'string') {
        setPostStickColor(element, state.color);
    }

    if (state.created === true) {
        element.dataset.postStickCreated = 'true';
    }
}

/* ==========================================================
   DRAGGING
   ========================================================== */

/**
 * Initializes dragging behavior.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function initializeDragging(element) {
    if (
        element.dataset.postStickDraggable === 'false'
    ) {
        return;
    }

    const handle = element.querySelector(
        '[data-post-stick-drag-handle]'
    );

    if (!handle) {
        return;
    }

    handle.style.cursor = 'move';
    handle.style.touchAction = 'none';

    let dragging = false;

    let pointerStartX = 0;
    let pointerStartY = 0;

    let elementStartX = 0;
    let elementStartY = 0;

    let activePointerId = null;

    handle.addEventListener('pointerdown', event => {
        if (event.button !== 0 || dragging) {
            return;
        }

        if (
            event.target.closest(
                'button, a, input, select, textarea, [contenteditable="true"]'
            )
        ) {
            return;
        }

        const rect = element.getBoundingClientRect();

        pointerStartX = event.clientX;
        pointerStartY = event.clientY;

        elementStartX = rect.left;
        elementStartY = rect.top;

        element.style.left = `${rect.left}px`;
        element.style.top = `${rect.top}px`;

        element.style.right = 'auto';
        element.style.bottom = 'auto';

        dragging = true;
        activePointerId = event.pointerId;

        element.style.zIndex = String(
            ++highestPostStickZIndex
        );

        try {
            handle.setPointerCapture(event.pointerId);
        } catch {
            dragging = false;
            activePointerId = null;
            return;
        }

        event.preventDefault();
    });

    handle.addEventListener('pointermove', event => {
        if (
            !dragging ||
            event.pointerId !== activePointerId
        ) {
            return;
        }

        const deltaX = event.clientX - pointerStartX;
        const deltaY = event.clientY - pointerStartY;

        const rect = element.getBoundingClientRect();

        const minVisibleWidth = Math.min(60, rect.width);
        const minVisibleHeight = Math.min(38, rect.height);

        const maxX = Math.max(
            0,
            window.innerWidth - minVisibleWidth
        );

        const maxY = Math.max(
            0,
            window.innerHeight - minVisibleHeight
        );

        const nextX = Math.max(
            0,
            Math.min(elementStartX + deltaX, maxX)
        );

        const nextY = Math.max(
            0,
            Math.min(elementStartY + deltaY, maxY)
        );

        element.style.left = `${nextX}px`;
        element.style.top = `${nextY}px`;
    });

    const stopDragging = event => {
        if (
            !dragging ||
            (event.pointerId !== undefined &&
                event.pointerId !== activePointerId)
        ) {
            return;
        }

        dragging = false;
        activePointerId = null;

        savePostStick(element);
    };

    handle.addEventListener('pointerup', stopDragging);
    handle.addEventListener('pointercancel', stopDragging);
    handle.addEventListener('lostpointercapture', stopDragging);
}

/* ==========================================================
   RESIZING
   ========================================================== */

/**
 * Initializes resizing and observes dimension changes.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function initializeResizing(element) {
    if (element.dataset.postStickResizable === 'false') {
        element.style.resize = 'none';
        return;
    }

    element.style.resize = 'both';

    if (typeof ResizeObserver === 'undefined') {
        return;
    }

    const observer = new ResizeObserver(() => {
        schedulePostStickSave(element);
    });

    observer.observe(element);

    resizeObservers.set(element, observer);
}

/* ==========================================================
   COLOR MENU
   ========================================================== */

/**
 * Toggles the color palette.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function toggleColorMenu(element) {
    const menu = element.querySelector(
        '[data-post-stick-color-menu]'
    );

    if (!menu) {
        return;
    }

    const isHidden = menu.hidden;

    menu.hidden = !isHidden;

    const toggle = element.querySelector(
        '[data-post-stick-action="toggle-color-menu"]'
    );

    if (toggle) {
        toggle.setAttribute(
            'aria-expanded',
            isHidden ? 'true' : 'false'
        );
    }
}

/**
 * Closes the color palette.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function closeColorMenu(element) {
    const menu = element.querySelector(
        '[data-post-stick-color-menu]'
    );

    if (menu) {
        menu.hidden = true;
    }

    const toggle = element.querySelector(
        '[data-post-stick-action="toggle-color-menu"]'
    );

    if (toggle) {
        toggle.setAttribute('aria-expanded', 'false');
    }
}

/**
 * Initializes color palette interactions.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function initializeColorMenu(element) {
    const menu = element.querySelector(
        '[data-post-stick-color-menu]'
    );

    if (!menu) {
        return;
    }

    menu.addEventListener('click', event => {
        const option = event.target.closest(
            '[data-post-stick-color-option]'
        );

        if (!option || !menu.contains(option)) {
            return;
        }

        const color = option.dataset.postStickColorOption;

        if (setPostStickColor(element, color)) {
            closeColorMenu(element);
            savePostStick(element);
        }
    });

    document.addEventListener('click', event => {
        if (
            !element.contains(event.target) &&
            !menu.hidden
        ) {
            closeColorMenu(element);
        }
    });
}

/* ==========================================================
   CONTENT FORMATTING
   ========================================================== */

/**
 * Executes a formatting command.
 *
 * @param {HTMLElement} element
 * @param {string} action
 * @returns {void}
 */
function executeFormattingAction(element, action) {
    const content = element.querySelector(
        '[data-post-stick-content]'
    );

    if (!content) {
        return;
    }

    const commands = {
        bold: 'bold',
        italic: 'italic',
        underline: 'underline',
        strikethrough: 'strikeThrough',
        list: 'insertUnorderedList'
    };

    if (action === 'image') {
        openImagePicker(element);
        return;
    }

    const command = commands[action];

    if (!command) {
        return;
    }

    content.focus();

    document.execCommand(command, false, null);

    schedulePostStickSave(element);
}

/* ==========================================================
   IMAGE INSERTION
   ========================================================== */

/**
 * Opens the image file picker.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function openImagePicker(element) {
    const content = element.querySelector(
        '[data-post-stick-content]'
    );

    if (!content) {
        return;
    }

    const input = document.createElement('input');

    input.type = 'file';
    input.accept = 'image/png,image/jpeg,image/gif,image/webp';
    input.hidden = true;

    document.body.appendChild(input);

    input.addEventListener('change', () => {
        const file = input.files?.[0];

        if (!file) {
            input.remove();
            return;
        }

        if (!file.type.startsWith('image/')) {
            console.warn('PostStick: unsupported image format.');
            input.remove();
            return;
        }

        if (file.size > MAX_IMAGE_SIZE) {
            console.warn(
                'PostStick: image exceeds the 2 MB limit.'
            );

            input.remove();
            return;
        }

        const reader = new FileReader();

        reader.addEventListener('load', () => {
            if (typeof reader.result !== 'string') {
                input.remove();
                return;
            }

            content.focus();

            document.execCommand(
                'insertImage',
                false,
                reader.result
            );

            schedulePostStickSave(element);

            input.remove();
        });

        reader.addEventListener('error', () => {
            console.warn('PostStick: unable to read image.');
            input.remove();
        });

        reader.readAsDataURL(file);
    });

    input.addEventListener('cancel', () => {
        input.remove();
    });

    input.click();
}

/* ==========================================================
   ADDING NOTES
   ========================================================== */

/**
 * Creates a new PostStick from an existing note.
 *
 * @param {HTMLElement} source
 * @returns {HTMLElement|null}
 */
function createPostStick(source) {
    const note = source.cloneNode(true);

    note.id = generatePostStickId();

    note.dataset.postStickCreated = 'true';

    delete note.dataset.postStickInitialized;

    const title = note.querySelector('.post-stick-title');
    const content = note.querySelector(
        '[data-post-stick-content]'
    );

    if (title) {
        title.textContent = 'New note';
    }

    if (content) {
        content.innerHTML = '';
    }

    const menu = note.querySelector(
        '[data-post-stick-color-menu]'
    );

    if (menu) {
        menu.hidden = true;
    }

    note.style.left = 'auto';
    note.style.top = 'auto';
    note.style.right = 'auto';
    note.style.bottom = 'auto';

    const sourceRect = source.getBoundingClientRect();

    const offset = 30;

    const nextX = Math.min(
        sourceRect.left + offset,
        Math.max(0, window.innerWidth - 60)
    );

    const nextY = Math.min(
        sourceRect.top + offset,
        Math.max(0, window.innerHeight - 60)
    );

    note.style.left = `${nextX}px`;
    note.style.top = `${nextY}px`;

    document.body.appendChild(note);

    initializePostStick(note);

    savePostStick(note);

    return note;
}

/**
 * Restores dynamically created notes from localStorage.
 *
 * @param {ParentNode} root
 * @returns {void}
 */
function restoreCreatedPostSticks(root) {
    const documentRoot = root instanceof Document
        ? root
        : root.ownerDocument;

    if (!documentRoot) {
        return;
    }

    const ids = getCreatedPostStickIds();

    if (ids.length === 0) {
        return;
    }

    const template = documentRoot.querySelector(
        COMPONENT_SELECTOR
    );

    if (!template) {
        return;
    }

    ids.forEach(id => {
        if (documentRoot.getElementById(id)) {
            return;
        }

        const state = (() => {
            try {
                const stored = localStorage.getItem(
                    `${STORAGE_PREFIX}${id}`
                );

                return stored ? JSON.parse(stored) : null;

            } catch {
                return null;
            }
        })();

        if (!state || state.closed === true) {
            unregisterCreatedPostStick(id);
            return;
        }

        const note = template.cloneNode(true);

        note.id = id;

        note.dataset.postStickCreated = 'true';

        delete note.dataset.postStickInitialized;

        documentRoot.body.appendChild(note);

        initializePostStick(note);
    });
}

/* ==========================================================
   CLOSING NOTES
   ========================================================== */

/**
 * Closes a PostStick and records its closed state.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function closePostStick(element) {
    const id = ensurePostStickId(element);

    const timeout = saveTimeouts.get(element);

    if (timeout) {
        clearTimeout(timeout);
        saveTimeouts.delete(element);
    }

    const observer = resizeObservers.get(element);

    if (observer) {
        observer.disconnect();
        resizeObservers.delete(element);
    }

    try {
        const state = collectPostStickState(element);

        state.closed = true;

        localStorage.setItem(
            getStorageKey(element),
            JSON.stringify(state)
        );

    } catch (error) {
        console.warn(
            'PostStick: unable to save closed state.',
            error
        );
    }

    if (element.dataset.postStickCreated === 'true') {
        unregisterCreatedPostStick(id);
    }

    element.remove();
}

/* ==========================================================
   EVENT HANDLING
   ========================================================== */

/**
 * Initializes all interactive actions for a note.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function initializeActions(element) {
    element.addEventListener('click', event => {
        const actionButton = event.target.closest(
            '[data-post-stick-action]'
        );

        if (!actionButton || !element.contains(actionButton)) {
            return;
        }

        const action = actionButton.dataset.postStickAction;

        switch (action) {
            case 'add':
                createPostStick(element);
                break;

            case 'close':
                closePostStick(element);
                break;

            case 'toggle-color-menu':
                toggleColorMenu(element);
                break;

            case 'bold':
            case 'italic':
            case 'underline':
            case 'strikethrough':
            case 'list':
            case 'image':
                event.preventDefault();
                executeFormattingAction(element, action);
                break;
        }
    });

    element.addEventListener('input', event => {
        if (
            event.target.matches(
                '[data-post-stick-content]'
            )
        ) {
            schedulePostStickSave(element);
        }
    });

    element.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeColorMenu(element);
        }
    });
}

/* ==========================================================
   INITIALIZATION
   ========================================================== */

let highestPostStickZIndex = 1000;

/**
 * Initializes a single PostStick.
 *
 * @param {HTMLElement} element
 * @returns {void}
 */
function initializePostStick(element) {
    if (element.dataset.postStickInitialized === 'true') {
        return;
    }

    ensurePostStickId(element);

    restorePostStick(element);

    if (!element.isConnected) {
        return;
    }

    initializeDragging(element);
    initializeResizing(element);
    initializeColorMenu(element);
    initializeActions(element);

    element.dataset.postStickInitialized = 'true';

    const currentZIndex = Number.parseInt(
        getComputedStyle(element).zIndex,
        10
    );

    if (Number.isFinite(currentZIndex)) {
        highestPostStickZIndex = Math.max(
            highestPostStickZIndex,
            currentZIndex
        );
    }
}

/**
 * Initializes all PostStick elements inside a container.
 *
 * @param {ParentNode} root
 * @returns {void}
 */
export function initPostSticks(root = document) {
    restoreCreatedPostSticks(root);

    const elements = root.querySelectorAll(
        COMPONENT_SELECTOR
    );

    elements.forEach(initializePostStick);
}

/* ==========================================================
   PAGE LIFECYCLE
   ========================================================== */

/**
 * Saves all active PostStick elements.
 *
 * @returns {void}
 */
function saveAllPostSticks() {
    document.querySelectorAll(COMPONENT_SELECTOR).forEach(element => {
        if (element.dataset.postStickInitialized === 'true') {
            savePostStick(element);
        }
    });
}

window.addEventListener('pagehide', saveAllPostSticks);

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') {
        saveAllPostSticks();
    }
});

/* ==========================================================
   INITIAL STARTUP
   ========================================================== */

initPostSticks();
