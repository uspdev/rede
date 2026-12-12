<?php

namespace App\Http\Requests;

use App\Models\Rede;
use App\Support\NetworkOps;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RedeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // checkbox desmarcado não é enviado
        $this->merge([
            'active_dhcp' => $this->boolean('active_dhcp'),
            'mac_authentication' => $this->boolean('mac_authentication'),
        ]);
    }

    public function rules(): array
    {
        $rede = $this->route('rede');

        return [
            'nome' => ['required', 'string', 'max:255', Rule::unique('redes', 'nome')->ignore($rede?->id)],
            'iprede' => ['required', 'ipv4', 'different:gateway', function ($attribute, $value, $fail) use ($rede) {
                $cidr = (int) $this->input('cidr');
                if ($cidr < 8 || $cidr > 30) {
                    return;
                }
                if ((ip2long($value) & ip2long(NetworkOps::findNetmask($cidr))) !== ip2long($value)) {
                    $fail("{$value} não é o endereço da rede /{$cidr}.");
                }
                $existe = Rede::where('iprede', $value)->where('cidr', $cidr)->when($rede, fn ($q) => $q->where('id', '!=', $rede->id))->exists();
                if ($existe) {
                    $fail("A rede {$value}/{$cidr} já existe neste sistema.");
                }
            }],
            'cidr' => ['required', 'integer', 'min:8', 'max:30'],
            // a VLAN define a shared-network do DHCP: obrigatória para redes no DHCP
            'vlan' => [Rule::requiredIf($this->boolean('active_dhcp')), 'nullable', 'integer', 'min:1', 'max:4094'],
            'gateway' => ['required', 'ipv4', function ($attribute, $value, $fail) {
                if (!NetworkOps::pertenceRede($value, $this->input('iprede'), $this->input('cidr'))) {
                    $fail('O gateway não está no range da rede.');
                }
            }],
            'dns' => ['nullable', 'string', 'max:255', $this->multiplosIps('DNS')],
            'netbios' => ['nullable', 'string', 'max:255', $this->multiplosIps('NetBIOS')],
            'ntp' => ['nullable', 'string', 'max:255', $this->multiplosIps('NTP')],
            'ad_domain' => ['nullable', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (!str_contains($value, '.') || !filter_var(trim($value), FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                    $fail('Domain Active Directory: um domínio válido é requerido.');
                }
            }],
            'dhcpd_subnet_options' => ['nullable', 'string'],
            'kea_subnet_options' => ['nullable', 'string', \App\Support\DhcpConfig::regraJsonObjeto('Opções extras da subnet (Kea)')],
            'active_dhcp' => ['boolean'],
            'mac_authentication' => ['boolean'],
            'predios' => ['nullable', 'array'],
            'predios.*' => ['integer', 'distinct', 'exists:predios,id'],
        ];
    }

    /** Lista de IPv4 separados por vírgula */
    private function multiplosIps(string $campo): \Closure
    {
        return function ($attribute, $value, $fail) use ($campo) {
            foreach (NetworkOps::lista($value) as $ip) {
                if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    return $fail("{$campo}: IP(s) válido(s) é(são) requerido(s), separados por vírgula.");
                }
            }
        };
    }
}
