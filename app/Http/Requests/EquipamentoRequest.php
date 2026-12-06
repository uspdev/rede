<?php

namespace App\Http\Requests;

use App\Models\Rede;
use App\Support\NetworkOps;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EquipamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
            'vencimento' => ['nullable', 'date', 'after:today'],
            'rede_id' => ['required', Rule::exists('redes', 'id')],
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
            'rede_id.required' => 'Escolha uma rede.',
            'rede_id.exists' => 'Rede inválida.',
            'vencimento.after' => 'O vencimento precisa ser uma data futura.',
        ];
    }
}
