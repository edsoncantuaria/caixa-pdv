<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CnpjLookupTest extends TestCase
{
    use RefreshDatabase;

    private const CNPJ = '11222333000181';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/consulta/cnpj/'.self::CNPJ)->assertUnauthorized();
    }

    public function test_returns_company_and_caches_result(): void
    {
        Http::fake(['*' => Http::response([
            'razao_social' => 'PADARIA DO CEDRO LTDA',
            'nome_fantasia' => 'Padaria do Cedro',
            'descricao_situacao_cadastral' => 'ATIVA',
            'municipio' => 'NITEROI',
            'uf' => 'RJ',
            'descricao_tipo_de_logradouro' => 'RUA',
            'logradouro' => 'DAS FLORES',
        ])]);
        $user = $this->owner();

        $first = $this->actingAs($user)->getJson('/consulta/cnpj/11222333000181');
        $first->assertOk()->assertJson(['razao_social' => 'PADARIA DO CEDRO LTDA', 'situacao' => 'ATIVA', 'logradouro' => 'RUA DAS FLORES']);
        $this->actingAs($user)->getJson('/consulta/cnpj/'.self::CNPJ)->assertOk();

        Http::assertSentCount(1);
    }

    public function test_rejects_invalid_cnpj_without_calling_api(): void
    {
        Http::fake();

        $this->actingAs($this->owner())->getJson('/consulta/cnpj/11222333000182')->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_unknown_cnpj_returns_404(): void
    {
        Http::fake(['*' => Http::response(['message' => 'CNPJ não encontrado'], 404)]);

        $this->actingAs($this->owner())->getJson('/consulta/cnpj/'.self::CNPJ)->assertNotFound();
    }

    public function test_provider_failure_returns_503_with_manual_fallback_message(): void
    {
        Http::fake(['*' => Http::response('erro', 500)]);

        $this->actingAs($this->owner())->getJson('/consulta/cnpj/'.self::CNPJ)
            ->assertStatus(503)
            ->assertJsonFragment(['message' => 'A consulta de CNPJ está indisponível no momento. Preencha os dados manualmente.']);
    }

    public function test_store_settings_validate_document_check_digits(): void
    {
        $owner = $this->owner();
        $payload = ['name' => 'Padaria do Cedro', 'city' => 'Niterói', 'pix_key' => '', 'pix_merchant_name' => '', 'receipt_footer' => ''];

        $this->actingAs($owner)->put('/configuracoes/loja', $payload + ['document' => '11.222.333/0001-82'])
            ->assertSessionHasErrors(['document' => 'O CNPJ informado é inválido.']);

        $this->actingAs($owner)->put('/configuracoes/loja', $payload + ['document' => '11.222.333/0001-81'])
            ->assertSessionDoesntHaveErrors();
        $this->assertSame('11.222.333/0001-81', Store::query()->find($owner->store_id)->document);
    }

    private function owner(): User
    {
        $this->post('/criar-conta', [
            'store_name' => 'Loja Teste',
            'name' => 'Dono Teste',
            'email' => 'dono'.uniqid().'@loja.test',
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
            'pin' => '1111',
        ]);

        return User::query()->latest('id')->firstOrFail();
    }
}
