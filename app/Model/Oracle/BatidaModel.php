<?php

namespace App\Model\Oracle;

use App\Core\DB;

class BatidaModel extends DB
{
    /**
     * @return array<int, array<string, string|null>>
     */
    public static function porChapaPeriodo(string $chapa, string $mes, string $ano): array
    {
        // PDO_OCI nao aceita o mesmo bind repetido; :mes2/:ano2 espelham :mes/:ano.
        return DB::select(<<<'SQL'
            WITH numeradas AS (
                SELECT
                    chapa,
                    TRUNC(data) AS data,
                    batida,
                    natureza,
                    ROW_NUMBER() OVER (
                        PARTITION BY chapa, TRUNC(data), natureza
                        ORDER BY batida
                    ) AS sequencia
                FROM abatfun
                WHERE chapa = :chapa
                  AND data >= TO_DATE(:mes || '/' || :ano, 'MM/YYYY')
                  AND data < ADD_MONTHS(
                      TO_DATE(:mes2 || '/' || :ano2, 'MM/YYYY'), 1
                  )
            ),
            batidas AS (
                SELECT
                    chapa,
                    data,
                    MAX(CASE WHEN natureza = 0 AND sequencia = 1 THEN batida END) AS entrada1,
                    MAX(CASE WHEN natureza = 0 AND sequencia = 2 THEN batida END) AS entrada2,
                    MAX(CASE WHEN natureza = 0 AND sequencia = 3 THEN batida END) AS entrada3,
                    MAX(CASE WHEN natureza = 1 AND sequencia = 1 THEN batida END) AS saida1,
                    MAX(CASE WHEN natureza = 1 AND sequencia = 2 THEN batida END) AS saida2,
                    MAX(CASE WHEN natureza = 1 AND sequencia = 3 THEN batida END) AS saida3,
                    SUM(CASE WHEN natureza = 0 THEN 1 ELSE 0 END) AS qtd_entrada,
                    SUM(CASE WHEN natureza = 1 THEN 1 ELSE 0 END) AS qtd_saida
                FROM numeradas
                GROUP BY chapa, data
            )
            SELECT chapa, TO_CHAR(data, 'YYYY-MM-DD') AS data,
                   entrada1, entrada2, entrada3,
                   saida1, saida2, saida3,
                   qtd_entrada, qtd_saida
            FROM batidas
            ORDER BY data
        SQL, ['chapa' => $chapa, 'mes' => $mes, 'ano' => $ano, 'mes2' => $mes, 'ano2' => $ano], 'rm');
    }

    /**
     * @return array<string, string>|null
     */
    public static function saldoGeral(string $chapa): ?array
    {
        // PDO_OCI nao aceita o mesmo bind repetido; :chapa2 espelha :chapa.
        return DB::first(<<<'SQL'
            WITH ultimo_saldo AS (
                SELECT
                    s.chapa,
                    s.inicioper,
                    s.fimper,
                    (
                        NVL(s.extraant, 0)
                        - NVL(s.atrasoant, 0)
                        - NVL(s.faltaant, 0)
                        + NVL(s.extraatu, 0)
                        - NVL(s.atrasoatu, 0)
                        - NVL(s.faltaatu, 0)
                    ) AS saldo_minutos,
                    ROW_NUMBER() OVER (
                        PARTITION BY s.chapa
                        ORDER BY s.inicioper DESC, s.fimper DESC
                    ) AS rn
                FROM ASALDOBANCOHOR s
                WHERE s.chapa = :chapa
            ),
            ultima_batida AS (
                SELECT
                    chapa,
                    MAX(data) AS ult_batida
                FROM (
                    SELECT
                        chapa,
                        TRUNC(data) AS data
                    FROM abatfun
                    WHERE chapa = :chapa2
                    GROUP BY chapa, TRUNC(data)
                    HAVING COUNT(*) > 2
                )
                GROUP BY chapa
            )
            SELECT
                s.inicioper,
                s.fimper,
                b.ult_batida,
                s.chapa,
                f.nome,
                CASE
                    WHEN s.saldo_minutos < 0 THEN '-'
                    ELSE ''
                END
                || LPAD(TO_CHAR(TRUNC(ABS(s.saldo_minutos) / 60), 'FM9999990'), 2, '0')
                || ':'
                || LPAD(TO_CHAR(MOD(ABS(s.saldo_minutos), 60), 'FM00'), 2, '0') AS saldo
            FROM ultimo_saldo s
            INNER JOIN pfunc f ON f.chapa = s.chapa
            INNER JOIN ultima_batida b ON b.chapa = s.chapa
            WHERE s.rn = 1
            ORDER BY s.saldo_minutos
        SQL, ['chapa' => $chapa, 'chapa2' => $chapa], 'rm');
    }
}
