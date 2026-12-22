<?php

namespace App\Controller;

use App\Core\BaseController;
use App\Core\ErrorHandler;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Service\AdmissaoChecklistService;
use App\Service\AuthService;
use App\Service\LogService;
use Throwable;

class AdmissaoChecklistController extends BaseController
{
    public function indexView(Request $request): void
    {
        try {
            $dataInformada = trim((string) $request->query('data', ''));

            try {
                $data = AdmissaoChecklistService::validarData(
                    $dataInformada !== '' ? $dataInformada : date('Y-m-d')
                );
            } catch (Throwable $e) {
                $data = date('Y-m-d');
            }

            $filtroStatus = trim((string) $request->query('status', ''));

            if (!in_array($filtroStatus, ['', 'P', 'S', 'N'], true)) {
                $filtroStatus = '';
            }

            $resultado = AdmissaoChecklistService::listar($data);

            view('funcionarios/admissao_checklist', [
                'data' => $resultado['data'],
                'funcionarios' => $resultado['funcionarios'],
                'totais' => $resultado['totais'],
                'filtroStatus' => $filtroStatus,
                'title' => 'Checklist de Admissões',
            ]);
        } catch (Throwable $e) {
            Logger::exception($e);

            ErrorHandler::handle(500, $e->getMessage(), false, $e);
        }
    }

    public function marcar(Request $request): void
    {
        try {
            $chapa = (string) $request->post('chapa', '');
            $data = (string) $request->post('data', '');
            $status = (string) $request->post('status', '');

            $resultado = AdmissaoChecklistService::marcar($chapa, $data, $status);

            $this->logAcao($request, 'marcar_presenca_admissao', $resultado['message'], [
                'chapa' => $chapa,
                'data_admissao' => $data,
                'status' => $resultado['status'],
            ]);

            Response::json([
                'success' => true,
                'message' => $resultado['message'],
                'status' => $resultado['status'],
                'marcado_nome' => $resultado['marcado_nome'],
                'marcado_em' => $resultado['marcado_em'],
            ]);
        } catch (Throwable $e) {
            Logger::exception($e);

            Response::json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    private function logAcao(Request $request, string $acao, string $mensagem, array $contexto = []): void
    {
        $user = AuthService::getUser() ?? [];

        LogService::store([
            'nivel' => 'INFO',
            'tipo' => 'UPDATE',
            'modulo' => 'funcionarios',
            'acao' => $acao,
            'usuario_id' => $user['id'] ?? null,
            'chapa' => $user['chapa'] ?? null,
            'usuario_nome' => $user['name'] ?? $user['username'] ?? null,
            'metodo_http' => $request->method(),
            'rota' => $request->uri(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'mensagem' => $mensagem,
            'contexto' => $contexto,
        ]);
    }
}
