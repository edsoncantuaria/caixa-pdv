<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CnpjController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NfeImportController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

Route::get('/', LandingController::class)->defaults('locale', 'pt_BR')->name('landing');
Route::get('/en', LandingController::class)->defaults('locale', 'en')->name('landing.en');
Route::get('/r/{token}', [ReceiptController::class, 'publicShow'])->name('receipts.public');
Route::get('/api/docs', [IntegrationController::class, 'docs'])->name('api.docs');

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/entrar', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/criar-conta', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/criar-conta', [AuthController::class, 'register'])->name('register.store');
    Route::get('/recuperar-acesso', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/recuperar-acesso', [AuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/redefinir-senha/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/redefinir-senha', [AuthController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/sair', [AuthController::class, 'logout'])->name('logout');
    Route::post('/operador/pin', [AuthController::class, 'switchOperatorPin'])->name('operator.pin');

    Route::get('/primeiros-passos', [OnboardingController::class, 'index'])->name('onboarding.index');
    Route::post('/primeiros-passos/loja', [OnboardingController::class, 'saveStore'])->name('onboarding.store');
    Route::post('/primeiros-passos/produto', [OnboardingController::class, 'quickProduct'])->name('onboarding.product');
    Route::post('/primeiros-passos/concluir', [OnboardingController::class, 'finish'])->name('onboarding.finish');

    Route::get('/pdv', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pdv/vender', [PosController::class, 'checkout'])->name('pos.checkout');
    Route::post('/pdv/sync', [PosController::class, 'syncOffline'])->name('pos.sync');
    Route::post('/pdv/pix', [PosController::class, 'pixIntent'])->name('pos.pix');
    Route::post('/pdv/gaveta', [PosController::class, 'kickDrawer'])->name('pos.drawer');

    Route::get('/caixa', [CashRegisterController::class, 'index'])->name('cash.index');
    Route::post('/caixa/abrir', [CashRegisterController::class, 'open'])->name('cash.open');
    Route::post('/caixa/movimentar', [CashRegisterController::class, 'movement'])->name('cash.movement');
    Route::post('/caixa/fechar', [CashRegisterController::class, 'close'])->name('cash.close');

    Route::get('/vendas', [ReceiptController::class, 'index'])->name('sales.index');
    Route::get('/a-receber', [ReceivableController::class, 'index'])->name('receivables.index');
    Route::post('/a-receber/{installment}/baixar', [ReceivableController::class, 'settle'])->name('receivables.settle');
    Route::post('/a-receber/venda/{sale}/perda', [ReceivableController::class, 'writeOff'])->name('receivables.write-off');
    Route::get('/a-receber/{installment}/recibo', [ReceivableController::class, 'receiptShow'])->name('receivables.receipt.show');
    Route::get('/a-receber/{installment}/recibo/termico', [ReceivableController::class, 'receiptThermal'])->name('receivables.receipt.thermal');
    Route::get('/a-receber/{installment}/recibo/pdf', [ReceivableController::class, 'receiptPdf'])->name('receivables.receipt.pdf');
    Route::get('/recibos/{sale}', [ReceiptController::class, 'show'])->name('receipts.show');
    Route::get('/recibos/{sale}/termico', [ReceiptController::class, 'thermal'])->name('receipts.thermal');
    Route::post('/recibos/{sale}/reimprimir', [ReceiptController::class, 'reprint'])->name('receipts.reprint');
    Route::get('/recibos/{sale}/escpos', [ReceiptController::class, 'escpos'])->name('receipts.escpos');
    Route::get('/recibos/{sale}/pdf', [ReceiptController::class, 'pdf'])->name('receipts.pdf');
    Route::post('/recibos/{sale}/cancelar', [ReceiptController::class, 'cancel'])->name('receipts.cancel');

    Route::get('/estoque', [ProductController::class, 'index'])->name('products.index');
    Route::post('/estoque', [ProductController::class, 'store'])->name('products.store');
    Route::put('/estoque/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::post('/estoque/{product}/movimentar', [ProductController::class, 'adjustStock'])->name('products.adjust');
    Route::post('/estoque/importar', [ProductController::class, 'importCsv'])->name('products.import');
    Route::get('/estoque/exportar', [ProductController::class, 'exportCsv'])->name('products.export');

    Route::get('/estoque/nfe', [NfeImportController::class, 'create'])->name('nfe.create');
    Route::get('/estoque/nfe/exemplo', [NfeImportController::class, 'example'])->name('nfe.example');
    Route::post('/estoque/nfe', [NfeImportController::class, 'preview'])->middleware('throttle:20,1')->name('nfe.preview');
    Route::get('/estoque/nfe/previa', [NfeImportController::class, 'show'])->name('nfe.show');
    Route::post('/estoque/nfe/aplicar', [NfeImportController::class, 'apply'])->middleware('throttle:20,1')->name('nfe.apply');
    Route::get('/estoque/nfe/notas', [NfeImportController::class, 'history'])->name('nfe.history');

    Route::get('/relatorios', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/relatorios/csv', [ReportController::class, 'exportCsv'])->name('reports.csv');
    Route::get('/relatorios/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');

    Route::get('/integracoes', [IntegrationController::class, 'index'])->name('integrations.index');
    Route::post('/integracoes/tokens', [IntegrationController::class, 'createToken'])->name('integrations.tokens.create');
    Route::delete('/integracoes/tokens/{token}', [IntegrationController::class, 'revokeToken'])->name('integrations.tokens.revoke');
    Route::post('/integracoes/webhooks', [IntegrationController::class, 'createWebhook'])->name('integrations.webhooks.create');
    Route::delete('/integracoes/webhooks/{webhook}', [IntegrationController::class, 'deleteWebhook'])->name('integrations.webhooks.delete');
    Route::post('/integracoes/entregas/{delivery}/reenviar', [IntegrationController::class, 'retryDelivery'])->name('integrations.deliveries.retry');

    Route::get('/consulta/cnpj/{cnpj}', [CnpjController::class, 'show'])->middleware('throttle:20,1')->name('cnpj.show');
    Route::get('/configuracoes', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/configuracoes/loja', [SettingsController::class, 'updateStore'])->name('settings.store');
    Route::post('/configuracoes/equipe', [SettingsController::class, 'addMember'])->name('settings.team.add');
    Route::post('/configuracoes/equipe/{member}/alternar', [SettingsController::class, 'toggleMember'])->name('settings.team.toggle');
    Route::post('/configuracoes/totp/iniciar', [SettingsController::class, 'startTotp'])->name('settings.totp.start');
    Route::post('/configuracoes/totp/confirmar', [SettingsController::class, 'confirmTotp'])->name('settings.totp.confirm');
    Route::delete('/configuracoes/totp', [SettingsController::class, 'disableTotp'])->name('settings.totp.disable');
    Route::get('/configuracoes/exportar-tudo', [SettingsController::class, 'exportAll'])->name('settings.export');
    Route::get('/configuracoes/backup-sqlite', [SettingsController::class, 'backupSqlite'])->name('settings.backup');
    Route::delete('/configuracoes/conta', [SettingsController::class, 'deleteAccount'])->name('settings.delete');
});
