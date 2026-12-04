<?php

declare(strict_types=1);

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemandaReprimidaController;
use App\Http\Controllers\DentistaController;
use App\Http\Controllers\EspecialidadeController;
use App\Http\Controllers\FeriadoController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\NovidadeController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\UbsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas Públicas
|--------------------------------------------------------------------------
*/
Route::get('/', LandingPageController::class)->name('landing');

/*
|--------------------------------------------------------------------------
| Rotas Autenticadas e Ativas (Operadores e Administradores)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    // Dashboard Operacional
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Perfil do Usuário
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Módulo de Pacientes (Rotina Operacional: leitura, busca, cadastro e atualização; exclusão restrita a Admin)
    Route::resource('pacientes', PacienteController::class)->except(['destroy']);

    // Módulo de Agenda
    Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');
    Route::get('agenda/mensal', [AgendaController::class, 'mensal'])->name('agenda.mensal');
    Route::get('agenda/create', [AgendaController::class, 'create'])->name('agenda.create');
    Route::post('agenda', [AgendaController::class, 'store'])->name('agenda.store');
    Route::post('agenda/{agendamento}/chegada', [AgendaController::class, 'registrarChegada'])->name('agenda.chegada');
    Route::patch('agenda/{agendamento}/status', [AgendaController::class, 'atualizarStatus'])->name('agenda.status');
    Route::delete('agenda/{agendamento}', [AgendaController::class, 'destroy'])->name('agenda.destroy');

    // Demanda Reprimida (Fila de Espera)
    Route::get('demanda-reprimida', [DemandaReprimidaController::class, 'index'])->name('demanda-reprimida.index');
    Route::get('demanda-reprimida/create', [DemandaReprimidaController::class, 'create'])->name('demanda-reprimida.create');
    Route::post('demanda-reprimida', [DemandaReprimidaController::class, 'store'])->name('demanda-reprimida.store');
    Route::post('demanda-reprimida/{demanda}/promover', [DemandaReprimidaController::class, 'promover'])->name('demanda-reprimida.promover');
    Route::delete('demanda-reprimida/{demanda}', [DemandaReprimidaController::class, 'destroy'])->name('demanda-reprimida.destroy');

    // Relatórios Gerenciais
    Route::prefix('relatorios')->name('relatorios.')->group(function () {
        Route::get('/', [RelatorioController::class, 'index'])->name('index');
        Route::get('/absenteismo', [RelatorioController::class, 'absenteismo'])->name('absenteismo');
        Route::get('/producao', [RelatorioController::class, 'producao'])->name('producao');
        Route::get('/demanda-reprimida', [RelatorioController::class, 'demandaReprimida'])->name('demanda-reprimida');
    });

    // Consultas de Estrutura Clínica (Visualização permitida para Operadores)
    Route::get('ubs', [UbsController::class, 'index'])->name('ubs.index');
    Route::get('especialidades', [EspecialidadeController::class, 'index'])->name('especialidades.index');
    Route::get('dentistas', [DentistaController::class, 'index'])->name('dentistas.index');
    Route::get('feriados', [FeriadoController::class, 'index'])->name('feriados.index');

    // Central de Novidades e Controle de Versões (Changelog)
    Route::get('novidades', [NovidadeController::class, 'index'])->name('novidades.index');
    Route::post('novidades/marcar-lida', [NovidadeController::class, 'marcarLida'])->name('novidades.marcar-lida');

    /*
    |--------------------------------------------------------------------------
    | Rotas Exclusivas do Administrador (Protegidas pelo Middleware 'admin' e Policies)
    |--------------------------------------------------------------------------
    */
    Route::middleware('admin')->group(function () {
        // Exclusão de Pacientes (Exclusivo Admin)
        Route::delete('pacientes/{paciente}', [PacienteController::class, 'destroy'])->name('pacientes.destroy');

        // Gestão de Unidades Básicas de Saúde - UBS (Exclusivo Admin)
        Route::get('ubs/create', [UbsController::class, 'create'])->name('ubs.create');
        Route::post('ubs', [UbsController::class, 'store'])->name('ubs.store');
        Route::get('ubs/{ub}/edit', [UbsController::class, 'edit'])->name('ubs.edit');
        Route::match(['put', 'patch'], 'ubs/{ub}', [UbsController::class, 'update'])->name('ubs.update');
        Route::delete('ubs/{ub}', [UbsController::class, 'destroy'])->name('ubs.destroy');

        // Gestão de Especialidades (CRUD Completo)
        Route::get('especialidades/create', [EspecialidadeController::class, 'create'])->name('especialidades.create');
        Route::post('especialidades', [EspecialidadeController::class, 'store'])->name('especialidades.store');
        Route::get('especialidades/{especialidade}/edit', [EspecialidadeController::class, 'edit'])->name('especialidades.edit');
        Route::put('especialidades/{especialidade}', [EspecialidadeController::class, 'update'])->name('especialidades.update');
        Route::delete('especialidades/{especialidade}', [EspecialidadeController::class, 'destroy'])->name('especialidades.destroy');

        // Gestão de Dentistas e Grades Operacionais (CRUD Completo)
        Route::get('dentistas/create', [DentistaController::class, 'create'])->name('dentistas.create');
        Route::post('dentistas', [DentistaController::class, 'store'])->name('dentistas.store');
        Route::get('dentistas/{dentista}/edit', [DentistaController::class, 'edit'])->name('dentistas.edit');
        Route::put('dentistas/{dentista}', [DentistaController::class, 'update'])->name('dentistas.update');
        Route::delete('dentistas/{dentista}', [DentistaController::class, 'destroy'])->name('dentistas.destroy');

        // Gestão de Feriados e Recessos da Agenda
        Route::get('feriados/create', [FeriadoController::class, 'create'])->name('feriados.create');
        Route::post('feriados', [FeriadoController::class, 'store'])->name('feriados.store');
        Route::get('feriados/{feriado}/edit', [FeriadoController::class, 'edit'])->name('feriados.edit');
        Route::put('feriados/{feriado}', [FeriadoController::class, 'update'])->name('feriados.update');
        Route::delete('feriados/{feriado}', [FeriadoController::class, 'destroy'])->name('feriados.destroy');
        Route::post('feriados/importar-nacionais', [FeriadoController::class, 'importarNacionais'])->name('feriados.importar-nacionais');

        // Gestão de Usuários do Sistema
        Route::resource('users', UserController::class);
        Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

        // Trilha de Auditoria (RF24)
        Route::get('auditorias/exportar', [AuditoriaController::class, 'exportar'])->middleware('throttle:10,1')->name('auditorias.exportar');
        Route::post('auditorias/expurgar', [AuditoriaController::class, 'expurgar'])->middleware('throttle:10,1')->name('auditorias.expurgar');
        Route::get('auditorias', [AuditoriaController::class, 'index'])->name('auditorias.index');
        Route::get('auditorias/{auditoria}', [AuditoriaController::class, 'show'])->name('auditorias.show');
    });

    // Visualização de detalhes (após rotas /create para preservar precedência de roteamento e resposta 403 em /create)
    Route::get('ubs/{ub}', [UbsController::class, 'show'])->name('ubs.show');
    Route::get('dentistas/{dentista}', [DentistaController::class, 'show'])->name('dentistas.show');
});

require __DIR__.'/auth.php';
