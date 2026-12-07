<?php

namespace App\Http\Controllers;

use App\Support\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use OwenIt\Auditing\Models\Audit;

/** Log de tudo que mudou no sistema: quem fez, o quê e quando */
class LogController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('admin');

        $filtros = $request->validate([
            'tipo' => 'nullable|string',
            'registro' => 'nullable|integer',
            'usuario' => 'nullable|integer',
            'acao' => 'nullable|in:created,updated,deleted',
            'de' => 'nullable|date',
            'ate' => 'nullable|date',
            'q' => 'nullable|string|max:100',
        ]);

        $query = Audit::query()->with('user', 'auditable')->latest('id')
            ->when($filtros['tipo'] ?? null, fn ($q, $v) => $q->where('auditable_type', $v))
            ->when($filtros['registro'] ?? null, fn ($q, $v) => $q->where('auditable_id', $v))
            ->when($filtros['usuario'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($filtros['acao'] ?? null, fn ($q, $v) => $q->where('event', $v))
            ->when($filtros['de'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', Carbon::parse($v)->startOfDay()))
            ->when($filtros['ate'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', Carbon::parse($v)->endOfDay()))
            ->when($filtros['q'] ?? null, function ($q, $v) {
                // os valores ficam em JSON, com acentos escapados (\u00e1): procura das duas formas
                $formas = array_unique([$v, trim(json_encode($v), '"')]);
                $q->where(function ($q) use ($formas) {
                    foreach ($formas as $f) {
                        $termo = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f) . '%';
                        $q->orWhere('old_values', 'like', $termo)->orWhere('new_values', 'like', $termo);
                    }
                });
            });

        $audits = $query->paginate(50)->withQueryString();
        Auditoria::preparar($audits);

        $hoje = Audit::where('created_at', '>=', today())->count();

        return view('log.index', [
            'audits' => $audits,
            'filtros' => $filtros,
            'usuarios' => Auditoria::usuarios(),
            'resumo' => [
                'hoje' => $hoje,
                'semana' => Audit::where('created_at', '>=', today()->subDays(6))->count(),
                'pessoasHoje' => Audit::where('created_at', '>=', today())->whereNotNull('user_id')->distinct('user_id')->count('user_id'),
            ],
        ]);
    }
}
