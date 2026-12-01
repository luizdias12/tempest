<?php

/**
 * @var array $registros
 * @var ?string $ultima
 * @var int $saldoMes
 * @var ?array $saldoGeral
 * @var string $mes
 * @var string $ano
 * @var string $chapa
 * @var string $nome
 * @var ?string $erro
 */

$meses = [
    '01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Março', '04' => 'Abril',
    '05' => 'Maio', '06' => 'Junho', '07' => 'Julho', '08' => 'Agosto',
    '09' => 'Setembro', '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro',
];

$anoAtual = (int) date('Y');
$anos = range($anoAtual - 2, $anoAtual);

$hm = static function (int $min): string {
    $sinal = $min < 0 ? '-' : '';
    $min = abs($min);
    return $sinal . intdiv($min, 60) . ':' . str_pad((string) ($min % 60), 2, '0', STR_PAD_LEFT);
};

$hmSinal = static function (int $min) use ($hm): string {
    if ($min > 0) {
        return '+' . $hm($min);
    }
    return $hm($min);
};

$hora = static function (?int $min): string {
    if ($min === null) {
        return '-';
    }
    return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
};

$diasSemana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

$acumulado = 0;
?>

<div class="header-bar">
    <span><i class="fa-solid fa-clock"></i> Batidas</span>
    <?php if ($nome !== ''): ?>
        <span class="badge badge-pill badge-info">
            <i class="fa-solid fa-user"></i> <?= htmlspecialchars(initcap($nome)) ?><?= $chapa !== '' ? ' - ' . htmlspecialchars($chapa) : '' ?>
        </span>
    <?php endif; ?>
</div>

<div class="filter-bar">
    <form method="GET" class="filter-form">
        <label for="mes">Mês:</label>
        <select name="mes" id="mes">
            <?php foreach ($meses as $valor => $rotulo): ?>
                <?php $valorMes = str_pad((string) $valor, 2, '0', STR_PAD_LEFT); ?>
                <option value="<?= $valorMes ?>" <?= $valorMes === $mes ? 'selected' : '' ?>><?= $rotulo ?></option>
            <?php endforeach; ?>
        </select>

        <label for="ano">Ano:</label>
        <select name="ano" id="ano">
            <?php foreach ($anos as $valor): ?>
                <option value="<?= $valor ?>" <?= (string) $valor === $ano ? 'selected' : '' ?>><?= $valor ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Pesquisar</button>
    </form>
</div>

<?php if ($erro !== null): ?>
    <div class="filter-bar">
        <span><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($erro) ?></span>
    </div>
<?php else: ?>
    <?php
    $ultimaBatida = $saldoGeral['ultima_batida'] ?? null;
    if ($ultimaBatida === null && $ultima !== null) {
        $ultimaBatida = date('d/m/Y', strtotime($ultima));
    }
    $saldoGeralTxt = $saldoGeral['saldo'] ?? null;
    $periodoGeral = null;
    if (($saldoGeral['inicioper'] ?? null) !== null) {
        $periodoGeral = $saldoGeral['inicioper'] . ' a ' . ($saldoGeral['fimper'] ?? '-');
    }
    ?>
    <div class="filter-bar">
        <span>Última batida calculada: <strong><?= $ultimaBatida ?? '-' ?></strong></span>
        <span>Saldo no mês: <strong><?= $hmSinal($saldoMes) ?></strong></span>
        <span title="Saldo acumulado do banco de horas<?= $periodoGeral !== null ? ' (período ' . htmlspecialchars($periodoGeral) . ')' : '' ?>">
            Saldo geral:
            <strong style="color: <?= $saldoGeralTxt !== null && str_starts_with($saldoGeralTxt, '-') ? '#e74c3c' : '#2ecc71' ?>"><?= $saldoGeralTxt ?? '-' ?></strong>
            <?php if ($periodoGeral !== null): ?>
                <small>(<?= htmlspecialchars($periodoGeral) ?>)</small>
            <?php endif; ?>
        </span>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th scope="col">Data</th>
                    <th scope="col">Dia</th>
                    <th scope="col">Entrada 1</th>
                    <th scope="col">Saída 1</th>
                    <th scope="col">Entrada 2</th>
                    <th scope="col">Saída 2</th>
                    <th scope="col">Entrada 3</th>
                    <th scope="col">Saída 3</th>
                    <th scope="col">Trabalhadas</th>
                    <th scope="col">Extra/Atraso</th>
                    <th scope="col">Soma</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($registros === []): ?>
                    <tr>
                        <td colspan="11">Nenhuma batida encontrada para o período.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($registros as $registro): ?>
                        <?php $acumulado += (int) ($registro['diferenca'] ?? 0); ?>
                        <?php
                        if (!$registro['completa']) {
                            $classe = ' class="batida-incompleta" title="Batidas incompletas: dia não computado"';
                        } elseif ($registro['diferenca'] > 0) {
                            $classe = ' class="batida-extra"';
                        } elseif ($registro['diferenca'] < 0) {
                            $classe = ' class="batida-atraso"';
                        } else {
                            $classe = '';
                        }
                        ?>
                        <tr<?= $classe ?>>
                            <td><?= date('d/m/Y', strtotime($registro['data'])) ?></td>
                            <td><?= $diasSemana[(int) date('w', strtotime($registro['data']))] ?></td>
                            <td><?= $hora($registro['entrada1']) ?></td>
                            <td><?= $hora($registro['saida1']) ?></td>
                            <td><?= $hora($registro['entrada2']) ?></td>
                            <td><?= $hora($registro['saida2']) ?></td>
                            <td><?= $hora($registro['entrada3']) ?></td>
                            <td><?= $hora($registro['saida3']) ?></td>
                            <td><?= $registro['completa'] ? $hm($registro['trabalhado']) : '-' ?></td>
                            <td><?= $registro['completa'] ? $hmSinal($registro['diferenca']) : '-' ?></td>
                            <td><?= $hmSinal($acumulado) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if ($registros !== []): ?>
                <tfoot>
                    <tr>
                        <th scope="row" colspan="10">Total do mês</th>
                        <td><strong><?= $hmSinal($saldoMes) ?></strong></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>

    <style>
        tr.batida-extra td { background: rgba(46, 204, 113, 0.08); }
        tr.batida-atraso td { background: rgba(231, 76, 60, 0.08); }
        tr.batida-incompleta td { color: #999; font-style: italic; }
        tfoot th, tfoot td { border-top: 2px solid #ccc; text-align: right; }
        tfoot th { text-align: left; }
    </style>
<?php endif; ?>
