<?php
/**
 * @var array|null $usuarioAtual
 * @var bool $estaTrocado
 * @var array|null $trocaInfo
 */
$nomeAtual = $usuarioAtual['nomesocial'] ?? '';
if ($nomeAtual === '') {
    $nomeAtual = $usuarioAtual['name'] ?? $usuarioAtual['username'] ?? 'Nenhum usuário autenticado';
}
?>

<div class="login-container">
    <div class="login-card debug-card">
        <h1>Troca de Usuário (Debug)</h1>
        <p>
            Usuário vigente:
            <strong><?= htmlspecialchars($nomeAtual) ?></strong>
            <?php if (!empty($usuarioAtual['chapa'])): ?>
                — Chapa <?= htmlspecialchars((string) $usuarioAtual['chapa']) ?>
            <?php endif; ?>
        </p>

        <?php if ($estaTrocado && !empty($trocaInfo)): ?>
            <div class="login-error debug-aviso" role="status">
                <i class="fa-solid fa-user-secret"></i>
                Sessão trocada por <?= htmlspecialchars((string) ($trocaInfo['trocado_por'] ?? '-')) ?>
                em <?= htmlspecialchars((string) ($trocaInfo['trocado_em'] ?? '-')) ?>
            </div>
        <?php endif; ?>

        <form id="form-troca" class="login-form" autocomplete="off">
            <label for="chapa">Chapa</label>
            <input type="text" id="chapa" name="chapa" placeholder="Chapa do funcionário" required autofocus>

            <label for="debug_admin_key">DEBUG_ADMIN_KEY</label>
            <input type="password" id="debug_admin_key" name="debug_admin_key" placeholder="Chave de administração" required>

            <button type="submit"><i class="fa-solid fa-user-switch"></i> Trocar usuário</button>
            <button type="button" id="btn-restaurar" class="debug-btn-restaurar">
                <i class="fa-solid fa-rotate-left"></i> Restaurar usuário anterior
            </button>
        </form>

        <pre id="resultado" class="debug-resultado" hidden></pre>

        <div class="login-links">
            <a href="/"><i class="fa-solid fa-house"></i> Voltar para a intranet</a>
        </div>
    </div>
</div>

<script>
    const formTroca = document.getElementById('form-troca');
    const chapaInput = document.getElementById('chapa');
    const chaveInput = document.getElementById('debug_admin_key');
    const resultado = document.getElementById('resultado');

    async function enviar(url, payload) {
        resultado.hidden = false;
        resultado.className = 'debug-resultado';
        resultado.textContent = 'Processando...';

        try {
            const resposta = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await resposta.json();

            resultado.textContent = JSON.stringify(data, null, 2);
            resultado.classList.add(data.success ? 'debug-ok' : 'debug-erro');

            if (data.success) {
                setTimeout(function () { location.reload(); }, 1200);
            }
        } catch (e) {
            resultado.textContent = 'Falha na requisição: ' + e.message;
            resultado.classList.add('debug-erro');
        }
    }

    formTroca.addEventListener('submit', function (e) {
        e.preventDefault();
        enviar('/debug/trocar-usuario', {
            chapa: chapaInput.value.trim(),
            debug_admin_key: chaveInput.value
        });
    });

    document.getElementById('btn-restaurar').addEventListener('click', function () {
        enviar('/debug/restaurar-usuario', {
            debug_admin_key: chaveInput.value
        });
    });
</script>
