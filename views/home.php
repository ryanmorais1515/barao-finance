<?php
/*
 * VIEW — home.php (Shell principal)
 *
 * Renderiza o layout com sidebar + iframe de conteúdo.
 * Verificação de sessão feita via JavaScript (sessionStorage).
 *
 * TODO: quando o login PHP estiver implementado, descomentar:
 * session_start();
 * if (!isset($_SESSION['usuario_id'])) {
 *     header('Location: ../index.html'); exit;
 * }
 */
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>Barão Finance</title>
  <link rel="manifest" href="../manifest.webmanifest" />
  <link rel="icon" type="image/svg+xml" href="../assets/icons/icon.svg?v=5" />
  <link rel="apple-touch-icon" href="../assets/icons/icon-180.svg?v=5" />
  <meta name="theme-color" content="#FFFFFF" />
  <meta name="mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-status-bar-style" content="default" />
  <meta name="apple-mobile-web-app-title" content="Barao Finance" />
  <link rel="stylesheet" href="../css/app.css?v=<?= @filemtime(__DIR__ . '/../css/app.css') ?>" />
  <script src="../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../js/app-runtime.js') ?>"></script>
</head>
<body>
<div class="app-layout">

  <!-- ══════════════════════════════════
       SIDEBAR
  ══════════════════════════════════ -->
  <aside class="sidebar">

    <!-- Logo -->
    <div class="sidebar-logo">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="150 160 940 940" aria-hidden="true">
        <rect x="150" y="160" width="940" height="940" rx="220" fill="#1F3A68"/>
        <g fill="none" stroke="#FFFFFF" stroke-width="40" stroke-linecap="round" stroke-linejoin="round">
          <path d="M713 352 C726 420 724 490 690 528 C660 560 600 562 562 538 C520 510 520 455 548 410 C575 365 610 315 645 288 C690 258 760 262 810 285 C845 302 860 330 885 345 C905 357 930 352 950 355 C978 360 980 400 968 435 C955 470 920 488 870 492 C815 497 785 525 778 565 C772 605 800 625 808 670 C818 735 785 800 782 860 C780 900 795 908 830 922 C862 935 868 975 830 982 L470 982 C390 975 320 940 295 860 C270 780 330 700 420 658"/>
          <path d="M660 568 C620 630 520 660 455 720 C395 775 375 860 405 930 C420 962 440 975 470 980"/>
          <path d="M524 785 C590 762 655 768 677 820 C697 868 665 905 612 938"/>
          <path d="M680 910 C712 918 732 942 725 968"/>
          <path d="M776 404 C790 380 822 378 838 398"/>
        </g>
      </svg>
      <span class="sidebar-logo-name">Barão <span>Finance</span></span>
    </div>

    <!-- Navegação principal -->
    <nav class="sidebar-nav">

      <span class="sidebar-section-label">Visão geral</span>

      <a class="sidebar-nav-item" data-page="pages/dashboard.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
          <rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>
        </svg>
        Dashboard
      </a>

      <a class="sidebar-nav-item" data-page="pages/agenda.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
        </svg>
        Agenda
      </a>

      <span class="sidebar-section-label" style="margin-top:0.5rem;">Movimentações</span>


      <a class="sidebar-nav-item" data-page="pages/contas.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="2" y="5" width="20" height="14" rx="2"/>
          <line x1="2" y1="10" x2="22" y2="10"/>
        </svg>
        Contas
      </a>

      <a class="sidebar-nav-item" data-page="pages/cartoes.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
          <line x1="1" y1="10" x2="23" y2="10"/>
        </svg>
        Cartões
      </a>

      <a class="sidebar-nav-item" data-page="pages/parcelas.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="1" y="4" width="22" height="16" rx="2"/><path d="M6 15h2M11 15h2M16 15h2"/><line x1="1" y1="10" x2="23" y2="10"/>
        </svg>
        Parcelamentos
      </a>

      <span class="sidebar-section-label" style="margin-top:0.5rem;">Patrimônio e dívidas</span>

      <a class="sidebar-nav-item" data-page="pages/investimentos.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>
        </svg>
        Investimentos
      </a>

      <a class="sidebar-nav-item" data-page="pages/emprestimos.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="7" width="18" height="12" rx="2"/><path d="M3 11h18"/><circle cx="12" cy="15" r="1.5"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
        </svg>
        Empréstimos
      </a>

      <span class="sidebar-section-label" style="margin-top:0.5rem;">Planejamento</span>

      <a class="sidebar-nav-item" data-page="pages/pagamentos.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><polyline points="8.5 15 11 17.5 16 12.5"/>
        </svg>
        Pagamentos do mês
      </a>

      <a class="sidebar-nav-item" data-page="pages/whatsapp.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M3 21l1.65-4.95A8.5 8.5 0 1 1 8 19.5L3 21z"/><path d="M9 10c0 3 2 5 5 5l1.2-1.2-2-1-1 .7c-1-.4-1.8-1.2-2.2-2.2l.7-1-1-2L9 10z"/>
        </svg>
        WhatsApp
      </a>

      <a class="sidebar-nav-item" href="alfred.php">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M10 10.5 4.2 7.2A.8.8 0 0 0 3 7.9v8.2a.8.8 0 0 0 1.2.7L10 13.5M14 10.5l5.8-3.3a.8.8 0 0 1 1.2.7v8.2a.8.8 0 0 1-1.2.7L14 13.5"/><rect x="10" y="9.8" width="4" height="4.4" rx="1.2"/>
        </svg>
        Alfred
      </a>

      <a class="sidebar-nav-item" data-page="pages/metas.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>
        </svg>
        Metas
      </a>


      <a class="sidebar-nav-item" data-page="pages/assinaturas.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M17 2l4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/>
        </svg>
        Assinaturas
      </a>

      <span class="sidebar-section-label" style="margin-top:0.5rem;">Organização</span>

      <a class="sidebar-nav-item" data-page="pages/auditoria.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
        </svg>
        Auditoria
      </a>

      <a class="sidebar-nav-item" data-page="pages/configuracoes.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        Configurações
      </a>

      <span class="sidebar-section-label" style="margin-top:0.5rem;">Ferramentas (fora do financeiro)</span>

      <a class="sidebar-nav-item" data-page="pages/senhas.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
        </svg>
        Senhas
      </a>

      <a class="sidebar-nav-item" data-page="pages/codigos.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
        </svg>
        Anotações
      </a>

      <a class="sidebar-nav-item" data-page="pages/consulta.php" href="#">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/><path d="M3 12c0 1.66 4 3 9 3s9-1.34 9-3"/>
        </svg>
        Consulta VB ⇄ SQL
      </a>

    </nav>

    <!-- Rodapé: logout -->
    <div class="sidebar-bottom">
      <button class="sidebar-nav-item" id="btn-logout">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
          <polyline points="16 17 21 12 16 7"/>
          <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        Sair
      </button>
    </div>

    <!-- Usuário logado -->
    <div class="sidebar-user">
      <div class="sidebar-user-avatar" id="user-avatar">?</div>
      <div class="sidebar-user-info">
        <div class="sidebar-user-name" id="user-name">Carregando...</div>
        <div class="sidebar-user-role" id="user-email">—</div>
      </div>
    </div>

  </aside>

  <!-- ══════════════════════════════════
       CONTEÚDO (iframe)
  ══════════════════════════════════ -->
  <main class="app-content">
    <header class="app-topbar">
      <div class="app-topbar-date" id="app-current-date">Carregando data...</div>
      <div class="app-topbar-actions">
      <button id="btn-tema" class="app-theme-btn" type="button" aria-label="Trocar tema">
        <svg class="tema-lua" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        <svg class="tema-sol" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
      </button>
      <div class="app-profile-wrap">
        <button id="btn-profile-menu" class="app-profile-button" type="button" aria-expanded="false" aria-controls="app-profile-dropdown">
          <span class="app-profile-avatar" id="top-user-avatar">?</span>
          <span class="app-profile-name" id="top-user-name">Usuário</span>
        </button>
        <div id="app-profile-dropdown" class="app-profile-dropdown" aria-hidden="true">
          <div class="app-profile-dropdown-name" id="top-user-name-dropdown">Usuário</div>
          <div class="app-profile-dropdown-email" id="top-user-email-dropdown">email@dominio.com</div>
          <button id="btn-logout-top" class="app-profile-logout" type="button">Sair</button>
        </div>
      </div>
      </div>
    </header>
    <iframe id="page-frame" class="app-frame" src="pages/dashboard.php" title="Conteúdo principal"></iframe>
  </main>

</div>

<nav class="mobile-bottom-nav" aria-label="Navegação principal mobile">
  <div class="mobile-bottom-nav-inner">
    <a class="mobile-tab" data-page="pages/dashboard.php" href="#" aria-label="Dashboard">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect>
        <rect x="3" y="14" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect>
      </svg>
      <span>Início</span>
    </a>
    <a class="mobile-tab" data-page="pages/parcelas.php" href="#" aria-label="Parcelamentos">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="1" y="4" width="22" height="16" rx="2"></rect><path d="M6 15h2M11 15h2M16 15h2"></path><line x1="1" y1="10" x2="23" y2="10"></line>
      </svg>
      <span>Parcelas</span>
    </a>
    <a class="mobile-tab" data-page="pages/contas.php" href="#" aria-label="Contas">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line>
      </svg>
      <span>Contas</span>
    </a>
    <a class="mobile-tab" data-page="pages/cartoes.php" href="#" aria-label="Cartões">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line>
      </svg>
      <span>Cartões</span>
    </a>
    <button class="mobile-tab" type="button" data-action="toggle-more" aria-label="Mais opções" aria-expanded="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="3" y1="6" x2="21" y2="6"></line>
        <line x1="3" y1="12" x2="21" y2="12"></line>
        <line x1="3" y1="18" x2="21" y2="18"></line>
      </svg>
      <span>Mais</span>
    </button>
  </div>
</nav>

<div id="mobile-more-backdrop" class="mobile-more-backdrop" aria-hidden="true"></div>
<section id="mobile-more-sheet" class="mobile-more-sheet" role="dialog" aria-modal="true" aria-labelledby="mobile-more-tit" aria-hidden="true">
  <div class="mobile-more-header">
    <h2 id="mobile-more-tit">Mais</h2>
    <button type="button" class="mobile-more-fechar" id="mobile-more-fechar" aria-label="Fechar">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
  </div>
  <h3 class="mobile-more-sec">Finanças</h3>
  <div class="mobile-more-grid">
    <a class="mobile-more-item" data-page="pages/pagamentos.php" href="#">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><polyline points="8.5 15 11 17.5 16 12.5"/>
      </svg>
      <span>Pagamentos</span>
    </a>
    <a class="mobile-more-item" data-page="pages/assinaturas.php" href="#">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M17 2l4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/>
      </svg>
      <span>Assinaturas</span>
    </a>
    <a class="mobile-more-item" data-page="pages/metas.php" href="#">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>
      </svg>
      <span>Metas</span>
    </a>
    <a class="mobile-more-item" data-page="pages/investimentos.php" href="#">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>
      </svg>
      <span>Investimentos</span>
    </a>
    <a class="mobile-more-item" data-page="pages/emprestimos.php" href="#">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="7" width="18" height="12" rx="2"/><path d="M3 11h18"/><circle cx="12" cy="15" r="1.5"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
      </svg>
      <span>Empréstimos</span>
    </a>
  </div>
  <h3 class="mobile-more-sec">Dia a dia</h3>
  <div class="mobile-more-grid">
    <a class="mobile-more-item" href="alfred.php">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M10 10.5 4.2 7.2A.8.8 0 0 0 3 7.9v8.2a.8.8 0 0 0 1.2.7L10 13.5M14 10.5l5.8-3.3a.8.8 0 0 1 1.2.7v8.2a.8.8 0 0 1-1.2.7L14 13.5"/><rect x="10" y="9.8" width="4" height="4.4" rx="1.2"/>
      </svg>
      <span>Alfred</span>
    </a>
    <a class="mobile-more-item" data-page="pages/agenda.php" href="#">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
      </svg>
      <span>Agenda</span>
    </a>
    <a class="mobile-more-item" data-page="pages/whatsapp.php" href="#">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 21l1.65-4.95A8.5 8.5 0 1 1 8 19.5L3 21z"/><path d="M9 10c0 3 2 5 5 5l1.2-1.2-2-1-1 .7c-1-.4-1.8-1.2-2.2-2.2l.7-1-1-2L9 10z"/>
      </svg>
      <span>WhatsApp</span>
    </a>
  </div>
  <h3 class="mobile-more-sec">Ferramentas</h3>
  <div class="mobile-more-grid">
    <a class="mobile-more-item" data-page="pages/senhas.php" href="#">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
      </svg>
      <span>Senhas</span>
    </a>
    <a class="mobile-more-item" data-page="pages/codigos.php" href="#">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
      </svg>
      <span>Anotações</span>
    </a>
    <a class="mobile-more-item" data-page="pages/consulta.php" href="#">
      <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/><path d="M3 12c0 1.66 4 3 9 3s9-1.34 9-3"/>
      </svg>
      <span>VB ⇄ SQL</span>
    </a>
  </div>
  <a class="mobile-more-linha" data-page="pages/auditoria.php" href="#">
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
      </svg>
    <span>Auditoria</span>
    <svg class="seta" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
  </a>
  <a class="mobile-more-linha" data-page="pages/configuracoes.php" href="#">
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
    <span>Configurações</span>
    <svg class="seta" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
  </a>
</section>

<script src="../js/pwa.js?v=<?= @filemtime(__DIR__ . '/../js/pwa.js') ?>"></script>
<script src="../js/models/User.js?v=<?= @filemtime(__DIR__ . '/../js/models/User.js') ?>"></script>
<script>
  // ── Verificação de sessão ────────────────────────────────────
  const session = UserModel.getSession();
  if (!session) {
    window.location.replace('../index.html');
  }

  // ── Preenche dados do usuário ────────────────────────────────
  const firstName = (session?.name || 'Usuário').split(' ')[0];
  document.getElementById('user-name').textContent  = session?.name  || 'Usuário';
  document.getElementById('user-email').textContent = session?.email || '';
  document.getElementById('user-avatar').textContent = firstName.charAt(0).toUpperCase();
  document.getElementById('top-user-name').textContent = firstName;
  document.getElementById('top-user-avatar').textContent = firstName.charAt(0).toUpperCase();
  document.getElementById('top-user-name-dropdown').textContent = session?.name || 'Usuário';
  document.getElementById('top-user-email-dropdown').textContent = session?.email || 'Sem e-mail';

  const dateEl = document.getElementById('app-current-date');
  const hojeTxt = new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date());
  dateEl.textContent = hojeTxt.charAt(0).toUpperCase() + hojeTxt.slice(1);   // so a 1a letra: o CSS capitalize deixava o "De" maiusculo

  const profileBtn = document.getElementById('btn-profile-menu');
  const profileDropdown = document.getElementById('app-profile-dropdown');

  function fecharMenuPerfil() {
    profileBtn.setAttribute('aria-expanded', 'false');
    profileDropdown.setAttribute('aria-hidden', 'true');
    profileDropdown.classList.remove('open');
  }

  function toggleMenuPerfil() {
    const abrir = !profileDropdown.classList.contains('open');
    profileBtn.setAttribute('aria-expanded', abrir ? 'true' : 'false');
    profileDropdown.setAttribute('aria-hidden', abrir ? 'false' : 'true');
    profileDropdown.classList.toggle('open', abrir);
  }

  profileBtn.addEventListener('click', toggleMenuPerfil);
  document.addEventListener('click', (event) => {
    if (!profileDropdown.contains(event.target) && !profileBtn.contains(event.target)) {
      fecharMenuPerfil();
    }
  });

  // ── Tema claro/escuro (o runtime aplica; aqui só o botão) ────
  const temaBtn = document.getElementById('btn-tema');
  const metaTema = document.querySelector('meta[name="theme-color"]');
  function rotularTema() {
    const escuro = BFTema.atual() === 'escuro';
    temaBtn.setAttribute('aria-label', escuro ? 'Usar tema claro' : 'Usar tema escuro');
    temaBtn.title = escuro ? 'Tema claro' : 'Tema escuro';
    if (metaTema) metaTema.setAttribute('content', escuro ? '#0A0A0B' : '#FFFFFF');
  }
  temaBtn.addEventListener('click', () => {
    BFTema.definir(BFTema.atual() === 'escuro' ? 'claro' : 'escuro');
    rotularTema();
    // O iframe recebe o evento "storage"; isto garante a troca mesmo se o navegador não o enviar.
    try { frame.contentDocument.documentElement.setAttribute('data-tema', BFTema.atual()); } catch (_) { /* outra origem */ }
  });
  rotularTema();

  // ── Navegação via iframe ─────────────────────────────────────
  const frame    = document.getElementById('page-frame');
  const navItems = document.querySelectorAll('[data-page]');
  const mobileMoreToggles = document.querySelectorAll('[data-action="toggle-more"]');
  const mobileMoreBackdrop = document.getElementById('mobile-more-backdrop');
  const mobileMoreSheet = document.getElementById('mobile-more-sheet');

  function isMobileViewport() {
    return window.matchMedia('(max-width: 640px)').matches;
  }

  function fecharMaisMobile() {
    document.body.classList.remove('mobile-more-open');
    mobileMoreToggles.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
    if (mobileMoreSheet) mobileMoreSheet.setAttribute('aria-hidden', 'true');
  }

  function toggleMaisMobile() {
    const abrir = !document.body.classList.contains('mobile-more-open');
    document.body.classList.toggle('mobile-more-open', abrir);
    mobileMoreToggles.forEach((btn) => btn.setAttribute('aria-expanded', abrir ? 'true' : 'false'));
    mobileMoreSheet.setAttribute('aria-hidden', abrir ? 'false' : 'true');
    if (abrir) { mobileMoreSheet.scrollTop = 0; document.getElementById('mobile-more-fechar').focus({ preventScroll: true }); }
  }

  // ── Rotas: cada módulo tem URL própria (home.php?p=cartoes) ──
  // Atualizar, voltar no navegador e abrir um link direto mantêm a tela. O iframe segue igual.
  const paginaDe = (slug) => (/^[a-z0-9-]+$/.test(slug || '') ? 'pages/' + slug + '.php' : null);
  const slugDe = (page) => (String(page).match(/^pages\/([a-z0-9-]+)\.php$/) || [])[1] || null;
  function marcarAtivo(page) {
    navItems.forEach(item => item.classList.toggle('active', item.dataset.page === page));
    const noMais = !!mobileMoreSheet.querySelector('.active');   // página que só existe no Mais: a aba Mais fica marcada
    mobileMoreToggles.forEach((btn) => btn.classList.toggle('active', noMais));
  }
  function urlDe(page) {
    const u = new URL(location.href);
    u.searchParams.set('p', slugDe(page) || 'dashboard');
    u.hash = '';
    return u.pathname + u.search;
  }

  function navigate(page, modo = 'push') {
    if (!slugDe(page)) page = 'pages/dashboard.php';
    // replace: trocar o src do iframe criaria uma entrada extra no histórico (voltar precisaria de 2 toques).
    if (frame.getAttribute('src') !== page) {
      frame.setAttribute('src', page);
      try { frame.contentWindow.location.replace(new URL(page, location.href).href); } catch (_) { frame.src = page; }
    }
    localStorage.setItem('bf_page', page);
    marcarAtivo(page);
    if (modo === 'push' && urlDe(page) !== location.pathname + location.search) history.pushState({ page }, '', urlDe(page));
    else if (modo === 'replace') history.replaceState({ page }, '', urlDe(page));

    if (isMobileViewport()) {
      fecharMaisMobile();
    }
  }
  // As páginas internas navegam por aqui (BFApp.irPara), para a URL acompanhar.
  window.BFNavegar = (page) => navigate(page);

  window.addEventListener('popstate', (e) => {
    navigate(e.state?.page || paginaDe(new URLSearchParams(location.search).get('p')) || 'pages/dashboard.php', 'none');
  });

  // Link direto (?p=) vence; sem ele, o app instalado abre no dashboard e o navegador volta à última tela.
  const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  const salva = localStorage.getItem('bf_page');
  // pages/alfred.php virou a tela cheia views/alfred.php (fora do iframe)
  const lastPage = paginaDe(new URLSearchParams(location.search).get('p'))
    || (isStandalone || !salva || salva === 'pages/alfred.php' ? 'pages/dashboard.php' : salva);
  navigate(lastPage, 'replace');

  navItems.forEach(item => {
    item.setAttribute('href', urlDe(item.dataset.page));   // abrir em nova aba / copiar link funciona
    item.addEventListener('click', (e) => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) return;   // deixa abrir em nova aba
      e.preventDefault();
      navigate(item.dataset.page);
    });
  });

  mobileMoreToggles.forEach((btn) => btn.addEventListener('click', toggleMaisMobile));
  const sairDoMais = () => { fecharMaisMobile(); mobileMoreToggles[0].focus({ preventScroll: true }); };
  document.getElementById('mobile-more-fechar').addEventListener('click', sairDoMais);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && document.body.classList.contains('mobile-more-open')) sairDoMais(); });
  if (mobileMoreBackdrop) {
    mobileMoreBackdrop.addEventListener('click', fecharMaisMobile);
  }
  frame.addEventListener('load', () => {
    // Link dentro da página (ex.: Contas → Transações) troca o iframe sem passar pelo menu: a URL acompanha.
    try {
      const atual = 'pages/' + frame.contentWindow.location.pathname.split('/').pop();
      if (slugDe(atual) && atual !== localStorage.getItem('bf_page')) { frame.setAttribute('src', atual); navigate(atual, 'replace'); }
    } catch (_) { /* outra origem */ }
    if (isMobileViewport()) {
      fecharMaisMobile();
    }
  });

  window.addEventListener('resize', () => {
    if (!isMobileViewport()) {
      fecharMaisMobile();
    }
  });

  // ── Logout ───────────────────────────────────────────────────
  function executarLogout() {
    BFApp.logoutAndRedirect();
  }

  document.getElementById('btn-logout').addEventListener('click', executarLogout);
  document.getElementById('btn-logout-top').addEventListener('click', executarLogout);
  const mobileLogout = document.getElementById('btn-logout-mobile');
  if (mobileLogout) {
    mobileLogout.addEventListener('click', executarLogout);
  }
</script>

</body>
</html>
