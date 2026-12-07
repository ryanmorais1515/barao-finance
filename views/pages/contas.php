<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>Contas</title>
  <link rel="stylesheet" href="../../css/app.css?v=<?= @filemtime(__DIR__ . '/../../css/app.css') ?>" />
  <script src="../../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../../js/app-runtime.js') ?>"></script>
  <script src="../../js/pierre-sync.js?v=<?= @filemtime(__DIR__ . '/../../js/pierre-sync.js') ?>"></script>
  <script src="../../js/finance-rules.js?v=<?= @filemtime(__DIR__ . '/../../js/finance-rules.js') ?>"></script>
  <style>
    .contas-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
      gap: 1rem;
    }
    .conta-card {
      background: var(--bg-card);
      border: 1.5px solid var(--border);
      border-radius: var(--radius-md);
      box-shadow: var(--shadow-card);
      padding: 1.25rem;
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
    }
    .conta-card-header {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .conta-icon {
      width: 40px; height: 40px;
      border-radius: 10px;
      background: var(--primary-light);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--primary);
      flex-shrink: 0;
    }
    .conta-icon svg { width: 20px; height: 20px; }
    .institution-logo {
      width: 24px;
      height: 24px;
      object-fit: contain;
      border-radius: 6px;
      background: #fff;
      padding: 1px;
      border: 1px solid rgba(255,255,255,0.45);
    }
    .conta-banco { font-size: 0.9rem; font-weight: 700; color: var(--text-heading); }
    .conta-tipo  { font-size: 0.75rem; color: var(--text-muted); }
    .conta-saldo-label { font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; }
    .conta-saldo-valor { font-size: 1.35rem; font-weight: 700; color: var(--text-heading); }
    .conta-atualizado { font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; }
    .conta-atualizado.parada { color: var(--warning-text); background: var(--warning-light); padding: 6px 8px; border-radius: 6px; }
    /* Agência e conta numa linha própria, com a largura do card: nunca quebra no meio do número */
    .conta-numero { font-size: 0.78rem; color: var(--text-muted); font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .empty-contas {
      display: flex; flex-direction: column;
      align-items: center; justify-content: center;
      padding: 3.5rem 1rem; gap: 0.625rem;
      color: var(--text-muted); text-align: center;
    }
    .empty-contas svg { width: 52px; height: 52px; opacity: 0.3; margin-bottom: 0.25rem; }
    .empty-contas p { font-size: 0.875rem; margin: 0; max-width: 300px; }
    .empty-contas strong { color: var(--text-heading); font-size: 0.95rem; }
    .loading-state { display: flex; align-items: center; gap: 8px; color: var(--text-muted); font-size: 0.875rem; padding: 2rem; }
    .spinner { width: 18px; height: 18px; border: 2px solid var(--border); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.7s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }
    .conta-card { cursor: pointer; transition: border-color .15s, box-shadow .15s; gap: .7rem; padding: 1rem 1.1rem; }
    .ct-top { display: flex; align-items: center; gap: .7rem; }
    .ct-top .nomes { flex: 1; min-width: 0; }
    .ct-saldo { text-align: right; white-space: nowrap; }
    .ct-saldo b { display: block; font-size: 1.2rem; font-weight: 800; color: var(--text-heading); }
    .ct-saldo b.neg { color: var(--danger); }
    .ct-saldo small { font-size: .68rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em; font-weight: 700; }
    .ct-rodape { display: flex; justify-content: space-between; align-items: center; gap: .6rem; }
    .ct-rodape .conta-atualizado { margin-top: 0; }
    .ct-resumo { margin-bottom: 1rem; padding: 1rem 1.1rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
    .ct-resumo small { display: block; font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--text-muted); }
    .ct-resumo b { font-size: 1.5rem; font-weight: 800; color: var(--text-heading); }
    .ct-resumo span { font-size: .8rem; color: var(--text-muted); text-align: right; }
    @media (max-width: 640px) { .contas-grid { gap: .75rem; } }
    .conta-card:hover { border-color: var(--primary); }
    .conta-ver { align-self: flex-start; background: none; border: 0; padding: .3rem 0; color: var(--primary); font-weight: 700; font-size: .82rem !important; cursor: pointer; white-space: nowrap; }
    /* Movimentações da conta */
    .mv-overlay { position: fixed; inset: 0; z-index: 50; display: none; align-items: center; justify-content: center; background: var(--overlay); padding: 1rem; }
    .mv-overlay.open { display: flex; }
    .mv-sheet { width: 100%; max-width: 680px; max-height: 92vh; overflow-y: auto; background: var(--bg-card); border: 1px solid var(--border); border-radius: 20px; box-shadow: 0 22px 44px var(--sombra-cor); padding: 1.1rem; }
    .mv-head { display: flex; justify-content: space-between; align-items: flex-start; gap: .6rem; margin-bottom: .8rem; }
    .mv-title { font-size: 1rem; font-weight: 800; color: var(--text-heading); }
    .mv-sub { font-size: .76rem; color: var(--text-muted); margin-top: .15rem; }
    .mv-close { width: 40px; height: 40px; border-radius: 12px; border: 1.5px solid var(--border); background: var(--bg-input); color: var(--text-body); font-size: 1.1rem; cursor: pointer; flex: none; }
    .mv-filtros { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .6rem; margin-bottom: .8rem; }
    .mv-filtros .inteiro { grid-column: 1 / -1; }
    .mv-filtros [hidden] { display: none; }
    .mv-seg { display: grid; grid-template-columns: repeat(3, 1fr); gap: .3rem; padding: .25rem; margin-bottom: .8rem; border-radius: 12px; background: var(--bg-input); border: 1px solid var(--border); }
    .mv-seg button { min-height: 36px; border: none; border-radius: 9px; background: transparent; color: var(--text-muted); font-weight: 700; font-size: .84rem; cursor: pointer; }
    .mv-seg button[aria-pressed="true"] { background: var(--primary); color: #fff; }
    .mv-sum { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; margin-bottom: .8rem; }
    .mv-sum div { background: var(--bg-input); border: 1px solid var(--border); border-radius: 12px; padding: .55rem .65rem; }
    .mv-sum small { display: block; font-size: .62rem; text-transform: uppercase; letter-spacing: .06em; color: var(--text-muted); font-weight: 700; }
    .mv-sum b { font-size: .92rem; color: var(--text-heading); }
    .mv-dia { margin: .8rem 0 .2rem; font-size: .72rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: var(--text-muted); }
    .mv-item { display: flex; align-items: center; gap: .7rem; padding: .55rem 0; border-bottom: 1px solid var(--border); }
    .mv-item-main { flex: 1; min-width: 0; }
    .mv-item-desc { font-size: .88rem; font-weight: 600; color: var(--text-heading); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mv-item-cat { font-size: .72rem; color: var(--text-muted); }
    .mv-item-val { font-size: .88rem; font-weight: 800; color: var(--text-heading); white-space: nowrap; }
    .mv-item-val.entrada { color: var(--success); }
    .mv-catl { display: grid; grid-template-columns: minmax(0, 9rem) 1fr auto; align-items: center; gap: .6rem; width: 100%; padding: .4rem 0; border: 0; background: none; font: inherit; font-size: .82rem; color: var(--text-body); cursor: pointer; text-align: left; }
    .mv-catl b { color: var(--text-heading); white-space: nowrap; }
    .mv-catn { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mv-catbar { height: 8px; border-radius: 4px; background: var(--bg-input); overflow: hidden; }
    .mv-catbar i { display: block; height: 100%; border-radius: 4px; background: var(--danger); opacity: .7; }
    .mv-vazio { padding: 1.5rem .2rem; color: var(--text-muted); font-size: .86rem; text-align: center; }
    @media (max-width: 640px) {
      .mv-overlay { align-items: flex-end; padding: 0; }
      .mv-sheet { max-width: none; border-radius: 22px 22px 0 0; }
    }
  </style>
</head>
<body class="inner-page">

  <div class="page-header">
    <div class="page-header-left">
      <h1>Contas</h1>
      <p>Suas contas bancárias conectadas</p>
    </div>
    <div class="page-header-actions">
      <button class="btn-sync secondary" id="btn-sync" onclick="PierreSync.atualizar(carregarContas, this, { escopo: 'contas' }).then(statusBancos)">↻ Atualizar</button>
    </div>
  </div>

  <div class="card sync-bancos" id="sync-bancos" aria-live="polite" hidden></div>

  <div id="loading" class="card loading-state">
    <div class="spinner"></div>
    Carregando contas...
  </div>

  <div class="card ct-resumo" id="ct-resumo" style="display:none"><div><small>Saldo nas contas</small><b id="ct-total">—</b></div><span id="ct-qtd"></span></div>
  <div class="contas-grid" id="contas-grid" style="display:none"></div>

  <div class="card empty-contas" id="contas-empty" style="display:none">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
      <rect x="2" y="5" width="20" height="14" rx="2"/>
      <line x1="2" y1="10" x2="22" y2="10"/>
    </svg>
    <strong>Nenhuma conta bancária encontrada</strong>
    <p>Conecte seus bancos no <strong>Meu Pluggy</strong> para ver os saldos aqui.</p>
  </div>

  <div class="card empty-contas" id="contas-erro" style="display:none">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
    </svg>
    <strong>Erro ao carregar contas</strong>
    <p id="contas-erro-msg">Não foi possível carregar as contas.</p>
  </div>

  <div class="mv-overlay" id="mv-overlay">
    <div class="mv-sheet" role="dialog" aria-modal="true" aria-labelledby="mv-title">
      <div class="mv-head">
        <div>
          <div class="mv-title" id="mv-title">Movimentações</div>
          <div class="mv-sub" id="mv-sub"></div>
        </div>
        <button type="button" class="mv-close" id="mv-close" aria-label="Fechar">✕</button>
      </div>
      <div class="mv-filtros">
        <input class="ctrl inteiro" type="search" id="mv-busca" placeholder="Buscar por nome, PIX, loja…" aria-label="Buscar" />
        <label class="campo">Período<select class="ctrl" id="mv-periodo"></select></label>
        <label class="campo">Para o que foi<select class="ctrl" id="mv-cat"><option value="">Todas</option></select></label>
        <label class="campo" id="mv-de-l" hidden>De<input class="ctrl" type="date" id="mv-de" /></label>
        <label class="campo" id="mv-ate-l" hidden>Até<input class="ctrl" type="date" id="mv-ate" /></label>
      </div>
      <div class="mv-seg" role="group" aria-label="Tipo de movimentação">
        <button type="button" data-tipo="" aria-pressed="true">Todas</button>
        <button type="button" data-tipo="receita" aria-pressed="false">Entradas</button>
        <button type="button" data-tipo="despesa" aria-pressed="false">Saídas</button>
      </div>
      <div class="mv-sum" id="mv-sum"></div>
      <div id="mv-lista" aria-live="polite"></div>
    </div>
  </div>

  <script>
    const SUBTIPOS = { CHECKING_ACCOUNT: 'Conta Corrente', SAVINGS_ACCOUNT: 'Conta Poupança', PAYMENT_ACCOUNT: 'Conta Pagamento' };

    function formatBRL(v) {
      return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v);
    }

    function _apiBase() {
      const { origin, pathname } = window.location;
      const root = pathname
        .replace(/\/views(?:\/pages)?\/[^/]*\.(?:html|php)$/, '')
        .replace(/\/[^/]*\.(?:html|php)$/, '');
      return origin + root + '/backend/api';
    }

    function logoInstituicao(c) {
      return c.connectorImageUrl || c.institution?.imageUrl || '';
    }

    async function carregarContas() {
      document.getElementById('loading').style.display = 'flex';
      document.getElementById('contas-grid').style.display = 'none';
      document.getElementById('contas-empty').style.display = 'none';
      document.getElementById('contas-erro').style.display = 'none';

      try {
        const res  = await fetch(_apiBase() + '/pierre/contas.php?tipo=BANK', { cache: 'no-store' });
        const json = await res.json();
        document.getElementById('loading').style.display = 'none';

        if (!json.success) {
          document.getElementById('contas-erro-msg').textContent = json.message || 'Erro desconhecido.';
          document.getElementById('contas-erro').style.display = 'flex';
          return;
        }

        const contas = json.data.contas || [];
        if (contas.length === 0) {
          document.getElementById('contas-empty').style.display = 'flex';
          return;
        }

        const grid = document.getElementById('contas-grid');
        grid.innerHTML = '';
        contas.forEach(c => {
          const subtipo = SUBTIPOS[c.accountSubtype] || c.accountSubtype || '';
          const saldo   = formatBRL(c.accountBalance ?? 0);
          // "033/3348/00002046262-4" = banco/agência/conta → "Ag. 3348 · Conta 00002046262-4"
          const numero  = (() => {
            const tn = String(c.bankData?.transferNumber || '');
            const p = tn.split('/');
            return p.length === 3 ? `Ag. ${p[1]} · Conta ${p[2]}` : (tn ? `Conta ${tn}` : '');
          })();
          const logo    = logoInstituicao(c);
          // Data em que o banco atualizou no Meu Pluggy. Conexão parada = saldo antigo, não o atual.
          const atualizadoEm = new Date(c.itemLastUpdatedAt || c._sincronizado_em || NaN);
          const parada = !isNaN(atualizadoEm) && (Date.now() - atualizadoEm) > 2 * 864e5;
          // O Meu Pluggy lê cada banco 1x por dia: mostra quando será a próxima leitura (gasto de hoje só aparece depois dela).
          const proxData = new Date(c.itemNextSyncAt || NaN);
          const proxima = isNaN(proxData) ? '' : proxData.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
          const quando = isNaN(atualizadoEm) ? ''
            : atualizadoEm.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
          const div = document.createElement('div');
          div.className = 'conta-card';
          div.addEventListener('click', () => abrirMovimentacoes(c));
          div.innerHTML = `
            <div class="ct-top">
              <div class="conta-icon">
                ${logo
                  ? `<img src="${logo}" alt="" class="institution-logo" loading="lazy" />`
                  : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
                    </svg>`}
              </div>
              <div class="nomes">
                <div class="conta-banco">${c.providerCode || c.accountName}</div>
                <div class="conta-tipo">${subtipo}</div>

              </div>
              <div class="ct-saldo"><small>Saldo</small><b class="${(c.accountBalance ?? 0) < 0 ? 'neg' : ''}">${saldo}</b></div>
            </div>
            ${numero ? `<div class="conta-numero" title="${numero}">${numero}</div>` : ''}
            <div class="ct-rodape">
              ${quando ? `<div class="conta-atualizado${parada ? ' parada' : ''}">${parada
                ? `Saldo de ${quando}: a conexão parou. Reconecte no Meu Pluggy.`
                : `Banco lido em ${quando}${proxima ? ` · próxima leitura ${proxima}` : ''}`}</div>` : '<span></span>'}
              <button type="button" class="conta-ver">Movimentações ›</button>
            </div>
          `;
          grid.appendChild(div);
        });
        grid.style.display = 'grid';
        const total = contas.reduce((s, c) => s + (Number(c.accountBalance) || 0), 0);
        document.getElementById('ct-total').textContent = formatBRL(total);
        document.getElementById('ct-qtd').textContent = `${contas.length} conta(s) · toque numa conta para ver o extrato`;
        document.getElementById('ct-resumo').style.display = 'flex';
      } catch (e) {
        document.getElementById('loading').style.display = 'none';
        document.getElementById('contas-erro-msg').textContent = 'Erro de conexão. Tente novamente.';
        document.getElementById('contas-erro').style.display = 'flex';
      }
    }

    /* ── Movimentações da conta (só a conta corrente: compras do cartão ficam na tela de Cartões) ── */
    const mv = (id) => document.getElementById(id);
    const mvEl = (tag, cls, txt) => { const e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; };
    let mvConta = null, mvTxs = [], mvTipo = '';
    const isoDia = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

    function mvPeriodos() {
      const sel = mv('mv-periodo');
      sel.textContent = '';
      const hoje = new Date();
      for (let i = 0; i < 12; i++) {
        const d = new Date(hoje.getFullYear(), hoje.getMonth() - i, 1);
        const o = mvEl('option', null, i === 0 ? 'Este mês' : d.toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' }));
        o.value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
        sel.appendChild(o);
      }
      [['30d', 'Últimos 30 dias'], ['90d', 'Últimos 90 dias'], ['custom', 'Escolher datas…']].forEach(([v, r]) => {
        const o = mvEl('option', null, r); o.value = v; sel.appendChild(o);
      });
    }

    function mvIntervalo() {
      const v = mv('mv-periodo').value;
      const hoje = new Date();
      if (v === 'custom') return [mv('mv-de').value, mv('mv-ate').value];
      if (v === '30d' || v === '90d') return [isoDia(new Date(hoje.getTime() - parseInt(v, 10) * 864e5)), isoDia(hoje)];
      const [y, m] = v.split('-').map(Number);
      return [isoDia(new Date(y, m - 1, 1)), isoDia(new Date(y, m, 0))];
    }

    function abrirMovimentacoes(c) {
      mvConta = c;
      mv('mv-title').textContent = c.providerCode || c.accountName || 'Conta';
      mv('mv-sub').textContent = (SUBTIPOS[c.accountSubtype] || c.accountSubtype || '') + ' · saldo ' + formatBRL(c.accountBalance ?? 0);
      mv('mv-periodo').value = mv('mv-periodo').options[0].value;
      mv('mv-de-l').hidden = mv('mv-ate-l').hidden = true;
      mv('mv-busca').value = '';
      mv('mv-cat').value = '';
      mvSetTipo('');
      mv('mv-overlay').classList.add('open');
      document.body.style.overflow = 'hidden';
      mv('mv-close').focus();
      mvCarregar();
    }

    function mvFechar() {
      mv('mv-overlay').classList.remove('open');
      document.body.style.overflow = '';
    }

    async function mvCarregar() {
      const [de, ate] = mvIntervalo();
      if (!de || !ate) return;
      mv('mv-lista').replaceChildren(mvEl('div', 'mv-vazio', 'Carregando…'));
      try {
        const q = new URLSearchParams({ accountId: mvConta.id || mvConta.accountId, startDate: de, endDate: ate });
        const res = await fetch(_apiBase() + '/pierre/transacoes.php?' + q, { cache: 'no-store' });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        mvTxs = BFFinance.ordenarRecentes(json.data.transacoes || []);
        // Categorias do período, para o filtro "Para o que foi".
        const sel = mv('mv-cat'), atual = sel.value;
        const cats = [...new Set(mvTxs.map((t) => t.category || 'Sem categoria'))].sort((a, b) => a.localeCompare(b, 'pt-BR'));
        sel.replaceChildren(Object.assign(mvEl('option', null, 'Todas'), { value: '' }));
        cats.forEach((c) => sel.appendChild(Object.assign(mvEl('option', null, c), { value: c })));
        sel.value = cats.includes(atual) ? atual : '';
        mvRender();
      } catch (e) {
        mv('mv-lista').replaceChildren(mvEl('div', 'mv-vazio', 'Não foi possível carregar as movimentações.'));
      }
    }

    function mvRender() {
      const cat = mv('mv-cat').value;
      const busca = mv('mv-busca').value.trim().toLowerCase();
      const lista = mvTxs.filter((t) =>
        (!cat || (t.category || 'Sem categoria') === cat)
        && (!busca || String(t.description || '').toLowerCase().includes(busca))
        && (!mvTipo || BFFinance.classificar(t) === mvTipo));

      // Entre contas próprias e pagamento de fatura não contam como entrada/saída (mesma regra do resto do app).
      const { receitas, despesas } = BFFinance.totais(lista);
      const sum = mv('mv-sum');
      sum.textContent = '';
      [['Entradas', receitas], ['Saídas', despesas], ['Resultado', receitas - despesas]].forEach(([r, v]) => {
        const d = mvEl('div'); d.append(mvEl('small', null, r), mvEl('b', null, formatBRL(v))); sum.appendChild(d);
      });

      const box = mv('mv-lista');
      box.textContent = '';
      if (!lista.length) { box.appendChild(mvEl('div', 'mv-vazio', 'Nenhuma movimentação com esses filtros.')); return; }

      // Onde foi o dinheiro: saídas do período por categoria (substitui a antiga tela de Categorias).
      const porCat = {};
      lista.forEach((t) => { if (BFFinance.classificar(t) === 'despesa') { const c = t.category || 'Sem categoria'; porCat[c] = (porCat[c] || 0) + Math.abs(Number(t.amount) || 0); } });
      const cats = Object.entries(porCat).sort((a, b) => b[1] - a[1]);
      if (cats.length > 1 && !mv('mv-cat').value) {
        box.appendChild(mvEl('div', 'mv-dia', 'Onde foi o dinheiro'));
        const topo = cats[0][1];
        cats.slice(0, 6).forEach(([c, v]) => {
          const linha = mvEl('button', 'mv-catl');
          linha.type = 'button';
          linha.title = 'Ver só ' + c;
          const bar = mvEl('span', 'mv-catbar'); const i = mvEl('i'); i.style.width = Math.round(100 * v / topo) + '%'; bar.appendChild(i);
          linha.append(mvEl('span', 'mv-catn', c), bar, mvEl('b', null, formatBRL(v)));
          linha.addEventListener('click', () => { mv('mv-cat').value = c; mvRender(); });
          box.appendChild(linha);
        });
        box.appendChild(mvEl('div', 'mv-dia', 'Movimentações'));
      }
      let dia = '';
      lista.forEach((t) => {
        const d = BFFinance.formatarDataHora(t.date).slice(0, 10);
        if (d !== dia) { dia = d; box.appendChild(mvEl('div', 'mv-dia', d)); }
        const entrada = String(t.type).toUpperCase() === 'CREDIT';
        const item = mvEl('div', 'mv-item');
        const main = mvEl('div', 'mv-item-main');
        const desc = String(t.description || '—').replace('|', ' · ');
        const hora = BFFinance.formatarDataHora(t.date).slice(11);
        main.append(mvEl('div', 'mv-item-desc', desc), mvEl('div', 'mv-item-cat', [t._estorno ? 'devolvido: não conta como gasto' : (t.category || 'Sem categoria'), hora].filter(Boolean).join(' · ')));
        main.firstChild.title = desc;
        item.append(main, mvEl('div', 'mv-item-val' + (entrada ? ' entrada' : ''), (entrada ? '+ ' : '− ') + formatBRL(Math.abs(Number(t.amount) || 0))));
        box.appendChild(item);
      });
    }

    function mvSetTipo(tipo) {
      mvTipo = tipo;
      document.querySelectorAll('.mv-seg button').forEach((b) => b.setAttribute('aria-pressed', b.dataset.tipo === tipo));
    }

    mvPeriodos();
    mv('mv-periodo').addEventListener('change', () => {
      const custom = mv('mv-periodo').value === 'custom';
      mv('mv-de-l').hidden = mv('mv-ate-l').hidden = !custom;
      if (custom && !mv('mv-de').value) { const [de, ate] = [isoDia(new Date(Date.now() - 30 * 864e5)), isoDia(new Date())]; mv('mv-de').value = de; mv('mv-ate').value = ate; }
      mvCarregar();
    });
    mv('mv-de').addEventListener('change', mvCarregar);
    mv('mv-ate').addEventListener('change', mvCarregar);
    mv('mv-cat').addEventListener('change', mvRender);
    mv('mv-busca').addEventListener('input', mvRender);
    document.querySelectorAll('.mv-seg button').forEach((b) => b.addEventListener('click', () => { mvSetTipo(b.dataset.tipo); mvRender(); }));
    mv('mv-close').addEventListener('click', mvFechar);
    mv('mv-overlay').addEventListener('click', (e) => { if (e.target === mv('mv-overlay')) mvFechar(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && mv('mv-overlay').classList.contains('open')) mvFechar(); });

    const statusBancos = () => PierreSync.statusBancos(document.getElementById('sync-bancos'), carregarContas);
    statusBancos();
    carregarContas().then(() => PierreSync.seVelho(carregarContas)).then(statusBancos);
  </script>

</body>
</html>
