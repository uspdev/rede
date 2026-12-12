<?php

namespace App\Http\Controllers;

use App\Http\Requests\RedeRequest;
use App\Models\Predio;
use App\Models\Rede;
use App\Models\User;
use App\Support\Auditoria;
use App\Support\NetworkOps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RedeController extends Controller
{
    public function index()
    {
        Gate::authorize('admin');
        return view('redes.index', [
            'redes' => Rede::withCount('equipamentos')->with('predios:id,nome')->orderBy('nome')->get(),
        ]);
    }

    public function create()
    {
        Gate::authorize('admin');
        $rede = new Rede(['active_dhcp' => true, 'dhcpd_subnet_options' => 'deny unknown-clients;']);
        return view('redes.form', ['rede' => $rede, 'predios' => Predio::orderBy('nome')->get(['id', 'nome'])]);
    }

    public function store(RedeRequest $request)
    {
        Gate::authorize('admin');
        $rede = DB::transaction(function () use ($request) {
            $rede = Rede::create(collect($request->validated())->except('predios')->all() + ['user_id' => auth()->id()]);
            $this->trocarPredios($rede, $request->validated('predios', []));
            return $rede;
        });
        session()->flash('alert-success', 'Rede cadastrada com sucesso!');
        return redirect()->route('redes.show', $rede);
    }

    /**
     * Dá a um usuário a administração dos equipamentos da rede.
     * Aceita o número USP (cria o usuário pelo replicado se ele nunca entrou no sistema)
     * ou "Nome (número USP)", como vem da lista de sugestões.
     */
    public function adicionarAdministrador(Request $request, Rede $rede)
    {
        Gate::authorize('admin');
        $dados = $request->validate(['pessoa' => 'required|string|max:255'], ['pessoa.required' => 'Informe o número USP ou o nome.']);

        $texto = trim($dados['pessoa']);
        $codpes = preg_match('/^\d+$/', $texto) ? $texto : (preg_match('/\((\d+)\)\s*$/', $texto, $m) ? $m[1] : null);

        $usuario = $codpes
            ? User::findOrCreateFromReplicado($codpes)
            : (User::where('name', $texto)->count() === 1 ? User::where('name', $texto)->first() : 'Escolha a pessoa na lista ou informe o número USP.');

        if (!$usuario instanceof User) {
            return back()->withErrors(['pessoa' => $usuario])->withInput();
        }

        $this->trocarAdministradores($rede, fn () => $rede->administradores()->syncWithoutDetaching([$usuario->id]));
        session()->flash('alert-success', "{$usuario->name} agora administra os equipamentos da rede {$rede->nome}.");
        return redirect()->route('redes.show', $rede);
    }

    public function removerAdministrador(Rede $rede, User $user)
    {
        Gate::authorize('admin');
        $this->trocarAdministradores($rede, fn () => $rede->administradores()->detach($user->id));
        session()->flash('alert-success', "{$user->name} não administra mais os equipamentos da rede {$rede->nome}.");
        return redirect()->route('redes.show', $rede);
    }

    /** Aplica a mudança na lista de administradores e registra no log */
    private function trocarAdministradores(Rede $rede, callable $mudanca): void
    {
        $nomes = fn () => $rede->administradores()->pluck('name')->implode(', ');
        $antes = $nomes();
        $mudanca();
        Auditoria::registrar($rede, ['administradores' => $antes], ['administradores' => $nomes()]);
    }

    /** Atualiza os prédios da rede e registra no log */
    private function trocarPredios(Rede $rede, array $ids): void
    {
        $nomes = fn () => $rede->predios()->pluck('nome')->implode(', ');
        $antes = $nomes();
        $rede->predios()->sync($ids);
        Auditoria::registrar($rede, ['predios' => $antes], ['predios' => $nomes()]);
    }

    public function show(Rede $rede)
    {
        Gate::authorize('admin');
        $equipamentos = $rede->equipamentos()->get()->sortBy(fn ($e) => ip2long((string) $e->ip));
        return view('redes.show', [
            'rede' => $rede->load('administradores', 'predios'),
            'usuarios' => User::orderBy('name')->get(['id', 'name', 'codpes']),
            'equipamentos' => $equipamentos,
            // interfaces adicionais (ex.: Wi-Fi) de equipamentos com IP nesta rede
            'interfaces' => $rede->interfaces()->with('equipamento')->get()->sortBy(fn ($i) => ip2long((string) $i->ip)),
            'disponiveis' => NetworkOps::numberAvailableIPs($rede),
        ]);
    }

    public function edit(Rede $rede)
    {
        Gate::authorize('admin');
        return view('redes.form', ['rede' => $rede->load('predios'), 'predios' => Predio::orderBy('nome')->get(['id', 'nome'])]);
    }

    public function update(RedeRequest $request, Rede $rede)
    {
        Gate::authorize('admin');
        DB::transaction(function () use ($request, $rede) {
            $rede->update(collect($request->validated())->except('predios')->all());
            $this->trocarPredios($rede, $request->validated('predios', []));
        });
        session()->flash('alert-success', 'Rede atualizada com sucesso!');
        return redirect()->route('redes.show', $rede);
    }

    /** Os equipamentos da rede ficam sem rede e sem IP */
    public function destroy(Rede $rede)
    {
        Gate::authorize('admin');
        DB::transaction(function () use ($rede) {
            foreach ($rede->equipamentos as $equipamento) {
                $equipamento->alocar(null, null);
                $equipamento->save();
            }
            foreach ($rede->interfaces as $interface) {
                $interface->alocar(null, null);
                $interface->save();
            }
            $rede->delete();
        });
        session()->flash('alert-success', "Rede {$rede->nome} excluída. Os equipamentos dela ficaram sem rede.");
        return redirect()->route('redes.index');
    }

    public function migrarForm()
    {
        Gate::authorize('admin');
        $redes = Rede::withCount('equipamentos')->orderBy('nome')->get();
        $redes->each(fn ($r) => $r->disponiveis = NetworkOps::numberAvailableIPs($r));
        return view('redes.migrar', compact('redes'));
    }

    /** Move todos os equipamentos de uma rede para outra, com IPs novos */
    public function migrar(Request $request)
    {
        Gate::authorize('admin');
        $ids = Rede::pluck('id')->all();
        $request->validate([
            'from' => ['required', 'integer', 'different:to', Rule::in($ids)],
            'to' => ['required', 'integer', 'different:from', Rule::in($ids)],
        ], ['from.different' => 'As redes de origem e destino precisam ser diferentes.']);

        $origem = Rede::findOrFail($request->from);
        $destino = Rede::findOrFail($request->to);
        $equipamentos = $origem->equipamentos;
        $interfaces = $origem->interfaces;   // interfaces adicionais (ex.: Wi-Fi) vão junto
        $total = $equipamentos->count() + $interfaces->count();

        if (NetworkOps::numberAvailableIPs($destino) < $total) {
            session()->flash('alert-danger', "A rede {$destino->nome} não tem IPs livres para os {$total} IPs (equipamentos e interfaces). Nada foi migrado.");
            return back()->withInput();
        }

        DB::transaction(function () use ($equipamentos, $interfaces, $destino) {
            foreach ($equipamentos->concat($interfaces) as $registro) {
                $registro->alocar($destino->id, null);
                $registro->save();
            }
        });

        $extra = $interfaces->count() ? " e {$interfaces->count()} interface(s) adicional(is)" : '';
        session()->flash('alert-success', "{$equipamentos->count()} equipamento(s){$extra} migrado(s) de {$origem->nome} para {$destino->nome}.");
        return redirect()->route('redes.migrar');
    }
}
