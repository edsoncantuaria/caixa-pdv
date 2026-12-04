<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditService;
use App\Domain\Support\Totp;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'totp_code' => ['nullable', 'string', 'max:10'],
        ]);

        $key = 'login:'.strtolower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 8)) {
            return back()->withErrors(['email' => 'Muitas tentativas. Aguarde um minuto e tente novamente.'])->onlyInput('email');
        }

        $user = User::query()->where('email', strtolower($data['email']))->first();
        if ($user === null || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);

            return back()->withErrors(['email' => 'E-mail ou senha incorretos.'])->onlyInput('email');
        }

        if ($user->totp_enabled_at !== null && $user->totp_secret) {
            if (empty($data['totp_code']) || ! Totp::verify((string) $user->totp_secret, (string) $data['totp_code'])) {
                RateLimiter::hit($key, 60);

                return back()
                    ->withErrors(['totp_code' => 'Informe o código de 6 dígitos do aplicativo autenticador.'])
                    ->withInput(['email' => $data['email'], 'needs_totp' => true]);
            }
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $this->audit->log($user->store_id, $user, 'auth.login', 'user', $user->id, [], $request->ip());

        if ($user->store && $user->store->onboarding_completed_at === null && $user->isOwner()) {
            return redirect()->route('onboarding.index');
        }

        return redirect()->intended(route('pos.index'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'pin' => ['nullable', 'digits_between:4,6'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $store = Store::create([
                'name' => trim($data['store_name']),
                'city' => 'Rio de Janeiro',
                'mei_enabled' => true,
                'mei_annual_limit_cents' => (int) config('pos.mei_annual_limit_cents', 8100000),
                'cashier_withdrawal_limit_cents' => (int) config('pos.cashier_withdrawal_limit_cents', 30000),
            ]);

            return User::create([
                'store_id' => $store->id,
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'role' => User::ROLE_OWNER,
                'password' => Hash::make($data['password']),
                'pin_hash' => ! empty($data['pin']) ? Hash::make($data['pin']) : null,
                'is_active' => true,
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        $this->audit->log($user->store_id, $user, 'auth.registered', 'store', $user->store_id, [], $request->ip());

        return redirect()->route('onboarding.index')->with('toast', 'Conta criada! Vamos deixar seu balcão pronto.');
    }

    public function showForgot(): View
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        // Sem enumeração: a resposta é a mesma exista o e-mail ou não
        PasswordBroker::sendResetLink(['email' => strtolower(trim($data['email']))]);

        return back()->with('toast', 'Se o e-mail estiver cadastrado, enviamos as instruções de recuperação.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $status = PasswordBroker::reset(
            [
                'email' => strtolower(trim($data['email'])),
                'token' => $data['token'],
                'password' => $data['password'],
                'password_confirmation' => (string) $request->input('password_confirmation'),
            ],
            function (User $user, string $password) use ($request) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                $this->audit->log($user->store_id, $user, 'auth.password_reset', 'user', $user->id, [], $request->ip());
            }
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Link inválido ou expirado. Peça um novo em "Esqueci a senha".'])->onlyInput('email');
        }

        return redirect()->route('login')->with('toast', 'Senha redefinida. Entre com a nova senha.');
    }

    public function switchOperatorPin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'digits_between:4,6'],
        ]);

        /** @var User $current */
        $current = $request->user();
        $candidates = User::query()
            ->where('store_id', $current->store_id)
            ->where('is_active', true)
            ->whereNotNull('pin_hash')
            ->get();

        $matched = $candidates->first(fn (User $u) => Hash::check($data['pin'], (string) $u->pin_hash));
        if ($matched === null) {
            return back()->withErrors(['pin' => 'PIN não reconhecido para nenhum operador ativo desta loja.']);
        }

        $previousId = $current->id;
        Auth::login($matched);
        $request->session()->regenerate();

        $this->audit->log(
            $matched->store_id,
            $matched,
            'operator.switched',
            'user',
            $matched->id,
            ['from_user_id' => $previousId, 'to_user_id' => $matched->id],
            $request->ip(),
        );

        return back()->with('toast', "Operador trocado para {$matched->name} ({$matched->roleLabel()}).");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('toast', 'Você saiu da conta.');
    }
}
