<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Telecommunications Room (TR): sala técnica do prédio que abriga os racks.
 */
class TelecomRoom extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $table = 'telecom_rooms';

    protected $fillable = [
        'predio_id',
        'nome',
        'descricao',
        'nome_no_ponto',
        'user_id',
    ];

    protected $casts = [
        'nome_no_ponto' => 'boolean',
    ];

    /** Nome compacto usado na identificação dos pontos: "TR 1" → "TR1", "Favo 10 - LISA" → "Favo10" */
    public function getSiglaAttribute(): string
    {
        $nome = (string) $this->nome;
        if (preg_match('/^\s*([[:alpha:]]+)[\s\-_.]*(\d+[[:alpha:]]?)/u', $nome, $m)) {
            return $m[1] . $m[2];
        }
        return preg_replace('/\s+/', '', $nome);
    }

    public function predio()
    {
        return $this->belongsTo(Predio::class);
    }

    public function racks()
    {
        return $this->hasMany(Rack::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
