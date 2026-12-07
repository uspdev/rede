<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Anexo de um equipamento. O arquivo fica no disco local (storage/app), em path.
 */
class File extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use Concerns\Auditado;

    protected $fillable = ['original_name', 'path', 'mimetype', 'equipamento_id', 'user_id'];

    public function equipamento()
    {
        return $this->belongsTo(Equipamento::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getImagemAttribute(): bool
    {
        return (bool) preg_match('/jpeg|png|gif|webp/i', $this->mimetype);
    }
}
