<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use App\Notifications\ResetPasswordPt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $store = Store::create(['name' => 'Loja Teste', 'city' => 'Rio de Janeiro']);

        return User::create([
            'store_id' => $store->id,
            'name' => 'Dona',
            'email' => 'dona@loja.test',
            'role' => User::ROLE_OWNER,
            'password' => Hash::make('SenhaAntiga123'),
            'is_active' => true,
        ]);
    }

    public function test_login_page_never_shows_credentials(): void
    {
        $this->owner();

        $this->get('/entrar')->assertOk()->assertDontSee('dono@exemplo.test')->assertDontSee('SenhaForte123');
    }

    public function test_request_sends_notification_and_hides_whether_email_exists(): void
    {
        Notification::fake();
        $user = $this->owner();

        $this->post('/recuperar-acesso', ['email' => 'dona@loja.test'])->assertSessionHas('toast');
        Notification::assertSentTo($user, ResetPasswordPt::class);

        $this->post('/recuperar-acesso', ['email' => 'ninguem@loja.test'])->assertSessionHas('toast');
        Notification::assertSentTimes(ResetPasswordPt::class, 1);
    }

    public function test_reset_changes_password_once(): void
    {
        $user = $this->owner();
        $token = Password::createToken($user);

        $this->get("/redefinir-senha/{$token}?email=dona@loja.test")->assertOk()->assertSee($token);

        $payload = ['token' => $token, 'email' => 'dona@loja.test', 'password' => 'NovaSenha456', 'password_confirmation' => 'NovaSenha456'];
        $this->post('/redefinir-senha', $payload)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NovaSenha456', $user->fresh()->password));

        $this->post('/redefinir-senha', $payload)->assertSessionHasErrors('email');
    }
}
