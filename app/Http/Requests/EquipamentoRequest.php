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
                Rule::unique('equipamentos', 'macaddress')->ignore($equipamento?->id)],
            'descricao' => ['nullable', 'string'],
            'local' => ['nullable', 'string', 'max:255'],
            'ativo' => ['boolean'],
            'tipos' => ['nullable', 'array'],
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
            'macaddress.regex' => 'MAC address inválido. Use o formato 00:45:8A:AA:90:88 (com dois-pontos).',
            'macaddress.unique' => 'Este MAC address já está cadastrado.',
            'rede_id.required_if_accepted' => Gate::allows('admin') ? 'Escolha uma rede (ou desmarque "Ativo").' : 'Escolha uma rede.',
            'rede_id.exists' => 'Rede inválida.',
            'tipos.*.exists' => 'Um dos tipos de equipamento escolhidos não existe.',
            'rede_id.in' => 'Você só pode cadastrar equipamentos nas redes que administra.',
        ];
    }
}
