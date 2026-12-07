<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModeloSwitch extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;


    protected $casts = [
        'poe' => 'boolean',
    ];

    protected $fillable = [
        'nome',
        'fabricante',
        'qtde_portas',
        'poe',
        'numeracao_portas',
        'user_id',
    ];

    public function networkSwitches()
    {
        return $this->hasMany(NetworkSwitch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
