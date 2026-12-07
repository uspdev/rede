<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TipoPortaSwitchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tipo_portas_switch')->ignore($this->route('tipoPortaSwitch')),
            ],
            'cor' => ['nullable', 'string', 'hex_color'],
            'rede_untagged_id' => ['nullable', 'integer', 'exists:redes,id'],
            'redes_tagged' => ['nullable', 'array'],
            'redes_tagged.*' => ['integer', 'distinct', 'exists:redes,id', 'different:rede_untagged_id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do tipo de porta é obrigatório',
            'nome.max' => 'O nome não pode ter mais que 255 caracteres',
            'nome.unique' => 'Já existe um tipo de porta de switch com este nome',
            'rede_untagged_id.exists' => 'A rede untagged escolhida não existe',
            'redes_tagged.*.exists' => 'Uma das redes tagged escolhidas não existe',
            'redes_tagged.*.different' => 'A rede untagged não pode ser também tagged',
        ];
    }
}
