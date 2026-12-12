<?php

namespace App\Models;

use App\Support\NetworkOps;
use Illuminate\Database\Eloquent\Model;

/**
 * Equipamento identificado pelo MAC address, com IP fixo numa rede (DHCP).
 * Desativado = sem IP e sem rede: não vai para o DHCP nem aparece como AP disponível.
 */
class Equipamento extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;


    protected $fillable = [
        'patrimonio', 'descricao', 'macaddress', 'local', 'ativo', 'modelo_switch_id', 'tipo_ap_id',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    protected $attributes = [
        'ativo' => true,
    ];

    /**
     * Ativo <=> tem IP: desativar tira IP e rede; ficar sem IP (ex.: alocação que falhou) desativa.
     */
    protected static function booted(): void
    {
        static::saving(function (Equipamento $e) {
            if (!$e->ativo || !$e->ip) {
                $e->ativo = false;
                $e->ip = null;
                $e->rede_id = null;
            }
            // ligado no patch panel, a porta do switch vem do patch cord: não guarda as duas
            if ($e->patch_panel_id) {
                $e->network_switch_id = null;
                $e->porta_switch = null;
            }
        });
        // desativado: as interfaces adicionais também perdem IP e rede (saem do DHCP)
        static::saved(function (Equipamento $e) {
            if (!$e->ativo) {
                $e->interfaces()->whereNotNull('ip')->get()->each(function (InterfaceRede $i) {
                    $i->alocar(null, null);
                    $i->save();
                });
            }
        });
    }

    /** Interfaces de rede adicionais (outros MACs, ex.: Wi-Fi). A principal são os campos deste model. */
    public function interfaces()
    {
        return $this->hasMany(InterfaceRede::class)->orderBy('id');
    }

    /** O MAC já é de outro equipamento ou de alguma interface adicional? */
    public static function macEmUso(string $mac, ?int $ignorarEquipamento = null, ?int $ignorarInterface = null): bool
    {
        return static::where('macaddress', $mac)->when($ignorarEquipamento, fn ($q) => $q->whereKeyNot($ignorarEquipamento))->exists()
            || InterfaceRede::where('macaddress', $mac)->when($ignorarInterface, fn ($q) => $q->whereKeyNot($ignorarInterface))->exists();
    }

    public function scopeAtivos($query)
    {
        return $query->where('ativo', true);
    }

    public function scopeDesativados($query)
    {
        return $query->where('ativo', false);
    }

    public function rede()
    {
        return $this->belongsTo(Rede::class);
    }

    /** Tipos do equipamento (ex.: Impressora, Câmera); pode ter vários */
    public function tipos()
    {
        return $this->belongsToMany(TipoEquipamento::class, 'equipamento_tipo_equipamento')
            ->withTimestamps()
            ->orderBy('nome');
    }

    /** Grava os tipos do equipamento e registra a mudança no log */
    public function sincronizarTipos(array $ids): void
    {
        $resumo = fn () => $this->tipos()->pluck('nome')->implode(', ');
        $antes = $resumo();
        $this->tipos()->sync(array_map('intval', $ids));
        \App\Support\Auditoria::registrar($this, ['tipos' => $antes], ['tipos' => $resumo()]);
    }

    /** Tipo de porta de patch panel mapeado nos tipos do equipamento (o primeiro, em ordem alfabética) */
    public function tipoPortaMapeado(): ?int
    {
        return $this->tipos()->whereNotNull('tipos_equipamento.tipo_porta_id')
            ->orderBy('tipos_equipamento.nome')->value('tipos_equipamento.tipo_porta_id');
    }

    public function files()
    {
        return $this->hasMany(File::class);
    }

    /**
     * Coloca o equipamento na rede/IP pedidos (IP vazio = próximo livre).
     * Se não for possível, fica sem rede e sem IP. Devolve o motivo, ou null se alocou.
     */
    public function alocar($redeId, ?string $ip): ?string
    {
        $aloca = NetworkOps::aloca($redeId, $ip, $this->exists && $this->rede_id == $redeId ? $this->ip : null);
        $this->rede_id = $aloca['rede'];
        $this->ip = $aloca['ip'];
        return $aloca['danger'] ?: null;
    }

    /** Modelo de switch: para equipamento de rede de switches (rede associada a um modelo) */
    /** Tipo de AP (equipamento de rede de APs) */
    public function tipoAp()
    {
        return $this->belongsTo(TipoAp::class);
    }

    /** Ids dos tipos de AP associados à rede (vazio: não é rede de APs) */
    public static function tiposApDaRede($redeId): array
    {
        return $redeId ? \DB::table('rede_tipo_ap')->where('rede_id', $redeId)->pluck('tipo_ap_id')->map(fn ($id) => (int) $id)->all() : [];
    }

    /** Rack onde o equipamento fica (opcional). Para switch, o mesmo rack do switch. */
    public function rack()
    {
        return $this->belongsTo(Rack::class);
    }

    public function modeloSwitch()
    {
        return $this->belongsTo(ModeloSwitch::class);
    }

    /** Ids dos modelos de switch que usam a rede (vazio = não é rede de switches) */
    public static function modelosDaRede($redeId): array
    {
        return $redeId ? \DB::table('rede_modelo_switch')->where('rede_id', $redeId)->pluck('modelo_switch_id')->map(fn ($id) => (int) $id)->all() : [];
    }

    /** Quando o equipamento É um switch (cadastrado num rack) */
    public function networkSwitch()
    {
        return $this->hasOne(NetworkSwitch::class);
    }

    // ---- Ligação física: porta de patch panel (tomada) ou porta de switch direto

    public function patchPanel()
    {
        return $this->belongsTo(PatchPanel::class);
    }

    /** Switch em que o equipamento está ligado DIRETO (sem patch panel) */
    public function switchLigado()
    {
        return $this->belongsTo(NetworkSwitch::class, 'network_switch_id');
    }

    /** Patch cord da porta do patch panel onde o equipamento está (dá a porta do switch) */
    public function conexaoDoPatchPanel(): ?Conexao
    {
        if (!$this->patch_panel_id || !$this->porta_patch_panel) {
            return null;
        }
        return Conexao::with('networkSwitch')->where('patch_panel_id', $this->patch_panel_id)
            ->where('porta_patch_panel', $this->porta_patch_panel)->first();
    }

    /**
     * Onde o equipamento chega no switch: pelo patch cord da porta do patch panel ou direto.
     * @return array{switch: ?NetworkSwitch, porta: ?int, via: ?string}  via: 'patch_panel' | 'direto' | null
     */
    public function portaSwitch(): array
    {
        if ($this->patch_panel_id) {
            $c = $this->conexaoDoPatchPanel();
            return ['switch' => $c?->networkSwitch, 'porta' => $c?->porta_switch, 'via' => $c ? 'patch_panel' : null];
        }
        if ($this->network_switch_id) {
            return ['switch' => $this->switchLigado, 'porta' => $this->porta_switch, 'via' => 'direto'];
        }
        return ['switch' => null, 'porta' => null, 'via' => null];
    }

    /** Prédio do equipamento: pelo rack do patch panel, do switch em que está ligado, do próprio rack ou do AP */
    public function predioOndeFica(): ?Predio
    {
        return $this->patchPanel?->rack?->predio
            ?? $this->switchLigado?->rack?->predio
            ?? $this->networkSwitch?->rack?->predio
            ?? $this->rack?->predio
            ?? $this->ap?->predio;
    }

    public function ap()
    {
        return $this->hasOne(Ap::class);
    }

    /** Patrimônio ou, sem patrimônio, o MAC */
    public function getRotuloAttribute(): string
    {
        return $this->patrimonio ?: $this->macaddress;
    }

    public function rotuloAuditoria(): string
    {
        return $this->patrimonio ? "{$this->patrimonio} ({$this->macaddress})" : (string) $this->macaddress;
    }
}
