<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use \Spatie\Permission\Traits\HasRoles;
use \Uspdev\SenhaunicaSocialite\Traits\HasSenhaunica;

class User extends Authenticatable
{
    use \Spatie\Permission\Traits\HasRoles;
    use HasFactory, Notifiable, HasRoles, HasSenhaunica;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'codpes'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /** Redes cujos equipamentos este usuário administra (sem ser admin do sistema) */
    public function redesAdministradas()
    {
        return $this->belongsToMany(Rede::class, 'rede_user')->withTimestamps()->orderBy('nome');
    }

    /** Ids das redes em que o usuário pode mexer nos equipamentos (memorizado por requisição) */
    public function idsRedesAdministradas(): array
    {
        return $this->idsRedesCache ??= $this->redesAdministradas()->pluck('redes.id')->all();
    }

    private ?array $idsRedesCache = null;
}
