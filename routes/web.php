<?php

/** @var $router App\Core\Router */

use App\Controller\AdmissaoChecklistController;
use App\Controller\AuthController;
use App\Controller\BatidaController;
use App\Controller\CarouselController;
use App\Controller\ChatController;
use App\Controller\ContatoController;
use App\Controller\DashboardController;
use App\Controller\DocController;
use App\Controller\ErrorController;
use App\Controller\FinancController;
use App\Controller\FuncionarioController;
use App\Controller\HelpdeskController;
use App\Controller\SlaController;
use App\Controller\HomeController;
use App\Controller\ImportacaoController;
use App\Controller\LogController;
use App\Controller\OnlineController;
use App\Controller\PfdependController;
use App\Controller\RegionalController;
use App\Controller\RelatorioController;
use App\Controller\ComercialController;
use App\Controller\EsocialController;
use App\Controller\TAFController;
use App\Controller\UnimedController;
use App\Controller\ViviController;
use App\Middleware\AuthMiddleware;
use App\Middleware\ComercialRoleMiddleware;
use App\Middleware\EsocialMiddleware;
use App\Middleware\GestaoRoleMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\RHMiddleware;

//Middlewares
$router->aliasMiddleware('auth', AuthMiddleware::class);
$router->aliasMiddleware('gestaoRole', GestaoRoleMiddleware::class);
$router->aliasMiddleware('comercialRole', ComercialRoleMiddleware::class);
$router->aliasMiddleware('role', RoleMiddleware::class);
$router->aliasMiddleware('rh', RHMiddleware::class);
$router->aliasMiddleware('esocial', EsocialMiddleware::class);

/*----------------------------------- ROTAS PÚBLICAS -----------------------------------*/

//HomeController
$router->get('/', [HomeController::class, 'indexView']);

//Manutenção
$router->get('/manutencao', [ErrorController::class, 'manutencaoView']);

//ContatoController
$router->get('/contatos', [ContatoController::class, 'indexView']);

//ErrorController
$router->get('/error', [ErrorController::class, 'indexView']);

//AuthController
$router->get('/login', [AuthController::class, 'loginView']);
$router->get('/logout', [AuthController::class, 'logout']);
$router->post('/login', [AuthController::class, 'login']);

//Cadastro e redefinição de senha (públicos por design)
$router->get('/login/cadastro', [AuthController::class, 'cadastroView']);
$router->post('/login/cadastro', [AuthController::class, 'cadastro']);
$router->get('/login/redefinir', [AuthController::class, 'redefinirView']);
$router->post('/login/redefinir', [AuthController::class, 'redefinir']);

//FuncionarioController (público por design)
$router->get('/funcionarios/aniversariantes', [FuncionarioController::class, 'aniversariantesView']);

//RegionalController (público por design)
$router->get('/regional', [RegionalController::class, 'indexView']);
$router->get('/regional/consulta', [RegionalController::class, 'consulta']);
$router->get('/regional/listaRegional', [RegionalController::class, 'listaRegional']);
$router->get('/regional/byRegional/{regiao}', [RegionalController::class, 'byRegional']);
$router->get('/regional/filialByRegional', [RegionalController::class, 'filialByRegional']);
$router->get('/regional/byFilial/{filial}', [RegionalController::class, 'byFilial']);
$router->get('/regional/onlyGerente', [RegionalController::class, 'onlyGerente']);
$router->get('/regional/onlysubGerente', [RegionalController::class, 'onlysubGerente']);
$router->get('/regional/listaGerencia', [RegionalController::class, 'listaGerencia']);
$router->get('/regional/regionalFilial', [RegionalController::class, 'regionalFilial']);
$router->get('/regional/usuario/{cpf}', [RegionalController::class, 'usuario']);

//Vivi (assistente virtual — pública por design, com rate limit e base pública)
$router->post('/vivi/chat', [ViviController::class, 'chat']);
$router->post('/vivi/feedback', [ViviController::class, 'feedback']);
$router->get('/vivi/status', [ViviController::class, 'status']);

//Rotas de teste
$router->group('/ti', function ($router) {
    $router->get('/sessao', [FuncionarioController::class, 'sessaoView']);
    $router->get('/teste', [FuncionarioController::class, 'testeView']);
}, ['auth']);

//Troca do usuário vigente para debug (pública, validada pela DEBUG_ADMIN_KEY)
$router->get('/debug/troca-usuario', [AuthController::class, 'trocaUsuarioView']);
$router->post('/debug/trocar-usuario', [AuthController::class, 'trocarUsuarioDebug']);
$router->post('/debug/restaurar-usuario', [AuthController::class, 'restaurarUsuarioDebug']);

//ComercialController (publico)
$router->get('/comercial', [ComercialController::class, 'indexView']);

//ComercialController (gestão da escala de plantões)
$router->group('/comercial', function ($router) {
    $router->get('/gestao', [ComercialController::class, 'gestaoView'], ['comercialRole']);
    $router->post('/salvar', [ComercialController::class, 'salvar'], ['comercialRole']);
    $router->post('/excluir', [ComercialController::class, 'excluir'], ['comercialRole']);
}, ['auth']);

//FinancController (visualização de holerite)
$router->group('/financ', function ($router) {
    $router->get('/holerite', [FinancController::class, 'holeriteView']);
    $router->get('/holerite/pdf', [FinancController::class, 'holeritePdf']);
}, ['auth']);

//UnimedController (extrato de cooparticipação do plano de saúde)
$router->group('/unimed', function ($router) {
    $router->get('/', [UnimedController::class, 'indexView']);
    $router->get('/consulta', [UnimedController::class, 'consulta']);
}, ['auth']);

//BatidaController (espelho de ponto do funcionário)
$router->group('/batidas', function ($router) {
    $router->get('/', [BatidaController::class, 'indexView'], ['gestaoRole']);
}, ['auth']);

//EsocialController (visualização de dados do eSocial)
$router->group('/esocial', function ($router) {
    $router->get('/', [EsocialController::class, 'indexView'], ['esocial']);
    $router->get('/tabelas', [EsocialController::class, 'tabelasView'], ['esocial']);
    $router->get('/periodicos', [EsocialController::class, 'periodicosView'], ['esocial']);
    $router->get('/nao-periodicos', [EsocialController::class, 'naoPeriodicosView'], ['esocial']);
    $router->get('/proc-trabalhista', [EsocialController::class, 'trabalhistasView'], ['esocial']);
}, ['auth']);

//TAFController (visualização de dados do taf)
$router->group('/taf', function ($router) {
    $router->get('/', [TAFController::class, 'indexView'], ['esocial']);
    $router->get('/tabelas', [TAFController::class, 'tabelasView'], ['esocial']);
    $router->get('/periodicos', [TAFController::class, 'periodicosView'], ['esocial']);
    $router->get('/nao-periodicos', [TAFController::class, 'naoPeriodicosView'], ['esocial']);
    $router->get('/proc-trabalhista', [TAFController::class, 'trabalhistasView'], ['esocial']);
}, ['auth']);

/*----------------------------------- GRUPO /funcionarios (auth) -----------------------------------*/

$router->group('/funcionarios', function ($router) {
    $router->get('/index', [FuncionarioController::class, 'indexView'], ['role']);
    $router->get('/admissoes', [FuncionarioController::class, 'admissoesView'], ['esocial']);
    $router->get('/admissoes/json', [FuncionarioController::class, 'admissoesJson'], ['esocial']);
    $router->get('/admissoes/checklist', [AdmissaoChecklistController::class, 'indexView'], ['esocial']);
    $router->post('/admissoes/checklist/marcar', [AdmissaoChecklistController::class, 'marcar'], ['esocial']);

    //Rotina mensal de dependentes (PFDEPEND): zera INCSALFAM e marca CARTAOVACINA/FREQESCOLAR
    $router->get('/dependentes', [PfdependController::class, 'indexView'], ['rh']);
    $router->post('/dependentes/atualizar', [PfdependController::class, 'atualizar'], ['rh']);
}, ['auth']);

/*----------------------------------- GRUPO /ti (auth) -----------------------------------*/

$router->group('/ti', function ($router) {
    $router->get('/lista', [FuncionarioController::class, 'listaView']);
    $router->get('/lista/download', [FuncionarioController::class, 'listaDownload']);
}, ['auth']);

/*----------------------------------- GRUPO /helpdesk (auth) -----------------------------------*/

$router->group('/helpdesk', function ($router) {
    $router->get('/index', [HelpdeskController::class, 'indexView']);
    $router->get('/historico/{id}', [HelpdeskController::class, 'historicoJson']);
    $router->post('/update', [HelpdeskController::class, 'update']);
    $router->post('/novo', [HelpdeskController::class, 'store']);
    $router->post('/interacao', [HelpdeskController::class, 'interacao']);
    $router->post('/importar-emails', [HelpdeskController::class, 'importarEmails'], ['role']);
}, ['auth']);

/*----------------------------------- GRUPO /sla (auth + gestaoRole) -----------------------------------*/

$router->group('/sla', function ($router) {
    $router->get('/gestao', [SlaController::class, 'indexView'], ['gestaoRole']);
    $router->post('/base/salvar', [SlaController::class, 'salvarBase'], ['gestaoRole']);
    $router->post('/base/excluir', [SlaController::class, 'excluirBase'], ['gestaoRole']);
    $router->post('/calendario/salvar', [SlaController::class, 'salvarCalendario'], ['gestaoRole']);
    $router->post('/calendario/excluir', [SlaController::class, 'excluirCalendario'], ['gestaoRole']);
    $router->post('/regra/salvar', [SlaController::class, 'salvarRegra'], ['gestaoRole']);
    $router->post('/regra/excluir', [SlaController::class, 'excluirRegra'], ['gestaoRole']);
    $router->post('/status/salvar', [SlaController::class, 'salvarStatus'], ['gestaoRole']);
    $router->post('/status/excluir', [SlaController::class, 'excluirStatus'], ['gestaoRole']);
}, ['auth']);

/*----------------------------------- GRUPO /documentos (auth) -----------------------------------*/

$router->group('/documentos', function ($router) {
    $router->get('/', [DocController::class, 'indexView']);
    $router->get('/abrir/{id}', [DocController::class, 'abrir']);
    $router->get('/visualizar/{id}', [DocController::class, 'visualizar'], ['gestaoRole']);
    $router->get('/versao/visualizar/{idDoc}/{idVersao}', [DocController::class, 'visualizarVersao'], ['gestaoRole']);

    //Ações de gestão (auth + gestaoRole)
    $router->get('/gestao', [DocController::class, 'gestaoView'], ['gestaoRole']);
    $router->post('/upload', [DocController::class, 'upload'], ['gestaoRole']);
    $router->post('/diretorio', [DocController::class, 'diretorio'], ['gestaoRole']);
    $router->post('/subdiretorio', [DocController::class, 'subdiretorio'], ['gestaoRole']);
    $router->post('/excluir-diretorio', [DocController::class, 'excluirDiretorio'], ['gestaoRole']);
    $router->post('/excluir-subdiretorio', [DocController::class, 'excluirSubdiretorio'], ['gestaoRole']);
    $router->post('/permissao/adicionar', [DocController::class, 'adicionarPermissao'], ['gestaoRole']);
    $router->post('/permissao/remover', [DocController::class, 'removerPermissao'], ['gestaoRole']);
    $router->post('/geral', [DocController::class, 'geral'], ['gestaoRole']);
    $router->post('/copiar-permissoes', [DocController::class, 'copiarPermissoes'], ['gestaoRole']);
    $router->post('/nova-versao', [DocController::class, 'novaVersao'], ['gestaoRole']);
    $router->post('/versao', [DocController::class, 'versao'], ['gestaoRole']);
    $router->post('/versao/excluir', [DocController::class, 'excluirVersao'], ['gestaoRole']);
    $router->post('/excluir-documento', [DocController::class, 'excluirDocumento'], ['gestaoRole']);
    $router->post('/mover', [DocController::class, 'moverDocumento'], ['gestaoRole']);
}, ['auth']);

/*----------------------------------- GRUPO /importacao (auth + gestaoRole) -----------------------------------*/

$router->group('/importacao', function ($router) {
    $router->get('/unimed', [ImportacaoController::class, 'unimedView'], ['rh']);
    $router->post('/unimed', [ImportacaoController::class, 'importarUnimed'], ['rh']);
}, ['auth']);

/*----------------------------------- GRUPO /logger (auth) -----------------------------------*/

$router->group('/logger', function ($router) {
    $router->get('/', [LogController::class, 'indexView'], ['role']);
    $router->post('/', [LogController::class, 'store']);
}, ['auth']);

/*----------------------------------- GRUPO /carousel (auth + rh) -----------------------------------*/

$router->group('/carousel', function ($router) {
    $router->get('/gestao', [CarouselController::class, 'gestaoView'], ['rh']);
    $router->post('/salvar', [CarouselController::class, 'salvar'], ['rh']);
    $router->post('/ativo', [CarouselController::class, 'ativo'], ['rh']);
    $router->post('/ordem', [CarouselController::class, 'ordem'], ['rh']);
    $router->post('/excluir', [CarouselController::class, 'excluir'], ['rh']);
}, ['auth']);

/*----------------------------------- GRUPO /dashboards (auth) -----------------------------------*/

$router->group('/dashboards', function ($router) {
    $router->get('/', [DashboardController::class, 'indexView'], ['role']);
    $router->get('/helpdesk', [DashboardController::class, 'helpdeskView'], ['role']);
}, ['auth']);

/*----------------------------------- GRUPO /relatorios (auth) -----------------------------------*/

$router->group('/relatorios', function ($router) {
    $router->get('/', [RelatorioController::class, 'indexView'], ['role']);
    $router->get('/helpdesk', [RelatorioController::class, 'helpdeskView'], ['role']);
    $router->get('/pendentes-hardware', [RelatorioController::class, 'pendentesHardwareView'], ['role']);
    $router->get('/pendentes-hardware/exportar', [RelatorioController::class, 'pendentesHardwareExport'], ['role']);
    $router->get('/pendentes-hardware/pdf', [RelatorioController::class, 'pendentesHardwarePdf'], ['role']);
}, ['auth']);

/*----------------------------------- GRUPO /online (auth) -----------------------------------*/

$router->group('/online', function ($router) {
    $router->get('/', [OnlineController::class, 'indexView'], ['role']);
    $router->post('/deslogar', [OnlineController::class, 'deslogar'], ['role']);
}, ['auth']);

/*----------------------------------- GRUPO /perfil (auth) -----------------------------------*/

$router->group('/perfil', function ($router) {
    $router->get('/', [AuthController::class, 'perfilView']);
    $router->post('/', [AuthController::class, 'perfil']);
    $router->post('/senha', [AuthController::class, 'senha']);
}, ['auth']);

/*----------------------------------- GRUPO /regional (auth) -----------------------------------*/

$router->group('/regional', function ($router) {
    // $router->get('/', [RegionalController::class, 'indexView']);
    // $router->get('/consulta', [RegionalController::class, 'consulta']);
    // $router->get('/listaRegional', [RegionalController::class, 'listaRegional']);
    // $router->get('/byRegional/{regiao}', [RegionalController::class, 'byRegional']);
    // $router->get('/filialByRegional', [RegionalController::class, 'filialByRegional']);
    // $router->get('/byFilial/{filial}', [RegionalController::class, 'byFilial']);
    // $router->get('/onlyGerente', [RegionalController::class, 'onlyGerente']);
    // $router->get('/onlysubGerente', [RegionalController::class, 'onlysubGerente']);
    // $router->get('/listaGerencia', [RegionalController::class, 'listaGerencia']);
    // $router->get('/regionalFilial', [RegionalController::class, 'regionalFilial']);
    // $router->get('/usuario/{cpf}', [RegionalController::class, 'usuario']);

    //Ações de escrita (auth + rh)
    $router->post('/gravaGerente', [RegionalController::class, 'gravaGerente'], ['rh']);
    $router->put('/updateRegional/{id}', [RegionalController::class, 'updateRegional'], ['rh']);
    $router->put('/updatefilialReg/{filial}', [RegionalController::class, 'updatefilialReg'], ['rh']);
    $router->put('/alteraRegional/{regiao}', [RegionalController::class, 'alteraRegional'], ['rh']);
    $router->post('/criaRegional', [RegionalController::class, 'criaRegional'], ['rh']);
    $router->delete('/excluiRegional/{regiao}', [RegionalController::class, 'excluiRegional'], ['rh']);
    $router->post('/vinculaFilial', [RegionalController::class, 'vinculaFilial'], ['rh']);
    $router->delete('/desvinculaFilial/{id}', [RegionalController::class, 'desvinculaFilial'], ['rh']);
    $router->delete('/deletaGerente/{id}', [RegionalController::class, 'deletaGerente'], ['rh']);
}, ['auth']);

/*----------------------------------- GRUPO /chat (auth) -----------------------------------*/

$router->group('/chat', function ($router) {
    $router->get('/', [ChatController::class, 'indexView']);
    $router->get('/conversas', [ChatController::class, 'conversas']);
    $router->get('/mensagens/{id}', [ChatController::class, 'mensagens']);
    $router->get('/contatos', [ChatController::class, 'contatos']);
    $router->get('/anexo/{id}', [ChatController::class, 'baixarAnexo']);
    $router->get('/eventos/{id}', [ChatController::class, 'eventos']);
    $router->get('/naoLidas', [ChatController::class, 'naoLidas']);
    $router->get('/status', [ChatController::class, 'status']);
    $router->get('/notificar', [ChatController::class, 'notificar']);
    $router->post('/enviar', [ChatController::class, 'enviar']);
    $router->post('/anexo', [ChatController::class, 'anexo']);
    $router->post('/editar', [ChatController::class, 'editar']);
    $router->post('/excluir', [ChatController::class, 'excluir']);
    $router->post('/reacao', [ChatController::class, 'reacao']);
    $router->post('/digitando', [ChatController::class, 'digitando']);
    $router->post('/nova', [ChatController::class, 'nova']);
    $router->post('/marcar', [ChatController::class, 'marcar']);
    $router->post('/limpar', [ChatController::class, 'limpar']);
    $router->post('/apagar', [ChatController::class, 'apagar']);
}, ['auth']);
