<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\PortasEmUso;
use App\Models\ModeloSwitch;

class NetworkSwitchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Verifica se a requisição NÃO é da API (ou seja, é Web)
        // Se for API, o campo 'usuario_id' já precisa vir no JSON enviado pelo cliente.
        if ( !$this->is('api/*') ) {
            // Se for Web, pegamos o usuário logado e injetamos no request
            $this->merge([
                'user_id' => auth()->id(),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $switchId = $this->route('switch')?->id;

        $rules = [
            // o equipamento precisa estar ativo numa das redes do modelo e não ser outro switch
            'equipamento_id' => ['required', 'integer', Rule::unique('network_switches', 'equipamento_id')->ignore($switchId)],
            'rack_id' => 'required|exists:racks,id',
            'modelo_switch_id' => 'required|exists:modelo_switches,id',
            'comentario' => 'nullable|string',
            'user_id' => 'required|exists:users,id',
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'equipamento_id.required' => 'Escolha o equipamento (patrimônio/IP) do switch',
            'equipamento_id.unique' => 'Este equipamento já é outro switch',
            'rack_id.required' => 'Selecione um rack',
            'modelo_switch_id.required' => 'Selecione um modelo de switch',
            'tipo.required' => 'Selecione o tipo do switch',
            'tipo.in' => 'Tipo inválido',
        ];
    }

    /**
     * Ao trocar o modelo, o novo precisa ter portas suficientes para a maior porta com patch cord.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $modelo = ModeloSwitch::find($this->input('modelo_switch_id'));
            // manter o equipamento que o switch já tem sempre vale (mesmo que ele tenha sido desativado)
            $mesmo = (int) $this->input('equipamento_id') === (int) $this->route('switch')?->equipamento_id;
            if ($modelo && !$mesmo && !$validator->errors()->has('equipamento_id')
                && !$modelo->equipamentos()->whereKey($this->input('equipamento_id'))->exists()) {
                $validator->errors()->add('equipamento_id', $modelo->redes()->exists()
                    ? "O equipamento precisa estar ativo numa das redes do modelo {$modelo->nome}."
                    : "O modelo {$modelo->nome} ainda não tem redes. Associe as redes em Modelos de switch.");
            }

            $switch = $this->route('switch');
            if (!$switch || $validator->errors()->has('modelo_switch_id')) {
                return;
            }
            $uso = PortasEmUso::switch($switch);
            if ($modelo && $uso && $modelo->qtde_portas < $uso['porta']) {
                $validator->errors()->add('modelo_switch_id',
                    "O modelo {$modelo->nome} tem {$modelo->qtde_portas} portas, mas a porta {$uso['porta']} deste switch está {$uso['motivo']}. "
                    . "Escolha um modelo com pelo menos {$uso['porta']} portas (ou desconecte a porta antes).");
            }
        });
    }
}
