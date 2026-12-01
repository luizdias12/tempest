<?php

namespace App\Service;

use App\Model\Oracle\BatidaModel;
use RuntimeException;

class BatidaService
{
    /** Jornada diária considerada (8h48). */
    public const MINUTOS_BASE_DIA = 528;

    /**
     * @return array{
     *     registros: list<array<string, int|string|bool|null>>,
     *     ultima: ?string,
     *     saldo_mes: int
     * }
     */
    public static function consultar(string $chapa, string $mes, string $ano): array
    {
        if (!preg_match('/^(0[1-9]|1[0-2])$/', $mes)) {
            throw new RuntimeException('Mês inválido.');
        }

        if (!preg_match('/^\d{4}$/', $ano)) {
            throw new RuntimeException('Ano inválido.');
        }

        if ($chapa === '') {
            throw new RuntimeException('Chapa não encontrada no seu cadastro.');
        }

        $registros = [];
        $saldoMes = 0;

        foreach (BatidaModel::porChapaPeriodo($chapa, $mes, $ano) as $row) {
            $entradas = [];
            $saidas = [];

            for ($i = 1; $i <= 3; $i++) {
                $entradas[$i] = $row['entrada' . $i] !== null ? (int) $row['entrada' . $i] : null;
                $saidas[$i] = $row['saida' . $i] !== null ? (int) $row['saida' . $i] : null;
            }

            $trabalhado = 0;
            $pares = 0;

            for ($i = 1; $i <= 3; $i++) {
                if ($entradas[$i] !== null && $saidas[$i] !== null) {
                    $trabalhado += $saidas[$i] - $entradas[$i];
                    $pares++;
                }
            }

            $qtdEntrada = (int) ($row['qtd_entrada'] ?? 0);
            $qtdSaida = (int) ($row['qtd_saida'] ?? 0);
            $completa = $qtdEntrada >= 1 && $qtdEntrada === $qtdSaida && $pares === $qtdEntrada;
            $diferenca = $completa ? $trabalhado - self::MINUTOS_BASE_DIA : null;

            if ($diferenca !== null) {
                $saldoMes += $diferenca;
            }

            $registros[] = [
                'data' => (string) $row['data'],
                'entrada1' => $entradas[1],
                'saida1' => $saidas[1],
                'entrada2' => $entradas[2],
                'saida2' => $saidas[2],
                'entrada3' => $entradas[3],
                'saida3' => $saidas[3],
                'trabalhado' => $trabalhado,
                'diferenca' => $diferenca,
                'completa' => $completa,
            ];
        }

        $ultima = $registros !== [] ? (string) end($registros)['data'] : null;

        return [
            'registros' => $registros,
            'ultima' => $ultima,
            'saldo_mes' => $saldoMes,
        ];
    }

    /**
     * @return array{saldo: string, ultima_batida: ?string, inicioper: ?string, fimper: ?string, nome: string}|null
     */
    public static function saldoGeral(string $chapa): ?array
    {
        if ($chapa === '') {
            return null;
        }

        $row = BatidaModel::saldoGeral($chapa);

        if ($row === null) {
            return null;
        }

        return [
            'saldo' => trim((string) ($row['saldo'] ?? '')),
            'ultima_batida' => self::dataOracle($row['ult_batida'] ?? null),
            'inicioper' => self::dataOracle($row['inicioper'] ?? null),
            'fimper' => self::dataOracle($row['fimper'] ?? null),
            'nome' => (string) ($row['nome'] ?? ''),
        ];
    }

    private static function dataOracle(?string $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        $dt = \DateTime::createFromFormat('d-M-y', ucwords(strtolower($valor), '-'));

        return $dt !== false ? $dt->format('d/m/Y') : null;
    }
}
