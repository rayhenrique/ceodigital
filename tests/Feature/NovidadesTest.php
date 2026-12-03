<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NovidadesTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'operador',
            'status_ativo' => true,
            'ultima_versao_lida' => null,
        ]);
    }

    /**
     * Testa se um usuário autenticado consegue acessar a central de novidades e histórico.
     */
    public function test_usuario_autenticado_pode_acessar_pagina_de_novidades(): void
    {
        $response = $this->actingAs($this->user)->get(route('novidades.index'));

        $response->assertOk();
        $response->assertSee('Central de Novidades');
        $response->assertSee('Histórico de Versões');
        $response->assertSee('v' . config('changelog.versao_atual'));
        $response->assertSee('Módulo de Feriados');
    }

    /**
     * Testa se o modal de novidades é renderizado para um usuário que ainda não leu a versão atual.
     */
    public function test_modal_de_novidades_renderizado_para_usuario_com_versao_pendente(): void
    {
        $this->assertNull($this->user->ultima_versao_lida);

        $versaoAtual = (string) config('changelog.versao_atual');
        $tituloAtual = (string) config("changelog.releases.{$versaoAtual}.titulo");

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee($tituloAtual);
        $response->assertSee('Entendi, acessar o sistema!');
        $response->assertSee('v' . $versaoAtual);
    }

    /**
     * Testa se o usuário consegue registrar ciência da versão atual via endpoint assíncrono.
     */
    public function test_usuario_pode_marcar_versao_como_lida(): void
    {
        $versaoAtual = config('changelog.versao_atual');

        $response = $this->actingAs($this->user)->postJson(route('novidades.marcar-lida'), [
            'versao' => $versaoAtual,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'versao' => $versaoAtual,
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'ultima_versao_lida' => $versaoAtual,
        ]);
    }

    /**
     * Testa que o modal de novidades não é renderizado caso o usuário já tenha lido a versão atual.
     */
    public function test_modal_nao_renderiza_se_usuario_ja_leu_a_versao_atual(): void
    {
        $versaoAtual = config('changelog.versao_atual');
        $this->user->update(['ultima_versao_lida' => $versaoAtual]);

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Entendi, acessar o sistema!');
    }
}
