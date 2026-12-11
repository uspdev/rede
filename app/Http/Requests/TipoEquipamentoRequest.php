<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TipoEquipamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255',
                Rule::unique('tipos_equipamento')->ignore($this->route('tipoEquipamento'))],
            'descricao' => ['nullable', 'string'],
            'cor' => ['nullable', 'string', 'hex_color'],
            'tipo_porta_id' => ['nullable', 'integer', 'exists:tipo_portas,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do tipo de equipamento é obrigatório.',
            'nome.unique' => 'Já existe um tipo de equipamento com este nome.',
        ];
    }
}
