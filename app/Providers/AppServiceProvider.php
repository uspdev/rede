<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::useBootstrap();

        // tabela radcheck do FreeRADIUS: acompanha os MACs das redes com "MAC authentication"
        foreach ([\App\Models\Equipamento::class, \App\Models\InterfaceRede::class, \App\Models\Rede::class] as $model) {
            $model::saved(fn () => \App\Support\MacAuthentication::agendarSincronizacao());
            $model::deleted(fn () => \App\Support\MacAuthentication::agendarSincronizacao());
        }
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Database\Events\TransactionRolledBack::class,
            fn () => \App\Support\MacAuthentication::cancelarAgendamento());
        if (\App::environment('production')) {
            \URL::forceScheme('https');
        }
    }
}
