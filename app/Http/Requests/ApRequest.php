<?php

namespace App\Http\Requests;

use App\Models\Ap;
use App\Models\TipoAp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $limpar = [];
        foreach (['canal_2g', 'canal_5g', 'largura_2g', 'largura_5g'] as $campo) {
            if ($this->input($campo) === '') {
                $limpar[$campo] = null;
            }
        }
        $this->merge($limpar + [
            'ajuste_potencia' => $this->input('ajuste_potencia', 0) ?? 0,
            'azimute' => $this->input('azimute', 0) ?? 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'tipo_ap_id' => 'required|exists:tipos_ap,id',
            'equipamento_id' => ['required', 'integer', 'exists:equipamentos,id', Rule::unique('aps', 'equipamento_id')->ignore($this->route('ap'))],
            'montagem' => 'required|in:' . implode(',', array_keys(Ap::MONTAGENS)),
            'azimute' => 'required|integer|between:0,359',
            'altura' => 'required|numeric|between:0.3,20',
            'canal_2g' => ['nullable', 'integer', Rule::in([TipoAp::CANAL_AUTO, ...TipoAp::CANAIS_2G])],
            'canal_5g' => ['nullable', 'integer', Rule::in([TipoAp::CANAL_AUTO, ...TipoAp::CANAIS_5G])],
            'largura_2g' => ['nullable', 'integer', Rule::in(TipoAp::LARGURAS_2G)],
            'largura_5g' => ['nullable', 'integer', Rule::in(TipoAp::LARGURAS_5G)],
            'ajuste_potencia' => ['required', 'numeric', Rule::in(array_keys(Ap::AJUSTES_POTENCIA))],
            'comentario' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_ap_id.required' => 'Escolha o tipo de AP',
            'equipamento_id.required' => 'Escolha o equipamento do AP',
            'equipamento_id.unique' => 'Este equipamento já está cadastrado como AP',
            'canal_2g.in' => 'Canal de 2,4 GHz inválido',
            'canal_5g.in' => 'Canal de 5 GHz inválido',
            'largura_2g.in' => 'Largura de canal de 2,4 GHz inválida',
            'largura_5g.in' => 'Largura de canal de 5 GHz inválida',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            // o equipamento tem que estar numa das redes do tipo de AP
            $tipo = TipoAp::find($this->input('tipo_ap_id'));
            if (!$tipo->equipamentos()->whereKey($this->input('equipamento_id'))->exists()) {
                $validator->errors()->add('equipamento_id', "O equipamento não está em nenhuma das redes do tipo de AP {$tipo->nome}.");
            }
        });
    }

    public function dados(): array
    {
        return $this->validated();
    }
}
