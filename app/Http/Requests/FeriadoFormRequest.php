<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Feriado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeriadoFormRequest extends FormRequest
{
    /**
     * Determina se o usuário pode fazer esta requisição.
     */
    public function authorize(): bool
    {
        return ($this->user()?->status_ativo ?? false) && ($this->user()?->isAdmin() ?? false);
    }

    /**
     * Prepara os dados antes da validação.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'bloqueia_agendamento' => $this->boolean('bloqueia_agendamento', true),
        ]);
    }

    /**
     * Regras de validação para o feriado.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $feriado = $this->route('feriado');
        $feriadoId = $feriado instanceof Feriado ? $feriado->id : (is_numeric($feriado) ? (int) $feriado : null);

        return [
            'data' => [
                'required',
                'date',
                Rule::unique('feriados', 'data')->ignore($feriadoId),
            ],
            'descricao' => ['required', 'string', 'min:2', 'max:150'],
            'tipo' => ['required', Rule::in(['nacional', 'estadual', 'municipal', 'ponto_facultativo'])],
            'bloqueia_agendamento' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Mensagens de validação em português.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'data.required' => 'A data do feriado/recesso é obrigatória.',
            'data.date' => 'Informe uma data válida.',
            'data.unique' => 'Já existe um feriado ou recesso cadastrado para esta data.',
            'descricao.required' => 'A descrição do feriado/recesso é obrigatória.',
            'descricao.max' => 'A descrição não pode ter mais de 150 caracteres.',
            'tipo.required' => 'O tipo do feriado é obrigatório.',
            'tipo.in' => 'Tipo de feriado inválido (permitido: nacional, estadual, municipal ou ponto facultativo).',
        ];
    }
}
