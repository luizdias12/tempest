<?php

namespace App\Controller;

use App\Core\Alerts\AlertManager;
use App\Core\BaseController;
use App\Core\ErrorHandler;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Service\AuthService;
use App\Service\FileService;
use App\Service\FuncionarioService;
use App\Service\HelpFilesService;
use App\Service\GenericService;
use App\Service\EmailHelpdeskService;
use App\Service\HelpdeskService;
use App\Service\HelpHistoricoService;
use App\Service\MailService;
use App\Service\LogService;
use RuntimeException;
use Throwable;

class HelpdeskController extends BaseController
{
    /**
     * indexView
     *
     * @param Request $request
     * @return void
     */
    public function indexView(Request $request): void
    {
        try {
            $page = max(1, (int) $request->query('page', 1));
            $limit = min(100, max(1, (int) $request->query('limit', 10)));
            $id = $request->input('id', $request->query('id', ''));
            $emitente = $request->input('emitente', $request->query('emitente', ''));
            $grupoF = $request->input('grupoF', $request->query('grupoF', ''));
            $subgrupo = $request->input('subgrupoF', $request->query('subgrupoF', ''));
            $status = $request->input('status', $request->query('status', ''));
            $local = $request->input('local', $request->query('local', ''));
            $meus = $request->input('meus', $request->query('meus', ''));
            $tecnico = $request->input('tecnico', $request->query('tecnico', ''));
            $openbyme = $request->input('openbyme', $request->query('openbyme', ''));
            $open = max(0, (int) $request->query('open', 0));

            $idResp = !empty($meus) ? $this->cpfUsuarioAtual() : null;
            $idMeu = !empty($openbyme) ? $this->cpfUsuarioAtual() : null;

            $isSuporte = AuthService::hasPermission('ti');
            $isExterno = AuthService::isExterno();
            $result = HelpdeskService::chamadosAbertos($page, $limit, $id ?: null, $emitente ?: null, $status ?: null, $local ?: null, $idResp, $idMeu, $tecnico, $isSuporte, $isExterno, $grupoF ?: null, $subgrupo ?: null);

            $grupos = HelpdeskService::listarGrupos();
            $subgrupos = HelpdeskService::listarSubgrupos();
            $responsaveis = HelpdeskService::listarResponsaveis();
            $funcionarios = HelpdeskService::listarFuncionarios();
            $historico = $open > 0 ? HelpHistoricoService::obterHistoricoHelpdesk($open, $this->cpfUsuarioAtual(), $isSuporte) : [];
            $contagemHistoricos = HelpHistoricoService::contagemHistoricos(array_column($result['data'], 'id'));
            $openCpf = $open > 0 ? HelpdeskService::obterCpfAbertura($open) : null;
            $anexosAbertura = HelpHistoricoService::anexosAberturaTodos(array_column($result['data'], 'id'));
            $motivosCancelamento = GenericService::listaMotivosCancelamento();

            $andamentos = [];
            foreach ($result['data'] as $chamado) {
                $dataRef = $chamado['data_status'] ?? $chamado['data_hist'] ?? '';

                if (empty($dataRef)) {
                    continue;
                }

                if (in_array($chamado['status'], ['R', 'C', 'EA', 'D', 'ST'])) {
                    continue;
                }

                try {

                    $statusAtual = HelpdeskService::obterStatus((int) $chamado['id']);
                    
                    if ($statusAtual === 'PU') {
                        $slaHoras = 48;
                    } else {
                        $slaHoras = (float) preg_replace('/\D/', '', $chamado['sla'] ?? '');
                        $slaHoras = $slaHoras > 0 ? $slaHoras : 24;
                    }

                    $decorrido = businessHoursBetween($dataRef);
                    $pct = (int) round($decorrido / $slaHoras * 100);

                    $andamentos[$chamado['id']] = [
                        'horas' => $decorrido,
                        'sla' => $slaHoras,
                        'pct' => min(100, $pct),
                        'label' => formatBusinessHours($decorrido) . ' / ' . formatBusinessHours($slaHoras),
                    ];
                } catch (Throwable $e) {
                    Logger::exception($e);
                    continue;
                }
            }

            view('helpdesk/index', [
                'chamados' => $result['data'],
                'meta' => $result['meta'],
                'id' => $id,
                'emitente' => $emitente,
                'grupoF' => $grupoF,
                'subgrupo' => $subgrupo,
                'status' => $status,
                'local' => $local,
                'meus' => $meus,
                'tecnico' => $tecnico,
                'openbyme' => $openbyme,
                'open' => $open,
                'grupos' => $grupos,
                'subgrupos' => $subgrupos,
                'responsaveis' => $responsaveis,
                'funcionarios' => $funcionarios,
                'hist' => $historico,
                'contagemHistoricos' => $contagemHistoricos,
                'openCpf' => $openCpf,
                'anexosAbertura' => $anexosAbertura,
                'motivosCancelamento' => $motivosCancelamento,
                'andamentos' => $andamentos,
                'isSuporte' => $isSuporte,
                'title' => 'Helpdesk'
            ]);
        } catch (Throwable $e) {
            Logger::exception($e);

            ErrorHandler::handle(500, $e->getMessage(), false, $e);
        }
    }

    /**
     * update
     *
     * @param Request $request
     * @return void
     */
    public function update(Request $request): void
    {
        $json = $this->isFetch($request);
        $responder = function (bool $sucesso, string $mensagem, ?string $url = null, int $status = 200) use ($request, $json) {
            if ($json) {
                Response::json(['success' => $sucesso, 'message' => $mensagem], $sucesso ? 200 : $status);
                return;
            }

            AlertManager::add($sucesso ? 'success' : 'error', $mensagem);
            redirect($url ?? '/helpdesk/index');
        };

        try {
            $id = (int) $request->post('id', 0);

            if ($id <= 0) {
                $responder(false, 'Chamado inválido.');
                return;
            }

            $data = [];

            $statusAtual = HelpdeskService::obterStatus($id);

            $contaHist = HelpdeskService::obterContagemHistUsuario($id);

            $statusValue = $request->post('status');
            $respValue = $request->post('id_resp');

            if ($respValue !== null) {
                if ($respValue === '' && $statusValue !== 'A') {
                    $respValue = AuthService::getUserCpf() ?? '';
                }
                $data['id_resp'] = $respValue;
            }

            if ($respValue !== null && $respValue !== '' && $statusAtual === 'A' && !in_array($statusValue, ['R','C'], true)) {
                $statusValue = 'E';
            }

            $cpfAb = trim((string) $request->post('cpf_ab', ''));
            if ($cpfAb !== '') {
                $chapa = HelpdeskService::obterChapaPorCpf($cpfAb);
                $data['cpf_ab'] = $cpfAb;
                $data['chapa'] = $chapa ?? '';
            }

            if ($statusValue !== null && $statusValue !== '') {
                if($statusValue === 'PU' && $contaHist === 0) {
                    $responder(false, 'Não é possível alterar o status para "Pendente Usuário" sem que haja interações registradas.');
                    return;
                }
                $data['status'] = $statusValue;
                $data['dt_solucao'] = in_array($statusValue, ['R', 'C'], true) ? date('Y-m-d H:i:s') : null;
            }

            $motivo = trim((string) $request->post('motivo', ''));
            $cancelando = $statusValue === 'C' && $statusAtual !== 'C';

            if ($cancelando && ($motivo === '' || !ctype_digit($motivo))) {
                $responder(false, 'Selecione o motivo do cancelamento.');
                return;
            }

            foreach (['idgrupo', 'idsubgrupo'] as $campo) {
                $valor = $request->post($campo);
                if ($valor !== null && $valor !== '') {
                    $data[$campo] = $valor;
                }
            }

            if (empty($data)) {
                $responder(false, 'Nenhum campo para atualizar.');
                return;
            }

            if ($statusValue !== null && $statusValue !== '' && $statusAtual !== $statusValue) {
                HelpdeskService::upsertHelpStatus($id, $statusValue);
            }

            HelpdeskService::atualizar($id, $data);

            $user = AuthService::getUser() ?? [];

            if ($statusValue !== null && $statusValue !== '' && $statusAtual !== $statusValue) {
                HelpdeskService::notificarFinalizacao($id, $statusValue);
            }

            if ($cancelando) {
                HelpdeskService::registrarCancelamento($id, (int) $motivo, $this->cpfUsuarioAtual(), $_SERVER['REMOTE_ADDR'] ?? '', 'U');
                HelpHistoricoService::registrarInteracao(
                    $id,
                    GenericService::obterTextoCancelamento((int) $motivo),
                    $this->cpfUsuarioAtual(),
                    $statusValue
                );
                LogService::store([
                    'nivel' => 'INFO',
                    'tipo' => 'UPDATE',
                    'modulo' => 'helpdesk',
                    'acao' => 'cancelar_chamado',
                    'mensagem' => "chamado {$id} cancelado",
                    'contexto' => $data
                ]);
                $responder(true, "Chamado Nº {$id} cancelado.", $this->redirectBack($request, $id));
                return;
            }

            $contexto = $data;
            $contexto['resp_nome'] = FuncionarioService::findByCpfDados($data['id_resp'])['nome'] ?? 'Desconhecido';
            
            LogService::store([
                'nivel' => 'INFO',
                'tipo' => 'UPDATE',
                'modulo' => 'helpdesk',
                'acao' => 'alterar_chamado',
                'mensagem' => "chamado {$id} " . (in_array($statusValue, ['R'], true) ? 'finalizado' : 'alterado'),
                'contexto' => $contexto
            ]);

            $responder(true, "Chamado Nº {$id} atualizado.", $this->redirectBack($request, $id));
        } catch (Throwable $e) {
            Logger::exception($e);

            $responder(false, 'Erro ao atualizar o chamado.');
        }
    }

    /**
     * store
     *
     * @param Request $request
     * @return void
     */
    public function store(Request $request): void
    {
        try {
            $idgrupo = (int) $request->post('idgrupo', 0);
            $idsubgrupo = (int) $request->post('idsubgrupo', 0);
            $cabProblema = trim((string) $request->post('cab_problema', ''));
            $descProblema = trim((string) $request->post('desc_problema', ''));

            if ($idgrupo <= 0 || $idsubgrupo <= 0) {
                AlertManager::add('error', 'Selecione o grupo e o sub-grupo do chamado.');
                redirect('/helpdesk/index');
                return;
            }

            if ($cabProblema === '' || $descProblema === '') {
                AlertManager::add('error', 'Informe o tópico e a descrição do problema.');
                redirect('/helpdesk/index');
                return;
            }

            $uploads = [];

            try {
                foreach (self::arquivosEnviados($request->file('helpAttach')) as $arquivo) {
                    $enviado = FileService::upload($arquivo);

                    if ($enviado === null) {
                        continue;
                    }

                    $enviado['nome'] = $arquivo['name'];
                    $uploads[] = $enviado;
                }
            } catch (Throwable $e) {
                Logger::exception($e);
                self::descartarUploads($uploads);

                AlertManager::add('error', $e->getMessage());
                redirect('/helpdesk/index');
                return;
            }

            $sla = HelpdeskService::obterSla($idgrupo, $idsubgrupo);

            if ($sla === null) {
                self::descartarUploads($uploads);
                AlertManager::add('error', 'Nenhum SLA configurado para o grupo/sub-grupo selecionado.');
                redirect('/helpdesk/index');
                return;
            }

            $isSuporte = AuthService::hasPermission('ti');

            $cpfAb = trim((string) $request->post('cpf_ab', ''));

            if (!empty($cpfAb) && $isSuporte) {
                $chapa = (int) (HelpdeskService::obterChapaPorCpf($cpfAb) ?? 0);
            } else {
                $cpfAb = $this->cpfUsuarioAtual();
                $chapa = (int) (AuthService::getUser()['chapa'] ?? 0);
            }

            $dadosAbertura = [
                'cpf_ab' => $cpfAb,
                'chapa' => $chapa,
                'dt_abertura' => date('Y-m-d H:i:s'),
                'status' => 'A',
                'idgrupo' => $idgrupo,
                'idsubgrupo' => $idsubgrupo,
                'sla' => $sla,
                'cab_problema' => $cabProblema,
                'desc_problema' => $descProblema,
                'id_resp' => '',
                'cpf' => $cpfAb,
            ];

            $id = HelpdeskService::criar($dadosAbertura);

            if ($id === null) {
                AlertManager::add('error', 'Erro ao abrir o chamado.');
                redirect('/helpdesk/index');
                return;
            }

            LogService::store([
                'nivel' => 'INFO',
                'tipo' => 'INSERT',
                'modulo' => 'helpdesk',
                'acao' => 'abrir_chamado',
                'mensagem' => "chamado {$id} aberto",
                'contexto' => $dadosAbertura
            ]);

            $idHist = HelpHistoricoService::registrarInteracao($id, 'Abertura do Chamado', $cpfAb, 'A');
            HelpdeskService::upsertHelpStatus($id, 'A');

            HelpdeskService::notificarAbertura($id, $cabProblema);

            if ($uploads !== [] && $idHist !== null) {
                $falhas = self::salvarAnexos($id, (int) $idHist, $uploads);

                if ($falhas !== []) {
                    AlertManager::add('warning', 'Chamado aberto, mas os anexos não puderam ser salvos: ' . implode(', ', $falhas) . '.');
                }
            }

            AlertManager::add('success', "Chamado Nº {$id} aberto com sucesso.");

            redirect('/helpdesk/index?open=' . $id);
        } catch (Throwable $e) {
            Logger::exception($e);

            LogService::store([
                'nivel' => 'ERROR',
                'tipo' => 'INSERT',
                'modulo' => 'helpdesk',
                'acao' => 'abrir_chamado',
                'mensagem' => $e->getMessage(),
                'contexto' => $dadosAbertura
            ]);

            AlertManager::add('error', 'Erro ao abrir o chamado.');
            redirect('/helpdesk/index');
        }
    }

    /**
     * interacao
     *
     * @param Request $request
     * @return void
     */
    public function interacao(Request $request): void
    {
        $json = $this->isFetch($request);
        $responder = function (bool $sucesso, string $mensagem, ?string $url = null, int $status = 200) use ($request, $json) {
            if ($json) {
                Response::json(['success' => $sucesso, 'message' => $mensagem], $sucesso ? 200 : $status);
                return;
            }

            AlertManager::add($sucesso ? 'success' : 'error', $mensagem);
            redirect($url ?? '/helpdesk/index');
        };

        $status = '';
        $idUsu = '';
        $cpfAb = '';

        try {
            $id = (int) $request->post('id', 0);
            $mensagem = trim((string) $request->post('mensagem', ''));

            $privadoFlag = (string) $request->post('privado', '');
            $privado = in_array($privadoFlag, ['1', 'on', 'true', 'yes'], true);

            if ($privado && !AuthService::hasPermission('ti')) {
                $responder(false, 'Apenas o suporte pode registrar uma interação privada.');
                return;
            }

            $statusAtual = HelpdeskService::obterStatus($id);

            if ($id <= 0) {
                $responder(false, 'Chamado inválido.');
                return;
            }

            if ($mensagem === '') {
                $responder(false, 'Escreva uma mensagem para registrar a interação.');
                return;
            }

            $idUsu = $this->cpfUsuarioAtual();

            $cpfAb = HelpdeskService::obterCpfAbertura($id);

            if (!empty($cpfAb) && $idUsu === $cpfAb) {
                $status = 'PS';
                HelpdeskService::atualizaStatusChamado($id, $status);
                HelpdeskService::upsertHelpStatus($id, $status);

                LogService::store([
                    'nivel' => 'DEBUG',
                    'tipo' => 'UPDATE',
                    'modulo' => 'helpdesk',
                    'acao' => 'registro_interacao_usuario',
                    'mensagem' => 'Chamado ' . $id . ' atualizado para status PS pelo usuário ' . $idUsu,
                    'contexto' => [
                        'idUsu' => $idUsu,
                        'cpfAb' => $cpfAb,
                        'statusAtual' => $statusAtual,
                        'statusNovo' => $status
                    ]
                ]);
            } else if ($statusAtual === 'A' && !empty($cpfAb) && $idUsu !== $cpfAb) {
                $status = 'PU';
                HelpdeskService::atualizaStatusChamado($id, $status);
                HelpdeskService::upsertHelpStatus($id, $status);
                HelpdeskService::updateHelpResp($id, $idUsu);
            } else if ($statusAtual !== 'A' && !empty($cpfAb) && $idUsu !== $cpfAb) {
                $status = 'PU';
                HelpdeskService::atualizaStatusChamado($id, $status);
                HelpdeskService::upsertHelpStatus($id, $status);
            } else {
                $status = $statusAtual;
            }

            if ($status === 'A') {
                $status = 'PS';
                HelpdeskService::atualizaStatusChamado($id, $status);
                HelpdeskService::upsertHelpStatus($id, $status);
            }

            $uploads = [];

            try {
                foreach (self::arquivosEnviados($request->file('helpAttach')) as $arquivo) {
                    $enviado = FileService::upload($arquivo);

                    if ($enviado === null) {
                        continue;
                    }

                    $enviado['nome'] = $arquivo['name'];
                    $uploads[] = $enviado;
                }
            } catch (Throwable $e) {
                Logger::exception($e);
                self::descartarUploads($uploads);

                LogService::store([
                    'nivel' => 'ERROR',
                    'tipo' => 'FILE_UPLOAD',
                    'modulo' => 'helpdesk',
                    'acao' => 'registro_interacao',
                    'mensagem' => $e->getMessage(),
                    'contexto' => ['file' => $request->file('helpAttach')]
                ]);

                $responder(false, $e->getMessage());
                return;
            }

            $idHist = HelpHistoricoService::registrarInteracao($id, $mensagem, $idUsu, $status, '', $privado);

            LogService::store([
                'nivel' => 'INFO',
                'tipo' => 'UPDATE',
                'modulo' => 'helpdesk',
                'acao' => 'interacao_chamado',
                'mensagem' => "Interaçao registrada no chamado {$id}",
                'contexto' => ['id' => $id, 'mensagem' => $mensagem, 'idUsu' => $idUsu, 'status' => $status, 'privado' => $privado]
            ]);

            if ($uploads !== [] && $idHist !== null) {
                $falhas = self::salvarAnexos($id, (int) $idHist, $uploads);

                if ($falhas !== []) {
                    LogService::store([
                        'nivel' => 'WARNING',
                        'tipo' => 'FILE_UPLOAD',
                        'modulo' => 'helpdesk',
                        'acao' => 'interacao_chamado',
                        'mensagem' => "Interação registrada no chamado {$id}, mas os anexos não puderam ser salvos: " . implode(', ', $falhas)
                    ]);

                    $responder(true, 'Interação registrada, mas os anexos não puderam ser salvos: ' . implode(', ', $falhas) . '.', $this->redirectBack($request, $id));
                    return;
                }
            }

            if (!$privado) {
                $this->notificarInteracao($id, $mensagem, $idUsu);
            }

            $responder(true, "Interação registrada no chamado Nº {$id}.", $this->redirectBack($request, $id));
        } catch (Throwable $e) {
            LogService::store([
                'nivel' => 'ERROR',
                'tipo' => 'INSERT',
                'modulo' => 'helpdesk',
                'acao' => 'registro_interacao',
                'mensagem' => $e->getMessage(),
                'contexto' => [
                    'id' => $id,
                    'idUsu' => $idUsu,
                    'status' => $status
                ]
            ]);
            Logger::exception($e);

            $responder(false, 'Erro ao registrar a interação.');
        }
    }

    /**
     * historicoJson
     *
     * @param Request $request
     * @param int $id
     * @return void
     */
    public function historicoJson(Request $request, int $id): void
    {
        try {
            if ($id <= 0) {
                Response::json(['error' => 'Chamado inválido.'], 400);
                return;
            }

            $usuarioAtual = $this->cpfUsuarioAtual();
            $isSuporte = AuthService::hasPermission('ti');

            HelpHistoricoService::marcarVisualizado($id, $usuarioAtual, $isSuporte);

            $hist = HelpHistoricoService::obterHistoricoHelpdesk($id, $usuarioAtual, $isSuporte);

            $items = array_map(static fn(array $item): array => [
                'nome' => trim($item['nomesocial'] ?? '') ?: ($item['nome'] ?? ''),
                'data_hist' => !empty($item['data_hist']) ? date('d-m-Y H:i', strtotime($item['data_hist'])) : '',
                'status' => $item['status'] ?? '',
                'historico' => $item['historico'] ?? '',
                'id_usu' => $item['id_usu'] ?? '',
                'file_str' => handleAttach($item['file_str'] ?? '', $id),
                'files' => array_map(
                    static fn(array $f): array => [
                        'file_str' => handleAttach((string) ($f['file_str'] ?? ''), $id),
                        'nome' => (string) ($f['nome'] ?? 'Anexo'),
                    ],
                    $item['files'] ?? []
                ),
                'dtview' => !empty($item['dtview']) ? date('d-m-Y H:i', strtotime($item['dtview'])) : '',
                'privado' => (($item['privado'] ?? '') === 'S'),
            ], $hist);

            Response::json(['id' => $id, 'hist' => $items]);
        } catch (Throwable $e) {
            Logger::exception($e);

            Response::json(['error' => 'Erro ao carregar o histórico.'], 500);
        }
    }

    /**
     * notificarInteracao
     *
     * @param int $id
     * @param string $mensagem
     * @param string $idUsu
     * @return void
     */
    private function notificarInteracao(int $id, string $mensagem, string $idUsu): void
    {
        try {
            $emails = HelpdeskService::obterEmailsNotificacao($id, $idUsu);

            if (empty($emails)) {
                return;
            }

            $user = AuthService::getUser();
            $autor = $user['nomesocial'] ?? ($user['name'] ?? 'Sistema');

            $assunto = "Chamado Nº {$id} - Nova interação";
            $corpo = "
                <h3>Nova interação no Chamado Nº {$id}</h3>
                <p><strong>Autor:</strong> " . htmlspecialchars($autor) . "</p>
                <p><strong>Data:</strong> " . date('d-m-Y H:i:s') . "</p>
                <hr>
                <p>" . nl2br(htmlspecialchars($mensagem)) . "</p>
            ";

            foreach ($emails as $email) {
                MailService::enviar($email, $assunto, $corpo);
            }
        } catch (Throwable $e) {
            Logger::exception($e);
        }
    }

    /**
     * redirectBack
     *
     * @param Request $request
     * @param int $id
     * @return string
     */
    private function redirectBack(Request $request, int $id): string
    {
        $query = $request->query();
        $query['open'] = $id;

        return '/helpdesk/index?' . http_build_query($query);
    }

    private function isFetch(Request $request): bool
    {
        return $request->header('X-Requested-With') === 'fetch';
    }

    public function importarEmails(Request $request): void
    {
        try {
            $resumo = EmailHelpdeskService::importarEmails();
            Response::json($resumo);
        } catch (Throwable $e) {
            Logger::exception($e);
            Response::json(['error' => 'Erro ao importar e-mails.'], 500);
        }
    }

    /**
     * cpfCache
     *
     * @var ?string
     */
    private static ?string $cpfCache = null;

    /**
     * cpfUsuarioAtual
     *
     * @return string
     */
    private function cpfUsuarioAtual(): string
    {
        if (self::$cpfCache !== null) return self::$cpfCache;

        try {
            $user = AuthService::getUser();

            if (!empty($user['name'])) {
                $func = FuncionarioService::findByNome(removeAccents($user['name']));

                if (empty($func['cpf'])) {
                    $func = GenericService::buscaFuncExterno(removeAccents($user['name']));
                }

                if (!empty($func['cpf'])) {
                    self::$cpfCache = (string) $func['cpf'];
                    return self::$cpfCache;
                }
            }
        } catch (Throwable $e) {
            Logger::exception($e);
        }

        self::$cpfCache = '';
        return '';
    }

    /**
     * Normaliza $_FILES['helpAttach'] (arquivo único ou lista) em uma lista.
     *
     * @param mixed $arquivo
     * @return list<array{name:string,type:string,tmp_name:string,error:int,size:int}>
     */
    private static function arquivosEnviados($arquivo): array
    {
        if (!is_array($arquivo) || !isset($arquivo['name'])) {
            return [];
        }

        $nomes = is_array($arquivo['name']) ? $arquivo['name'] : [$arquivo['name']];

        if (!is_array($arquivo['name'])) {
            $arquivo = [
                'name' => $nomes,
                'type' => [$arquivo['type'] ?? ''],
                'tmp_name' => [$arquivo['tmp_name'] ?? ''],
                'error' => [$arquivo['error'] ?? UPLOAD_ERR_NO_FILE],
                'size' => [$arquivo['size'] ?? 0],
            ];
        }

        $lista = [];

        foreach ($nomes as $i => $nome) {
            $erro = (int) ($arquivo['error'][$i] ?? UPLOAD_ERR_NO_FILE);

            if (trim((string) $nome) === '' || $erro === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $lista[] = [
                'name' => (string) $nome,
                'type' => (string) ($arquivo['type'][$i] ?? ''),
                'tmp_name' => (string) ($arquivo['tmp_name'][$i] ?? ''),
                'error' => $erro,
                'size' => (int) ($arquivo['size'][$i] ?? 0),
            ];
        }

        return $lista;
    }

    /**
     * Remove arquivos temporários de uploads que não chegaram a ser finalizados.
     *
     * @param array<int, array{dir:string,safe:string,ext:string}> $uploads
     */
    private static function descartarUploads(array $uploads): void
    {
        foreach ($uploads as $upload) {
            @unlink($upload['dir'] . $upload['safe'] . '.' . $upload['ext']);
        }
    }

    /**
     * Registra cada arquivo em help_files e finaliza o arquivo em disco.
     *
     * @param array<int, array{dir:string,safe:string,ext:string,nome:string}> $uploads
     * @return string[] nomes dos arquivos que falharam
     */
    private static function salvarAnexos(int $idHelp, int $idHist, array $uploads): array
    {
        $falhas = [];

        foreach ($uploads as $upload) {
            try {
                $idArquivo = HelpFilesService::registrar($idHelp, $idHist, $upload['nome']);

                if ($idArquivo === null) {
                    throw new RuntimeException('Falha ao registrar o anexo em help_files.');
                }

                HelpFilesService::atualizarFileStr($idArquivo, FileService::finalize($upload, $idArquivo));
            } catch (Throwable $e) {
                Logger::exception($e, ['help_id' => $idHelp, 'arquivo' => $upload['nome'] ?? '']);

                $falhas[] = (string) ($upload['nome'] ?? 'Anexo');
            }
        }

        return $falhas;
    }
}
