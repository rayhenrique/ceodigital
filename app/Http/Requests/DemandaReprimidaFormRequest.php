<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DemandaReprimidaFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->status_ativo ?? false)
            && ($this->user()?->isAdmin() || $this->user()?->isOperador());
    }

    /**
     * Prepara os dados antes da validação.
     * Se nenhum turno for informado, define 'qualquer' como padrão seguro.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('turno_preferencial')) {
            $this->merge(['turno_preferencial' => 'qualquer']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'paciente_id' => ['required', 'integer', 'exists:pacientes,id'],
            'especialidade_id' => ['required', 'integer', 'exists:especialidades,id'],
            'turno_preferencial' => ['nullable', Rule::in(['qualquer', 'manha', 'tarde', 'noite'])],
            'prioridade' => ['required', Rule::in(['normal', 'urgente'])],
            'data_solicitacao' => ['required', 'date', 'before_or_equal:today'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'paciente_id.required' => 'O paciente deve ser informado.',
            'paciente_id.exists' => 'Paciente inválido.',
            'especialidade_id.required' => 'A especialidade demandada é obrigatória.',
            'especialidade_id.exists' => 'Especialidade selecionada inválida.',
            'turno_preferencial.in' => 'O turno preferencial selecionado é inválido.',
            'data_solicitacao.required' => 'A data da solicitação é obrigatória.',
            'data_solicitacao.before_or_equal' => 'A data de solicitação não pode ser uma data futura.',
        ];
    }
}
