<?php

use App\Http\Controllers\DhcpController;
use Illuminate\Support\Facades\Route;

/*
 * API para os servidores DHCP baixarem a configuração (mesmas URLs do copaco).
 * Autenticação: campo consumer_deploy_key = CONSUMER_DEPLOY_KEY do .env.
 *
 *   curl -s -X POST -d consumer_deploy_key=... https://servidor/api/dhcpd.conf
 */
Route::post('/dhcpd.conf', [DhcpController::class, 'apiDhcpd']);
Route::post('/kea', [DhcpController::class, 'apiKea']);
// MACs das redes com "MAC authentication" (JSON; formato=txt: um MAC por linha)
Route::post('/mac-authentication', [DhcpController::class, 'apiMacAuthentication']);
