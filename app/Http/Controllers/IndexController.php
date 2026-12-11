<?php

namespace App\Http\Controllers;

use App\Models\Predio;
use App\Models\RelatorioObra;

class IndexController extends Controller
{
    public function index(){

        $predios = Predio::with([
            'telecomRooms' => fn ($q) => $q->orderBy('nome'),
            'telecomRooms.racks' => fn ($q) => $q->orderBy('nome'),
            'telecomRooms.racks.networkSwitches' => fn ($q) => $q->orderBy('ordem'),
        ])->orderBy('nome')->get();

        // TRs e racks em ordem natural (Favo 6, Favo 7 … Favo 10, Favo 12)
        foreach ($predios as $predio) {
            $predio->setRelation('telecomRooms', $predio->telecomRooms->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE)->values());
            foreach ($predio->telecomRooms as $tr) {
                $tr->setRelation('racks', $tr->racks->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE)->values());
            }
        }

        // Wi-Fi (público): prédios que têm planta, com as plantas e a quantidade de APs
        $prediosWifi = Predio::whereHas('plantas')
            ->with(['plantas' => fn ($q) => $q->orderBy('name')])
            ->withCount('aps')
            ->orderBy('nome')
            ->get();

        // Relatórios de obra ativos: públicos, para quem vai executar a obra
        $obras = RelatorioObra::ativos()
            ->with('planta.predio')
            ->withCount(['pontos', 'salas', 'percursos'])
            ->orderByDesc('updated_at')
            ->get();

        return view('index', ['predios' => $predios, 'prediosWifi' => $prediosWifi, 'obras' => $obras]);

    }
}
