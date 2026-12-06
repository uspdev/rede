<?php

namespace App\Http\Controllers;

use App\Models\Predio;

class IndexController extends Controller
{
    public function index(){

        $predios = Predio::with([
            'telecomRooms' => fn ($q) => $q->orderBy('nome'),
            'telecomRooms.racks' => fn ($q) => $q->orderBy('nome'),
            'telecomRooms.racks.networkSwitches' => fn ($q) => $q->orderBy('ordem'),
        ])->orderBy('nome')->get();

        // Wi-Fi (público): prédios que têm planta, com as plantas e a quantidade de APs
        $prediosWifi = Predio::whereHas('plantas')
            ->with(['plantas' => fn ($q) => $q->orderBy('name')])
            ->withCount('aps')
            ->orderBy('nome')
            ->get();

        return view('index', ['predios' => $predios, 'prediosWifi' => $prediosWifi]);

    }
}
