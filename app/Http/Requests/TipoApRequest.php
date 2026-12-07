<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TipoApRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:255',
            'fabricante' => 'nullable|string|max:255',
            'potencia_2g' => 'required|numeric|between:0,36',
            'potencia_5g' => 'required|numeric|between:0,36',
            'ganho_2g' => 'required|numeric|between:-10,20',
            'ganho_5g' => 'required|numeric|between:-10,20',
            'atenuacao_traseira_2g' => 'required|numeric|between:0,40',
            'atenuacao_traseira_5g' => 'required|numeric|between:0,40',
            'sensibilidade_2g' => 'required|numeric|between:-110,-50',
            'sensibilidade_5g' => 'required|numeric|between:-110,-50',
            'observacao' => 'nullable|string|max:2000',
            'redes' => 'nullable|array',
            'redes.*' => 'integer|distinct|exists:redes,id',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do modelo é obrigatório',
            '*.between' => 'Valor fora da faixa esperada (:min a :max)',
        ];
    }
}
