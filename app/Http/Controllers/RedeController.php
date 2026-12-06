<?php

namespace App\Http\Controllers;

use App\Http\Requests\RedeRequest;
use App\Models\Config;
use App\Models\Rede;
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
            'redes' => Rede::withCount('equipamentos')->orderBy('nome')->get(),
        ]);
    }

    public function create()
    {
        Gate::authorize('admin');
        $rede = new Rede(['active_dhcp' => true, 'shared_network' => 'default',
            'dhcpd_subnet_options' => 'deny unknown-clients;']);
        return view('redes.form', ['rede' => $rede, 'sharedNetworks' => Config::sharedNetworks()]);
    }

    public function store(RedeRequest $request)
    {
        Gate::authorize('admin');
        $rede = Rede::create($request->validated() + ['user_id' => auth()->id()]);
        session()->flash('alert-success', 'Rede cadastrada com sucesso!');
        return redirect()->route('redes.show', $rede);
    }

    public function show(Rede $rede)
    {
        Gate::authorize('admin');
        $rede->load('audits.user');
        $equipamentos = $rede->equipamentos()->with('user')->get()->sortBy(fn ($e) => ip2long((string) $e->ip));
        return view('redes.show', [
            'rede' => $rede,
            'equipamentos' => $equipamentos,
            'disponiveis' => NetworkOps::numberAvailableIPs($rede),
        ]);
    }

    public function edit(Rede $rede)
    {
        Gate::authorize('admin');
        return view('redes.form', ['rede' => $rede, 'sharedNetworks' => Config::sharedNetworks()]);
    }

    public function update(RedeRequest $request, Rede $rede)
    {
        Gate::authorize('admin');
        $rede->update($request->validated());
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

        if (NetworkOps::numberAvailableIPs($destino) < $equipamentos->count()) {
            session()->flash('alert-danger', "A rede {$destino->nome} não tem IPs livres para os {$equipamentos->count()} equipamentos. Nada foi migrado.");
            return back()->withInput();
        }

        DB::transaction(function () use ($equipamentos, $destino) {
            foreach ($equipamentos as $equipamento) {
                $equipamento->alocar($destino->id, null);
                $equipamento->save();
            }
        });

        session()->flash('alert-success', "{$equipamentos->count()} equipamento(s) migrado(s) de {$origem->nome} para {$destino->nome}.");
        return redirect()->route('redes.migrar');
    }
}
