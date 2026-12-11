<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Planta;
use App\Models\RelatorioObra;
use App\Models\Sala;
use App\Http\Requests\PlantaRequest;
use Illuminate\Support\Facades\Gate;
use App\Models\Predio;
use Illuminate\Support\Facades\Storage;
use App\Models\PatchPanelSala;
use App\Models\PatchPanel;
use App\Models\TipoPorta;

class PlantaController extends Controller
{
    public function index(Predio $predio)
    {
        Gate::authorize('admin');

        $predio->load([
            'plantas.markers' => function ($query) {
                $query->whereNotNull('x')->whereNotNull('y')->with(['patchPanel.rack.telecomRoom', 'sala']);
            },
            // Carrega apenas as salas que possuem marcação (x e y preenchidos)
            'plantas.salas' => function ($query) {
                $query->whereNotNull('x')->whereNotNull('y');
            }
        ]);
        
        return view('plantas.index', [
            'predio' => $predio,
        ]);
    }

    public function store(PlantaRequest $request, Predio $predio)
    {
        Gate::authorize('admin');
        $file = $request->file('planta');
        $path = $file->store('plantas');

        $planta = new Planta();
        $planta->predio_id = $request->input('predio_id');
        $planta->path = $path;
        $planta->name = $request->input('name');
        $planta->original_name = $file->getClientOriginalName();
        $planta->save();

        return redirect()->back()->with('success', 'Planta enviada com sucesso!');
    }

    public function edit(Planta $planta)
    {
        Gate::authorize('admin');

        return view('plantas.edit', [
            'planta' => $planta,
            'relatorios' => $planta->relatoriosObra()->orderByDesc('ativo')->orderBy('titulo')->get(),
        ]);
    }

    public function update(PlantaRequest $request, Planta $planta)
    {
        Gate::authorize('admin');

        $planta->name = $request->input('name');
        $planta->predio_id = $request->input('predio_id');

        if ($request->hasFile('planta')) {
            if ($planta->path && Storage::exists($planta->path)) {
                Storage::delete($planta->path);
            }

            $file = $request->file('planta');
            $planta->path = $file->store('plantas');
            $planta->original_name = $file->getClientOriginalName();
        }

        $planta->save();

        return redirect()->route('plantas.index', ['predio' => $planta->predio_id])
            ->with('success', 'Planta atualizada com sucesso!');
    }

    public function show(Predio $predio, Planta $planta)
    {
        Gate::authorize('admin');
        return Storage::download($planta->path, $planta->original_name);
    }

    public function showPublic(Planta $planta)
    {
        Gate::authorize('admin');

        $planta->load('predio');

        // Carrega os pontos ordenados por Sala e depois por Rack -> Patch Panel -> Porta
        $markers = PatchPanelSala::where('planta_id', $planta->id)
            ->with(['patchPanel.rack.telecomRoom', 'sala', 'tipoPorta'])
            ->get()
            ->sortBy([
                fn ($a, $b) => (optional($a->sala)->nome ?? '') <=> (optional($b->sala)->nome ?? ''),
                fn ($a, $b) => (optional(optional($a->patchPanel)->rack)->nome ?? '') <=> (optional(optional($b->patchPanel)->rack)->nome ?? ''),
                fn ($a, $b) => (optional($a->patchPanel)->nome ?? '') <=> (optional($b->patchPanel)->nome ?? ''),
                fn ($a, $b) => ($a->porta ?? 0) <=> ($b->porta ?? 0),
            ])
            ->values();

        return view('plantas.public_show', [
            'planta'  => $planta,
            'percursos' => $planta->percursos()->orderBy('id')->get(),
            'markers' => $markers,
        ]);
    }

    public function editMark(Planta $planta)
    {
        Gate::authorize('admin');

        $predio_id = $planta->predio_id;

        $salasMarkerd = Sala::where('planta_id', $planta->id)
            ->whereNotNull('x')
            ->whereNotNull('y')
            ->get();

        // pontos já marcados na planta (com coordenadas x e y)
        $markers = PatchPanelSala::with(['patchPanel.rack.telecomRoom', 'sala'])
            ->where('planta_id', $planta->id)
            ->whereNotNull('x')
            ->whereNotNull('y')
            ->get();

        // pontos do MESMO PRÉDIO que ainda estão sem coordenadas (x e y nulos):
        // pela sala vinculada ou pelo rack do patch panel
        $pontosSemMarcacao = PatchPanelSala::with(['patchPanel.rack.telecomRoom', 'sala', 'tipoPorta'])
            ->where(function ($q) use ($predio_id) {
                $q->whereHas('sala', fn ($s) => $s->where('predio_id', $predio_id))
                  ->orWhereHas('patchPanel.rack', fn ($r) => $r->where('predio_id', $predio_id));
            })
            ->whereNull('x')
            ->whereNull('y')
            ->get()
            ->sortBy([
                fn ($a, $b) => (optional(optional($a->patchPanel)->rack)->nome ?? '') <=> (optional(optional($b->patchPanel)->rack)->nome ?? ''),
                fn ($a, $b) => (optional($a->patchPanel)->nome ?? '') <=> (optional($b->patchPanel)->nome ?? ''),
                fn ($a, $b) => ($a->porta ?? 0) <=> ($b->porta ?? 0),
            ])
            ->values(); // Reindexa a coleção

        // Portas dos patch panels do prédio que ainda não têm sala vinculada
        $patchPanelsPredio = PatchPanel::with('rack.telecomRoom')
            ->whereHas('rack', fn ($r) => $r->where('predio_id', $predio_id))
            ->get()
            ->sortBy([
                fn ($a, $b) => ($a->rack->nome ?? '') <=> ($b->rack->nome ?? ''),
                fn ($a, $b) => $a->nome <=> $b->nome,
            ]);
        $ocupadas = PatchPanelSala::whereIn('patch_panel_id', $patchPanelsPredio->pluck('id'))
            ->get(['patch_panel_id', 'porta'])
            ->map(fn ($v) => $v->patch_panel_id . ':' . $v->porta)
            ->flip();
        $portasSemSala = [];
        foreach ($patchPanelsPredio as $pp) {
            for ($porta = 1; $porta <= $pp->qtde_portas; $porta++) {
                if (!$ocupadas->has($pp->id . ':' . $porta)) {
                    $portasSemSala[] = [
                        'pp' => $pp->id,
                        'porta' => $porta,
                        'nome' => $pp->rotuloPorta($porta),   // TR1-A-2-5
                    ];
                }
            }
        }

        $salasPredio = Sala::where('predio_id', $predio_id)->orderBy('nome')->get(['id', 'nome', 'x', 'y', 'planta_id']);

        // Busca todos os tipos de porta disponíveis
        $tipoPortas = TipoPorta::all();

        return view('plantas.mark', [
            'planta' => $planta,
            'markers' => $markers,
            'salasMarkerd' => $salasMarkerd,
            'pontosSemMarcacao' => $pontosSemMarcacao,
            'portasSemSala' => $portasSemSala,
            'salasPredio' => $salasPredio,
            'tipoPortas' => $tipoPortas, // Passado para o Blade
        ]);
    }

    public function mark(Planta $planta, Request $request)
    {
        Gate::authorize('admin');

        // Tornamos os campos de formulário opcionais no request para requisições via Drag & Drop
        $validated = $request->validate([
            'patch_panel_sala_id' => 'required|exists:patch_panel_sala,id',
            'planta_id'           => 'required|exists:plantas,id',
            'x'                   => 'required|numeric',
            'y'                   => 'required|numeric',
            'fontsize'            => 'nullable|integer|min:2|max:50',
            'label_position'      => 'nullable|in:left,right,top,bottom,livre',
            'label_dx'            => 'nullable|numeric|between:-60,60',
            'label_dy'            => 'nullable|numeric|between:-60,60',
        ]);

        $ponto = PatchPanelSala::findOrFail($validated['patch_panel_sala_id']);

        // Monta o array com as coordenadas enviadas (o x/y é sempre o centro do ícone)
        $dadosParaAtualizar = [
            'x'         => $validated['x'],
            'y'         => $validated['y'],
            'planta_id' => $validated['planta_id'],
            'ancora_icone' => true,
        ];

        // Atualiza os outros campos SOMENTE se eles estiverem presentes no request
        if ($request->has('fontsize')) {
            $dadosParaAtualizar['fontsize'] = $request->fontsize;
        }
        if ($request->has('tipo_porta_id')) {
            $dadosParaAtualizar['tipo_porta_id'] = $request->tipo_porta_id;
        }
        if ($request->has('comentario')) {
            $dadosParaAtualizar['comentario'] = $request->comentario;
        }
        if ($request->has('tamanho')) {
            $dadosParaAtualizar['tamanho'] = $request->tamanho;
        }
        if ($request->filled('label_position')) {
            $dadosParaAtualizar['label_position'] = $request->label_position;
        }
        if ($request->filled('label_dx') && $request->filled('label_dy')) {
            $dadosParaAtualizar['label_dx'] = $validated['label_dx'];
            $dadosParaAtualizar['label_dy'] = $validated['label_dy'];
        }

        // Executa a atualização sem alterar os dados não enviados
        $ponto->update($dadosParaAtualizar);

        // Retorna JSON para chamadas AJAX/Fetch (Drag & Drop)
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Posição atualizada com sucesso!',
                'data'    => $ponto
            ], 200);
        }

        return redirect()->back()->with('success', 'Ponto atualizado com sucesso!');
    }

    /**
     * Configurações de exibição da planta (tamanho global das marcações e recorte).
     */
    public function config(Planta $planta, Request $request)
    {
        Gate::authorize('admin');

        $validated = $request->validate([
            'escala_marcadores' => 'sometimes|numeric|between:0.2,5',
            'recorte'           => 'sometimes|nullable|array',
            'recorte.x'         => 'required_with:recorte|numeric|between:0,100',
            'recorte.y'         => 'required_with:recorte|numeric|between:0,100',
            'recorte.w'         => 'required_with:recorte|numeric|between:1,100',
            'recorte.h'         => 'required_with:recorte|numeric|between:1,100',
        ]);

        if (array_key_exists('escala_marcadores', $validated)) {
            $planta->escala_marcadores = $validated['escala_marcadores'];
        }
        if ($request->exists('recorte')) {
            $planta->recorte = $validated['recorte'] ?? null;
        }
        $planta->save();

        return response()->json([
            'success' => true,
            'escala_marcadores' => $planta->escala_marcadores,
            'recorte' => $planta->recorteValido(),
        ]);
    }

    /**
     * Fonte de todas as marcações da planta de uma vez: pontos ou salas/ambientes.
     */
    public function fonteMarcacoes(Planta $planta, Request $request)
    {
        Gate::authorize('admin');
        $dados = $request->validate([
            'tipo' => 'required|in:pontos,salas',
            'fontsize' => 'required|integer|min:2|max:50',
        ], ['fontsize.*' => 'A fonte deve ficar entre 2 e 50 px.']);

        $query = $dados['tipo'] === 'pontos'
            ? PatchPanelSala::where('planta_id', $planta->id)->whereNotNull('x')
            : Sala::where('planta_id', $planta->id)->whereNotNull('x');
        $total = $query->update(['fontsize' => $dados['fontsize']]);

        return response()->json(['success' => true, 'total' => $total, 'fontsize' => (int) $dados['fontsize']]);
    }

    /**
     * Converte marcações antigas (x/y = centro do conjunto ícone + nome) para x/y = centro do ícone.
     * A tela de edição mede onde cada ícone aparece e manda aqui; depois disso nada mais as desloca.
     */
    public function ancorarMarcacoes(Planta $planta, Request $request)
    {
        Gate::authorize('admin');
        $dados = $request->validate([
            'pontos' => 'array',
            'pontos.*.id' => 'required|integer',
            'pontos.*.x' => 'required|numeric|between:0,100',
            'pontos.*.y' => 'required|numeric|between:0,100',
            'salas' => 'array',
            'salas.*.id' => 'required|integer',
            'salas.*.x' => 'required|numeric|between:0,100',
            'salas.*.y' => 'required|numeric|between:0,100',
        ]);

        $total = 0;
        foreach (['pontos' => 'patch_panel_sala', 'salas' => 'salas'] as $chave => $tabela) {
            foreach ($dados[$chave] ?? [] as $m) {
                // só as antigas desta planta; não passa pelo log (a marcação não muda de lugar na tela)
                $total += \Illuminate\Support\Facades\DB::table($tabela)
                    ->where('id', $m['id'])->where('planta_id', $planta->id)->where('ancora_icone', false)
                    ->update(['x' => round($m['x'], 2), 'y' => round($m['y'], 2), 'ancora_icone' => true]);
            }
        }

        return response()->json(['success' => true, 'total' => $total]);
    }

    public function destroy(Predio $predio, Planta $planta)
    {
        Gate::authorize('admin');

        if (PatchPanelSala::where('planta_id', $planta->id)->get()->isNotEmpty()) {
            session()->flash('alert-danger', 'Planta não pode ser removida, pois tem pontos marcados!');
            return back();
        }

        if (Sala::where('planta_id', $planta->id)->get()->isNotEmpty()) {
            session()->flash('alert-danger', 'Planta não pode ser removida, pois tem salas/ambientes marcadas!');
            return back();
        }

        // Remove o arquivo da imagem do storage
        if ($planta->path && Storage::exists($planta->path)) {
            Storage::delete($planta->path);
        }

        // Deleta o registro da planta
        $planta->delete();
        return back()->with('success', 'Planta e marcações removidas com sucesso!');
    }

    public function unmark($patch_panel_sala_id)
    {
        Gate::authorize('admin');

        // Zera as coordenadas x e y de todas as marcações vinculadas a esta planta
        PatchPanelSala::whereKey($patch_panel_sala_id)->get()->each->update([
            'x' => null,
            'y' => null,
            'planta_id' => null,
        ]);

        return back()->with('success', 'Ponto removido com sucesso!');
    }

    /**
     * Versão para impressão: o navegador desenha a planta (SVG vetorial) e as marcações
     * por cima, usando as mesmas coordenadas em % salvas no banco.
     */
    public function imprimir(Planta $planta)
    {
        Gate::authorize('admin');

        $item = self::dadosImpressao($planta);

        return view('plantas.imprimir', [
            'titulo' => $planta->name . ' — Impressão',
            'voltarUrl' => $item['publicUrl'],
            'predio' => null,
            'itens' => [$item],
        ]);
    }

    /**
     * Todas as plantas do prédio num documento só (cada planta com sua divisão em folhas).
     */
    public function imprimirPredio(Predio $predio)
    {
        Gate::authorize('admin');
        $plantas = $predio->plantas()->orderBy('name')->get();

        return view('plantas.imprimir', [
            'titulo' => 'Plantas — ' . $predio->nome,
            'voltarUrl' => route('plantas.index', ['predio' => $predio]),
            'predio' => $predio,
            'itens' => $plantas->map(fn ($planta) => self::dadosImpressao($planta))->all(),
        ]);
    }

    /**
     * Dados de uma planta para a impressão (pontos, salas, percursos, viewBox).
     * Com um relatório de obra: só o que foi escolhido nele, imagem pública e,
     * se pedido, enquadrado na região da obra.
     */
    public static function dadosImpressao(Planta $planta, ?RelatorioObra $relatorio = null): array
    {
        $planta->load('predio');

        $markers = PatchPanelSala::where('planta_id', $planta->id)
            ->whereNotNull('x')
            ->whereNotNull('y')
            ->when($relatorio, fn ($q) => $q->whereIn('id', $relatorio->pontos->pluck('id')))
            ->with(['patchPanel.rack.telecomRoom', 'sala', 'tipoPorta'])
            ->get()
            ->sortBy([
                fn ($a, $b) => (optional($a->sala)->nome ?? '') <=> (optional($b->sala)->nome ?? ''),
                fn ($a, $b) => (optional(optional($a->patchPanel)->rack)->nome ?? '') <=> (optional(optional($b->patchPanel)->rack)->nome ?? ''),
                fn ($a, $b) => (optional($a->patchPanel)->nome ?? '') <=> (optional($b->patchPanel)->nome ?? ''),
                fn ($a, $b) => ($a->porta ?? 0) <=> ($b->porta ?? 0),
            ])
            ->values();

        $salas = Sala::where('planta_id', $planta->id)
            ->whereNotNull('x')
            ->whereNotNull('y')
            ->when($relatorio && !$relatorio->mostrar_outras_salas, fn ($q) => $q->whereIn('id', $relatorio->salas->pluck('id')))
            ->get();

        $percursos = $planta->percursos()
            ->when($relatorio, fn ($q) => $q->whereIn('id', $relatorio->percursos->pluck('id')))
            ->orderBy('id')->get();

        if ($relatorio && $relatorio->enquadrar && ($regiao = $relatorio->regiao())) {
            // só em memória: a impressão usa o recorte como janela da planta
            $planta->recorte = $regiao;
        }

        return [
            'planta' => $planta,
            'percursos' => $percursos,
            'markers' => $markers,
            'salas' => $salas,
            'viewBox' => $planta->viewBox(),
            'publicUrl' => $relatorio ? route('obras.show', $relatorio) : route('plantas.public', ['planta' => $planta]),
            'urlImagem' => $relatorio ? route('wifi.planta.imagem', ['planta' => $planta]) : null,
            'tituloPlanta' => $relatorio ? $relatorio->titulo : $planta->name,
            'salasDestaque' => $relatorio?->salas->pluck('id')->all(),
        ];
    }

    public function pdfPublic(Planta $planta)
    {
        // O PDF gerado pelo DomPDF não renderizava o SVG da planta corretamente.
        // Mantém o link antigo funcionando, mandando para a versão de impressão.
        return redirect()->route('plantas.imprimir', ['planta' => $planta]);
    }
}
