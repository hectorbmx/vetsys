import Alpine from 'alpinejs';
import './bootstrap';
import { microchipCrop } from './microchip-crop';
import { initializeContextualTours } from './contextual-tours';
import { liveTableSearch } from './live-table-search';
import { initializeThemeSwitch } from './theme-switch';
import { initializeRowRemoval, removeDraftRow } from './row-removal';
import { appDialogs, initializeFormConfirmations } from './app-dialogs';

window.Alpine = Alpine;
window.appDialogs = appDialogs;
Alpine.data('liveTableSearch', liveTableSearch);
Alpine.data('microchipCrop', microchipCrop);

// Componentes Alpine
Alpine.data('pagoModal', (customerId, isMonthlyMode = false, accountBalance = 0) => ({
    open: false,
    amount: '',
    loading: false,
    distribution: [],
    leftover: 0,
    paymentMethodId: '',
    isCard: false,
    isMonthlyMode,
    accountBalance,

    fmt(val) {
        return parseFloat(val).toLocaleString('es-MX', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    },

    async fetchPreview() {
        if (this.isMonthlyMode) {
            this.distribution = [];
            this.leftover = 0;
            return;
        }

        const amt = parseFloat(this.amount);
        if (!amt || amt <= 0) {
            this.distribution = [];
            this.leftover = 0;
            return;
        }

        this.loading = true;

        try {
            const res = await fetch(
                `/client/customers/${customerId}/payments/preview?amount=${amt}`,
                { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }
            );
            const data = await res.json();
            this.distribution = data.distribution ?? [];
            this.leftover     = data.leftover ?? 0;
        } catch (e) {
            this.distribution = [];
            this.leftover = 0;
        } finally {
            this.loading = false;
        }
    }
}));

Alpine.start();

document.addEventListener('DOMContentLoaded', initializeContextualTours);
initializeThemeSwitch();
initializeFormConfirmations();
initializeRowRemoval();
window.removeDraftRow = removeDraftRow;
