<?php

namespace App\Http\Requests;

use App\Models\Rede;
use App\Support\NetworkOps;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Interface de rede adicional de um equipamento (outro MAC, ex.: Wi-Fi) */
class InterfaceRedeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // erros no formulário da própria interface (a página do equipamento tem vários)
        $this->errorBag = 'interface' . ($this->route('interface')?->id ?? '');

        // MAC colado com hífen, ponto ou sem separador vira 00:45:8A:AA:90:88
        $hex = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', (string) $this->input('macaddress')));
        if (strlen($hex) === 12) {
            $this->merge(['macaddress' => implode(':', str_split($hex, 2))]);
        }
    }

    public function rules(): array
    {
        $interface = $this->route('interface');

        return [
            'nome' => ['nullable', 'string', 'max:100'],
            'macaddress' => ['required', 'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/',
                Rule::unique('interfaces', 'macaddress')->ignore($interface?->id),
                Rule::unique('equipamentos', 'macaddress')],
            'rede_id' => ['required', Rule::exists('redes', 'id'),
                // administrador de rede só usa as redes dele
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
            'macaddress.regex' => 'MAC address inválido. Use o formato 00:45:8A:AA:90:88 (com dois-pontos).',
            'macaddress.unique' => 'Este MAC address já está cadastrado (num equipamento ou numa interface).',
            'rede_id.required' => 'Escolha a rede da interface.',
            'rede_id.exists' => 'Rede inválida.',
            'rede_id.in' => 'Você só pode usar as redes que administra.',
        ];
    }
}
