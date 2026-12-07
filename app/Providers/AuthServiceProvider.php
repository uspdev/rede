<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        \App\Models\Equipamento::class => \App\Policies\EquipamentoPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // menu/tela de equipamentos: admin ou administrador de alguma rede
        Gate::define('equipamentos', fn ($user) => Gate::forUser($user)->allows('viewAny', \App\Models\Equipamento::class));
    }
}
