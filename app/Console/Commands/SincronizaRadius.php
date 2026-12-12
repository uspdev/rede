<?php

namespace App\Console\Commands;

use App\Models\RadCheck;
use App\Support\MacAuthentication;
use Illuminate\Console\Command;

class SincronizaRadius extends Command
{
    protected $signature = 'rede:sincroniza-radius';

    protected $description = 'Refaz a tabela radcheck do FreeRADIUS com os MACs das redes marcadas com MAC authentication';

    public function handle()
    {
        MacAuthentication::sincronizarRadcheck();
        $this->info(RadCheck::count() . ' MAC(s) liberado(s) na radcheck.');
    }
}
