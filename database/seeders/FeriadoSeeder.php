<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Feriado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class FeriadoSeeder extends Seeder
{
    /**
     * Popula feriados nacionais padrão no sistema para o ano atual e o próximo.
     */
    public function run(): void
    {
        $anoAtual = (int) date('Y');
        self::gerarFeriadosNacionaisParaAno($anoAtual);
        self::gerarFeriadosNacionaisParaAno($anoAtual + 1);
    }

    /**
     * Gera ou sincroniza feriados nacionais e móveis do Brasil para um ano específico.
     *
     * @return int Quantidade de feriados criados ou atualizados
     */
    public static function gerarFeriadosNacionaisParaAno(int $ano): int
    {
        $feriadosFixos = [
            ['data' => sprintf('%04d-01-01', $ano), 'descricao' => 'Confraternização Universal', 'tipo' => 'nacional'],
            ['data' => sprintf('%04d-04-21', $ano), 'descricao' => 'Tiradentes', 'tipo' => 'nacional'],
            ['data' => sprintf('%04d-05-01', $ano), 'descricao' => 'Dia Mundial do Trabalho', 'tipo' => 'nacional'],
            ['data' => sprintf('%04d-09-07', $ano), 'descricao' => 'Independência do Brasil', 'tipo' => 'nacional'],
            ['data' => sprintf('%04d-10-12', $ano), 'descricao' => 'Nossa Senhora Aparecida', 'tipo' => 'nacional'],
            ['data' => sprintf('%04d-11-02', $ano), 'descricao' => 'Finados', 'tipo' => 'nacional'],
            ['data' => sprintf('%04d-11-15', $ano), 'descricao' => 'Proclamação da República', 'tipo' => 'nacional'],
            ['data' => sprintf('%04d-11-20', $ano), 'descricao' => 'Dia Nacional de Zumbi e da Consciência Negra', 'tipo' => 'nacional'],
            ['data' => sprintf('%04d-12-25', $ano), 'descricao' => 'Natal', 'tipo' => 'nacional'],
        ];

        // Cálculo dos feriados móveis baseados na Páscoa
        $feriadosMoveis = [];
        if (function_exists('easter_date')) {
            $timestampPascoa = easter_date($ano);
            $pascoa = Carbon::createFromTimestamp($timestampPascoa);

            // Carnaval (Terça-feira, 47 dias antes da Páscoa)
            $carnaval = $pascoa->copy()->subDays(47);
            // Sexta-feira Santa (Paixão de Cristo, 2 dias antes da Páscoa)
            $sextaSanta = $pascoa->copy()->subDays(2);
            // Corpus Christi (Quinta-feira, 60 dias após a Páscoa)
            $corpusChristi = $pascoa->copy()->addDays(60);

            $feriadosMoveis = [
                ['data' => $carnaval->toDateString(), 'descricao' => 'Carnaval', 'tipo' => 'ponto_facultativo'],
                ['data' => $sextaSanta->toDateString(), 'descricao' => 'Paixão de Cristo (Sexta-feira Santa)', 'tipo' => 'nacional'],
                ['data' => $corpusChristi->toDateString(), 'descricao' => 'Corpus Christi', 'tipo' => 'ponto_facultativo'],
            ];
        }

        $todosFeriados = array_merge($feriadosFixos, $feriadosMoveis);
        $totalAfetados = 0;

        foreach ($todosFeriados as $item) {
            Feriado::firstOrCreate(
                ['data' => $item['data']],
                [
                    'descricao' => $item['descricao'],
                    'tipo' => $item['tipo'],
                    'bloqueia_agendamento' => true,
                ]
            );
            $totalAfetados++;
        }

        return $totalAfetados;
    }
}
