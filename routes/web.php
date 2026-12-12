<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\NetworkSwitchController;
use App\Http\Controllers\PredioController;
use App\Http\Controllers\SalaController;
use App\Http\Controllers\RackController;
use App\Http\Controllers\TelecomRoomController;
use App\Http\Controllers\PatchPanelController;
use App\Http\Controllers\TipoPortaController;
use App\Http\Controllers\TipoPortaSwitchController;
use App\Http\Controllers\PlantaController;
use App\Http\Controllers\PlantaPercursoController;
use App\Http\Controllers\ModeloSwitchController;
use App\Http\Controllers\ConexaoController;
use App\Http\Controllers\TipoApController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\ApController;
use App\Http\Controllers\PlantaWifiController;
use App\Http\Controllers\EquipamentoController;
use App\Http\Controllers\InterfaceRedeController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\RedeController;
use App\Http\Controllers\DhcpController;
use App\Http\Controllers\TipoEquipamentoController;
use App\Http\Controllers\RelatorioObraController;

Route::get('/',[IndexController::class,'index'])->name('home');

// Modelos de Switch (novo)
Route::get('/modelo-switches', [ModeloSwitchController::class, 'index']);
Route::get('/modelo-switches/create', [ModeloSwitchController::class, 'create']);
Route::get('/modelo-switches/pendentes', [ModeloSwitchController::class, 'pendentes'])->name('modelo-switches.pendentes');
Route::post('/modelo-switches', [ModeloSwitchController::class, 'store']);
Route::get('/modelo-switches/{modeloSwitch}', [ModeloSwitchController::class, 'show']);
Route::get('/modelo-switches/{modeloSwitch}/edit', [ModeloSwitchController::class, 'edit']);
Route::put('/modelo-switches/{modeloSwitch}', [ModeloSwitchController::class, 'update']);
Route::delete('/modelo-switches/{modeloSwitch}', [ModeloSwitchController::class, 'destroy']);

// Prédios
Route::get('/predios', [PredioController::class, 'index'])->name('predios.index');
Route::get('/predios/create', [PredioController::class, 'create'])->name('predios.create');
Route::post('/predios', [PredioController::class, 'store'])->name('predios.store');
Route::get('/predios/{predio}', [PredioController::class, 'show'])->name('predios.show');
Route::get('/predios/{predio}/trs', [PredioController::class, 'trs'])->name('predios.trs');
Route::get('/predios/{predio}/salas', [PredioController::class, 'salas'])->name('predios.salas');
Route::get('/predios/{predio}/edit', [PredioController::class, 'edit'])->name('predios.edit');
Route::put('/predios/{predio}', [PredioController::class, 'update'])->name('predios.update');
Route::delete('/predios/{predio}', [PredioController::class, 'destroy'])->name('predios.destroy');

// Salas
Route::get('/salas/create', [SalaController::class, 'create'])->name('salas.create');
Route::post('/salas', [SalaController::class, 'store'])->name('salas.store');

Route::get('/salas/{planta}/markers', [SalaController::class, 'markers'])->name('salas.markers');
Route::post('/salas/{planta}/criar-e-marcar', [SalaController::class, 'criarEMarcar'])->name('salas.criar-e-marcar');
Route::delete('/salas/{sala}/unmark', [SalaController::class, 'unmark'])->name('salas.unmark');
Route::put('/salas/{sala}/{planta}/mark', [SalaController::class, 'mark'])->name('salas.mark');

Route::get('/salas/{sala}', [SalaController::class, 'show'])->name('salas.show');
Route::get('/salas/{sala}/edit', [SalaController::class, 'edit'])->name('salas.edit');
Route::put('/salas/{sala}', [SalaController::class, 'update'])->name('salas.update');
Route::delete('/salas/{sala}', [SalaController::class, 'destroy'])->name('salas.destroy');
Route::get('/salas/{planta}/mark', [PlantaController::class, 'mark'])->name('salas.planta.mark');


// Telecommunications Rooms (TR)
Route::get('/telecom-rooms/create', [TelecomRoomController::class, 'create'])->name('telecom-rooms.create');
Route::post('/telecom-rooms', [TelecomRoomController::class, 'store'])->name('telecom-rooms.store');
Route::get('/telecom-rooms/{telecomRoom}', [TelecomRoomController::class, 'show'])->name('telecom-rooms.show');
Route::get('/telecom-rooms/{telecomRoom}/edit', [TelecomRoomController::class, 'edit'])->name('telecom-rooms.edit');
Route::put('/telecom-rooms/{telecomRoom}', [TelecomRoomController::class, 'update'])->name('telecom-rooms.update');
Route::delete('/telecom-rooms/{telecomRoom}', [TelecomRoomController::class, 'destroy'])->name('telecom-rooms.destroy');

// Racks
Route::get('/racks/create', [RackController::class, 'create'])->name('racks.create');
Route::post('/racks', [RackController::class, 'store'])->name('racks.store');
Route::get('/racks/{rack}', [RackController::class, 'show'])->name('racks.show');
Route::get('/racks/{rack}/imprimir', [RackController::class, 'imprimir'])->name('racks.imprimir');
Route::get('/predios/{predio}/imprimir-racks', [RackController::class, 'imprimirPredio'])->name('predios.imprimir-racks');
Route::get('/racks/{rack}/imprimir-pontos', [RackController::class, 'imprimirPontos'])->name('racks.imprimir-pontos');
Route::get('/predios/{predio}/imprimir-pontos', [RackController::class, 'imprimirPontosPredio'])->name('predios.imprimir-pontos');
Route::get('/racks/{rack}/imprimir-equipamentos', [RackController::class, 'imprimirEquipamentos'])->name('racks.imprimir-equipamentos');
Route::get('/predios/{predio}/imprimir-equipamentos', [RackController::class, 'imprimirEquipamentosPredio'])->name('predios.imprimir-equipamentos');
Route::get('/racks/{rack}/edit', [RackController::class, 'edit'])->name('racks.edit');
Route::put('/racks/{rack}', [RackController::class, 'update'])->name('racks.update');
Route::delete('/racks/{rack}', [RackController::class, 'destroy'])->name('racks.destroy');
Route::post('/racks/{rack}/reordenar', [RackController::class, 'reordenar']);

// Patch Panels
Route::get('/patch-panels/create', [PatchPanelController::class, 'create'])->name('patch-panels.create');
Route::post('/patch-panels', [PatchPanelController::class, 'store'])->name('patch-panels.store');
Route::get('/patch-panels/{patchPanel}', [PatchPanelController::class, 'show'])->name('patch-panels.show');
Route::get('/patch-panels/{patchPanel}/edit', [PatchPanelController::class, 'edit'])->name('patch-panels.edit');
Route::get('/patch-panels/{patchPanel}/excluir', [PatchPanelController::class, 'confirmarExclusao'])->name('patch-panels.excluir');
Route::put('/patch-panels/{patchPanel}', [PatchPanelController::class, 'update'])->name('patch-panels.update');
Route::delete('/patch-panels/{patchPanel}', [PatchPanelController::class, 'destroy'])->name('patch-panels.destroy');

// Switches
Route::get('/switches/create', [NetworkSwitchController::class, 'create'])->name('switches.create');
Route::post('/switches', [NetworkSwitchController::class, 'store'])->name('switches.store');
Route::get('/switches/{switch}', [NetworkSwitchController::class, 'show'])->name('switches.show');
Route::get('/switches/{switch}/edit', [NetworkSwitchController::class, 'edit'])->name('switches.edit');
Route::get('/switches/{switch}/excluir', [NetworkSwitchController::class, 'confirmarExclusao'])->name('switches.excluir');
Route::put('/switches/{switch}', [NetworkSwitchController::class, 'update'])->name('switches.update');
// Tipo de uma porta do switch (JSON; tipo_porta_switch_id vazio remove o tipo)
Route::put('/switches/{switch}/porta/{porta}/tipo', [NetworkSwitchController::class, 'salvarTipoPorta'])->whereNumber('porta')->name('switches.porta.tipo');
Route::put('/switches/{switch}/portas/tipo', [NetworkSwitchController::class, 'salvarTipoPortas'])->name('switches.portas.tipo');
Route::delete('/switches/{switch}', [NetworkSwitchController::class, 'destroy'])->name('switches.destroy');

// Tipo Portas
Route::get('/tipo-portas', [TipoPortaController::class, 'index'])->name('tipo-portas.index');
Route::get('/tipo-portas/create', [TipoPortaController::class, 'create'])->name('tipo-portas.create');
Route::post('/tipo-portas', [TipoPortaController::class, 'store'])->name('tipo-portas.store');
Route::get('/tipo-portas/{tipoPorta}', [TipoPortaController::class, 'show'])->name('tipo-portas.show');
Route::get('/tipo-portas/{tipoPorta}/edit', [TipoPortaController::class, 'edit'])->name('tipo-portas.edit');
Route::put('/tipo-portas/{tipoPorta}', [TipoPortaController::class, 'update'])->name('tipo-portas.update');
Route::delete('/tipo-portas/{tipoPorta}', [TipoPortaController::class, 'destroy'])->name('tipo-portas.destroy');

// Tipo Portas de Switch
// Wi-Fi: visualização pública (sem login)
Route::get('/wifi/plantas/{planta}/imagem', [PlantaWifiController::class, 'imagem'])->name('wifi.planta.imagem');
Route::get('/wifi/{predio}/{planta?}', [PlantaWifiController::class, 'publico'])->name('wifi.publico');

// Wi-Fi: APs do prédio e mapa de cobertura das plantas
Route::get('/predios/{predio}/wifi', [ApController::class, 'index'])->name('predios.wifi');
Route::get('/predios/{predio}/aps/create', [ApController::class, 'create'])->name('aps.create');
Route::post('/predios/{predio}/aps', [ApController::class, 'store'])->name('aps.store');
Route::get('/aps/{ap}/edit', [ApController::class, 'edit'])->name('aps.edit');
Route::put('/aps/{ap}', [ApController::class, 'update'])->name('aps.update');
Route::delete('/aps/{ap}', [ApController::class, 'destroy'])->name('aps.destroy');
Route::put('/aps/{ap}/posicao', [ApController::class, 'posicionar'])->name('aps.posicionar');
Route::get('/plantas/{planta}/wifi', [PlantaWifiController::class, 'show'])->name('plantas.wifi');
Route::put('/plantas/{planta}/wifi', [PlantaWifiController::class, 'config'])->name('plantas.wifi.config');
Route::get('/plantas/{planta}/escala', [PlantaWifiController::class, 'escala'])->name('plantas.escala');
Route::put('/plantas/{planta}/escala', [PlantaWifiController::class, 'salvarEscala'])->name('plantas.escala.salvar');

// Tipos de AP (Wi-Fi)
Route::get('/tipos-ap', [TipoApController::class, 'index'])->name('tipos-ap.index');
Route::get('/tipos-ap/create', [TipoApController::class, 'create'])->name('tipos-ap.create');
Route::post('/tipos-ap', [TipoApController::class, 'store'])->name('tipos-ap.store');
Route::get('/tipos-ap/{tipoAp}', [TipoApController::class, 'show'])->name('tipos-ap.show');
Route::get('/tipos-ap/{tipoAp}/edit', [TipoApController::class, 'edit'])->name('tipos-ap.edit');
Route::put('/tipos-ap/{tipoAp}', [TipoApController::class, 'update'])->name('tipos-ap.update');
Route::delete('/tipos-ap/{tipoAp}', [TipoApController::class, 'destroy'])->name('tipos-ap.destroy');

Route::get('/tipo-portas-switch', [TipoPortaSwitchController::class, 'index'])->name('tipo-portas-switch.index');
Route::get('/tipo-portas-switch/create', [TipoPortaSwitchController::class, 'create'])->name('tipo-portas-switch.create');
Route::post('/tipo-portas-switch', [TipoPortaSwitchController::class, 'store'])->name('tipo-portas-switch.store');
Route::get('/tipo-portas-switch/{tipoPortaSwitch}/edit', [TipoPortaSwitchController::class, 'edit'])->name('tipo-portas-switch.edit');
Route::put('/tipo-portas-switch/{tipoPortaSwitch}', [TipoPortaSwitchController::class, 'update'])->name('tipo-portas-switch.update');
Route::delete('/tipo-portas-switch/{tipoPortaSwitch}', [TipoPortaSwitchController::class, 'destroy'])->name('tipo-portas-switch.destroy');

// Plantas
// Relatórios de obra (recorte da planta para uma reforma). Ativos: públicos, listados na home.
Route::get('/relatorios-obra', [RelatorioObraController::class, 'index'])->name('relatorios-obra.index');
Route::get('/predios/{predio}/relatorios-obra', [RelatorioObraController::class, 'index'])->name('predios.relatorios-obra');
Route::get('/relatorios-obra/create', [RelatorioObraController::class, 'create'])->name('relatorios-obra.create');
Route::post('/relatorios-obra', [RelatorioObraController::class, 'store'])->name('relatorios-obra.store');
Route::get('/relatorios-obra/{relatorio}/edit', [RelatorioObraController::class, 'edit'])->name('relatorios-obra.edit');
Route::put('/relatorios-obra/{relatorio}', [RelatorioObraController::class, 'update'])->name('relatorios-obra.update');
Route::patch('/relatorios-obra/{relatorio}/ativo', [RelatorioObraController::class, 'ativo'])->name('relatorios-obra.ativo');
Route::delete('/relatorios-obra/{relatorio}', [RelatorioObraController::class, 'destroy'])->name('relatorios-obra.destroy');
Route::get('/obras/{relatorio}', [RelatorioObraController::class, 'show'])->name('obras.show');
Route::get('/obras/{relatorio}/imprimir', [RelatorioObraController::class, 'imprimir'])->name('obras.imprimir');

Route::get('/plantas/public/{planta}', [PlantaController::class, 'showPublic'])->name('plantas.public');
Route::get('/plantas/pdf/{planta}', [PlantaController::class, 'pdfPublic'])->name('plantas.pdf');
Route::get('/plantas/imprimir/{planta}', [PlantaController::class, 'imprimir'])->name('plantas.imprimir');
Route::get('/predios/{predio}/imprimir-plantas', [PlantaController::class, 'imprimirPredio'])->name('predios.imprimir-plantas');
Route::post('/plantas/{predio}', [PlantaController::class, 'store'])->name('plantas.store');
Route::get('/plantas/{planta}/edit', [PlantaController::class, 'edit'])->name('plantas.edit');
Route::get('/plantas/{planta}/mark', [PlantaController::class, 'editMark'])->name('plantas.mark');
// Camada de infraestrutura (eletrocalhas, canaletas, dutos) — antes de /plantas/{predio}/{planta}
Route::get('/plantas/{planta}/percursos', [PlantaPercursoController::class, 'index'])->name('plantas.percursos');
Route::post('/plantas/{planta}/percursos', [PlantaPercursoController::class, 'store'])->name('plantas.percursos.store');
Route::put('/percursos/{percurso}', [PlantaPercursoController::class, 'update'])->name('percursos.update');
Route::delete('/percursos/{percurso}', [PlantaPercursoController::class, 'destroy'])->name('percursos.destroy');
Route::delete('/plantas/{patch_panel_sala_id}/unmark', [PlantaController::class, 'unmark'])->name('plantas.unmark');
Route::put('/plantas/{planta}/mark', [PlantaController::class, 'mark'])->name('plantas.mark.update');
Route::put('/plantas/{planta}/config', [PlantaController::class, 'config'])->name('plantas.config');
Route::put('/plantas/{planta}/fonte-marcacoes', [PlantaController::class, 'fonteMarcacoes'])->name('plantas.fonte-marcacoes');
Route::put('/plantas/{planta}/ancorar-marcacoes', [PlantaController::class, 'ancorarMarcacoes'])->name('plantas.ancorar-marcacoes');
Route::put('/plantas/{planta}', [PlantaController::class, 'update'])->name('plantas.update');
Route::get('/plantas/{predio}/{planta}', [PlantaController::class, 'show'])->name('plantas.show');
Route::get('/plantas/{predio}', [PlantaController::class, 'index'])->name('plantas.index');
Route::delete('/plantas/{predio}/{planta}', [PlantaController::class, 'destroy'])->name('plantas.destroy');

// Vincular portas de patch panels a salas
Route::get('/patch-panels/{patchPanel}/selecionar-sala', [PatchPanelController::class, 'selecionarSala'])->name('patch-panels.selecionar-sala');
Route::get('/patch-panels/{patchPanel}/selecionar-tipo-porta/{sala}', [PatchPanelController::class, 'selecionarTipoPorta'])->name('patch-panels.selecionar-tipo-porta');
Route::post('/patch-panels/{patchPanel}/vincular-sala', [PatchPanelController::class, 'vincularSala'])->name('patch-panels.vincular-sala');
Route::delete('/patch-panels/{patchPanel}/desvincular-sala/{sala}', [PatchPanelController::class, 'desvincularSala'])->name('patch-panels.desvincular-sala');
// Vínculo da porta direto pelo diagrama do rack (JSON)
Route::put('/patch-panels/{patchPanel}/porta/{porta}', [PatchPanelController::class, 'salvarPorta'])->whereNumber('porta')->name('patch-panels.porta.salvar');
Route::delete('/patch-panels/{patchPanel}/porta/{porta}', [PatchPanelController::class, 'removerPorta'])->whereNumber('porta')->name('patch-panels.porta.remover');

// Editar tipo de porta patch panels
Route::get('/patch-panels/{patchPanel}/editar-tipo-porta/{sala}', [PatchPanelController::class, 'editarTipoPorta'])->name('patch-panels.editar-tipo-porta');
Route::put('/patch-panels/{patchPanel}/atualizar-tipo-porta/{sala}', [PatchPanelController::class, 'atualizarTipoPorta'])->name('patch-panels.atualizar-tipo-porta');

// Conexões (patch cords) entre portas de switch e portas de patch panel
Route::post('/conexoes', [ConexaoController::class, 'store'])->name('conexoes.store');
Route::delete('/conexoes/{conexao}', [ConexaoController::class, 'destroy'])->name('conexoes.destroy');

// Tipos de equipamento (ex.: Impressora, Câmera)
Route::get('/tipos-equipamento', [TipoEquipamentoController::class, 'index'])->name('tipos-equipamento.index');
Route::get('/tipos-equipamento/create', [TipoEquipamentoController::class, 'create'])->name('tipos-equipamento.create');
Route::post('/tipos-equipamento', [TipoEquipamentoController::class, 'store'])->name('tipos-equipamento.store');
Route::get('/tipos-equipamento/{tipoEquipamento}/edit', [TipoEquipamentoController::class, 'edit'])->name('tipos-equipamento.edit');
Route::put('/tipos-equipamento/{tipoEquipamento}', [TipoEquipamentoController::class, 'update'])->name('tipos-equipamento.update');
Route::delete('/tipos-equipamento/{tipoEquipamento}', [TipoEquipamentoController::class, 'destroy'])->name('tipos-equipamento.destroy');

// Equipamentos (MAC/IP para o DHCP) — vindos do copaco
Route::get('/log', [LogController::class, 'index'])->name('log.index');
Route::get('/equipamentos', [EquipamentoController::class, 'index'])->name('equipamentos.index');
Route::get('/equipamentos/exportar', [EquipamentoController::class, 'exportar'])->name('equipamentos.exportar');
Route::get('/equipamentos/create', [EquipamentoController::class, 'create'])->name('equipamentos.create');
Route::get('/equipamentos/proximo-ip', [EquipamentoController::class, 'proximoIp'])->name('equipamentos.proximo-ip');
Route::get('/equipamentos/verificar-ip', [EquipamentoController::class, 'verificarIp'])->name('equipamentos.verificar-ip');
Route::post('/equipamentos', [EquipamentoController::class, 'store'])->name('equipamentos.store');
Route::post('/equipamentos/tipos-em-lote', [EquipamentoController::class, 'tiposEmLote'])->name('equipamentos.tipos-em-lote');
Route::get('/equipamentos/{equipamento}', [EquipamentoController::class, 'show'])->name('equipamentos.show');
Route::get('/equipamentos/{equipamento}/edit', [EquipamentoController::class, 'edit'])->name('equipamentos.edit');
Route::put('/equipamentos/{equipamento}', [EquipamentoController::class, 'update'])->name('equipamentos.update');
Route::delete('/equipamentos/{equipamento}', [EquipamentoController::class, 'destroy'])->name('equipamentos.destroy');
Route::put('/equipamentos/{equipamento}/desativar', [EquipamentoController::class, 'desativar'])->name('equipamentos.desativar');
// Interfaces de rede adicionais (outros MACs do mesmo equipamento, ex.: Wi-Fi)
Route::post('/equipamentos/{equipamento}/interfaces', [InterfaceRedeController::class, 'store'])->name('interfaces.store');
Route::put('/interfaces/{interface}', [InterfaceRedeController::class, 'update'])->name('interfaces.update');
Route::delete('/interfaces/{interface}', [InterfaceRedeController::class, 'destroy'])->name('interfaces.destroy');
// Anexos dos equipamentos
Route::post('/equipamentos/{equipamento}/files', [FileController::class, 'store'])->name('files.store');
Route::get('/files/{file}', [FileController::class, 'show'])->name('files.show');
Route::delete('/files/{file}', [FileController::class, 'destroy'])->name('files.destroy');

// Redes (subnets do DHCP)
Route::get('/redes', [RedeController::class, 'index'])->name('redes.index');
Route::get('/redes/create', [RedeController::class, 'create'])->name('redes.create');
Route::get('/redes/migrar', [RedeController::class, 'migrarForm'])->name('redes.migrar');
Route::post('/redes/migrar', [RedeController::class, 'migrar'])->name('redes.migrar.store');
Route::post('/redes', [RedeController::class, 'store'])->name('redes.store');
Route::get('/redes/{rede}', [RedeController::class, 'show'])->name('redes.show');
Route::get('/redes/{rede}/edit', [RedeController::class, 'edit'])->name('redes.edit');
Route::put('/redes/{rede}', [RedeController::class, 'update'])->name('redes.update');
Route::delete('/redes/{rede}', [RedeController::class, 'destroy'])->name('redes.destroy');
Route::post('/redes/{rede}/administradores', [RedeController::class, 'adicionarAdministrador'])->name('redes.administradores.store');
Route::delete('/redes/{rede}/administradores/{user}', [RedeController::class, 'removerAdministrador'])->name('redes.administradores.destroy');

// Configurações do DHCP e geração do dhcpd.conf / Kea
Route::get('/config', [DhcpController::class, 'index'])->name('config.index');
Route::post('/config', [DhcpController::class, 'salvar'])->name('config.salvar');
Route::get('/config/dhcpd.conf', [DhcpController::class, 'dhcpdConf'])->name('config.dhcpd');
Route::get('/config/kea.json', [DhcpController::class, 'keaJson'])->name('config.kea');
Route::get('/config/mac-authentication', [DhcpController::class, 'macAuthentication'])->name('config.mac-authentication');
