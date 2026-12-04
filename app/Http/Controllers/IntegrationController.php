<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditService;
use App\Domain\Webhooks\WebhookDispatcher;
use App\Drivers\Contracts\ErpConnector;
use App\Drivers\Contracts\FiscalEmitter;
use App\Drivers\Contracts\NotificationDriver;
use App\Drivers\Contracts\PaymentDriver;
use App\Drivers\Contracts\PrinterDriver;
use App\Models\ApiToken;
use App\Models\User;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IntegrationController extends Controller
{
    public function __construct(
        private readonly WebhookDispatcher $webhooks,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('manage-integrations');
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;

        return view('integrations.index', [
            'tokens' => $store->apiTokens()->latest()->get(),
            'webhooks' => $store->webhooks()->latest()->get(),
            'deliveries' => WebhookDelivery::query()
                ->where('store_id', $store->id)
                ->with('webhook')
                ->latest()
                ->limit(25)
                ->get(),
            'availableScopes' => ApiToken::AVAILABLE_SCOPES,
            'availableEvents' => Webhook::EVENTS,
            'drivers' => [
                'Impressora' => app(PrinterDriver::class)->name(),
                'Pagamento' => app(PaymentDriver::class)->name(),
                'Notificação' => app(NotificationDriver::class)->name(),
                'Fiscal' => app(FiscalEmitter::class)->name().' (ponto de extensão)',
                'ERP' => app(ErpConnector::class)->name().' (ponto de extensão)',
            ],
        ]);
    }

    public function createToken(Request $request): RedirectResponse
    {
        Gate::authorize('manage-integrations');
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['string', 'in:'.implode(',', ApiToken::AVAILABLE_SCOPES)],
        ]);

        $plain = 'pos_live_'.Str::random(40);
        $token = ApiToken::create([
            'store_id' => $user->store_id,
            'user_id' => $user->id,
            'name' => trim($data['name']),
            'prefix' => substr($plain, 0, 14),
            'token_hash' => hash('sha256', $plain),
            'scopes' => array_values(array_unique($data['scopes'])),
        ]);

        $this->audit->log($user->store_id, $user, 'api_token.created', 'api_token', $token->id, ['scopes' => $token->scopes], $request->ip());

        return back()
            ->with('new_api_token', $plain)
            ->with('toast', 'Token de API criado. Copie agora — ele não será exibido novamente.');
    }

    public function revokeToken(Request $request, ApiToken $token): RedirectResponse
    {
        Gate::authorize('manage-integrations');
        /** @var User $user */
        $user = $request->user();
        abort_unless($token->store_id === $user->store_id, 404);

        $token->update(['revoked_at' => now()]);
        $this->audit->log($user->store_id, $user, 'api_token.revoked', 'api_token', $token->id, [], $request->ip());

        return back()->with('toast', 'Token revogado.');
    }

    public function createWebhook(Request $request): RedirectResponse
    {
        Gate::authorize('manage-integrations');
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'url' => ['required', 'url', 'max:500'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', 'in:'.implode(',', Webhook::EVENTS)],
        ]);

        $secret = 'whsec_'.Str::random(32);
        $webhook = Webhook::create([
            'store_id' => $user->store_id,
            'name' => trim($data['name']),
            'url' => trim($data['url']),
            'secret' => $secret,
            'events' => array_values(array_unique($data['events'])),
            'is_active' => true,
        ]);

        $this->audit->log($user->store_id, $user, 'webhook.created', 'webhook', $webhook->id, ['events' => $webhook->events], $request->ip());

        return back()
            ->with('new_webhook_secret', $secret)
            ->with('toast', 'Webhook cadastrado. Guarde o segredo HMAC exibido abaixo.');
    }

    public function deleteWebhook(Request $request, Webhook $webhook): RedirectResponse
    {
        Gate::authorize('manage-integrations');
        /** @var User $user */
        $user = $request->user();
        abort_unless($webhook->store_id === $user->store_id, 404);

        $webhook->delete();

        return back()->with('toast', 'Webhook removido.');
    }

    public function retryDelivery(Request $request, WebhookDelivery $delivery): RedirectResponse
    {
        Gate::authorize('manage-integrations');
        /** @var User $user */
        $user = $request->user();
        abort_unless($delivery->store_id === $user->store_id, 404);

        $this->webhooks->deliver($delivery);

        return back()->with('toast', 'Reentrega de webhook disparada.');
    }

    public function docs(): View
    {
        return view('integrations.api-docs');
    }
}
