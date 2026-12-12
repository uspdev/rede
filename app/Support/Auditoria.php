<?php

namespace App\Support;

use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OwenIt\Auditing\Models\Audit;

/**
 * Transforma os registros de auditoria (owen-it/laravel-auditing) em texto legível:
 * nome do tipo de registro, rótulo do registro, campos traduzidos e valores
 * (chaves estrangeiras viram nomes, booleanos viram Sim/Não, cores viram amostras).
 */
class Auditoria
{
    /** Tipos de registro auditados: classe => [nome, ícone Font Awesome] */
    public const MODELOS = [
        Models\Equipamento::class => ['Equipamento', 'fa-desktop'],
        Models\InterfaceRede::class => ['Interface de rede', 'fa-network-wired'],
        Models\TipoEquipamento::class => ['Tipo de equipamento', 'fa-tags'],
        Models\Rede::class => ['Rede', 'fa-sitemap'],
        Models\Ap::class => ['AP', 'fa-wifi'],
        Models\TipoAp::class => ['Tipo de AP', 'fa-sliders-h'],
        Models\Predio::class => ['Prédio', 'fa-building'],
        Models\TelecomRoom::class => ['Telecom room', 'fa-door-closed'],
        Models\Rack::class => ['Rack', 'fa-server'],
        Models\NetworkSwitch::class => ['Switch', 'fa-network-wired'],
        Models\ModeloSwitch::class => ['Modelo de switch', 'fa-clone'],
        Models\PortaSwitch::class => ['Tipo de porta no switch', 'fa-ethernet'],
        Models\TipoPortaSwitch::class => ['Tipo de porta de switch', 'fa-ethernet'],
        Models\PatchPanel::class => ['Patch panel', 'fa-th'],
        Models\PatchPanelSala::class => ['Porta de patch panel', 'fa-plug'],
        Models\TipoPorta::class => ['Tipo de porta de patch panel', 'fa-plug'],
        Models\Conexao::class => ['Patch cord', 'fa-link'],
        Models\Sala::class => ['Sala', 'fa-door-open'],
        Models\Planta::class => ['Planta', 'fa-map'],
        Models\PlantaPercurso::class => ['Percurso na planta', 'fa-route'],
        Models\File::class => ['Arquivo', 'fa-paperclip'],
        Models\Config::class => ['Configuração do DHCP', 'fa-cog'],
    ];

    public const EVENTOS = [
        'created' => ['criou', 'success', 'fa-plus'],
        'updated' => ['alterou', 'primary', 'fa-pen'],
        'deleted' => ['excluiu', 'danger', 'fa-trash'],
        'restored' => ['restaurou', 'info', 'fa-undo'],
    ];

    /** Campos que não aparecem no histórico */
    private const OCULTOS = ['id', 'user_id', 'created_at', 'updated_at', 'remember_token', 'password'];

    /** Chave estrangeira => classe do registro apontado */
    private const CHAVES = [
        'rede_id' => Models\Rede::class,
        'predio_id' => Models\Predio::class,
        'planta_id' => Models\Planta::class,
        'sala_id' => Models\Sala::class,
        'rack_id' => Models\Rack::class,
        'telecom_room_id' => Models\TelecomRoom::class,
        'patch_panel_id' => Models\PatchPanel::class,
        'network_switch_id' => Models\NetworkSwitch::class,
        'modelo_switch_id' => Models\ModeloSwitch::class,
        'tipo_ap_id' => Models\TipoAp::class,
        'tipo_porta_id' => Models\TipoPorta::class,
        'tipo_porta_switch_id' => Models\TipoPortaSwitch::class,
        'equipamento_id' => Models\Equipamento::class,
    ];

    private const BOOLEANOS = ['ativo', 'visible', 'public', 'active_dhcp', 'mac_authentication', 'onlyadmin', 'poe'];

    /** Campos numéricos com casas decimais (os outros números, como patrimônio, ficam como estão) */
    private const DECIMAIS = ['x', 'y', 'altura', 'ajuste_potencia', 'label_dx', 'label_dy', 'fontsize', 'tamanho',
        'escala_m_por_unidade', 'escala_marcadores', 'potencia_2g', 'potencia_5g', 'ganho_2g', 'ganho_5g',
        'sensibilidade_2g', 'sensibilidade_5g', 'atenuacao_traseira_2g', 'atenuacao_traseira_5g'];

    private const ROTULOS = [
        'nome' => 'Nome', 'name' => 'Nome', 'descricao' => 'Descrição', 'comentario' => 'Comentário',
        'macaddress' => 'MAC', 'ip' => 'IP', 'patrimonio' => 'Patrimônio', 'local' => 'Local',
        'ativo' => 'Ativo', 'vencimento' => 'Vencimento',
        'iprede' => 'Endereço da rede', 'cidr' => 'CIDR', 'gateway' => 'Gateway', 'vlan' => 'VLAN',
        'dns' => 'DNS', 'ntp' => 'NTP', 'netbios' => 'NetBIOS', 'ad_domain' => 'Domínio AD',
        'shared_network' => 'Shared network', 'dhcpd_subnet_options' => 'Opções da subnet (dhcpd)', 'kea_subnet_options' => 'Opções da subnet (Kea)',
        'active_dhcp' => 'DHCP ativo', 'mac_authentication' => 'MAC authentication', 'onlyadmin' => 'Só administradores',
        'hostname' => 'Hostname', 'ordem' => 'Posição no rack', 'fabricante' => 'Fabricante',
        'qtde_portas' => 'Quantidade de portas', 'poe' => 'PoE', 'numeracao_portas' => 'Numeração das portas',
        'porta' => 'Porta', 'porta_switch' => 'Porta do switch', 'porta_patch_panel' => 'Porta do patch panel',
        'cor' => 'Cor', 'tamanho' => 'Tamanho', 'visible' => 'Visível na planta pública',
        'x' => 'Posição X (%)', 'y' => 'Posição Y (%)', 'fontsize' => 'Tamanho da fonte',
        'label_position' => 'Posição do rótulo', 'label_dx' => 'Deslocamento do rótulo X', 'label_dy' => 'Deslocamento do rótulo Y',
        'montagem' => 'Montagem', 'azimute' => 'Azimute (°)', 'altura' => 'Altura (m)',
        'canal_2g' => 'Canal 2,4 GHz', 'canal_5g' => 'Canal 5 GHz', 'largura_2g' => 'Largura 2,4 GHz (MHz)',
        'largura_5g' => 'Largura 5 GHz (MHz)', 'ajuste_potencia' => 'Ajuste de potência (dB)',
        'potencia_2g' => 'Potência 2,4 GHz', 'potencia_5g' => 'Potência 5 GHz', 'ganho_2g' => 'Ganho 2,4 GHz',
        'ganho_5g' => 'Ganho 5 GHz', 'sensibilidade_2g' => 'Sensibilidade 2,4 GHz', 'sensibilidade_5g' => 'Sensibilidade 5 GHz',
        'atenuacao_traseira_2g' => 'Perda traseira 2,4 GHz', 'atenuacao_traseira_5g' => 'Perda traseira 5 GHz',
        'observacao' => 'Observação', 'public' => 'Pública', 'path' => 'Arquivo', 'original_name' => 'Nome do arquivo',
        'mimetype' => 'Tipo do arquivo', 'recorte' => 'Recorte', 'calibracao' => 'Calibração da escala',
        'escala_m_por_unidade' => 'Escala (m por unidade)', 'escala_marcadores' => 'Tamanho dos marcadores',
        'wifi_config' => 'Ajustes do mapa de calor', 'tipo' => 'Tipo', 'pontos' => 'Pontos',
        'key' => 'Chave', 'value' => 'Valor', 'redes' => 'Redes', 'tipos' => 'Tipos', 'administradores' => 'Administradores da rede',
        'rede_id' => 'Rede', 'predio_id' => 'Prédio', 'planta_id' => 'Planta', 'sala_id' => 'Sala',
        'rack_id' => 'Rack', 'telecom_room_id' => 'Telecom room', 'patch_panel_id' => 'Patch panel',
        'network_switch_id' => 'Switch', 'modelo_switch_id' => 'Modelo', 'tipo_ap_id' => 'Tipo de AP',
        'tipo_porta_id' => 'Tipo de porta', 'tipo_porta_switch_id' => 'Tipo de porta', 'equipamento_id' => 'Equipamento',
    ];

    /** Nomes já resolvidos: classe => [id => nome|null] */
    private static array $nomes = [];

    public static function nomeModelo(?string $classe): string
    {
        return self::MODELOS[$classe][0] ?? class_basename((string) $classe);
    }

    public static function icone(?string $classe): string
    {
        return self::MODELOS[$classe][1] ?? 'fa-database';
    }

    /**
     * Carrega de uma vez os nomes das chaves estrangeiras de uma página de auditorias
     * (evita uma consulta por campo).
     */
    public static function preparar(iterable $audits): void
    {
        $ids = [];
        foreach ($audits as $audit) {
            foreach ([(array) $audit->old_values, (array) $audit->new_values] as $valores) {
                foreach ($valores as $campo => $valor) {
                    if (isset(self::CHAVES[$campo]) && is_numeric($valor)) {
                        $ids[self::CHAVES[$campo]][(int) $valor] = true;
                    }
                }
            }
        }
        foreach ($ids as $classe => $lista) {
            $faltam = array_diff(array_keys($lista), array_keys(self::$nomes[$classe] ?? []));
            if (!$faltam) {
                continue;
            }
            $achados = $classe::whereKey($faltam)->get()->keyBy('id');
            foreach ($faltam as $id) {
                self::$nomes[$classe][$id] = $achados->has($id) ? $achados[$id]->rotuloAuditoria() : null;
            }
        }
    }

    /** Rótulo do registro auditado (mesmo se já foi excluído, a partir dos valores antigos) */
    public static function rotulo(Audit $audit): string
    {
        if ($audit->auditable) {
            return $audit->auditable->rotuloAuditoria();
        }
        $classe = $audit->auditable_type;
        if (!class_exists($classe)) {
            return '#' . $audit->auditable_id;
        }
        /** @var Model $modelo */
        $modelo = new $classe;
        $valores = array_merge((array) $audit->new_values, (array) $audit->old_values);
        try {
            $modelo->forceFill(array_filter($valores, fn ($v) => !is_array($v)));
            $modelo->id = $audit->auditable_id;
            return $modelo->rotuloAuditoria();
        } catch (\Throwable) {
            return '#' . $audit->auditable_id;
        }
    }

    /** Link para o registro, se ele ainda existe */
    public static function url(Audit $audit): ?string
    {
        $m = $audit->auditable;
        if (!$m) {
            return null;
        }
        try {
            return match (true) {
                $m instanceof Models\Equipamento => route('equipamentos.show', $m),
                $m instanceof Models\TipoEquipamento => route('tipos-equipamento.edit', $m),
                $m instanceof Models\Rede => route('redes.show', $m),
                $m instanceof Models\Ap => route('aps.edit', $m),
                $m instanceof Models\TipoAp => route('tipos-ap.show', $m),
                $m instanceof Models\Predio => route('predios.show', $m),
                $m instanceof Models\TelecomRoom => route('telecom-rooms.show', $m),
                $m instanceof Models\Rack => route('racks.show', $m),
                $m instanceof Models\NetworkSwitch => route('switches.show', $m),
                $m instanceof Models\PortaSwitch => route('switches.show', $m->network_switch_id),
                $m instanceof Models\ModeloSwitch => url('/modelo-switches/' . $m->id),
                $m instanceof Models\TipoPortaSwitch => route('tipo-portas-switch.edit', $m),
                $m instanceof Models\PatchPanel => route('patch-panels.show', $m),
                $m instanceof Models\PatchPanelSala, $m instanceof Models\Conexao => route('patch-panels.show', $m->patch_panel_id),
                $m instanceof Models\TipoPorta => route('tipo-portas.show', $m),
                $m instanceof Models\Sala => route('salas.show', $m),
                $m instanceof Models\Planta => route('plantas.show', [$m->predio_id, $m]),
                $m instanceof Models\PlantaPercurso => $m->planta ? route('plantas.show', [$m->planta->predio_id, $m->planta_id]) : null,
                $m instanceof Models\File, $m instanceof Models\InterfaceRede => $m->equipamento_id ? route('equipamentos.show', $m->equipamento_id) : null,
                $m instanceof Models\Config => route('config.index'),
                default => null,
            };
        } catch (\Throwable) {
            return null;
        }
    }

    public static function rotuloCampo(string $campo): string
    {
        return self::ROTULOS[$campo] ?? Str::ucfirst(str_replace('_', ' ', $campo));
    }

    /**
     * Linhas do que mudou: [campo, antes (HTML), depois (HTML)].
     * Na criação só há "depois"; na exclusão, só "antes".
     */
    public static function mudancas(Audit $audit): array
    {
        $antes = (array) ($audit->old_values ?? []);
        $depois = (array) ($audit->new_values ?? []);
        $linhas = [];
        foreach (array_unique(array_merge(array_keys($antes), array_keys($depois))) as $campo) {
            if (in_array($campo, self::OCULTOS, true)) {
                continue;
            }
            $a = $antes[$campo] ?? null;
            $d = $depois[$campo] ?? null;
            // na criação/exclusão, campos vazios não interessam
            if ($audit->event !== 'updated' && self::vazio($a) && self::vazio($d)) {
                continue;
            }
            if ($audit->event === 'updated' && (self::igual($a, $d) || self::valor($campo, $a) === self::valor($campo, $d))) {
                continue;
            }
            $linhas[] = [
                'campo' => self::rotuloCampo($campo),
                'antes' => array_key_exists($campo, $antes) ? self::valor($campo, $a) : null,
                'depois' => array_key_exists($campo, $depois) ? self::valor($campo, $d) : null,
            ];
        }
        return $linhas;
    }

    private static function vazio($v): bool
    {
        return $v === null || $v === '' || $v === [];
    }

    private static function igual($a, $b): bool
    {
        if (is_numeric($a) && is_numeric($b)) {
            return (float) $a === (float) $b;
        }
        return json_encode($a) === json_encode($b);
    }

    /** Valor formatado em HTML (já escapado) */
    public static function valor(string $campo, $v): string
    {
        if (self::vazio($v)) {
            return '<span class="aud-vazio">vazio</span>';
        }
        if (in_array($campo, self::BOOLEANOS, true)) {
            return filter_var($v, FILTER_VALIDATE_BOOLEAN) ? 'Sim' : 'Não';
        }
        if (isset(self::CHAVES[$campo]) && is_numeric($v)) {
            $classe = self::CHAVES[$campo];
            if (!array_key_exists((int) $v, self::$nomes[$classe] ?? [])) {
                $achado = $classe::find((int) $v);
                self::$nomes[$classe][(int) $v] = $achado?->rotuloAuditoria();
            }
            $nome = self::$nomes[$classe][(int) $v];
            return $nome !== null ? e($nome) : '<span class="aud-vazio">#' . (int) $v . ' (excluído)</span>';
        }
        if ($campo === 'cor' && is_string($v) && preg_match('/^#[0-9a-f]{3,8}$/i', $v)) {
            return '<span class="aud-cor" style="background:' . e($v) . '"></span><code>' . e($v) . '</code>';
        }
        if ($campo === 'vencimento' && is_string($v) && strtotime($v)) {
            return e(date('d/m/Y', strtotime($v)));
        }
        if ($campo === 'montagem' && isset(Models\Ap::MONTAGENS[$v])) {
            return e(Models\Ap::MONTAGENS[$v]);
        }
        if (in_array($campo, ['canal_2g', 'canal_5g'], true) && (string) $v === '0') {
            return 'Automático';
        }
        if (in_array($campo, self::DECIMAIS, true) && is_numeric($v)) {
            return e(rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ','));
        }
        if (is_array($v) || is_object($v)) {
            $texto = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            $texto = (string) $v;
            // JSON guardado como texto (ex.: recorte, wifi_config)
            if (strlen($texto) > 1 && in_array($texto[0], ['{', '['], true) && json_decode($texto) !== null) {
                $texto = json_encode(json_decode($texto), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
        if (mb_strlen($texto) > 220) {
            return '<details class="aud-longo"><summary>' . e(Str::limit($texto, 120)) . '</summary><pre>' . e($texto) . '</pre></details>';
        }
        return e($texto);
    }

    /**
     * Registra uma mudança que o pacote não pega sozinho (ex.: redes associadas, que ficam numa tabela pivô).
     * Não grava nada se antes e depois forem iguais.
     */
    public static function registrar(Model $model, array $antes, array $depois): void
    {
        if (json_encode($antes) === json_encode($depois) || !config('audit.enabled', true)) {
            return;
        }
        $usuario = auth()->user();
        Audit::create([
            'event' => 'updated',
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'old_values' => $antes,
            'new_values' => $depois,
            'user_type' => $usuario ? $usuario->getMorphClass() : null,
            'user_id' => $usuario?->getKey(),
            'url' => app()->runningInConsole() ? 'console' : request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /** Usuários que aparecem no log (para o filtro) */
    public static function usuarios(): Collection
    {
        return Models\User::whereIn('id', Audit::query()->whereNotNull('user_id')->select('user_id')->distinct())
            ->orderBy('name')->get(['id', 'name']);
    }
}
