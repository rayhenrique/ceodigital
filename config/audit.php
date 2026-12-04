<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Dias de Retenção do Log de Auditoria
    |--------------------------------------------------------------------------
    |
    | Define por quantos dias os registros de auditoria serão mantidos na base
    | de dados como referência para expurgos manuais (painel admin ou CLI).
    |
    */
    'retention_days' => (int) env('AUDIT_RETENTION_DAYS', 180),

    /*
    | Expurgo automático (model:prune) desativado por padrão para preservar
    | o histórico. Só deve ser habilitado após aprovação da política de retenção.
    */
    'auto_prune_enabled' => (bool) env('AUDIT_AUTO_PRUNE_ENABLED', false),
];
