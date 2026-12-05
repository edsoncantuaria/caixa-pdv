const HID_IDLE_RESET_MS = 180;
const MIN_HID_CODE_LENGTH = 6;
const CATALOG_CACHE_KEY = 'pos_catalog_cache';

export function registerConnectivityListeners(terminal) {
    window.addEventListener('online', () => {
        terminal.online = true;
        terminal.syncOfflineQueue();
    });
    window.addEventListener('offline', () => {
        terminal.online = false;
    });
}

export function registerTerminalShortcuts(terminal) {
    window.addEventListener('keydown', (event) => handleTerminalKey(terminal, event));
}

function handleTerminalKey(terminal, event) {
    if (handleCommandKey(terminal, event)) return;
    if (isTypingTarget()) return;

    handleHidCapture(terminal, event);
}

function handleCommandKey(terminal, event) {
    if (event.key === 'F2') {
        event.preventDefault();
        terminal.$refs.searchInput?.focus();
        terminal.$refs.searchInput?.select();
        return true;
    }
    if (event.key === 'F4') {
        event.preventDefault();
        if (terminal.tenderOpen) {
            terminal.finalizeSale();
        } else {
            terminal.openTender();
        }
        return true;
    }
    if (event.key === 'F6') {
        event.preventDefault();
        terminal.showDiscount = true;
        terminal.$nextTick(() => terminal.$refs.discountField?.focus());
        return true;
    }
    if (event.key === 'Escape') {
        terminal.tenderOpen = false;
        terminal.pixModal = null;
        terminal.mobileCartOpen = false;
        terminal.stopCamera();
        return true;
    }

    return false;
}

function isTypingTarget() {
    const tag = document.activeElement?.tagName;

    return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';
}

function handleHidCapture(terminal, event) {
    if (event.key === 'Enter' && terminal.hidBuffer.length >= MIN_HID_CODE_LENGTH) {
        event.preventDefault();
        terminal.scanCode(terminal.hidBuffer);
        terminal.hidBuffer = '';
        return;
    }

    if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
        terminal.hidBuffer += event.key;
        clearTimeout(terminal.hidTimer);
        terminal.hidTimer = setTimeout(() => {
            terminal.hidBuffer = '';
        }, HID_IDLE_RESET_MS);
    }
}

export function cacheCatalog(products) {
    try {
        localStorage.setItem(CATALOG_CACHE_KEY, JSON.stringify(products));
    } catch {
        // Sem espaço no cache local: o catálogo continua vindo do servidor.
    }
}
