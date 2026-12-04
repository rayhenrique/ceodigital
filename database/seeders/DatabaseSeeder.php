<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Popula os cadastros estruturais do sistema sem criar usuários com senhas fixas ou previsíveis.
     */
    public function run(): void
    {
        $this->call([
            EspecialidadeSeeder::class,
            UbsSeeder::class,
        ]);

        if (! User::where('role', 'admin')->exists()) {
            $this->command?->warn(
                'Nenhum administrador cadastrado. Execute "php artisan admin:create" para provisionar uma conta administrativa com senha segura.'
            );
        }
    }
}
