<?php

namespace App\Http\Controllers;

use App\Models\Planta;
use App\Models\Predio;
use App\Models\Sala;
use Illuminate\Support\Facades\Storage;
use App\Models\TipoAp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Escala real da planta (dois pontos + distância em metros) e mapa de cobertura Wi-Fi.
 */
class PlantaWifiController extends Controller
{
    /** Tela de escala: marcar dois pontos com distância conhecida; régua para medir */
    public function escala(Planta $planta)
    {
        Gate::authorize('admin');
        $planta->load('predio');

        return view('plantas.escala', [
            'planta' => $planta,
            'viewBox' => $planta->viewBox(),
        ]);
    }

    public function salvarEscala(Request $request, Planta $planta)
    {
        Gate::authorize('admin');

        $d = $request->validate([
            'x1' => 'required|numeric|between:0,100',
            'y1' => 'required|numeric|between:0,100',
            'x2' => 'required|numeric|between:0,100',
            'y2' => 'required|numeric|between:0,100',
            'metros' => 'required|numeric|min:0.1|max:5000',
        ], [
            'metros.min' => 'Informe a distância em metros (mínimo 0,1 m).',
        ]);

        [, , $w, $h] = $planta->viewBox();
        $unidades = hypot(($d['x2'] - $d['x1']) / 100 * $w, ($d['y2'] - $d['y1']) / 100 * $h);
        if ($unidades <= 0) {
            return response()->json(['message' => 'Marque dois pontos diferentes.'], 422);
        }

        $planta->escala_m_por_unidade = $d['metros'] / $unidades;
        $planta->calibracao = $d;
        $planta->save();

        [$larguraM, $alturaM] = $planta->dimensoesMetros();

        return response()->json([
            'success' => true,
            'escala' => $planta->escala_m_por_unidade,
            'largura_m' => round($larguraM, 1),
            'altura_m' => round($alturaM, 1),
        ]);
    }

    /** Mapa de cobertura Wi-Fi da planta */
    public function show(Planta $planta)
    {
        Gate::authorize('admin');
        $planta->load('predio');

        $aps = $planta->predio
            ? $planta->predio->aps()->with('tipo', 'equipamento')->get()->sortBy('nome', SORT_NATURAL)->values()
            : collect();

        return view('plantas.wifi', [
            'planta' => $planta,
            'viewBox' => $planta->viewBox(),
            'aps' => $aps,
            'tipos' => TipoAp::all()->keyBy('id'),
            'config' => $planta->wifiConfig(),
        ]);
    }

    /**
     * Visualização PÚBLICA (sem login) da cobertura Wi-Fi do prédio: as plantas empilhadas,
     * do andar mais alto para o mais baixo, cada uma num quadro (?embed=1). Somente leitura.
     * Com a planta no endereço, a página abre rolada até ela.
     */
    public function publico(Request $request, Predio $predio, ?Planta $planta = null)
    {
        if ($planta && $planta->predio_id !== $predio->id) {
            abort(404);
        }
        $plantas = Planta::empilhar($predio->plantas()->get());
        if ($plantas->isEmpty()) {
            return view('plantas.wifi-vazio', ['predio' => $predio]);
        }

        if (!$request->boolean('embed') || !$planta) {
            $aps = $predio->aps()->whereNotNull('planta_id')->get(['id', 'planta_id'])->countBy('planta_id');
            return view('plantas.wifi-predio', [
                'predio' => $predio,
                'plantas' => $plantas,
                'apsPorPlanta' => $aps,
                'foco' => $planta?->id,
            ]);
        }

        $planta->setRelation('predio', $predio);
        return view('plantas.wifi', [
            'planta' => $planta,
            'viewBox' => $planta->viewBox(),
            'aps' => $predio->aps()->with('tipo', 'equipamento')->get()->sortBy('nome', SORT_NATURAL)->values(),
            'tipos' => TipoAp::all()->keyBy('id'),
            'config' => $planta->wifiConfig(),
            'publico' => true,
            'embed' => true,
            'plantasPredio' => $plantas,
            'salasPlanta' => Sala::where('planta_id', $planta->id)->whereNotNull('x')->whereNotNull('y')->orderBy('nome')->get(),
            'urlImagem' => route('wifi.planta.imagem', ['planta' => $planta]),
        ]);
    }

    /** Imagem da planta para a visualização pública de Wi-Fi */
    public function imagem(Planta $planta)
    {
        abort_unless($planta->path && Storage::exists($planta->path), 404);
        return Storage::response($planta->path, null, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /** Ajustes do mapa de calor da planta (atenuação das paredes, detecção, expoente) */
    public function config(Request $request, Planta $planta)
    {
        Gate::authorize('admin');

        $d = $request->validate([
            'parede_2g' => 'required|numeric|between:0,40',
            'parede_5g' => 'required|numeric|between:0,40',
            'limiar' => 'required|integer|between:20,250',
            'tamanho_minimo' => 'required|numeric|between:0,5',
            'expoente' => 'required|numeric|between:1.6,4',
            'perda_cliente' => 'required|numeric|between:0,30',
            'so_dentro' => 'required|boolean',
        ]);

        $planta->wifi_config = $d;
        $planta->save();

        return response()->json(['success' => true, 'config' => $planta->wifiConfig()]);
    }
}
