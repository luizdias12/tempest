<?php

namespace App\Model\Mysql;

use App\Core\DB;

class AdmissaoChecklistModel
{
    public static function listarPorData(string $data): array
    {
        $rows = DB::select("
            SELECT
                chapa,
                status,
                marcado_por,
                marcado_nome,
                DATE_FORMAT(marcado_em, '%Y-%m-%d %H:%i:%s') AS marcado_em
            FROM admissao_checklist
            WHERE data_admissao = :data
        ", ['data' => $data], 'mysql');

        $mapa = [];

        foreach ($rows as $row) {
            $mapa[(string) $row['chapa']] = $row;
        }

        return $mapa;
    }

    public static function salvarStatus(
        string $chapa,
        string $data,
        string $status,
        ?string $usuarioCpf,
        ?string $usuarioNome
    ): void {
        $stmt = DB::connect('mysql')->prepare("
            INSERT INTO admissao_checklist
                (chapa, data_admissao, status, marcado_por, marcado_nome, marcado_em)
            VALUES
                (:chapa, :data, :status, :por, :nome, NOW())
            ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                marcado_por = VALUES(marcado_por),
                marcado_nome = VALUES(marcado_nome),
                marcado_em = VALUES(marcado_em)
        ");

        $stmt->execute([
            'chapa' => $chapa,
            'data' => $data,
            'status' => $status,
            'por' => $usuarioCpf,
            'nome' => $usuarioNome,
        ]);
    }

    public static function limparStatus(string $chapa, string $data): void
    {
        $stmt = DB::connect('mysql')->prepare("
            DELETE FROM admissao_checklist
            WHERE chapa = :chapa AND data_admissao = :data
        ");

        $stmt->execute([
            'chapa' => $chapa,
            'data' => $data,
        ]);
    }
}
