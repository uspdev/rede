<?php

namespace App\Http\Requests;

use App\Models\Ap;
use App\Models\Conexao;
use App\Models\NetworkSwitch;
use App\Models\PatchPanel;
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
        if ($this->filled('patrimonio')) {
            $this->merge(['patrimonio' => trim($this->input('patrimonio'))]);
        }
        foreach (['patrimonio', 'patch_panel_id', 'porta_patch_panel', 'network_switch_id', 'porta_switch', 'canal_2g', 'canal_5g', 'largura_2g', 'largura_5g'] as $campo) {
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
            'nome' => 'required|string|max:255',
            'patrimonio' => ['nullable', 'string', 'max:30', Rule::unique('aps', 'patrimonio')->ignore($this->route('ap'))],
            'tipo_ap_id' => 'required|exists:tipos_ap,id',
            'montagem' => 'required|in:' . implode(',', array_keys(Ap::MONTAGENS)),
            'azimute' => 'required|integer|between:0,359',
            'altura' => 'required|numeric|between:0.3,20',
            'canal_2g' => ['nullable', 'integer', Rule::in([TipoAp::CANAL_AUTO, ...TipoAp::CANAIS_2G])],
            'canal_5g' => ['nullable', 'integer', Rule::in([TipoAp::CANAL_AUTO, ...TipoAp::CANAIS_5G])],
            'largura_2g' => ['nullable', 'integer', Rule::in(TipoAp::LARGURAS_2G)],
            'largura_5g' => ['nullable', 'integer', Rule::in(TipoAp::LARGURAS_5G)],
            'ajuste_potencia' => ['required', 'numeric', Rule::in(array_keys(Ap::AJUSTES_POTENCIA))],
            'patch_panel_id' => 'nullable|exists:patch_panels,id',
            'porta_patch_panel' => 'nullable|required_with:patch_panel_id|integer|min:1',
            'network_switch_id' => 'nullable|exists:network_switches,id',
            'porta_switch' => 'nullable|required_with:network_switch_id|integer|min:1',
            'comentario' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Dê um nome ao AP (ex.: AP-2-01)',
            'tipo_ap_id.required' => 'Escolha o tipo de AP',
            'patrimonio.unique' => 'Já existe um AP com este patrimônio',
            'porta_patch_panel.required_with' => 'Informe a porta do patch panel',
            'porta_switch.required_with' => 'Informe a porta do switch',
            'canal_2g.in' => 'Canal de 2,4 GHz inválido',
            'canal_5g.in' => 'Canal de 5 GHz inválido',
            'largura_2g.in' => 'Largura de canal de 2,4 GHz inválida',
            'largura_5g.in' => 'Largura de canal de 5 GHz inválida',
        ];
    }

    /** Prédio do AP: o da rota (cadastro) ou o do AP (edição) */
    public function predioId(): int
    {
        return (int) ($this->route('predio')?->id ?? $this->route('ap')?->predio_id);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $predioId = $this->predioId();
            $apId = $this->route('ap')?->id;
            $pp = $this->input('patch_panel_id') ? PatchPanel::with('rack')->find($this->input('patch_panel_id')) : null;
            $ppPorta = (int) $this->input('porta_patch_panel');
            $sw = $this->input('network_switch_id') ? NetworkSwitch::with('modeloSwitch', 'rack')->find($this->input('network_switch_id')) : null;
            $swPorta = (int) $this->input('porta_switch');

            if ($pp) {
                if ((int) $pp->rack?->predio_id !== $predioId) {
                    $validator->errors()->add('patch_panel_id', 'O patch panel precisa ser deste prédio.');
                } elseif ($ppPorta > $pp->qtde_portas) {
                    $validator->errors()->add('porta_patch_panel', "O patch panel {$pp->nome} tem apenas {$pp->qtde_portas} portas.");
                } elseif (Ap::where('patch_panel_id', $pp->id)->where('porta_patch_panel', $ppPorta)->where('id', '!=', $apId)->exists()) {
                    $validator->errors()->add('porta_patch_panel', "A porta {$ppPorta} do patch panel {$pp->nome} já tem um AP.");
                }
            }

            if ($sw) {
                if ((int) $sw->rack?->predio_id !== $predioId) {
                    $validator->errors()->add('network_switch_id', 'O switch precisa ser deste prédio.');
                } elseif ($swPorta > ($totalSw = (int) ($sw->modeloSwitch?->qtde_portas ?: 24))) {
                    $validator->errors()->add('porta_switch', "O switch {$sw->hostname} tem apenas {$totalSw} portas.");
                } elseif (Ap::where('network_switch_id', $sw->id)->where('porta_switch', $swPorta)->where('id', '!=', $apId)->exists()) {
                    $validator->errors()->add('porta_switch', "A porta {$swPorta} do switch {$sw->hostname} já tem um AP.");
                }
            }

            // Patch cord já cadastrado: o switch do AP tem que ser o mesmo do patch cord
            if ($pp && $sw && $validator->errors()->isEmpty()) {
                $cabo = Conexao::where('patch_panel_id', $pp->id)->where('porta_patch_panel', $ppPorta)->first();
                if ($cabo && ($cabo->network_switch_id !== $sw->id || $cabo->porta_switch !== $swPorta)) {
                    $validator->errors()->add('porta_switch',
                        "A porta {$ppPorta} do patch panel {$pp->nome} já tem patch cord para o switch {$cabo->networkSwitch?->hostname}, porta {$cabo->porta_switch}. "
                        . 'Deixe o switch em branco para usar esse, ou desconecte o patch cord antes.');
                }
            }
        });
    }

    /** Dados validados, com o switch preenchido pelo patch cord quando ficou em branco */
    public function dados(): array
    {
        $d = $this->validated();
        if (!empty($d['patch_panel_id']) && empty($d['network_switch_id'])) {
            $cabo = Conexao::where('patch_panel_id', $d['patch_panel_id'])->where('porta_patch_panel', $d['porta_patch_panel'])->first();
            if ($cabo) {
                $d['network_switch_id'] = $cabo->network_switch_id;
                $d['porta_switch'] = $cabo->porta_switch;
            }
        }
        return $d;
    }
}
