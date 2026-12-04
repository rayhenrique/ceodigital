<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seeder descontinuado por segurança para impedir credenciais fixas ou sobrescrita de contas.
     * Utilize o comando interativo "php artisan admin:create".
     */
    public function run(): void
    {
        $this->command?->warn(
            'O provisionamento de administradores via seeder foi desativado por segurança. Utilize: php artisan admin:create'
        );
    }
}
