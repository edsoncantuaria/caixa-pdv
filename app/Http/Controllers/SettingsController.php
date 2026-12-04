<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditService;
use App\Domain\Support\Money;
use App\Domain\Support\Totp;
use App\Models\User;
use App\Rules\CpfOrCnpj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingsController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;

        $team = $store->users()->orderBy('role')->orderBy('name')->get();
        $audits = $store->auditLogs()->with('user')->latest('created_at')->limit(30)->get();

        $pendingTotpSecret = session('pending_totp_secret');
        $totpUri = $pendingTotpSecret
            ? Totp::provisioningUri('Point Of Sale', $user->email, $pendingTotpSecret)
            : null;

        return view('settings.index', [
            'store' => $store,
            'user' => $user,
            'team' => $team,
            'audits' => $audits,
            'canManageStore' => Gate::allows('manage-store'),
            'pendingTotpSecret' => $pendingTotpSecret,
            'totpUri' => $totpUri,
        ]);
    }

    public function updateStore(Request $request): RedirectResponse
    {
        Gate::authorize('manage-store');
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'document' => ['nullable', 'string', 'max:18', new CpfOrCnpj],
            'city' => ['required', 'string', 'max:64'],
            'pix_key' => ['nullable', 'string', 'max:140'],
            'pix_merchant_name' => ['nullable', 'string', 'max:60'],
            'receipt_footer' => ['nullable', 'string', 'max:240'],
            'mei_enabled' => ['nullable', 'boolean'],
            'mei_annual_limit' => ['nullable', 'string', 'max:24'],
            'blind_close_enabled' => ['nullable', 'boolean'],
            'cashier_withdrawal_limit' => ['nullable', 'string', 'max:24'],
        ]);

        $user->store->update([
            'name' => trim($data['name']),
            'document' => $data['document'] ? trim($data['document']) : null,
            'city' => trim($data['city']),
            'pix_key' => $data['pix_key'] ? trim($data['pix_key']) : null,
            'pix_merchant_name' => $data['pix_merchant_name'] ? trim($data['pix_merchant_name']) : trim($data['name']),
            'receipt_footer' => $data['receipt_footer'] ? trim($data['receipt_footer']) : null,
            'mei_enabled' => $request->boolean('mei_enabled'),
            'mei_annual_limit_cents' => ! empty($data['mei_annual_limit'])
                ? Money::parseToCents($data['mei_annual_limit'])
                : $user->store->mei_annual_limit_cents,
            'blind_close_enabled' => $request->boolean('blind_close_enabled'),
            'cashier_withdrawal_limit_cents' => ! empty($data['cashier_withdrawal_limit'])
                ? Money::parseToCents($data['cashier_withdrawal_limit'])
                : $user->store->cashier_withdrawal_limit_cents,
        ]);

        $this->audit->log($user->store_id, $user, 'store.updated', 'store', $user->store_id, [], $request->ip());

        return back()->with('toast', 'Configurações da loja atualizadas.');
    }

    public function addMember(Request $request): RedirectResponse
    {
        Gate::authorize('manage-team');
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', 'in:manager,cashier'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'pin' => ['required', 'digits_between:4,6'],
        ]);

        $member = User::create([
            'store_id' => $user->store_id,
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'pin_hash' => Hash::make($data['pin']),
            'is_active' => true,
        ]);

        $this->audit->log($user->store_id, $user, 'team.member_added', 'user', $member->id, ['role' => $member->role], $request->ip());

        return back()->with('toast', "Operador {$member->name} adicionado.");
    }

    public function toggleMember(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('manage-team');
        /** @var User $user */
        $user = $request->user();
        abort_unless($member->store_id === $user->store_id, 404);

        if ($member->id === $user->id) {
            return back()->withErrors(['team' => 'Você não pode desativar a própria conta por aqui.']);
        }

        $member->update(['is_active' => ! $member->is_active]);
        $this->audit->log($user->store_id, $user, 'team.member_toggled', 'user', $member->id, ['is_active' => $member->is_active], $request->ip());

        return back()->with('toast', 'Status do operador atualizado.');
    }

    public function startTotp(Request $request): RedirectResponse
    {
        session(['pending_totp_secret' => Totp::generateSecret()]);

        return back()->with('toast', 'Escaneie ou copie a chave TOTP e confirme com um código de 6 dígitos.');
    }

    public function confirmTotp(Request $request): RedirectResponse
    {
        $data = $request->validate(['totp_code' => ['required', 'digits:6']]);
        $secret = (string) session('pending_totp_secret', '');

        if ($secret === '' || ! Totp::verify($secret, $data['totp_code'])) {
            return back()->withErrors(['totp_code' => 'Código de verificação inválido. Confira o relógio do celular e tente novamente.']);
        }

        /** @var User $user */
        $user = $request->user();
        $user->update([
            'totp_secret' => $secret,
            'totp_enabled_at' => now(),
        ]);
        session()->forget('pending_totp_secret');

        $this->audit->log($user->store_id, $user, 'auth.totp_enabled', 'user', $user->id, [], $request->ip());

        return back()->with('toast', 'Verificação em duas etapas (TOTP) ativada.');
    }

    public function disableTotp(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->update(['totp_secret' => null, 'totp_enabled_at' => null]);
        $this->audit->log($user->store_id, $user, 'auth.totp_disabled', 'user', $user->id, [], $request->ip());

        return back()->with('toast', 'Verificação em duas etapas desativada.');
    }

    public function exportAll(Request $request): Response
    {
        Gate::authorize('manage-store');
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'version' => config('pos.version', '0.2.0'),
            'store' => $store->toArray(),
            'categories' => $store->categories()->get()->toArray(),
            'products' => $store->products()->get()->toArray(),
            'cash_registers' => $store->cashRegisters()->with('movements')->get()->toArray(),
            'sales' => $store->sales()->with(['items', 'payments'])->get()->toArray(),
            'audit_logs' => $store->auditLogs()->latest('created_at')->limit(500)->get()->toArray(),
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="pos-export-'.now()->format('Ymd-His').'.json"',
        ]);
    }

    public function backupSqlite(Request $request): BinaryFileResponse|RedirectResponse
    {
        Gate::authorize('manage-store');
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') === ':memory:') {
            return back()->withErrors(['backup' => 'Backup direto por arquivo disponível apenas quando rodando em SQLite em disco. Use Exportar JSON.']);
        }

        $tmpFile = storage_path('app/private/backup-'.now()->format('Ymd-His').'.sqlite');
        @mkdir(dirname($tmpFile), 0755, true);
        if (file_exists($tmpFile)) {
            @unlink($tmpFile);
        }

        DB::statement('VACUUM INTO '.DB::getPdo()->quote($tmpFile));

        return response()->download($tmpFile, 'pos-backup-'.now()->format('Ymd-His').'.sqlite')->deleteFileAfterSend(true);
    }

    public function deleteAccount(Request $request): RedirectResponse
    {
        Gate::authorize('manage-store');
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'confirm_email' => ['required', 'email'],
        ]);

        if (strtolower(trim($data['confirm_email'])) !== strtolower($user->email)) {
            return back()->withErrors(['confirm_email' => 'Digite exatamente o seu e-mail para confirmar a exclusão permanente.']);
        }

        $store = $user->store;
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        DB::transaction(function () use ($store) {
            $store->delete();
        });

        return redirect()->route('landing')->with('toast', 'Sua loja e todos os dados vinculados foram apagados permanentemente.');
    }
}
