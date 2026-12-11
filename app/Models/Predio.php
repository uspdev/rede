<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Predio extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $fillable = [
        'nome',
        'descricao',
        'user_id',
    ];

    public function salas()
    {
        return $this->hasMany(Sala::class);
    }

    public function telecomRooms()
    {
        return $this->hasMany(TelecomRoom::class);
    }

    public function racks()
    {
        return $this->hasMany(Rack::class);
    }

    public function networkSwitches()
    {
        return $this->hasMany(NetworkSwitch::class);
    }

    public function aps()
    {
        return $this->hasMany(Ap::class);
    }

    /** Redes que atendem este prédio */
    public function redes()
    {
        return $this->belongsToMany(Rede::class)->withTimestamps()->orderBy('nome');
    }

    public function plantas()
    {
        return $this->hasMany(Planta::class);
    }

    public function relatoriosObra()
    {
        return $this->hasManyThrough(RelatorioObra::class, Planta::class);
    }
}
