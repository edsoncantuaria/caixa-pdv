const STORAGE_KEY = 'pos_offline_queue';

export const offlineActions = {
    loadQueue() {
        try {
            this.offlineQueue = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
        } catch {
            this.offlineQueue = [];
        }
    },

    enqueueOffline(payload) {
        this.offlineQueue.push(payload);
        localStorage.setItem(STORAGE_KEY, JSON.stringify(this.offlineQueue));
    },

    async syncOfflineQueue() {
        if (this.offlineQueue.length === 0 || this.syncing || !this.online) return;
        this.syncing = true;
        try {
            const response = await fetch(this.syncUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json' },
                body: JSON.stringify({ sales: this.offlineQueue }),
            });
            const data = await response.json();
            if (!response.ok || !data.ok) return;

            const syncedIds = new Set(
                data.results.filter((result) => result.status === 'synced').map((result) => result.client_uuid),
            );
            this.offlineQueue = this.offlineQueue.filter((sale) => !syncedIds.has(sale.client_uuid));
            localStorage.setItem(STORAGE_KEY, JSON.stringify(this.offlineQueue));
            if (syncedIds.size > 0) {
                window.dispatchEvent(new CustomEvent('pos-toast', { detail: `${syncedIds.size} venda(s) offline sincronizada(s).` }));
            }
        } catch {
            // Mantém a fila intacta para tentar de novo na próxima reconexão.
        } finally {
            this.syncing = false;
        }
    },
};
