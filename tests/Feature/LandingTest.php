<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_landing_em_portugues_e_a_rota_padrao(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="pt-BR">', false)
            ->assertSee('Passe a venda.')
            ->assertSee('hreflang="en"', false);
    }

    public function test_landing_em_ingles_em_en(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Ring up the sale.')
            ->assertSee('hreflang="pt-BR"', false);
    }

    public function test_landing_nao_expoe_credenciais_de_teste_nem_emoji(): void
    {
        foreach (['/', '/en'] as $url) {
            $html = $this->get($url)->getContent();

            $this->assertStringNotContainsString('SenhaForte', $html);
            $this->assertStringNotContainsString('@exemplo.test', $html);
            $this->assertSame(0, preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $html));
        }
    }

    public function test_todas_as_capturas_existem_e_tem_dimensoes_declaradas(): void
    {
        $html = $this->get('/')->getContent();

        preg_match_all('/<img[^>]+src="(\/landing\/[^"]+)"[^>]*>/', $html, $m, PREG_SET_ORDER);

        $this->assertGreaterThanOrEqual(8, count($m));

        foreach ($m as [$tag, $src]) {
            $this->assertFileExists(public_path($src));
            $this->assertMatchesRegularExpression('/\swidth="\d+"/', $tag);
            $this->assertMatchesRegularExpression('/\sheight="\d+"/', $tag);
        }
    }

    public function test_paridade_de_chaves_entre_idiomas(): void
    {
        $pt = require lang_path('pt_BR/landing.php');
        $en = require lang_path('en/landing.php');

        $this->assertSame($this->keys($pt), $this->keys($en));
    }

    /** @return list<string> */
    private function keys(array $a, string $p = ''): array
    {
        $out = [];
        foreach ($a as $k => $v) {
            is_array($v) ? array_push($out, ...$this->keys($v, $p.$k.'.')) : $out[] = $p.$k;
        }

        return $out;
    }
}
