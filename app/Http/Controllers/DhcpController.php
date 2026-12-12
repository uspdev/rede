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
            'keaGlobal' => Config::valor('kea_global'),
            'apiHabilitada' => filled(config('dhcp.consumer_deploy_key')),
        ]);
    }

    public function salvar(Request $request)
    {
        Gate::authorize('admin');
        $request->validate([
            'dhcp_global' => 'nullable|string',
            'kea_global' => ['nullable', 'string', DhcpConfig::regraJsonObjeto('Configuração global do Kea')],
        ]);

        Config::definir('dhcp_global', $request->dhcp_global);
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

    /** Lista de MACs autorizados (redes com mac_authentication): JSON, ou um MAC por linha com ?formato=txt */
    public function macAuthentication(Request $request)
    {
        Gate::authorize('admin');
        return $this->respostaMacAuthentication($request);
    }

    // --- API (servidores DHCP) ---------------------------------------------------------

    public function apiMacAuthentication(Request $request)
    {
        if (!$this->chaveValida($request)) {
            return response()->json(['error' => 'Unauthorized action.'], 403);
        }
        return $this->respostaMacAuthentication($request);
    }

    private function respostaMacAuthentication(Request $request)
    {
        if ($request->input('formato') === 'txt') {
            return response(\App\Support\MacAuthentication::texto())->header('Content-Type', 'text/plain; charset=UTF-8');
        }
        return response()->json(\App\Support\MacAuthentication::lista(), 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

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
