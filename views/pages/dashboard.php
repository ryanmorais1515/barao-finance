<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>Dashboard</title>
  <link rel="stylesheet" href="../../css/app.css?v=<?= @filemtime(__DIR__ . '/../../css/app.css') ?>" />
  <script src="../../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../../js/app-runtime.js') ?>"></script>
  <script src="../../js/finance-rules.js?v=20261003c"></script>
  <script src="../../js/pierre-sync.js?v=<?= @filemtime(__DIR__ . '/../../js/pierre-sync.js') ?>"></script>
  <style>
    .nb-summary {
      border-radius: 22px;
      margin-bottom: 0.95rem;
      position: relative;
      overflow: hidden;
    }
    .nb-summary::before {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(110deg, var(--page-accent-soft), transparent 50%);
      pointer-events: none;
    }
    .nb-summary-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 0.55rem;
      position: relative;
    }
    .nb-summary-title {
      font-size: 0.82rem;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.06em;
      font-weight: 700;
    }
    .nb-summary-value {
      font-size: 1.7rem;
      font-weight: 800;
      color: var(--text-heading);
      letter-spacing: -0.04em;
      margin-bottom: 0.7rem;
      position: relative;
    }
    .nb-metrics {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 0.55rem;
      position: relative;
    }
    .nb-metric {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 0.62rem;
    }
    .nb-metric-label {
      font-size: 0.66rem;
      font-weight: 700;
      color: var(--text-muted);
      letter-spacing: 0.05em;
      text-transform: uppercase;
      margin-bottom: 0.24rem;
    }
    .nb-metric-value {
      font-size: 0.9rem;
      color: var(--text-heading);
      font-weight: 700;
      line-height: 1.2;
    }
    .nb-actions-card {
      margin-bottom: 0.95rem;
      padding: 0.72rem;
    }
    .nb-actions {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 0.52rem;
    }
    .nb-action {
      border: 1px solid var(--border);
      background: var(--surface-2);
      border-radius: 16px;
      min-height: 78px;
      padding: 0.55rem;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      gap: 0.4rem;
      color: var(--text-body);
      font-weight: 600;
      font-size: 0.74rem;
      cursor: pointer;
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .nb-action:hover {
      transform: translateY(-1px);
      box-shadow: 0 10px 20px var(--sombra-cor);
    }
    .nb-action svg {
      width: 17px;
      height: 17px;
      color: var(--primary);
    }
    /* Limite da semana */
    .lm-editar { background: none; border: 0; color: var(--primary); font-weight: 700; font-size: .78rem; cursor: pointer; padding: .25rem 0; }
    .lm-valores { display: flex; align-items: baseline; gap: .45rem; flex-wrap: wrap; }
    .lm-de { font-size: .9rem; color: var(--text-muted); font-weight: 600; }
    .lm-barra { height: 10px; border-radius: 6px; background: var(--bg-input); overflow: hidden; margin: .7rem 0 .55rem; }
    .lm-barra i { display: block; height: 100%; width: 0; border-radius: 6px; background: var(--success); transition: width .4s; }
    .lm-barra.alerta i { background: #F5A524; }
    .lm-barra.estourou i { background: var(--danger); }
    .lm-msg { font-size: .86rem; font-weight: 600; color: var(--text-body); }
    .lm-msg.estourou { color: var(--danger-text); }
    .lm-form { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .6rem; align-items: end; margin-top: .8rem; }
    .lm-form[hidden] { display: none; }
    #ia-form { margin: .2rem 0 .8rem; }
    .lm-form .btn-sync { width: auto; min-height: 46px; }
    .lm-det { margin-top: .7rem; border-top: 1px solid var(--border); padding-top: .35rem; }
    .lm-det summary { cursor: pointer; list-style: none; display: flex; align-items: center; gap: .35rem; min-height: 40px; font-size: .82rem; font-weight: 700; color: var(--text-body); }
    .lm-det summary::-webkit-details-marker { display: none; }
    .lm-det summary::after { content: '›'; font-size: 1.1rem; transition: transform .15s; }
    .lm-det[open] summary::after { transform: rotate(90deg); }
    .lm-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .1rem .75rem; padding: .5rem 0; border-bottom: 1px solid var(--border); font-size: .84rem; }
    .lm-item .d { color: var(--text-heading); font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lm-item .v { font-weight: 700; color: var(--text-heading); white-space: nowrap; text-align: right; }
    .lm-item .m { font-size: .74rem; color: var(--text-muted); grid-column: 1 / -1; }
    .lm-h { font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--text-muted); margin: .7rem 0 .1rem; }
    .lm-nota { font-size: .76rem; color: var(--text-muted); line-height: 1.45; margin: .7rem 0 .2rem; }
    /* Conexões */
    .ag-duo { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: .9rem; margin-bottom: .9rem; }
    .ag-bloco { padding: .8rem 1rem; margin: 0; }
    .ag-topo { display: flex; justify-content: space-between; align-items: center; width: 100%; min-height: 44px; background: none; border: 0; padding: 0; cursor: pointer; font: inherit; }
    .ag-ver { font-size: .8rem; font-weight: 700; color: var(--primary); }
    .ag-linha { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: .6rem; align-items: center; padding: .5rem 0; border-top: 1px solid var(--line-soft); font-size: .85rem; }
    .ag-linha i { width: 8px; height: 8px; border-radius: 50%; background: var(--cor, var(--primary)); }
    .ag-linha span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--text-heading); font-weight: 600; }
    .ag-linha small { display: block; font-weight: 500; color: var(--text-muted); font-size: .74rem; }
    .ag-linha b { white-space: nowrap; font-size: .85rem; color: var(--text-heading); }
    .ag-linha.atrasado b { color: var(--danger-text); }
    .ag-vazio { padding: .5rem 0; font-size: .82rem; color: var(--text-muted); }
    .al-card { padding: .8rem 1rem; margin-bottom: .9rem; border-left: 4px solid var(--warning); }
    .al-linha { display: flex; flex-direction: column; gap: .1rem; padding: .5rem 0; border-top: 1px solid var(--line-soft); font-size: .82rem; color: var(--text-body); }
    .al-linha b { color: var(--warning-text); font-size: .9rem; }
    .al-linha.critico b { color: var(--danger-text); }
    .cx-card { padding: .3rem 1rem; margin-bottom: .9rem; }
    .cx-linha { display: flex; align-items: center; gap: .65rem; width: 100%; min-height: 50px; background: none; border: 0; border-bottom: 1px solid var(--border); padding: 0; font: inherit; cursor: pointer; text-align: left; }
    .cx-linha:last-child { border-bottom: 0; }
    .cx-dot { width: 10px; height: 10px; border-radius: 50%; background: var(--text-muted); flex: none; }
    .cx-dot.ok { background: #25D366; }
    .cx-dot.erro { background: var(--danger); }
    .cx-nome { font-weight: 700; color: var(--text-heading); font-size: .9rem; }
    .cx-st { margin-left: auto; font-size: .82rem; color: var(--text-muted); text-align: right; }
    .cx-st.erro { color: var(--danger-text); font-weight: 600; }
    .cx-st::after { content: ' ›'; }
    .nb-feed-card {
      border-radius: 22px;
      padding: 0.7rem;
    }
    .nb-feed-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0.2rem 0.2rem 0.6rem;
    }
    .nb-feed-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: var(--text-heading);
    }
    .nb-feed-sub {
      font-size: 0.73rem;
      color: var(--text-muted);
    }
    .nb-feed {
      display: flex;
      flex-direction: column;
      gap: 0.44rem;
    }
    .nb-feed-item {
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 0.64rem 0.72rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.7rem;
    }
    .nb-feed-left {
      min-width: 0;
      display: flex;
      align-items: center;
      gap: 0.6rem;
    }
    .nb-feed-icon {
      width: 32px;
      height: 32px;
      border-radius: 10px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      background: var(--primary-light);
      color: var(--primary);
      font-size: 0.85rem;
      font-weight: 700;
    }
    .nb-feed-icon.debit {
      background: var(--danger-light);
      color: var(--danger);
    }
    .nb-feed-text {
      min-width: 0;
    }
    .nb-feed-desc {
      font-size: 0.82rem;
      color: var(--text-heading);
      font-weight: 700;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 390px;
    }
    .nb-feed-meta {
      font-size: 0.72rem;
      color: var(--text-muted);
      margin-top: 0.12rem;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .nb-feed-value {
      font-size: 0.84rem;
      font-weight: 700;
      white-space: nowrap;
    }
    .nb-feed-value.credit { color: var(--success); }
    .nb-feed-value.debit { color: var(--danger); }
    @media (max-width: 760px) {
      .nb-summary-value {
        font-size: 1.45rem;
      }
      .nb-metrics {
        grid-template-columns: 1fr;
      }
      .nb-actions {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
      .nb-feed-desc {
        max-width: 200px;
      }
    }
  </style>
</head>
<body class="inner-page">

  <!-- ── Cabeçalho da página ── -->
  <div class="page-header">
    <div class="page-header-left">
      <h1>Dashboard</h1>
      <p id="saudacao">Bem-vindo de volta</p>
    </div>
    <div class="page-header-actions">
      <span id="data-hoje" style="font-size:0.82rem; color:var(--text-muted);"></span>
      <button class="btn-sync secondary" id="btn-sync-dash"
        onclick="PierreSync.atualizar(recarregarTudo, this)">↻ Atualizar</button>
    </div>
  </div>

  <!-- Limite da semana -->
  <div class="card nb-summary" id="card-limite">
    <div class="nb-summary-top">
      <span class="nb-summary-title">Limite da semana</span>
      <button type="button" class="lm-editar" id="lm-editar">Alterar limite</button>
    </div>
    <div class="lm-valores"><span class="nb-summary-value" id="lm-gasto">R$ —</span><span class="lm-de" id="lm-de"></span></div>
    <div class="lm-barra" role="progressbar" aria-labelledby="lm-msg" aria-valuemin="0" id="lm-barra"><i id="lm-fill"></i></div>
    <div class="lm-msg" id="lm-msg">Calculando…</div>
    <form class="lm-form" id="lm-form" hidden>
      <label class="campo">Limite por semana (R$)<input class="ctrl" id="lm-valor" type="number" min="1" step="1" inputmode="numeric" required /></label>
      <button type="submit" class="btn-sync">Salvar</button>
    </form>
    <details class="lm-det">
      <summary>O que entrou na conta</summary>
      <div id="lm-itens"></div>
      <p class="lm-nota">Conta de segunda a domingo. Fica fora: pagamento de fatura, contas pagas (boletos e contas fixas), custos do banco (anuidade, tarifas, juros, IOF, seguros), transferência entre suas contas, parcelas de empréstimo, assinaturas e compras parceladas de outra pessoa. Combustível é dividido em 4 semanas.</p>
    </details>
  </div>

  <!-- Cartões a partir de 80% do limite -->
  <div class="card al-card" id="alerta-limites" role="status" hidden></div>

  <!-- Hoje (agenda pessoal) e A vencer (agenda financeira, status de Pagamentos do Mês) -->
  <div class="ag-duo">
    <div class="card ag-bloco">
      <button type="button" class="ag-topo" onclick="abrirAgenda('pessoal')"><span class="nb-summary-title">Hoje</span><span class="ag-ver">Agenda ›</span></button>
      <div id="ag-hoje" aria-live="polite"><div class="ag-vazio">Carregando…</div></div>
    </div>
    <div class="card ag-bloco">
      <button type="button" class="ag-topo" onclick="abrirAgenda('financeiro')"><span class="nb-summary-title">A vencer em 7 dias</span><span class="ag-ver" id="ag-total"></span></button>
      <div id="ag-vencer" aria-live="polite"><div class="ag-vazio">Carregando…</div></div>
    </div>
  </div>

  <!-- Conexões -->
  <div class="card cx-card">
    <button type="button" class="cx-linha" id="cx-whats" onclick="abrirPagina('pages/whatsapp.php')">
      <span class="cx-dot" id="cx-whats-dot"></span><span class="cx-nome">WhatsApp</span><span class="cx-st" id="cx-whats-st">verificando…</span>
    </button>
    <button type="button" class="cx-linha" id="cx-bancos" onclick="abrirPagina('pages/contas.php')">
      <span class="cx-dot" id="cx-bancos-dot"></span><span class="cx-nome">Bancos</span><span class="cx-st" id="cx-bancos-st">verificando…</span>
    </button>
    <button type="button" class="cx-linha" id="cx-alfred" onclick="window.top.location.href = new URL('../alfred.php', location.href).href">
      <span class="cx-dot" id="cx-alfred-dot"></span><span class="cx-nome">Alfred</span><span class="cx-st" id="cx-alfred-st">verificando…</span>
    </button>
    <div id="cx-ia"></div>
    <form class="lm-form" id="ia-form" hidden>
      <label class="campo"><span id="ia-rotulo">Saldo atual (US$)</span><input class="ctrl" id="ia-valor" type="number" min="0" step="0.01" inputmode="decimal" required /></label>
      <button type="submit" class="btn-sync">Salvar</button>
    </form>
  </div>

  <!-- Resumo da semana -->
  <div class="card nb-summary">
    <div class="nb-summary-top">
      <span class="nb-summary-title">Resumo da semana</span>
      <span id="periodo-semana" class="nb-feed-sub"></span>
    </div>
    <div class="nb-metrics">
      <div class="nb-metric">
        <div class="nb-metric-label">Entradas</div>
        <div class="nb-metric-value" id="receitas-sem">R$ —</div>
      </div>
      <div class="nb-metric">
        <div class="nb-metric-label">Saídas</div>
        <div class="nb-metric-value" id="despesas-sem">R$ —</div>
      </div>
      <div class="nb-metric">
        <div class="nb-metric-label">Saldo</div>
        <div class="nb-metric-value" id="saldo-sem">R$ —</div>
      </div>
    </div>
  </div>

  <div class="card nb-feed-card" id="dash-feed-card">
    <div class="nb-feed-header">
      <div class="nb-feed-title">Últimas transações</div>
      <div class="nb-feed-sub" id="feed-sub">segunda a domingo</div>
    </div>
    <div id="dash-feed" class="nb-feed">
      <div class="empty-state" style="padding:1.4rem 1rem;">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="1" x2="12" y2="23"/>
          <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
        </svg>
        <p>Nenhuma transação registrada ainda.</p>
      </div>
    </div>
  </div>

  <script>
    // Saudação com horário
    const hora = new Date().getHours();
    const saudacoes = [
      [0,  'Boa madrugada'],
      [5,  'Bom dia'],
      [12, 'Boa tarde'],
      [18, 'Boa noite'],
    ];
    const saudacao = saudacoes.reduce((acc, [h, s]) => hora >= h ? s : acc, 'Olá');
    const session = JSON.parse(sessionStorage.getItem('baraofinance_session') || 'null');
    const nome    = session?.name?.split(' ')[0] || '';
    document.getElementById('saudacao').textContent = nome
      ? `${saudacao}, ${nome}!`
      : `${saudacao}!`;

    // Data atual
    const hoje = new Date();
    document.getElementById('data-hoje').textContent = hoje.toLocaleDateString('pt-BR', {
      weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
    });

    // Semana atual: segunda a domingo.
    const isoLocal = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const segunda = new Date(hoje.getFullYear(), hoje.getMonth(), hoje.getDate() - ((hoje.getDay() + 6) % 7));
    const domingo = new Date(segunda.getFullYear(), segunda.getMonth(), segunda.getDate() + 6);
    const diaMes = (d) => d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
    document.getElementById('periodo-semana').textContent = `${diaMes(segunda)} a ${diaMes(domingo)}`;

    // ── Helpers ──────────────────────────────────────────────────
    function formatBRL(v) {
      return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v);
    }
    function formatData(d) {
      if (!d) return '—';
      const raw = String(d).trim();
      const iso = raw.match(/^(\d{4})-(\d{2})-(\d{2})/);
      if (iso) {
        return `${iso[3]}/${iso[2]}/${iso[1]}`;
      }

      const dt = new Date(raw);
      if (!Number.isNaN(dt.getTime())) {
        return dt.toLocaleDateString('pt-BR');
      }

      return '—';
    }
    function abreviarTexto(texto, limite = 28) {
      const t = String(texto || '—');
      return t.length > limite ? t.slice(0, limite - 1) + '…' : t;
    }
    function _apiBase() {
      const { origin, pathname } = window.location;
      const root = pathname
        .replace(/\/views(?:\/pages)?\/[^/]*\.(?:html|php)$/, '')
        .replace(/\/[^/]*\.(?:html|php)$/, '');
      return origin + root + '/backend/api';
    }

    const abrirPagina = (page) => BFApp.irPara(page);
    function abrirAgenda(modo) {
      localStorage.setItem('bf_agenda_modo', modo);
      abrirPagina('pages/agenda.php');
    }

    async function carregarAgenda() {
      const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
      const hoje = new Date(), fim = new Date(hoje.getFullYear(), hoje.getMonth(), hoje.getDate() + 7);
      const boxH = document.getElementById('ag-hoje'), boxV = document.getElementById('ag-vencer');
      try {
        const res = await fetch(_apiBase() + `/agenda.php?inicio=${iso(hoje)}&fim=${iso(fim)}`, { cache: 'no-store' });
        const json = await res.json();
        if (!json.success) throw new Error();
        const itens = json.data.itens || [];
        const COR = { compromisso: '#4f85ed', lembrete: '#e0a030', tarefa: '#33b178' };
        const linha = (cor, titulo, sub, valor, cls) => {
          const l = elx('div', 'ag-linha' + (cls ? ' ' + cls : ''));
          const i = elx('i'); i.style.setProperty('--cor', cor);
          const t = elx('span', null, titulo); t.appendChild(elx('small', null, sub));
          l.append(i, t, elx('b', null, valor));
          return l;
        };
        const pessoais = itens.filter((i) => i.tipo !== 'vencimento' && i.data === iso(hoje) && !i.concluido);
        boxH.textContent = '';
        if (!pessoais.length) boxH.appendChild(elx('div', 'ag-vazio', 'Nada marcado para hoje.'));
        pessoais.forEach((i) => boxH.appendChild(linha(COR[i.tipo] || COR.compromisso, i.titulo, i.tipo, i.hora || 'dia todo')));

        // Só o que falta pagar (atrasado primeiro): a fonte é Pagamentos do Mês, então o que foi pago não aparece.
        const venc = itens.filter((i) => i.status === 'a_pagar' || i.status === 'atrasado')
          .sort((a, b) => (a.status === 'atrasado' ? 0 : 1) - (b.status === 'atrasado' ? 0 : 1) || a.data.localeCompare(b.data));
        boxV.textContent = '';
        document.getElementById('ag-total').textContent = venc.length ? formatBRL(venc.reduce((t, i) => t + i.valor, 0)) + ' ›' : 'Agenda ›';
        if (!venc.length) boxV.appendChild(elx('div', 'ag-vazio', 'Nada a pagar nos próximos 7 dias.'));
        venc.forEach((i) => boxV.appendChild(linha('var(--danger)', i.titulo,
          (i.status === 'atrasado' ? 'atrasado · venceu ' : 'vence ') + formatData(i.data).slice(0, 5), formatBRL(i.valor), i.status)));
      } catch (_) {
        boxH.replaceChildren(elx('div', 'ag-vazio', 'Não foi possível carregar a agenda.'));
        boxV.replaceChildren(elx('div', 'ag-vazio', 'Não foi possível carregar os vencimentos.'));
      }
    }

    // ── Limite da semana ─────────────────────────────────────────
    const elx = (tag, cls, txt) => { const e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; };

    function desenharLimite(s) {
      document.getElementById('lm-gasto').textContent = formatBRL(s.gasto);
      document.getElementById('lm-de').textContent = 'de ' + formatBRL(s.limite);
      const pct = s.limite > 0 ? s.gasto / s.limite : 0;
      const barra = document.getElementById('lm-barra');
      barra.className = 'lm-barra' + (pct > 1 ? ' estourou' : pct >= 0.8 ? ' alerta' : '');
      barra.setAttribute('aria-valuemax', s.limite);
      barra.setAttribute('aria-valuenow', Math.min(s.gasto, s.limite));
      document.getElementById('lm-fill').style.width = Math.min(100, Math.round(pct * 100)) + '%';
      const msg = document.getElementById('lm-msg');
      const dias = s.dias_restantes === 1 ? 'hoje (último dia)' : `${s.dias_restantes} dias, até domingo`;
      if (s.restante < 0) { msg.className = 'lm-msg estourou'; msg.textContent = `Passou ${formatBRL(-s.restante)} do limite desta semana.`; }
      else { msg.className = 'lm-msg'; msg.textContent = `Restam ${formatBRL(s.restante)} para ${dias}` + (s.dias_restantes > 1 ? ` · ${formatBRL(s.por_dia)} por dia.` : '.'); }

      const box = document.getElementById('lm-itens');
      box.replaceChildren();
      const linha = (desc, valor, meta) => { const r = elx('div', 'lm-item'); r.append(elx('div', 'd', desc), elx('div', 'v', formatBRL(valor)), elx('div', 'm', meta)); box.appendChild(r); };
      if (s.itens.length) {
        box.appendChild(elx('div', 'lm-h', `Gastos da semana · ${formatBRL(s.gasto_normal)}`));
        s.itens.forEach((i) => linha(i.descricao, i.valor, `${formatData(i.data).slice(0, 5)} · ${i.categoria || 'Sem categoria'}`));
      }
      if (s.diluidos.length) {
        box.appendChild(elx('div', 'lm-h', `Combustível diluído · ${formatBRL(s.gasto_diluido)}`));
        s.diluidos.forEach((i) => linha(i.descricao, i.nesta_semana, `${formatData(i.data).slice(0, 5)} · ${formatBRL(i.valor)} ÷ ${s.semanas_diluir} · parte ${i.parte}`));
      }
      if (!s.itens.length && !s.diluidos.length) box.appendChild(elx('div', 'lm-nota', 'Nenhum gasto nesta semana ainda.'));
    }

    function desenharBancos(bancos) {
      const ruins = bancos.filter((b) => b.status !== 'ok');
      const falhou = bancos.some((b) => b.status === 'falhou');
      const st = document.getElementById('cx-bancos-st');
      document.getElementById('cx-bancos-dot').className = 'cx-dot ' + (bancos.length && !ruins.length ? 'ok' : 'erro');
      st.className = 'cx-st' + (ruins.length ? ' erro' : '');
      // Leitura mais antiga entre os bancos: é ela que diz até quando os números estão certos.
      const leituras = bancos.map((b) => b.lido_em).filter(Boolean).sort();
      st.textContent = !bancos.length ? 'nenhum conectado'
        : ruins.length ? ruins.map((b) => `${b.banco} ${b.status}`).join(', ')
        : `${bancos.length} ok · lido ${PierreSync.dataHora(leituras[0])}`;
    }

    function desenharLimites(limites) {
      const box = document.getElementById('alerta-limites');
      box.textContent = '';
      box.hidden = !limites.length;
      if (!limites.length) return;
      box.appendChild(elx('div', 'nb-summary-title', 'Cartões perto do limite'));
      limites.forEach((c) => {
        const pct = Math.floor(c.usado / c.limite * 100);
        const li = elx('div', 'al-linha' + (c.faixa >= 95 ? ' critico' : ''));
        li.append(elx('b', null, `${c.nome} · ${pct}%`),
          elx('span', null, `Usado ${formatBRL(c.usado)} de ${formatBRL(c.limite)} · resta ${formatBRL(Math.max(0, c.limite - c.usado))}`));
        box.appendChild(li);
      });
    }

    async function carregarPainel() {
      try {
        const res = await fetch(_apiBase() + '/painel.php', { cache: 'no-store' });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        desenharLimite(json.data.semana);
        desenharBancos(json.data.bancos);
        desenharLimites(json.data.limites || []);
      } catch (e) {
        document.getElementById('lm-msg').textContent = 'Não foi possível calcular a semana.';
      }
    }

    async function carregarWhats() {
      const st = document.getElementById('cx-whats-st'), dot = document.getElementById('cx-whats-dot');
      try {
        const res = await fetch(_apiBase() + '/whatsapp.php?leve=1', { cache: 'no-store' });
        if (res.status === 403) { document.getElementById('cx-whats').hidden = true; return; }   // robô não é desta conta
        const json = await res.json();
        if (!json.success) throw new Error();
        const ok = json.data.estado === 'open';
        dot.className = 'cx-dot ' + (ok ? 'ok' : 'erro');
        st.className = 'cx-st' + (ok ? '' : ' erro');
        st.textContent = ok ? 'conectado' : !json.data.servidor_ok ? 'servidor fora do ar' : 'desconectado';
      } catch (_) {
        dot.className = 'cx-dot erro'; st.className = 'cx-st erro'; st.textContent = 'não foi possível verificar';
      }
    }

    // Alfred (Mac): online se mandou sinal nos últimos 3 min.
    async function carregarAlfred() {
      const st = document.getElementById('cx-alfred-st'), dot = document.getElementById('cx-alfred-dot');
      try {
        const res = await fetch(_apiBase() + '/alfred_painel.php?acao=saude', { cache: 'no-store' });
        if (res.status === 403) { document.getElementById('cx-alfred').hidden = true; return; }   // Alfred não é desta conta
        const json = await res.json();
        if (!json.success) throw new Error();
        const { online, visto_ha_s: s } = json.data;
        const ha = s < 3600 ? Math.max(1, Math.floor(s / 60)) + ' min' : s < 86400 ? Math.floor(s / 3600) + ' h' : Math.floor(s / 86400) + ' dias';
        dot.className = 'cx-dot ' + (online ? 'ok' : 'erro');
        st.className = 'cx-st' + (online ? '' : ' erro');
        st.textContent = online ? 'online' : s == null ? 'nunca conectou' : 'offline há ' + ha;
      } catch (_) {
        dot.className = 'cx-dot erro'; st.className = 'cx-st erro'; st.textContent = 'não foi possível verificar';
      }
    }

    // Créditos de IA: o saldo é o informado na recarga menos o gasto lido das APIs de custo (com atraso de horas).
    let iaProv = null;
    async function carregarIa(dados) {
      const box = document.getElementById('cx-ia');
      try {
        if (!dados) {
          const res = await fetch(_apiBase() + '/creditos_ia.php', { cache: 'no-store' });
          if (res.status === 403) return;   // chaves de IA não são desta conta
          const json = await res.json();
          if (!json.success) throw new Error();
          dados = json.data;
        }
        box.innerHTML = '';
        for (const p of dados.provedores) {
          const baixo = p.esgotado || (p.restante !== null && p.restante < dados.alerta_usd);
          const usd = v => 'US$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
          const txt = p.esgotado ? 'acabou — recarregue'
            : p.restante !== null ? (p.mede_gasto ? '≈ ' : '') + usd(p.restante) + (p.mede_gasto ? ' restantes' : ' informados')
            : 'informe o saldo';
          const b = document.createElement('button');
          b.type = 'button'; b.className = 'cx-linha';
          b.title = p.mede_gasto ? 'Gasto desde a recarga: ' + usd(p.gasto) + (p.conferido_ate ? ' (conferido até ' + new Date(p.conferido_ate).toLocaleString('pt-BR') + ')' : '') : 'Toque para informar o saldo depois de recarregar';
          b.innerHTML = '<span class="cx-dot ' + (baixo ? 'erro' : p.restante !== null ? 'ok' : '') + '"></span><span class="cx-nome"></span><span class="cx-st' + (baixo ? ' erro' : '') + '"></span>';
          b.querySelector('.cx-nome').textContent = p.nome;
          b.querySelector('.cx-st').textContent = txt;
          b.addEventListener('click', () => {
            const f = document.getElementById('ia-form');
            f.hidden = iaProv === p.provedor && !f.hidden;
            iaProv = p.provedor;
            document.getElementById('ia-rotulo').textContent = 'Saldo atual na ' + p.nome + ' (US$)';
            if (!f.hidden) document.getElementById('ia-valor').focus();
          });
          box.appendChild(b);
        }
      } catch (_) { box.innerHTML = ''; }
    }
    document.getElementById('ia-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const res = await fetch(_apiBase() + '/creditos_ia.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ provedor: iaProv, saldo: document.getElementById('ia-valor').value }),
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        e.target.hidden = true; e.target.reset();
        carregarIa(json.data);
      } catch (err) { alert(err.message || 'Não foi possível salvar.'); }
    });

    document.getElementById('lm-editar').addEventListener('click', () => {
      const f = document.getElementById('lm-form');
      f.hidden = !f.hidden;
      if (!f.hidden) { document.getElementById('lm-valor').value = Math.round(parseFloat(String(document.getElementById('lm-de').textContent).replace(/[^\d,]/g, '').replace(',', '.')) || 250); document.getElementById('lm-valor').focus(); }
    });
    document.getElementById('lm-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const res = await fetch(_apiBase() + '/painel.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ limite: parseFloat(document.getElementById('lm-valor').value) }) });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        document.getElementById('lm-form').hidden = true;
        desenharLimite(json.data.semana);
      } catch (err) { alert(err.message || 'Não foi possível salvar.'); }
    });

    // ── Transações: resumo da semana e últimas do feed (30 dias) ─────────
    async function carregarTransacoes() {
      // Só o necessário: a semana (resumo) ou os últimos 7 dias (6 transações do feed), o que começar antes.
      const seteDias = new Date(hoje.getFullYear(), hoje.getMonth(), hoje.getDate() - 7);
      const inicio = isoLocal(seteDias < segunda ? seteDias : segunda);
      const fim    = isoLocal(domingo);

      try {
        const res  = await fetch(_apiBase() + `/pierre/transacoes.php?startDate=${inicio}&endDate=${fim}`, { cache: 'no-store' });
        const json = await res.json();
        if (!json.success) return;

        const txs      = BFFinance.ordenarRecentes(json.data.transacoes || []);
        // Semana: ignora pagamento de fatura, aplicações e transferências entre contas próprias.
        const daSemana = txs.filter((t) => String(t.date).slice(0, 10) >= isoLocal(segunda));
        const { receitas, despesas } = BFFinance.totais(daSemana);
        document.getElementById('receitas-sem').textContent = formatBRL(receitas);
        document.getElementById('despesas-sem').textContent = formatBRL(despesas);
        const liquido = receitas - despesas;
        const el = document.getElementById('saldo-sem');
        el.textContent = (liquido < 0 ? '−' : '') + formatBRL(Math.abs(liquido));
        el.className   = 'nb-metric-value ' + (liquido >= 0 ? 'positivo' : 'negativo');

        // ── Feed: tudo o que entrou e saiu nesta semana (sem parcela que o banco só projeta) ──
        const ultimas = txs.filter((t) => !(t.credit_card_data && t.credit_card_data.installmentNumber > 1 && t._fonte === 'pluggy' && !t.credit_card_data.billPostDate)).slice(0, 6);
        document.getElementById('feed-sub').textContent = 'as 6 mais recentes';
        const feed = document.getElementById('dash-feed');

        if (feed) {
          feed.innerHTML = '';

          if (ultimas.length === 0) {
            feed.innerHTML = `
              <div class="empty-state" style="padding:1.4rem 1rem;">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                  <line x1="12" y1="1" x2="12" y2="23"/>
                  <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                </svg>
                <p>Nenhuma transação recente.</p>
              </div>
            `;
            return;
          }

          ultimas.forEach((tx) => {
            const tipo  = tx.type || (tx.amount >= 0 ? 'CREDIT' : 'DEBIT');
            const sinal = tipo === 'CREDIT' ? '+' : '-';
            const isCredit = tipo === 'CREDIT';
            const item = document.createElement('div');
            item.className = 'nb-feed-item';
            item.innerHTML = `
              <div class="nb-feed-left">
                <span class="nb-feed-icon ${isCredit ? '' : 'debit'}">${isCredit ? '+' : '-'}</span>
                <div class="nb-feed-text">
                  <div class="nb-feed-desc">${abreviarTexto(tx.description || 'Transação')}</div>
                  <div class="nb-feed-meta">${BFFinance.formatarDataHora(tx.date)} · ${tx.category || 'Sem categoria'} · ${tx.account_name || 'Conta'}</div>
                </div>
              </div>
              <div class="nb-feed-value ${isCredit ? 'credit' : 'debit'}">${sinal} ${formatBRL(Math.abs(tx.amount))}</div>
            `;
            feed.appendChild(item);
          });
        }
      } catch (_) {}
    }

    function recarregarTudo() {
      return Promise.all([carregarTransacoes(), carregarPainel(), carregarAgenda(), carregarWhats(), carregarAlfred(), carregarIa()]);
    }

    // Última sincronização com mais de 1 h: atualiza sozinho em segundo plano e redesenha.
    recarregarTudo().then(() => PierreSync.seVelho(recarregarTudo));
  </script>

</body>
</html>
