<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UbsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $unidades = [
            [
                'nome' => 'UBS Hamilton Falcão',
                'endereco' => 'Av. Menino Marcelo, 1200 - Serraria',
                'diretor' => 'Dra. Mariana Albuquerque',
                'contato' => '(82) 3315-1001',
            ],
            [
                'nome' => 'UBS Maria Teresa Holanda',
                'endereco' => 'Rua do Sol, 45 - Centro',
                'diretor' => 'Dr. Carlos Eduardo Lima',
                'contato' => '(82) 3315-1002',
            ],
            [
                'nome' => 'UBS Roland Simon',
                'endereco' => 'Av. Fernandes Lima, 850 - Farol',
                'diretor' => 'Enf. Patrícia Gomes',
                'contato' => '(82) 3315-1003',
            ],
            [
                'nome' => 'UBS José Araújo Silva',
                'endereco' => 'Rua Comendador Palmeira, 310 - Jacintinho',
                'diretor' => 'Dr. Fernando Mendonça',
                'contato' => '(82) 3315-1004',
            ],
            [
                'nome' => 'UBS Pitanguinha',
                'endereco' => 'Rua Santo Antônio, 90 - Pitanguinha',
                'diretor' => 'Dra. Juliana Cavalcante',
                'contato' => '(82) 3315-1005',
            ],
            // UBSs Oficiais do Município de Teotônio Vilela - AL
            [
                'nome' => 'UBS 01 - Centro de Saúde Manuel A. de Santana',
                'endereco' => 'Rua Coronel João Malta Tavares, Centro, Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1201',
            ],
            [
                'nome' => 'UBS 02 - Centro de Saúde Teotônio Vilela',
                'endereco' => 'Centro, Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1202',
            ],
            [
                'nome' => 'USF 03 - Maria Lopes de Lima (Maria Cassimiro)',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1203',
            ],
            [
                'nome' => 'USF 04 - Francisca Assis Borges Pereira',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1204',
            ],
            [
                'nome' => 'USF 05 - Sineide Freire Monteiro',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1205',
            ],
            [
                'nome' => 'UBS 06 - Universitário Sérgio Celestino da Paixão Júnior',
                'endereco' => 'Bairro Universitário, Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1206',
            ],
            [
                'nome' => 'USF 07 - Jumelícia M. Conceição',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1207',
            ],
            [
                'nome' => 'USF 08 - Gulandim',
                'endereco' => 'Povoado Gulandim, Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1208',
            ],
            [
                'nome' => 'USF 09 - Água de Meninos',
                'endereco' => 'Povoado Água de Meninos, Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1209',
            ],
            [
                'nome' => 'USF 10 - Imburi do Inácio',
                'endereco' => 'Povoado Imburi do Inácio, Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1210',
            ],
            [
                'nome' => 'USF 11 - Ten. José Albino',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1211',
            ],
            [
                'nome' => 'USF 12 - Manoel Jacinto G. da Silva',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1212',
            ],
            [
                'nome' => 'USF 13 - José Belarmino Soares',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1213',
            ],
            [
                'nome' => 'USF 14 - Celestrina Maria Dias',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1214',
            ],
            [
                'nome' => 'PSF 15 - Neuza Josefa do Nascimento Firmino',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1215',
            ],
            [
                'nome' => 'USF 16 - João Lourival de Souza',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1216',
            ],
            [
                'nome' => 'UBS 17 - Unidade Básica de Saúde 17',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1217',
            ],
            [
                'nome' => 'UBS 18 - Matão do Roberto',
                'endereco' => 'Povoado Matão do Roberto, Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1218',
            ],
            [
                'nome' => 'USF 19 - Sandra Maria da Silva',
                'endereco' => 'Teotônio Vilela - AL',
                'diretor' => 'Coordenação Atenção Básica',
                'contato' => '(82) 3543-1219',
            ],
        ];

        foreach ($unidades as $ubs) {
            DB::table('ubs')->updateOrInsert(
                ['nome' => $ubs['nome']],
                [
                    'endereco' => $ubs['endereco'],
                    'diretor' => $ubs['diretor'],
                    'contato' => $ubs['contato'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
