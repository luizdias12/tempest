<?php

use App\Service\AuthService;
use App\Service\UsuarioService;


$user = AuthService::getUser();
$nomeSocial = trim($user['nomesocial'] ?? '');
$nome = $nomeSocial !== ''
    ? $nomeSocial
    : $user['name'];
$isSuporte = AuthService::hasPermission('ti');
$isProcesso = AuthService::hasPermission('gestao de processos');

?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <span class="sidebar-brand">Intranet</span>
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Abrir ou fechar menu"><i class="fa-solid fa-bars"></i></button>
    </div>
    <div class="sidebar-user">
        <?php if ($user): ?>
            <div class="sidebar-user-info">
                <div class="sidebar-user-avatar">
                    <?php $foto = UsuarioService::getFoto($user['cpf'] ?? ''); ?>
                    <?php if ($foto): ?>
                        <img src="<?= asset('assets/fotos/' . rawurlencode($foto)) ?>" alt="Foto de <?= htmlspecialchars($nome) ?>">
                    <?php else: ?>
                        <i class="fa-solid fa-circle-user"></i>
                    <?php endif; ?>
                </div>
                <div class="sidebar-user-details">
                    <span class="sidebar-user-name"><?= initcap(htmlspecialchars($nome)) ?></span>
                    <span class="sidebar-user-badge"><?= $isSuporte ? '<i class="fa-solid fa-user-shield"></i> Suporte' : '<i class="fa-solid fa-user"></i> Usuário' ?></span>
                    <span class="sidebar-user-badge"><i class="fa-solid fa-id-card-clip"></i> <?= initcap(htmlspecialchars($user['secao'] ?? '')) ?></span>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-section-first">
            <a href="/"><i class="fa-solid fa-house"></i> Início</a>
            <a href="/funcionarios/aniversariantes"><i class="fa-solid fa-cake-candles"></i> Aniversariantes</a>
            <a href="/contatos"><i class="fa-solid fa-address-book"></i> Contatos</a>
            <a href="/chat"><i class="fa-solid fa-comments"></i> Chat<span class="chat-badge" id="chatNotifBadge" hidden></span></a>
            <a href="/regional"><i class="fa-solid fa-map-location-dot"></i> Regionais</a>
            <a href="/comercial"><i class="fa-solid fa-calendar-days"></i> Escala Comercial</a>
        </div>

        <?php if ($user): ?>
            <div class="sidebar-area-protegida">
                <a href="/perfil"><i class="fa-solid fa-id-badge"></i> Meu Perfil</a>
                <a href="/helpdesk/index"><i class="fa-solid fa-desktop"></i> Helpdesk</a>
                <?php if (!AuthService::isExterno() && $isSuporte): ?>
                    <div class="sidebar-dropdown">
                        <a href="#" class="sidebar-dropdown-toggle">
                            <span class="sidebar-dropdown-label"><i class="fa-solid fa-computer"></i> TI</span>
                            <i class="fa-solid fa-chevron-right sidebar-dropdown-chevron"></i>
                        </a>
                        <div class="sidebar-dropdown-menu">
                            <a href="/funcionarios/index"><i class="fa-solid fa-users"></i> Funcionários</a>
                        </div>
                        <div class="sidebar-dropdown-menu">
                            <a href="/ti/lista"><i class="fa-solid fa-list"></i> Lista TI</a>
                        </div>
                        <div class="sidebar-dropdown-menu">
                            <a href="/dashboards"><i class="fa-solid fa-chart-pie"></i> Dashboards</a>
                        </div>
                        <div class="sidebar-dropdown-menu">
                            <a href="/relatorios"><i class="fa-solid fa-chart-line"></i> Relatórios</a>
                        </div>
                        <div class="sidebar-dropdown-menu">
                            <a href="/online"><i class="fa-solid fa-users-viewfinder"></i> Usuarios Online</a>
                        </div>
                        <div class="sidebar-dropdown-menu">
                            <a href="/logger"><i class="fa-solid fa-code"></i> Logs</a>
                        </div>
                    </div>
                    <div class="sidebar-dropdown">
                        <a href="#" class="sidebar-dropdown-toggle">
                            <span class="sidebar-dropdown-label"><i class="fa-solid fa-landmark"></i> Esocial</span>
                            <i class="fa-solid fa-chevron-right sidebar-dropdown-chevron"></i>
                        </a>
                        <div class="sidebar-dropdown-menu">
                            <a href="/funcionarios/admissoes"><i class="fa-solid fa-user-plus"></i> Admissões</a>
                        </div>
                        <div class="sidebar-dropdown-menu">
                            <a href="/funcionarios/admissoes/checklist"><i class="fa-solid fa-clipboard-check"></i> Checklist de Admissões</a>
                        </div>
                        <div class="sidebar-dropdown-menu">
                            <a href="/esocial"><i class="fa-solid fa-display"></i> Painel de Eventos - RM</a>
                        </div>
                        <div class="sidebar-dropdown-menu">
                            <a href="/taf"><i class="fa-solid fa-calendar-days"></i> Painel de Eventos - TAF</a>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (!AuthService::isExterno()): ?>
                    <div class="sidebar-dropdown">
                        <a href="#" class="sidebar-dropdown-toggle">
                            <span class="sidebar-dropdown-label"><i class="fa-solid fa-address-card"></i> Área do Funcionário</span>
                            <i class="fa-solid fa-chevron-right sidebar-dropdown-chevron"></i>
                        </a>
                        <div class="sidebar-dropdown-menu">
                            <a href="/financ/holerite"><i class="fa-solid fa-money-bill"></i> Holerite</a>
                        </div>
                        <div class="sidebar-dropdown-menu">
                            <a href="/unimed"><i class="fa-solid fa-hospital"></i> Extrato Unimed</a>
                        </div>
                        <?php if ($isSuporte || $isProcesso): ?>
                            <div class="sidebar-dropdown-menu">
                                <a href="/batidas"><i class="fa-solid fa-clock"></i> Batidas</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="sidebar-dropdown">
                        <a href="#" class="sidebar-dropdown-toggle">
                            <span class="sidebar-dropdown-label"><i class="fa-solid fa-file-invoice"></i> Documentação</span>
                            <i class="fa-solid fa-chevron-right sidebar-dropdown-chevron"></i>
                        </a>
                        <div class="sidebar-dropdown-menu">
                            <a href="/documentos"><i class="fa-solid fa-folder-open"></i> Documentos</a>
                        </div>
                        <?php if ($isSuporte || $isProcesso): ?>
                            <div class="sidebar-dropdown-menu">
                                <a href="/documentos/gestao"><i class="fa-solid fa-gear"></i> Gestão de documentos</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <!-- Configuraçoes -->
                    <div <?php if (!AuthService::canManageCarousel() && !$isProcesso): ?> class="sidebar-dropdown disabled" aria-disabled="true" <?php else: ?> class="sidebar-dropdown" <?php endif; ?>>
                        <a href="#" class="sidebar-dropdown-toggle">
                            <span class="sidebar-dropdown-label"><i class="fa-solid fa-sliders"></i> Configurações</span>
                            <i class="fa-solid fa-chevron-right sidebar-dropdown-chevron"></i>
                        </a>
                        <!-- Gestao do RH -->
                        <div class="sidebar-dropdown-menu">
                            <a href="/carousel/gestao"><i class="fa-solid fa-images"></i> Gestão do Home</a>
                        </div>
                        <div class="sidebar-dropdown-menu">
                            <a href="/importacao/unimed"><i class="fa-solid fa-file-import"></i> Importação de Arquivos (Unimed)</a>
                        </div>
                        <?php if (AuthService::isOwner()): ?>
                            <div class="sidebar-dropdown-menu">
                                <a href="/funcionarios/dependentes"><i class="fa-solid fa-people-roof"></i> Salario Familia (folha)</a>
                            </div>
                        <?php endif; ?>
                        <?php if ($isSuporte): ?>
                            <div class="sidebar-dropdown-menu">
                                <a href="/sla/gestao"><i class="fa-solid fa-clock"></i> Gestão de SLA</a>
                            </div>
                        <?php endif; ?>
                        <?php if (AuthService::isOwner()): ?>
                            <a href="/debug/troca-usuario"><i class="fa-solid fa-user-secret"></i> Secreto</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <a href="https://outlook.office.com/" target="_blank"><i class="fa-solid fa-mail-bulk"></i> Outlook Mail</a>
        <a href="http://www.villefort.com.br/" target="_blank"><i class="fa-brands fa-chrome"></i> Villefort</a>
        <a href="https://sistema.villefort.com.br:5000/login.html" target="_blank"><i class="fa-solid fa-cloud"></i> Consinco Web</a>
        <a href="http://villesys.villefort.com.br" target="_blank"><i class="fa-solid fa-laptop-code"></i> VilleSys</a>
        <a href="https://instagram.com/villefortatacarejo" target="_blank"><i class="fa-brands fa-instagram"></i> @villefortatacarejo</a>
        <a href="https://www.villefortentrega.com.br/" target="_blank"><i class="fa-solid fa-shopping-cart"></i> Villefort Entrega</a>

    </nav>
    <div class="sidebar-footer">
        <?php if ($user): ?>
            <a href="/logout" class="sidebar-logout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Sair</a>
        <?php else: ?>
            <a href="/login" class="sidebar-login"><i class="fa-solid fa-arrow-right-to-bracket"></i> Entrar</a>
        <?php endif; ?>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>