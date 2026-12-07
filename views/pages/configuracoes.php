<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>Configurações</title>
  <link rel="stylesheet" href="../../css/app.css?v=<?= @filemtime(__DIR__ . '/../../css/app.css') ?>" />
  <script src="../../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../../js/app-runtime.js') ?>"></script>
  <script src="../../js/pierre-sync.js?v=<?= @filemtime(__DIR__ . '/../../js/pierre-sync.js') ?>"></script>
  <style>
    .config-section {
      margin-bottom: 1.5rem;
    }
    .config-section-title {
      font-size: 0.8rem;
      font-weight: 700;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.07em;
      margin-bottom: 0.75rem;
    }
    .config-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0.875rem 0;
      border-bottom: 1px solid var(--line-soft);
      gap: 1rem;
    }
    .config-row:last-child { border-bottom: none; }
    .config-row-label {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--text-heading);
    }
    .config-row-desc {
      font-size: 0.8rem;
      color: var(--text-muted);
      margin-top: 0.15rem;
    }
    .config-value {
      font-size: 0.875rem;
      color: var(--text-muted);
      flex-shrink: 0;
    }
    .btn-config {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 0.45rem 0.875rem;
      border-radius: var(--radius-sm);
      font-size: 0.82rem;
      font-weight: 600;
      cursor: pointer;
      border: 1.5px solid var(--border);
      background: var(--bg-input);
      color: var(--text-body);
      transition: background 0.15s, border-color 0.15s;
      flex-shrink: 0;
    }
    .btn-config:hover {
      border-color: var(--primary);
      color: var(--primary);
      background: var(--primary-light);
    }
    .btn-config.danger {
      border-color: color-mix(in srgb, var(--danger) 40%, transparent);
      color: var(--danger);
    }
    .btn-config.danger:hover {
      background: var(--danger-light);
    }
    .sync-status {
      font-size: 0.78rem;
      color: var(--text-muted);
      margin-top: 0.35rem;
    }
    .sync-status.ok   { color: var(--success); }
    .sync-status.erro { color: var(--danger); }
    .badge-conectado {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 0.2rem 0.6rem;
      border-radius: 999px;
      font-size: 0.72rem;
      font-weight: 700;
      background: var(--success-light);
      color: var(--success-text);
      border: 1px solid color-mix(in srgb, var(--success) 30%, transparent);
      margin-top: 0.35rem;
    }
    .config-row .campo { flex: 1 1 180px; }
    .cfg-senha { display: flex; flex-wrap: wrap; gap: .6rem; align-items: flex-end; padding: .25rem 0 .9rem; }
    .cfg-senha[hidden] { display: none; }
    .cfg-msg { flex-basis: 100%; font-size: .8rem; color: var(--text-muted); min-height: 1em; }
    .cfg-check { display: flex; align-items: center; gap: .75rem; min-height: 44px; cursor: pointer; }
    .cfg-check input { width: 22px; height: 22px; flex: none; accent-color: var(--primary); }
    .btn-config { min-height: 44px; text-decoration: none; }
    .config-section .sync-bancos { padding: 0; margin: 0; box-shadow: none; border: 0; }
  </style>
</head>
<body class="inner-page">

  <div class="page-header">
    <div class="page-header-left">
      <h1>Configurações</h1>
      <p>Bancos, WhatsApp, Agenda do iPhone e notificações num lugar só</p>
    </div>
  </div>

  <!-- Perfil -->
  <div class="card config-section">
    <div class="config-section-title">Perfil</div>
    <div class="config-row"><div class="config-row-label">Nome</div><span class="config-value" id="cfg-nome">—</span></div>
    <div class="config-row"><div class="config-row-label">E-mail</div><span class="config-value" id="cfg-email">—</span></div>
    <div class="config-row">
      <div>
        <div class="config-row-label">Senha de acesso</div>
        <div class="config-row-desc">Esqueceu? Na tela de login, toque em "Esqueci a senha".</div>
      </div>
      <button class="btn-config" type="button" id="btn-senha" aria-expanded="false" aria-controls="f-senha">Alterar senha</button>
    </div>
    <form class="cfg-senha" id="f-senha" hidden>
      <label class="campo">Senha atual<input class="ctrl" type="password" id="s-atual" autocomplete="current-password" required /></label>
      <label class="campo">Nova senha<input class="ctrl" type="password" id="s-nova" minlength="6" autocomplete="new-password" required /></label>
      <button class="btn-config" type="submit">Salvar</button>
      <div class="cfg-msg" id="s-msg" role="status"></div>
    </form>
  </div>

  <!-- Bancos e Pluggy -->
  <div class="card config-section">
    <div class="config-section-title">Bancos e Pluggy</div>
    <div class="sync-bancos" id="cfg-bancos" aria-live="polite"><div class="sync-status">Verificando…</div></div>
    <div class="config-row">
      <div>
        <div class="config-row-label">Conectar ou reconectar banco</div>
        <div class="config-row-desc">As conexões ficam no Meu Pluggy, que lê cada banco uma vez por dia e avisa o app quando termina.</div>
      </div>
      <a class="btn-config" href="https://meu.pluggy.ai" target="_blank" rel="noopener">Abrir Meu Pluggy</a>
    </div>
  </div>

  <!-- WhatsApp -->
  <div class="card config-section" id="sec-whats">
    <div class="config-section-title">WhatsApp</div>
    <div class="config-row">
      <div>
        <div class="config-row-label">Robô do WhatsApp</div>
        <div class="sync-status" id="whats-st">Verificando…</div>
      </div>
      <button class="btn-config" type="button" onclick="BFApp.irPara('pages/whatsapp.php')">Gerenciar</button>
    </div>
  </div>

  <!-- Agenda e iPhone -->
  <div class="card config-section">
    <div class="config-section-title">Agenda e iPhone</div>
    <div class="config-row">
      <div>
        <div class="config-row-label">Calendário do iPhone (iCloud)</div>
        <div class="sync-status" id="icloud-st">Verificando…</div>
      </div>
      <button class="btn-config" type="button" onclick="BFApp.irPara('pages/agenda.php')">Abrir Agenda</button>
    </div>
  </div>

  <!-- Notificações -->
  <div class="card config-section">
    <div class="config-section-title">Notificações no WhatsApp</div>
    <label class="config-row cfg-check">
      <input type="checkbox" data-alerta="limite" />
      <div><div class="config-row-label">Limite do cartão</div><div class="config-row-desc">Avisa quando um cartão passa de 80% e de novo em 95% do limite.</div></div>
    </label>
    <label class="config-row cfg-check">
      <input type="checkbox" data-alerta="sync" />
      <div><div class="config-row-label">Falha na leitura dos bancos</div><div class="config-row-desc">Avisa quando um banco não responde na atualização.</div></div>
    </label>
    <div class="config-row-desc" style="padding-top:.5rem">Desligado, o alerta continua no Dashboard e na Auditoria; só não vai para o WhatsApp.</div>
  </div>

  <script>
    const $ = (id) => document.getElementById(id);
    const session = JSON.parse(sessionStorage.getItem('baraofinance_session') || 'null');
    if (session) {
      $('cfg-nome').textContent  = session.name  || '—';
      $('cfg-email').textContent = session.email || '—';
    }

    function _apiBase() {
      const { origin, pathname } = window.location;
      const root = pathname
        .replace(/\/views(?:\/pages)?\/[^/]*\.(?:html|php)$/, '')
        .replace(/\/[^/]*\.(?:html|php)$/, '');
      return origin + root + '/backend/api';
    }
    function situacao(id, texto, ok) {
      $(id).textContent = texto;
      $(id).className = 'sync-status' + (ok === true ? ' ok' : ok === false ? ' erro' : '');
    }

    /* Senha */
    $('btn-senha').addEventListener('click', () => {
      const abrir = $('f-senha').hidden;
      $('f-senha').hidden = !abrir;
      $('btn-senha').setAttribute('aria-expanded', String(abrir));
      if (abrir) $('s-atual').focus();
    });
    $('f-senha').addEventListener('submit', async (e) => {
      e.preventDefault();
      const res = await fetch(_apiBase() + '/senha.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, cache: 'no-store',
        body: JSON.stringify({ acao: 'trocar', atual: $('s-atual').value, nova: $('s-nova').value }) }).then(r => r.json()).catch(() => null);
      $('s-msg').textContent = res?.message || 'Sem conexão. Tente de novo.';
      if (res?.success) { $('s-atual').value = ''; $('s-nova').value = ''; }
    });

    /* Bancos */
    PierreSync.statusBancos($('cfg-bancos'), null, { botao: true });

    /* WhatsApp */
    (async () => {
      try {
        const res = await fetch(_apiBase() + '/whatsapp.php?leve=1', { cache: 'no-store' });
        if (res.status === 403) { $('sec-whats').hidden = true; return; }   // o robô é de outra conta
        const json = await res.json();
        if (!json.success) throw new Error();
        const ok = json.data.estado === 'open';
        situacao('whats-st', ok ? 'Conectado' + (json.data.numero ? ' · ' + json.data.numero : '') : 'Desconectado: toque em Gerenciar para reconectar', ok);
      } catch (_) { situacao('whats-st', 'Não foi possível verificar.', false); }
    })();

    /* Agenda e iPhone */
    (async () => {
      try {
        const json = await (await fetch(_apiBase() + '/agenda_icloud.php', { cache: 'no-store' })).json();
        const d = json.data || {};
        if (!d.configurado) return situacao('icloud-st', 'Não configurado no servidor (Apple ID e senha de app).', false);
        if (!d.habilitado) return situacao('icloud-st', 'Desligado. Ative na Agenda.', null);
        situacao('icloud-st', 'Sincronizando com ' + (d.apple_id || 'o iCloud') + (d.ultima_sync ? ' · última vez ' + PierreSync.dataHora(d.ultima_sync) : ''), true);
      } catch (_) { situacao('icloud-st', 'Não foi possível verificar.', false); }
    })();

    /* Notificações */
    const checks = document.querySelectorAll('[data-alerta]');
    async function alertas(corpo) {
      const json = await (await fetch(_apiBase() + '/alertas.php', corpo ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corpo), cache: 'no-store' } : { cache: 'no-store' })).json();
      if (!json.success) throw new Error(json.message);
      checks.forEach((c) => { c.checked = json.data.prefs[c.dataset.alerta] !== false; });
    }
    checks.forEach((c) => c.addEventListener('change', () => alertas({ tipo: c.dataset.alerta, ligado: c.checked }).catch(() => { c.checked = !c.checked; })));
    alertas().catch(() => checks.forEach((c) => { c.disabled = true; }));
  </script>

</body>
</html>
