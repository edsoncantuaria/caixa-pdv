<?php

namespace App\Providers;

use App\Drivers\Contracts\ErpConnector;
use App\Drivers\Contracts\FiscalEmitter;
use App\Drivers\Contracts\NotificationDriver;
use App\Drivers\Contracts\PaymentDriver;
use App\Drivers\Contracts\PrinterDriver;
use App\Drivers\Erp\NullErpConnector;
use App\Drivers\Fiscal\NullFiscalEmitter;
use App\Drivers\Notification\WhatsAppLinkDriver;
use App\Drivers\Payment\PixStaticPaymentDriver;
use App\Drivers\Printer\EscPosDriver;
use App\Listeners\DomainEventSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PrinterDriver::class, fn () => new EscPosDriver);
        $this->app->singleton(PaymentDriver::class, fn () => new PixStaticPaymentDriver);
        $this->app->singleton(NotificationDriver::class, fn () => new WhatsAppLinkDriver);
        $this->app->singleton(FiscalEmitter::class, fn () => new NullFiscalEmitter);
        $this->app->singleton(ErpConnector::class, fn () => new NullErpConnector);
    }

    public function boot(): void
    {
        Event::subscribe(DomainEventSubscriber::class);

        // SQLite WAL e foreign_keys para concorrência e integridade
        if (config('database.default') === 'sqlite') {
            try {
                $pdo = DB::connection()->getPdo();
                $pdo->exec('PRAGMA foreign_keys = ON;');
                if (config('database.connections.sqlite.database') !== ':memory:') {
                    $pdo->exec('PRAGMA journal_mode = WAL;');
                    $pdo->exec('PRAGMA busy_timeout = 5000;');
                }
            } catch (\Throwable) {
                // Ignora durante comandos antes da criação do arquivo SQLite
            }
        }

        // Permissões de negócio aplicadas no backend (Gates)
        Gate::define('manage-store', fn (User $user): bool => $user->isOwner());
        Gate::define('manage-catalog', fn (User $user): bool => $user->isManagerOrAbove());
        Gate::define('cancel-sale', fn (User $user): bool => $user->isManagerOrAbove());
        Gate::define('write-off-sale', fn (User $user): bool => $user->isManagerOrAbove());
        Gate::define('view-reports', fn (User $user): bool => $user->isManagerOrAbove());
        Gate::define('manage-integrations', fn (User $user): bool => $user->isOwner());
        Gate::define('manage-team', fn (User $user): bool => $user->isOwner());
        Gate::define('operate-pos', fn (User $user): bool => $user->is_active && $user->store_id !== null);
    }
}
