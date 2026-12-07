<?php

namespace App\Http\Controllers;

use App\Models\Config;
use App\Support\DhcpConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Configurações do DHCP e geração do dhcpd.conf / Kea.
 *
 * - telas e downloads para o admin (web);
 * - API para os servidores DHCP, autenticada pela consumer_deploy_key (rotas em routes/api.php).
 */
class DhcpController extends Controller
{
    public function index()
    {
        Gate::authorize('admin');
        return view('config.index', [
            'dhcpGlobal' => Config::valor('dhcp_global') ?? "ddns-update-style none;\ndefault-lease-time 86400;\nmax-lease-time 86400;\nauthoritative;",
            'sharedNetwork' => Config::valor('shared_network'),
            'keaGlobal' => Config::valor('kea_global'),
            'apiHabilitada' => filled(config('dhcp.consumer_deploy_key')),
        ]);
    }

    public function salvar(Request $request)
    {
        Gate::authorize('admin');
        $request->validate([
            'dhcp_global' => 'nullable|string',
            'shared_network' => ['nullable', 'string', 'max:1000', 'regex:/^[\w\-, ]*$/'],
            'kea_global' => ['nullable', 'string', DhcpConfig::regraJsonObjeto('Configuração global do Kea')],
        ], ['shared_network.regex' => 'shared-networks: use só letras, números, "-" e "_", separados por vírgula.']);

        Config::definir('dhcp_global', $request->dhcp_global);
        Config::definir('shared_network', $request->shared_network);
        Config::definir('kea_global', $request->kea_global);

        session()->flash('alert-success', 'Configurações do DHCP salvas.');
        return redirect()->route('config.index');
    }

    public function dhcpdConf()
    {
        Gate::authorize('admin');
        return $this->respostaDhcpd();
    }

    public function keaJson()
    {
        Gate::authorize('admin');
        return response()->json(DhcpConfig::kea(), 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    // --- API (servidores DHCP) ---------------------------------------------------------

    public function apiDhcpd(Request $request)
    {
        if (!$this->chaveValida($request)) {
            return response('Unauthorized action.', 403);
        }
        return $this->respostaDhcpd();
    }

    public function apiKea(Request $request)
    {
        if (!$this->chaveValida($request)) {
            return response()->json(['error' => 'Unauthorized action.'], 403);
        }
        return response()->json(DhcpConfig::kea(), 200, [], JSON_UNESCAPED_SLASHES);
    }

    private function respostaDhcpd()
    {
        return response(DhcpConfig::dhcpd())->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function chaveValida(Request $request): bool
    {
        $chave = (string) config('dhcp.consumer_deploy_key');
        return $chave !== '' && hash_equals($chave, (string) $request->input('consumer_deploy_key'));
    }
}
