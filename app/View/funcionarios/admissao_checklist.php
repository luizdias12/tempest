<?php

/**
 * @var string $data
 * @var array $funcionarios
 * @var array $totais
 * @var string $filtroStatus
 */

$formatarMarcacao = static function (array $linha): string {
    if (empty($linha['status']) || empty($linha['marcado_em'])) {
        return '—';
    }

    $nome = trim((string) ($linha['marcado_nome'] ?? ''));
    $quando = date('d/m/Y H:i', strtotime((string) $linha['marcado_em']));

    return ($nome !== '' ? $nome . ' em ' : '') . $quando;
};
?>

<div class="filter-bar">
    <form method="GET" class="filter-form">
        <label for="data">Data de admissão:</label>
        <input type="date" id="data" name="data" value="<?= htmlspecialchars($data) ?>">
        <button type="submit" class="btn-novo"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
        <a href="?" class="btn-clear">Hoje</a>
    </form>
</div>

<div class="filter-bar">
    <div class="checklist-filtros">
        <span>Status:</span>
        <button type="button" class="btn-doc btn-filtro-status <?= $filtroStatus === '' ? 'ativo' : '' ?>" data-filtro="">Todos</button>
        <button type="button" class="btn-doc btn-filtro-status <?= $filtroStatus === 'P' ? 'ativo' : '' ?>" data-filtro="P">Pendentes</button>
        <button type="button" class="btn-doc btn-filtro-status <?= $filtroStatus === 'S' ? 'ativo' : '' ?>" data-filtro="S">Compareceram</button>
        <button type="button" class="btn-doc btn-filtro-status <?= $filtroStatus === 'N' ? 'ativo' : '' ?>" data-filtro="N">Não compareceram</button>
    </div>
</div>

<div class="grid" style="grid-template-columns: repeat(4, minmax(160px, 1fr)); margin-bottom: 1rem;">
    <div class="resumo-card">
        <strong>Listados</strong>
        <span class="valor-destaque" id="checklist-total"><?= (int) $totais['total'] ?></span>
    </div>
    <div class="resumo-card">
        <strong>Compareceram</strong>
        <span class="valor-destaque" id="checklist-compareceram"><?= (int) $totais['compareceram'] ?></span>
    </div>
    <div class="resumo-card">
        <strong>Não compareceram</strong>
        <span class="valor-destaque" id="checklist-nao-compareceram"><?= (int) $totais['nao_compareceram'] ?></span>
    </div>
    <div class="resumo-card">
        <strong>Pendentes</strong>
        <span class="valor-destaque" id="checklist-pendentes"><?= (int) $totais['pendentes'] ?></span>
    </div>
</div>

<div class="table-wrapper">
    <table id="checklist-table">
        <thead>
            <tr>
                <th scope="col">Chapa</th>
                <th scope="col">Nome</th>
                <th scope="col">Filial</th>
                <th scope="col">Presença</th>
                <th scope="col">Marcação</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($funcionarios)): ?>
                <tr>
                    <td colspan="5" class="historico-empty">Nenhuma admissão encontrada para <?= htmlspecialchars(date('d/m/Y', strtotime($data))) ?>.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($funcionarios as $funcionario): ?>
                <tr data-chapa="<?= htmlspecialchars($funcionario['chapa']) ?>" data-status="<?= htmlspecialchars($funcionario['status']) ?>">
                    <td><?= htmlspecialchars($funcionario['chapa']) ?></td>
                    <td><?= htmlspecialchars(initcap($funcionario['nome'])) ?></td>
                    <td><?= htmlspecialchars(initcap($funcionario['filial'])) ?></td>
                    <td class="doc-acoes">
                        <button type="button"
                            class="btn-doc btn-presenca btn-presenca-sim <?= $funcionario['status'] === 'S' ? 'ativo' : '' ?>"
                            data-status="S">
                            <i class="fa-solid fa-check"></i> Compareceu
                        </button>
                        <button type="button"
                            class="btn-doc btn-presenca btn-presenca-nao <?= $funcionario['status'] === 'N' ? 'ativo' : '' ?>"
                            data-status="N">
                            <i class="fa-solid fa-xmark"></i> Não compareceu
                        </button>
                    </td>
                    <td data-marcacao><?= htmlspecialchars($formatarMarcacao($funcionario)) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr id="checklist-vazio-filtro" style="display:none;">
                <td colspan="5" class="historico-empty">Nenhuma admissão encontrada para este filtro.</td>
            </tr>
        </tbody>
    </table>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var dataAdmissao = <?= json_encode($data) ?>;
        var filtroStatus = <?= json_encode($filtroStatus) ?>;
        var tabela = document.getElementById('checklist-table');

        if (!tabela) {
            return;
        }

        function escHtml(s) {
            return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function mostrarToast(tipo, msg) {
            var cont = document.querySelector('.toast-container');
            if (!cont) {
                cont = document.createElement('div');
                cont.className = 'toast-container';
                document.body.appendChild(cont);
            }

            var t = document.createElement('div');
            t.className = 'toast toast-' + tipo;
            t.innerHTML = '<span class="toast-message">' + escHtml(msg) + '</span><button class="toast-close">&times;</button>';
            cont.appendChild(t);

            t.querySelector('.toast-close').addEventListener('click', function() {
                t.remove();
            });
            setTimeout(function() {
                t.remove();
            }, 4000);
        }

        function formatarDataHora(valor) {
            if (!valor) {
                return '';
            }
            var partes = String(valor).split(' ');
            var d = (partes[0] || '').split('-');
            var h = (partes[1] || '').split(':');
            if (d.length !== 3) {
                return String(valor);
            }
            return d[2] + '/' + d[1] + '/' + d[0] + (h.length >= 2 ? ' ' + h[0] + ':' + h[1] : '');
        }

        function textoMarcacao(linha) {
            var nome = (linha.getAttribute('data-marcado-nome') || '').trim();
            var em = linha.getAttribute('data-marcado-em') || '';
            if (!em) {
                return '—';
            }
            return (nome ? nome + ' em ' : '') + formatarDataHora(em);
        }

        function aplicarLinha(linha, status, nome, em) {
            linha.dataset.status = status || '';
            linha.setAttribute('data-marcado-nome', nome || '');
            linha.setAttribute('data-marcado-em', em || '');

            linha.querySelectorAll('.btn-presenca').forEach(function(btn) {
                btn.classList.toggle('ativo', btn.getAttribute('data-status') === status);
            });

            var celula = linha.querySelector('[data-marcacao]');
            if (celula) {
                celula.textContent = textoMarcacao(linha);
            }

            atualizarTotais();
        }

        function atualizarTotais() {
            var total = 0,
                sim = 0,
                nao = 0,
                pendentes = 0;

            tabela.querySelectorAll('tbody tr[data-chapa]').forEach(function(linha) {
                total++;
                if (linha.dataset.status === 'S') {
                    sim++;
                } else if (linha.dataset.status === 'N') {
                    nao++;
                } else {
                    pendentes++;
                }
            });

            document.getElementById('checklist-total').textContent = total;
            document.getElementById('checklist-compareceram').textContent = sim;
            document.getElementById('checklist-nao-compareceram').textContent = nao;
            document.getElementById('checklist-pendentes').textContent = pendentes;
        }

        function aplicarFiltro() {
            var linhas = tabela.querySelectorAll('tbody tr[data-chapa]');
            var visiveis = 0;

            linhas.forEach(function(linha) {
                var status = linha.dataset.status || '';
                var combina = filtroStatus === '' ||
                    (filtroStatus === 'P' && status === '') ||
                    (filtroStatus === 'S' && status === 'S') ||
                    (filtroStatus === 'N' && status === 'N');

                linha.style.display = combina ? '' : 'none';

                if (combina) {
                    visiveis++;
                }
            });

            document.querySelectorAll('.btn-filtro-status').forEach(function(btn) {
                btn.classList.toggle('ativo', (btn.getAttribute('data-filtro') || '') === filtroStatus);
            });

            var vazio = document.getElementById('checklist-vazio-filtro');
            if (vazio) {
                vazio.style.display = (linhas.length > 0 && visiveis === 0) ? '' : 'none';
            }
        }

        function atualizarUrlStatus() {
            try {
                var url = new URL(window.location.href);

                if (filtroStatus) {
                    url.searchParams.set('status', filtroStatus);
                } else {
                    url.searchParams.delete('status');
                }

                window.history.replaceState(null, '', url.toString());
            } catch (e) {
                // URL API indisponível: mantém apenas o filtro em memória.
            }
        }

        document.querySelectorAll('.btn-filtro-status').forEach(function(btn) {
            btn.addEventListener('click', function() {
                filtroStatus = btn.getAttribute('data-filtro') || '';
                aplicarFiltro();
                atualizarUrlStatus();
            });
        });

        aplicarFiltro();

        tabela.addEventListener('click', function(evento) {
            var btn = evento.target.closest('.btn-presenca');
            if (!btn) {
                return;
            }

            var linha = btn.closest('tr[data-chapa]');
            if (!linha) {
                return;
            }

            var atual = linha.dataset.status || '';
            var desejado = btn.getAttribute('data-status');
            var novoStatus = atual === desejado ? '' : desejado;

            var botoes = linha.querySelectorAll('.btn-presenca');
            botoes.forEach(function(b) {
                b.disabled = true;
            });

            fetch('/funcionarios/admissoes/checklist/marcar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'fetch'
                },
                body: new URLSearchParams({
                    chapa: linha.getAttribute('data-chapa'),
                    data: dataAdmissao,
                    status: novoStatus
                }).toString()
            }).then(function(r) {
                return r.json();
            }).then(function(res) {
                if (res.success) {
                    aplicarLinha(linha, res.status, res.marcado_nome, res.marcado_em);
                    aplicarFiltro();
                } else {
                    mostrarToast('error', res.message || 'Erro ao salvar a marcação.');
                }
            }).catch(function() {
                mostrarToast('error', 'Erro de comunicação com o servidor.');
            }).finally(function() {
                botoes.forEach(function(b) {
                    b.disabled = false;
                });
            });
        });
    });

    setInterval(function() {
        if (document.hidden) return;
        var modaisAbertos = document.querySelectorAll('.modal');
        var sidebarAberto = document.querySelector('.sidebar') && document.querySelector('.sidebar').classList.contains('sidebar--open');
        if (sidebarAberto) return;
        for (var i = 0; i < modaisAbertos.length; i++) {
            if (modaisAbertos[i].style.display === 'flex') return;
        }
        window.location.reload();
    }, 30000);
</script>