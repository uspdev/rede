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

    /** Redes onde ficam os switches deste modelo */
    public function redes()
    {
        return $this->belongsToMany(Rede::class, 'rede_modelo_switch')->withTimestamps()->orderBy('nome');
    }

    /** Equipamentos ativos das redes deste modelo, que podem ser cadastrados como switch */
    public function equipamentos()
    {
        return Equipamento::ativos()->whereIn('rede_id', \DB::table('rede_modelo_switch')->where('modelo_switch_id', $this->id)->select('rede_id'));
    }

    public function sincronizarRedes(array $ids): void
    {
        $antes = $this->redes()->pluck('nome')->all();
        $this->redes()->sync($ids);
        \App\Support\Auditoria::registrar($this, ['redes' => implode(', ', $antes)], ['redes' => implode(', ', $this->redes()->pluck('nome')->all())]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
