<?php

namespace App\Http\Controllers;

use App\Models\PatchPanelSala;
use App\Models\Planta;
use App\Models\Predio;
use App\Models\PlantaPercurso;
use App\Models\RelatorioObra;
use App\Models\Sala;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Relatórios de obra: um recorte da planta (salas, pontos, eletrocalhas/canaletas/dutos)
 * para a empresa que vai fazer uma reforma. Ativos, ficam na home e abrem sem login
 * (página interativa e versão para impressão/PDF, com a planta dividida em folhas).
 */
class RelatorioObraController extends Controller
{
    /** Lista do prédio (acesso pela página de prédios); sem prédio, todos */
    public function index(?Predio $predio = null)
    {
        Gate::authorize('admin');
        $predio = $predio?->exists ? $predio : null;

        $relatorios = RelatorioObra::with('planta.predio', 'user')
            ->when($predio, fn ($q) => $q->whereHas('planta', fn ($p) => $p->where('predio_id', $predio->id)))
            ->withCount(['pontos', 'salas', 'percursos'])
            ->orderByDesc('ativo')->orderByDesc('updated_at')
            ->get();

        return view('relatorios-obra.index', ['relatorios' => $relatorios, 'predio' => $predio]);
    }

    public function create(Request $request)
    {
        Gate::authorize('admin');

        $planta = $request->filled('planta') ? Planta::findOrFail($request->integer('planta')) : null;
        if (!$planta) {
            // primeiro passo: escolher a planta
            return view('relatorios-obra.escolher-planta', [
                'plantas' => Planta::with('predio')
                    ->when($request->filled('predio'), fn ($q) => $q->where('predio_id', $request->integer('predio')))
                    ->get()
                    ->sortBy(fn ($p) => ($p->predio?->nome ?? '') . '|' . $p->name, SORT_NATURAL | SORT_FLAG_CASE)
                    ->groupBy(fn ($p) => $p->predio?->nome ?? 'Sem prédio'),
            ]);
        }

        return view('relatorios-obra.form', $this->dadosForm(new RelatorioObra(['ativo' => true, 'enquadrar' => true]), $planta));
    }

    public function store(Request $request)
    {
        Gate::authorize('admin');

        $planta = Planta::findOrFail($request->integer('planta_id'));
        $relatorio = new RelatorioObra(['planta_id' => $planta->id]);
        $relatorio->user_id = auth()->id();
        $this->salvar($request, $relatorio, $planta);

        return redirect()->route('predios.relatorios-obra', ['predio' => $planta->predio_id])
            ->with('success', 'Relatório de obra "' . $relatorio->titulo . '" criado' . ($relatorio->ativo ? ' e publicado na página inicial.' : ' (desativado).'));
    }

    public function edit(RelatorioObra $relatorio)
    {
        Gate::authorize('admin');
        $relatorio->load('pontos', 'salas', 'percursos');

        return view('relatorios-obra.form', $this->dadosForm($relatorio, $relatorio->planta));
    }

    public function update(Request $request, RelatorioObra $relatorio)
    {
        Gate::authorize('admin');
        $this->salvar($request, $relatorio, $relatorio->planta);

        return redirect()->route('predios.relatorios-obra', ['predio' => $relatorio->planta->predio_id])
            ->with('success', 'Relatório de obra "' . $relatorio->titulo . '" atualizado.');
    }

    /** Liga/desliga a publicação na home */
    public function ativo(Request $request, RelatorioObra $relatorio)
    {
        Gate::authorize('admin');
        $relatorio->ativo = $request->boolean('ativo');
        $relatorio->save();

        return back()->with('success', $relatorio->ativo
            ? 'Relatório "' . $relatorio->titulo . '" ativado: aparece na página inicial, sem login.'
            : 'Relatório "' . $relatorio->titulo . '" desativado: não aparece mais publicamente.');
    }

    public function destroy(RelatorioObra $relatorio)
    {
        Gate::authorize('admin');
        $titulo = $relatorio->titulo;
        $predioId = $relatorio->planta->predio_id;
        $relatorio->delete();

        return redirect()->route('predios.relatorios-obra', ['predio' => $predioId])->with('success', 'Relatório de obra "' . $titulo . '" excluído.');
    }

    // ---------------- Público ----------------

    /** Página interativa (sem login enquanto o relatório estiver ativo) */
    public function show(RelatorioObra $relatorio)
    {
        $this->autorizarPublico($relatorio);

        $planta = $relatorio->planta;
        $dados = PlantaController::dadosImpressao($planta, $relatorio);

        return view('plantas.public_show', [
            'planta' => $planta,
            'percursos' => $dados['percursos'],
            'markers' => $dados['markers'],
            'relatorio' => $relatorio,
            'salasPlanta' => $dados['salas'],
            'urlImagem' => route('wifi.planta.imagem', ['planta' => $planta]),
            'imprimirUrl' => route('obras.imprimir', $relatorio),
        ]);
    }

    /** Versão para impressão / PDF, com a planta dividida em folhas */
    public function imprimir(RelatorioObra $relatorio)
    {
        $this->autorizarPublico($relatorio);

        return view('plantas.imprimir', [
            'titulo' => $relatorio->titulo . ' — Impressão',
            'voltarUrl' => route('obras.show', $relatorio),
            'predio' => null,
            'relatorio' => $relatorio,
            'itens' => [PlantaController::dadosImpressao($relatorio->planta, $relatorio)],
        ]);
    }

    // ---------------- Auxiliares ----------------

    private function autorizarPublico(RelatorioObra $relatorio): void
    {
        if (!$relatorio->ativo) {
            // desativado: só o admin ainda consegue ver
            abort_unless(Gate::allows('admin'), 404);
        }
        $relatorio->load('planta.predio', 'pontos', 'salas', 'percursos');
    }

    private function salvar(Request $request, RelatorioObra $relatorio, Planta $planta): void
    {
        $dados = $request->validate([
            'titulo' => 'required|string|max:255',
            'descricao' => 'nullable|string|max:20000',
            'empresa' => 'nullable|string|max:255',
            'pontos' => 'nullable|array',
            'pontos.*' => 'integer',
            'salas' => 'nullable|array',
            'salas.*' => 'integer',
            'percursos' => 'nullable|array',
            'percursos.*' => 'integer',
        ], [
            'titulo.required' => 'Informe o título do relatório (ex.: Reforma do subsolo — salas 1 a 5).',
        ]);

        // só o que é desta planta
        $pontos = PatchPanelSala::where('planta_id', $planta->id)->whereIn('id', $dados['pontos'] ?? [])->pluck('id');
        $salas = Sala::where('planta_id', $planta->id)->whereIn('id', $dados['salas'] ?? [])->pluck('id');
        $percursos = PlantaPercurso::where('planta_id', $planta->id)->whereIn('id', $dados['percursos'] ?? [])->pluck('id');

        if ($pontos->isEmpty() && $salas->isEmpty() && $percursos->isEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'pontos' => 'Escolha pelo menos uma sala, um ponto ou um percurso de infraestrutura.',
            ]);
        }

        $relatorio->fill([
            'titulo' => $dados['titulo'],
            'descricao' => $dados['descricao'] ?? null,
            'empresa' => $dados['empresa'] ?? null,
            'ativo' => $request->boolean('ativo'),
            'enquadrar' => $request->boolean('enquadrar'),
            'mostrar_outras_salas' => $request->boolean('mostrar_outras_salas'),
        ]);
        $relatorio->save();

        $relatorio->pontos()->sync($pontos);
        $relatorio->salas()->sync($salas);
        $relatorio->percursos()->sync($percursos);
        $relatorio->touch();
    }

    private function dadosForm(RelatorioObra $relatorio, Planta $planta): array
    {
        $planta->load('predio');

        $pontos = PatchPanelSala::where('planta_id', $planta->id)
            ->whereNotNull('x')->whereNotNull('y')
            ->with(['patchPanel.rack.telecomRoom', 'sala', 'tipoPorta'])
            ->get()
            ->sortBy(fn ($p) => $p->rotulo, SORT_NATURAL)
            ->values();

        $salas = Sala::where('planta_id', $planta->id)->get()->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE)->values();

        return [
            'relatorio' => $relatorio,
            'planta' => $planta,
            'pontos' => $pontos,
            'salas' => $salas,
            'percursos' => $planta->percursos()->orderBy('id')->get(),
            'selPontos' => old('pontos', $relatorio->exists ? $relatorio->pontos->pluck('id')->all() : []),
            'selSalas' => old('salas', $relatorio->exists ? $relatorio->salas->pluck('id')->all() : []),
            'selPercursos' => old('percursos', $relatorio->exists ? $relatorio->percursos->pluck('id')->all() : []),
        ];
    }
}
