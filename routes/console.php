<?php

declare(strict_types=1);

use App\Models\Auditoria;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expurgo automático de auditoria desativado: o histórico é preservado até aprovação de política de retenção.

/**
 * Comando manual para expurgo imediato de registros antigos de auditoria via terminal.
 */
Artisan::command('audit:purge {--days=180 : Quantidade de dias a preservar}', function () {
    $days = (int) $this->option('days');
    $dataLimite = now()->subDays($days);

    $total = Auditoria::where('created_at', '<=', $dataLimite)->count();

    if ($total === 0) {
        $this->info("Nenhum registro de auditoria anterior a {$dataLimite->format('d/m/Y')} ({$days} dias) para expurgar.");
        return;
    }

    // Expurgo via service para registrar a própria operação na trilha de auditoria
    $deletados = app(\App\Services\AuditoriaService::class)->expurgar($days, null, 'console_cli');
    $this->info("Sucesso: {$deletados} registros de auditoria anteriores a {$dataLimite->format('d/m/Y')} foram expurgados.");
})->purpose('Expurga registros antigos de auditoria mantendo apenas os últimos N dias');
