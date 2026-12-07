<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tipo de equipamento (ex.: Impressora, Câmera, Desktop). Um equipamento pode ter vários tipos.
 */
class TipoEquipamento extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'tipos_equipamento';

    protected $fillable = [
        'nome',
        'descricao',
        'cor',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function equipamentos()
    {
        return $this->belongsToMany(Equipamento::class, 'equipamento_tipo_equipamento')->withTimestamps();
    }
}
