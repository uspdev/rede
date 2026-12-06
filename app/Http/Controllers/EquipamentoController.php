<?php

namespace App\Http\Controllers;

use App\Http\Requests\EquipamentoRequest;
use App\Models\Equipamento;
use App\Models\Rede;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class EquipamentoController extends Controller
{
    /**
     * Busca com os filtros da listagem (também usada na exportação).
     */
    private function busca(Request $request)
    {
        $query = Equipamento::query()->with('rede', 'user');

        if (filled($request->search)) {
            $termo = '%' . $request->search . '%';
            $query->where(function ($q) use ($termo) {
                foreach (['macaddress', 'patrimonio', 'descricao', 'local', 'ip'] as $campo) {
                    $q->orWhere($campo, 'like', $termo);
                }
                // responsável pelo nome
                $q->orWhereIn('user_id', User::where('name', 'like', $termo)->select('id'));
            });
        }
        if ($request->boolean('naoalocados')) {
            $query->whereNull('ip');
        }
        if ($request->boolean('vencidos')) {
            $query->where('vencimento', '<=', now());
        }
        if (filled($request->rede_id)) {
            $query->where('rede_id', $request->rede_id);
        }
        return $query;
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Equipamento::class);
        return view('equipamentos.index', [
            'equipamentos' => $this->busca($request)->orderByDesc('id')->paginate(20)->withQueryString(),
            'redes' => Rede::orderBy('nome')->get(),
        ]);
    }

    /** Exporta a busca atual em CSV (abre no Excel/LibreOffice) */
    public function exportar(Request $request)
    {
        Gate::authorize('viewAny', Equipamento::class);
        $equipamentos = $this->busca($request)->orderBy('id')->get();

        return response()->streamDownload(function () use ($equipamentos) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF"); // BOM: acentos certos no Excel
            fputcsv($saida, ['patrimonio', 'descricao', 'macaddress', 'local', 'vencimento', 'ip', 'rede', 'responsavel'], ';');
            foreach ($equipamentos as $e) {
                fputcsv($saida, [
                    $e->patrimonio, $e->descricao, $e->macaddress, $e->local,
                    $e->vencimento?->format('d/m/Y'), $e->ip, $e->rede?->nome, $e->user?->name,
                ], ';');
            }
            fclose($saida);
        }, 'equipamentos.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create()
    {
        Gate::authorize('create', Equipamento::class);
        return view('equipamentos.form', [
            'equipamento' => new Equipamento,
            'redes' => Rede::orderBy('nome')->get(),
        ]);
    }

    public function store(EquipamentoRequest $request)
    {
        Gate::authorize('create', Equipamento::class);
        $dados = $request->validated();

        $equipamento = new Equipamento($dados);
        $equipamento->vencimento = $dados['vencimento'] ?? now()->addYears(10);
        $equipamento->user_id = auth()->id();
        $aviso = $equipamento->alocar($dados['rede_id'], $dados['ip'] ?? null);
        $equipamento->save();

        $this->flashAlocacao($aviso, 'Equipamento cadastrado com sucesso!');
        return redirect()->route('equipamentos.show', $equipamento);
    }

    public function show(Equipamento $equipamento)
    {
        Gate::authorize('view', $equipamento);
        $equipamento->load('rede', 'user', 'files', 'audits.user');
        return view('equipamentos.show', compact('equipamento'));
    }

    public function edit(Equipamento $equipamento)
    {
        Gate::authorize('update', $equipamento);
        $redes = Rede::orderBy('nome')->get();
        return view('equipamentos.form', compact('equipamento', 'redes'));
    }

    public function update(EquipamentoRequest $request, Equipamento $equipamento)
    {
        Gate::authorize('update', $equipamento);
        $dados = $request->validated();

        $equipamento->fill($dados);
        $equipamento->vencimento = $dados['vencimento'] ?? now()->addYears(10);
        $aviso = $equipamento->alocar($dados['rede_id'], $dados['ip'] ?? null);
        $equipamento->save();

        $this->flashAlocacao($aviso, 'Equipamento atualizado com sucesso!');
        return redirect()->route('equipamentos.show', $equipamento);
    }

    public function destroy(Equipamento $equipamento)
    {
        Gate::authorize('delete', $equipamento);
        DB::transaction(function () use ($equipamento) {
            foreach ($equipamento->files as $file) {
                Storage::delete($file->path);
                $file->delete();
            }
            $equipamento->delete();
        });
        session()->flash('alert-success', "Equipamento {$equipamento->macaddress} excluído.");
        return redirect()->route('equipamentos.index');
    }

    private function flashAlocacao(?string $aviso, string $sucesso): void
    {
        session()->flash('alert-success', $sucesso);
        if ($aviso) {
            session()->flash('alert-danger', $aviso);
        }
    }
}
