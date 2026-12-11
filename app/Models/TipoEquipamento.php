<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tipo de equipamento (ex.: Impressora, Câmera, Desktop). Cada equipamento tem um tipo só.
 */
class TipoEquipamento extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'tipos_equipamento';

    protected $fillable = [
        'nome',
        'descricao',
        'cor',
        'tipo_porta_id',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Tipo que a porta do patch panel recebe quando um equipamento deste tipo é ligado nela */
    public function tipoPorta()
    {
        return $this->belongsTo(TipoPorta::class, 'tipo_porta_id');
    }

    public function equipamentos()
    {
        return $this->belongsToMany(Equipamento::class, 'equipamento_tipo_equipamento')->withTimestamps();
    }
}
