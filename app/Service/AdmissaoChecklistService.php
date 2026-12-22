<?php

namespace App\Service;

use App\Model\Mysql\AdmissaoChecklistModel;
use App\Model\Oracle\FuncionarioModel;
use DateTimeImmutable;
use InvalidArgumentException;

class AdmissaoChecklistService
{
    public const STATUS_COMPARECEU = 'S';
    public const STATUS_NAO_COMPARECEU = 'N';

    public static function validarData(string $data): string
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $data);

        if ($dt === false || $dt->format('Y-m-d') !== $data) {
            throw new InvalidArgumentException('Data inválida.');
        }

        return $data;
    }

    public static function listar(string $data): array
    {
        $data = self::validarData($data);

        $funcionarios = FuncionarioModel::admissoesPorData($data);
        $marcacoes = AdmissaoChecklistModel::listarPorData($data);

        $linhas = [];
        $totais = [
            'total' => 0,
            'compareceram' => 0,
            'nao_compareceram' => 0,
            'pendentes' => 0,
        ];

        foreach ($funcionarios as $funcionario) {
            $chapa = (string) ($funcionario['chapa'] ?? '');
            $marcacao = $marcacoes[$chapa] ?? null;
            $status = $marcacao['status'] ?? '';

            if ($status === self::STATUS_COMPARECEU) {
                $totais['compareceram']++;
            } elseif ($status === self::STATUS_NAO_COMPARECEU) {
                $totais['nao_compareceram']++;
            } else {
                $status = '';
                $totais['pendentes']++;
            }

            $totais['total']++;

            $linhas[] = [
                'chapa' => $chapa,
                'nome' => $funcionario['nome'] ?? '',
                'filial' => $funcionario['vilnomefilial'] ?? '',
                'status' => $status,
                'marcado_nome' => $marcacao['marcado_nome'] ?? null,
                'marcado_em' => $marcacao['marcado_em'] ?? null,
            ];
        }

        return [
            'data' => $data,
            'funcionarios' => $linhas,
            'totais' => $totais,
        ];
    }

    public static function marcar(string $chapa, string $data, string $status): array
    {
        $chapa = trim($chapa);
        $data = self::validarData(trim($data));
        $status = trim($status);

        if ($chapa === '') {
            throw new InvalidArgumentException('Chapa não informada.');
        }

        if (!in_array($status, ['', self::STATUS_COMPARECEU, self::STATUS_NAO_COMPARECEU], true)) {
            throw new InvalidArgumentException('Status inválido.');
        }

        $user = AuthService::getUser() ?? [];
        $usuarioCpf = isset($user['cpf']) ? (string) $user['cpf'] : null;
        $usuarioNome = $user['name'] ?? $user['username'] ?? null;

        if ($status === '') {
            AdmissaoChecklistModel::limparStatus($chapa, $data);

            return [
                'status' => '',
                'marcado_nome' => null,
                'marcado_em' => null,
                'message' => 'Marcação removida.',
            ];
        }

        AdmissaoChecklistModel::salvarStatus($chapa, $data, $status, $usuarioCpf, $usuarioNome);

        $marcadoEm = date('Y-m-d H:i:s');

        return [
            'status' => $status,
            'marcado_nome' => $usuarioNome,
            'marcado_em' => $marcadoEm,
            'message' => $status === self::STATUS_COMPARECEU
                ? 'Compareceu.'
                : 'Não compareceu.',
        ];
    }
}
