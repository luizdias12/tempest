<div class="login-shell">
    <div class="login-art" aria-hidden="true">
        <svg viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="loginBg" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#2563eb"/>
                    <stop offset="55%" stop-color="#1d4ed8"/>
                    <stop offset="100%" stop-color="#0a1f52"/>
                </linearGradient>
                <linearGradient id="loginWave1" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#3b82f6"/>
                    <stop offset="100%" stop-color="#0b2f7a"/>
                </linearGradient>
                <linearGradient id="loginWave2" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#7dd3fc" stop-opacity="0.85"/>
                    <stop offset="100%" stop-color="#1d4ed8" stop-opacity="0.2"/>
                </linearGradient>
                <linearGradient id="loginWave3" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#0ea5e9" stop-opacity="0.7"/>
                    <stop offset="100%" stop-color="#0b2f7a" stop-opacity="0.15"/>
                </linearGradient>
            </defs>
            <rect width="600" height="800" fill="url(#loginBg)"/>
            <path d="M600 0 C590 150 520 250 380 340 C250 423 120 500 0 560 L0 0 Z" fill="url(#loginWave1)"/>
            <path d="M600 70 C560 230 460 340 330 430 C220 508 120 570 0 640 L0 520 C140 460 260 390 370 300 C470 218 550 130 600 0 Z" fill="url(#loginWave2)"/>
            <path d="M600 220 C540 350 430 440 300 520 C190 590 90 640 0 700 L0 800 L600 800 Z" fill="url(#loginWave3)"/>
            <path d="M600 110 C590 270 500 380 370 470 C270 540 160 600 30 680 L0 680 C130 590 250 520 350 450 C470 365 555 250 600 110 Z" fill="#93c5fd" opacity="0.35"/>
            <path d="M0 700 C140 660 250 600 360 520 C460 447 550 360 600 260 L600 800 L0 800 Z" fill="#0a1f52" opacity="0.55"/>
        </svg>
    </div>

    <div class="login-panel">
        <h1 class="login-title">LOGIN</h1>
        <p class="login-subtitle">Faça login com suas credenciais de rede</p>

        <?php if (!empty($error)): ?>
            <div class="login-error" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/login" class="login-form">
            <label for="username">Usuário</label>
            <input type="text" id="username" name="username" placeholder="Seu usuário" required autofocus>

            <label for="password">Senha</label>
            <div class="password-field">
                <input type="password" id="password" name="password" placeholder="Sua senha" required>
                <button type="button" id="toggle-password" class="password-toggle" aria-label="Mostrar senha">
                    <i class="fa-solid fa-eye"></i>
                </button>
            </div>

            <!-- <div class="login-links-row">
                <a href="/login/cadastro">Não possui acesso? <strong>Cadastre-se</strong></a>
                <a href="/login/redefinir">Esqueceu a senha?</a>
            </div> -->

            <div class="login-divider"></div>

            <div class="login-actions">
                <div class="login-icon-links">
                    <a href="/login/cadastro" class="login-icon-link" title="Cadastrar-se" aria-label="Cadastrar-se">
                        <i class="fa-solid fa-user-plus"></i>
                    </a>
                    <a href="/login/redefinir" class="login-icon-link" title="Redefinir senha" aria-label="Redefinir senha">
                        <i class="fa-solid fa-key"></i>
                    </a>
                    <a href="/contatos" class="login-icon-link" title="Contatos" aria-label="Contatos">
                        <i class="fa-solid fa-address-book"></i>
                    </a>
                </div>
                <button type="submit"><i class="fa-solid fa-arrow-right-to-bracket"></i> Entrar</button>
            </div>
        </form>
    </div>
</div>

<script>
    const toggle = document.getElementById('toggle-password');
    const senha = document.getElementById('password');

    toggle.addEventListener('click', function() {
        const mostrar = senha.type === 'password';
        senha.type = mostrar ? 'text' : 'password';
        this.querySelector('i').className = mostrar ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
        this.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
    });

    document.addEventListener('submit', function(e) {
        var form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        if (!form.classList.contains('login-form')) return;

        var action = form.getAttribute('action') || '';

        if (action.indexOf('/login') !== -1) {
            var btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span> Conectando...';
            }
            return;
        }

        e.preventDefault();
    });
</script>
