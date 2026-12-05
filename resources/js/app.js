import Alpine from 'alpinejs';
import { createCashCloseForm } from './cash/close-form';
import { documentField } from './components/document-field';
import { landingTape } from './components/landing-tape';
import { confirmAction, registerConfirmSubmitHandler } from './lib/confirm';
import { formatBrl } from './lib/money';
import { initRevealOnScroll } from './lib/reveal';
import { registerServiceWorker } from './lib/service-worker';
import { posTheme } from './lib/theme';
import { createPosTerminal } from './pos/terminal';

window.Alpine = Alpine;
window.posTheme = posTheme;
window.formatBrl = formatBrl;
window.posConfirm = confirmAction;

posTheme.init();

Alpine.data('posTerminal', createPosTerminal);
Alpine.data('cashCloseForm', createCashCloseForm);
Alpine.data('landingTape', landingTape);
Alpine.data('documentField', documentField);

Alpine.start();

registerServiceWorker();
registerConfirmSubmitHandler();
document.addEventListener('DOMContentLoaded', initRevealOnScroll);
