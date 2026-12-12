<?php

namespace App\Http\Requests;

use App\Models\Rede;
use App\Support\NetworkOps;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EquipamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // administrador de rede não desativa: o equipamento continua sempre ativo e numa rede dele
        $this->merge(['ativo' => Gate::allows('admin') ? $this->boolean('ativo') : true]);

        // MAC colado com hífen, ponto ou sem separador vira 00:45:8A:AA:90:88
        $hex = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', (string) $this->input('macaddress')));
        if (strlen($hex) === 12) {
            $this->merge(['macaddress' => implode(':', str_split($hex, 2))]);
        }
    }

    public function rules(): array
    {
        $equipamento = $this->route('equipamento');

        return [
            'patrimonio' => ['nullable', 'string', 'max:255', 'regex:/\d{3}\.\d{6}/'],
            // com "-" o dhcpd não sobe
            'macaddress' => ['required', 'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/',
                Rule::unique('equipamentos', 'macaddress')->ignore($equipamento?->id),
                // nem o MAC de uma interface adicional (de qualquer equipamento)
                Rule::unique('interfaces', 'macaddress')],
            'descricao' => ['nullable', 'string'],
            'local' => ['nullable', 'string', 'max:255'],
            'ativo' => ['boolean'],
            // ligação física (só o admin altera; ver App\Support\Ligacao)
            'pp_id' => ['nullable', 'integer'],
            'pp_porta' => ['nullable', 'integer', 'min:1'],
            'sw_id' => ['nullable', 'integer'],
            'sw_porta' => ['nullable', 'integer', 'min:1'],
            'modelo_switch_id' => ['nullable', 'integer'],
            'rack_id' => ['nullable', 'integer', 'exists:racks,id'],
            // rede de APs: tipo de AP (obrigatório, ver withValidator) e, só para o admin, o AP no prédio
            'tipo_ap_id' => ['nullable', 'integer'],
            'ap' => ['nullable', 'array'],
            'ap.predio_id' => ['nullable', 'integer', 'exists:predios,id'],
            'ap.planta_id' => ['nullable', 'integer', 'exists:plantas,id'],
            'ap.montagem' => ['nullable', 'in:' . implode(',', array_keys(\App\Models\Ap::MONTAGENS))],
            'tipos' => ['nullable', 'array', 'max:1'],   // um tipo só por equipamento (o campo continua lista)
            'tipos.*' => ['integer', 'distinct', Rule::exists('tipos_equipamento', 'id')],
            'rede_id' => ['nullable', 'required_if_accepted:ativo', Rule::exists('redes', 'id'),
                // administrador de rede só coloca equipamento nas redes dele
                Rule::when(!Gate::allows('admin'), [Rule::in(auth()->user()?->idsRedesAdministradas() ?? [])])],
            'ip' => ['nullable', 'ipv4', function ($attribute, $value, $fail) {
                $rede = Rede::find($this->input('rede_id'));
                if ($rede && !NetworkOps::pertenceRede($value, $rede->iprede, $rede->cidr)) {
                    $fail("O IP não está no range da rede {$rede->iprede}/{$rede->cidr}.");
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'patrimonio.regex' => 'Patrimônio inválido. Exemplo: 008.048742',
            'ap.predio_id.exists' => 'Prédio inválido',
            'ap.planta_id.exists' => 'Planta inválida',
            'ap.montagem.in' => 'Escolha se a antena fica no teto ou na parede.',
            'rack_id.exists' => 'Rack inválido',
            'macaddress.regex' => 'MAC address inválido. Use o formato 00:45:8A:AA:90:88 (com dois-pontos).',
            'macaddress.unique' => 'Este MAC address já está cadastrado.',
            'rede_id.required_if_accepted' => Gate::allows('admin') ? 'Escolha uma rede (ou desmarque "Ativo").' : 'Escolha uma rede.',
            'rede_id.exists' => 'Rede inválida.',
            'tipos.*.exists' => 'Um dos tipos de equipamento escolhidos não existe.',
            'tipos.max' => 'O equipamento só pode ter um tipo.',
            'rede_id.in' => 'Você só pode cadastrar equipamentos nas redes que administra.',
        ];
    }

    /**
     * Rede de switches (associada a um modelo de switch): o modelo é obrigatório e precisa ser
     * um dos modelos dessa rede. Em outra rede o modelo é descartado.
     * Se o equipamento já é um switch, o novo modelo precisa ter as portas que estão em uso.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // rack (só o admin informa, junto com a ligação física): switch não pode ficar sem rack
            $switchAtual = $this->route('equipamento')?->networkSwitch;
            if ($switchAtual && $this->has('ligacao') && !$this->filled('rack_id')) {
                $validator->errors()->add('rack_id',
                    "Este equipamento é o switch {$switchAtual->hostname} do rack {$switchAtual->rack?->nome}: escolha um rack (para tirar do rack, exclua o switch).");
            }
            if ($validator->errors()->has('rede_id')) {
                return;
            }
            // planta do AP: tem que ser do prédio escolhido
            $plantaAp = $this->input('ap.planta_id');
            if ($plantaAp && !$validator->errors()->has('ap.planta_id')
                && (int) \App\Models\Planta::whereKey($plantaAp)->value('predio_id') !== (int) $this->input('ap.predio_id')) {
                $validator->errors()->add('ap.planta_id', 'A planta escolhida não é do prédio do AP.');
            }
            // rede de APs: tipo de AP obrigatório e um dos tipos da rede
            $tiposAp = \App\Models\Equipamento::tiposApDaRede($this->input('rede_id'));
            if ($tiposAp) {
                $tipoAp = $this->filled('tipo_ap_id') ? (int) $this->input('tipo_ap_id') : null;
                if (!$tipoAp) {
                    $validator->errors()->add('tipo_ap_id', 'Esta é uma rede de APs: escolha o tipo de AP.');
                } elseif (!in_array($tipoAp, $tiposAp, true)) {
                    $validator->errors()->add('tipo_ap_id', 'Este tipo de AP não está associado à rede escolhida.');
                }
            }
            $modelos = \App\Models\Equipamento::modelosDaRede($this->input('rede_id'));
            $escolhido = $this->filled('modelo_switch_id') ? (int) $this->input('modelo_switch_id') : null;

            if (!$modelos) {
                return;   // não é rede de switches (o controller limpa o modelo)
            }
            if (!$escolhido) {
                $validator->errors()->add('modelo_switch_id', 'Esta é uma rede de switches: escolha o modelo do switch.');
                return;
            }
            if (!in_array($escolhido, $modelos, true)) {
                $validator->errors()->add('modelo_switch_id', 'Este modelo de switch não está associado à rede escolhida.');
                return;
            }

            $switch = $this->route('equipamento')?->networkSwitch;
            $modelo = \App\Models\ModeloSwitch::find($escolhido);
            if ($switch && $modelo && $switch->modelo_switch_id !== $modelo->id) {
                $uso = \App\Support\PortasEmUso::switch($switch);
                if ($uso && $modelo->qtde_portas < $uso['porta']) {
                    $validator->errors()->add('modelo_switch_id',
                        "O modelo {$modelo->nome} tem {$modelo->qtde_portas} portas, mas a porta {$uso['porta']} do switch {$uso['motivo']}.");
                }
            }
        });
    }
}
