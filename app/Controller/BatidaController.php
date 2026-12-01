<?php

namespace App\Controller;

use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Request;
use App\Service\AuthService;
use App\Service\BatidaService;
use Throwable;

class BatidaController extends BaseController
{
    public function indexView(Request $request): void
    {
        $usuario = AuthService::getUser() ?? [];
        $chapa = (string) ($usuario['chapa'] ?? '');

        $mes = (string) $request->query('mes', date('m'));
        $ano = (string) $request->query('ano', date('Y'));

        if (!preg_match('/^(0[1-9]|1[0-2])$/', $mes)) {
            $mes = date('m');
        }

        if (!preg_match('/^\d{4}$/', $ano) || (int) $ano < 2000 || (int) $ano > 2100) {
            $ano = date('Y');
        }

        $registros = [];
        $ultima = null;
        $saldoMes = 0;
        $erro = null;

        try {
            $dados = BatidaService::consultar($chapa, $mes, $ano);
            $registros = $dados['registros'];
            $ultima = $dados['ultima'];
            $saldoMes = $dados['saldo_mes'];
        } catch (Throwable $e) {
            Logger::exception($e);
            $erro = $e->getMessage();
        }

        $saldoGeral = null;

        try {
            $saldoGeral = BatidaService::saldoGeral($chapa);
        } catch (Throwable $e) {
            Logger::exception($e);
        }

        view('batidas/index', [
            'registros' => $registros,
            'ultima' => $ultima,
            'saldoMes' => $saldoMes,
            'saldoGeral' => $saldoGeral,
            'mes' => $mes,
            'ano' => $ano,
            'chapa' => $chapa,
            'nome' => (string) (AuthService::getUserName() ?? ''),
            'erro' => $erro,
            'title' => 'Batidas',
        ]);
    }
}
