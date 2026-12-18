<?php
/**
 * @var array $registros
 */
?>

<div class="header-bar">
    <a href="/relatorios" class="btn-novo"><i class="fa-solid fa-arrow-left"></i> Menu</a>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="/relatorios/pendentes-hardware/exportar" class="btn-novo btn-novo-success"><i class="fa-solid fa-file-excel"></i> Exportar Excel</a>
        <a href="/relatorios/pendentes-hardware/pdf" target="_blank" class="btn-novo btn-novo-secondary"><i class="fa-solid fa-file-pdf"></i> Gerar PDF</a>
    </div>
</div>

<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Filial</th>
                <th>Grupo</th>
                <th>Subgrupo</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($registros)): ?>
                <tr>
                    <td colspan="5" class="historico-empty">Nenhum chamado encontrado.</td>
                </tr>
            <?php endif; ?>
            <?php $linha = 1; ?>
            <?php foreach ($registros as $registro): ?>
                <tr<?= (int) $registro['resolvidos'] > 0 ? ' class="tr-resolvidos"' : '' ?>>
                    <td><?= $linha++ ?></td>
                    <td><?= htmlspecialchars(initcap($registro['filial'])) ?></td>
                    <td><?= htmlspecialchars(initcap($registro['grupo'])) ?></td>
                    <td><?= htmlspecialchars(initcap($registro['subgrupo'])) ?></td>
                    <td><?= (int) $registro['total'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
