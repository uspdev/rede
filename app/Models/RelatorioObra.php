<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Relatório de obra: um recorte de uma planta (salas, pontos e infraestrutura escolhidos)
 * para quem vai executar uma reforma. Ativo, aparece na home e pode ser visto sem login.
 */
class RelatorioObra extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'relatorios_obra';

    protected $fillable = ['planta_id', 'titulo', 'descricao', 'empresa', 'ativo', 'enquadrar', 'mostrar_outras_salas'];

    protected $casts = [
        'ativo' => 'boolean',
        'enquadrar' => 'boolean',
        'mostrar_outras_salas' => 'boolean',
    ];

    public function planta()
    {
        return $this->belongsTo(Planta::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pontos()
    {
        return $this->belongsToMany(PatchPanelSala::class, 'relatorio_obra_ponto', 'relatorio_obra_id', 'patch_panel_sala_id');
    }

    public function salas()
    {
        return $this->belongsToMany(Sala::class, 'relatorio_obra_sala', 'relatorio_obra_id', 'sala_id');
    }

    public function percursos()
    {
        return $this->belongsToMany(PlantaPercurso::class, 'relatorio_obra_percurso', 'relatorio_obra_id', 'planta_percurso_id');
    }

    public function scopeAtivos($q)
    {
        return $q->where('ativo', true);
    }

    public function rotuloAuditoria(): string
    {
        return 'relatório de obra "' . $this->titulo . '"';
    }

    /**
     * Região da planta (em %) que contém tudo o que foi selecionado, com folga, para a
     * impressão e a página abrirem já enquadradas na área da obra. Null = planta inteira.
     */
    public function regiao(): ?array
    {
        $xs = [];
        $ys = [];
        foreach ($this->pontos as $p) {
            if ($p->x !== null && $p->y !== null) { $xs[] = (float) $p->x; $ys[] = (float) $p->y; }
        }
        foreach ($this->salas as $s) {
            if ($s->x !== null && $s->y !== null) { $xs[] = (float) $s->x; $ys[] = (float) $s->y; }
        }
        foreach ($this->percursos as $pc) {
            foreach ($pc->pontos ?? [] as $q) { $xs[] = (float) $q[0]; $ys[] = (float) $q[1]; }
        }
        if (!$xs) {
            return null;
        }
        $x0 = min($xs); $x1 = max($xs); $y0 = min($ys); $y1 = max($ys);
        // folga: 12% do tamanho da região, no mínimo 4% da planta (nomes das marcações não ficam cortados)
        $fx = max(4, ($x1 - $x0) * 0.12);
        $fy = max(4, ($y1 - $y0) * 0.12);
        $r = [
            'x' => max(0, $x0 - $fx),
            'y' => max(0, $y0 - $fy),
        ];
        $r['w'] = min(100, $x1 + $fx) - $r['x'];
        $r['h'] = min(100, $y1 + $fy) - $r['y'];

        return $r['w'] * $r['h'] < 9000 ? $r : null; // quase a planta toda: não vale recortar
    }
}
