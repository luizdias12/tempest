<?php
/**
 * @var array $registros
 */
$totalGeral = array_sum(array_column($registros, 'total'));
?>

<div class="print-header">
    <h1>Pendências de Hardware</h1>
    <p style="margin-top: 5px;">Emitido em <?= date('d/m/Y H:i') ?></p>
</div>

<table class="print-table">
    <thead>
        <tr>
            <th style="width: 8%;">#</th>
            <th>Filial</th>
            <th>Grupo</th>
            <th>Subgrupo</th>
            <th style="width: 14%; text-align: right;">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($registros)): ?>
            <tr>
                <td colspan="5" style="text-align: center;">Nenhum chamado encontrado.</td>
            </tr>
        <?php endif; ?>
        <?php $linha = 1; ?>
        <?php foreach ($registros as $registro): ?>
            <tr>
                <td><?= $linha++ ?></td>
                <td><?= htmlspecialchars(initcap($registro['filial'])) ?></td>
                <td><?= htmlspecialchars(initcap($registro['grupo'])) ?></td>
                <td><?= htmlspecialchars(initcap($registro['subgrupo'])) ?></td>
                <td style="text-align: right;"><?= (int) $registro['total'] ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <?php if (!empty($registros)): ?>
        <tfoot>
            <tr>
                <th colspan="4" style="text-align: right;">Total geral</th>
                <th style="text-align: right;"><?= (int) $totalGeral ?></th>
            </tr>
        </tfoot>
    <?php endif; ?>
</table>
