import Alpine from 'alpinejs';
import { createCashCloseForm } from './cash/close-form';
import { documentField } from './components/document-field';
import { landingDemo } from './components/landing-demo';
import { stockBoard } from './components/stock-adjust';
import { confirmAction, registerConfirmSubmitHandler } from './lib/confirm';
import { formatBrl, formatPadCents } from './lib/money';
import { measureFixedBars, setLiveTotal } from './lib/live-total';
import { qrSvg } from './lib/qr-illustrative';
import { initRevealOnScroll } from './lib/reveal';
import { registerServiceWorker } from './lib/service-worker';
import { posTheme } from './lib/theme';
import { createPosTerminal } from './pos/terminal';

window.Alpine = Alpine;
window.posTheme = posTheme;
window.formatBrl = formatBrl;
window.formatPadCents = formatPadCents;
window.setLiveTotal = setLiveTotal;
window.measureFixedBars = measureFixedBars;
window.qrSvg = qrSvg;
window.posConfirm = confirmAction;

posTheme.init();

Alpine.data('posTerminal', createPosTerminal);
Alpine.data('cashCloseForm', createCashCloseForm);
Alpine.data('landingDemo', landingDemo);
Alpine.data('stockBoard', stockBoard);
Alpine.data('documentField', documentField);

Alpine.start();

registerServiceWorker();
registerConfirmSubmitHandler();
document.addEventListener('DOMContentLoaded', () => {
    initRevealOnScroll();
    measureFixedBars();
});
window.addEventListener('resize', measureFixedBars);
