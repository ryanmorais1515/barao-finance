<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>Pagamentos do mês</title>
  <link rel="stylesheet" href="../../css/app.css?v=<?= @filemtime(__DIR__ . '/../../css/app.css') ?>" />
  <script src="../../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../../js/app-runtime.js') ?>"></script>
  <style>
    .pg-mes { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: 1rem; }
    .pg-mes button { width: 46px; height: 46px; border-radius: 12px; border: 1.5px solid var(--border); background: var(--bg-card); color: var(--text-heading); cursor: pointer; display: grid; place-items: center; box-shadow: var(--shadow-card); }
    .pg-mes button svg { width: 18px; height: 18px; }
    .pg-mes h2 { margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--text-heading); }
    .pg-resumo { padding: 1.1rem; margin-bottom: 1rem; display: flex; flex-direction: column; gap: .75rem; }
    .pg-resumo small { display: block; font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--text-muted); }
    .pg-falta { font-size: 1.9rem; font-weight: 800; color: var(--text-heading); line-height: 1.1; }
    .pg-falta.zero { color: var(--success); }
    .pg-barra { height: 10px; border-radius: 6px; background: var(--bg-input); overflow: hidden; }
    .pg-barra i { display: block; height: 100%; border-radius: 6px; background: var(--success); transition: width .4s; }
    .pg-faixa { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); background: var(--bg-input); border: 1px solid var(--border); border-radius: 12px; }
    .pg-faixa div { padding: .55rem .65rem; font-size: .64rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--text-muted); min-width: 0; }
    .pg-faixa div + div { border-left: 1px solid var(--border); }
    .pg-faixa b { display: block; font-size: .9rem; color: var(--text-heading); text-transform: none; letter-spacing: 0; margin-top: .12rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pg-faixa b.ok { color: var(--success); }
    .pg-aviso { font-size: .8rem; line-height: 1.45; padding: .6rem .75rem; border-radius: 10px; }
    .pg-aviso.ruim { background: var(--danger-light); color: var(--danger-text); }
    .pg-aviso.info { background: var(--bg-input); color: var(--text-muted); }
    .pg-h { display: flex; justify-content: space-between; align-items: baseline; margin: 1.2rem .2rem .5rem; font-size: .74rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--text-muted); }
    .pg-h b { font-size: .8rem; color: var(--text-heading); letter-spacing: 0; text-transform: none; }
    .pg-lista { padding: .2rem 1rem; }
    .pg-item { display: grid; grid-template-columns: 38px minmax(0, 1fr) auto; gap: .75rem; align-items: center; padding: .8rem 0; border-bottom: 1px solid var(--border); }
    .pg-item:last-child { border-bottom: 0; }
    .pg-ic { width: 38px; height: 38px; border-radius: 11px; background: var(--primary-light); color: var(--primary); display: grid; place-items: center; overflow: hidden; }
    .pg-ic svg { width: 18px; height: 18px; }
    .pg-ic img { width: 26px; height: 26px; object-fit: contain; border-radius: 6px; background: #fff; }
    .pg-tit { font-size: .92rem; font-weight: 700; color: var(--text-heading); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pg-sub { font-size: .75rem; color: var(--text-muted); margin-top: .1rem; }
    .pg-chips { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .3rem; }
    .pg-chip { font-size: .68rem; font-weight: 700; padding: .12rem .5rem; border-radius: 999px; background: var(--bg-input); color: var(--text-muted); border: 1px solid var(--border); }
    .pg-chip.atrasado { background: var(--danger-light); color: var(--danger-text); border-color: transparent; }
    .pg-chip.hoje { background: color-mix(in srgb, #F5A524 18%, transparent); color: var(--warning-text); border-color: transparent; }
    .pg-chip.ok { background: color-mix(in srgb, var(--success) 14%, transparent); color: var(--success); border-color: transparent; }
    .pg-dir { display: flex; flex-direction: column; align-items: flex-end; gap: .35rem; }
    .pg-valor { font-size: .95rem; font-weight: 800; color: var(--text-heading); white-space: nowrap; }
    .pg-item.pago .pg-valor { color: var(--text-muted); text-decoration: line-through; }
    .pg-check { min-height: 32px; padding: 0 .75rem; border-radius: 999px; border: 1.5px solid var(--border); background: var(--bg-card); color: var(--text-heading); font-size: .76rem !important; font-weight: 700; cursor: pointer; white-space: nowrap; }
    .pg-check[aria-pressed="true"] { background: var(--success); border-color: var(--success); color: #fff; }
    .pg-vazio { padding: 1.2rem .2rem; text-align: center; color: var(--text-muted); font-size: .86rem; }
    .pg-ov { position: fixed; inset: 0; z-index: 50; display: none; align-items: center; justify-content: center; background: var(--overlay); padding: 1rem; }
    .pg-ov.open { display: flex; }
    .pg-sheet { width: 100%; max-width: 460px; background: var(--bg-card); border: 1px solid var(--border); border-radius: 20px; padding: 1.1rem; box-shadow: 0 22px 44px var(--sombra-cor); display: flex; flex-direction: column; gap: .75rem; }
    .pg-sheet h3 { margin: 0; font-size: 1rem; color: var(--text-heading); }
    .pg-sheet .row2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .6rem; }
    .pg-acoes { display: flex; gap: .5rem; }
    .pg-acoes .btn-sync { flex: 1; width: auto; }
    .pg-msg { min-height: 1rem; font-size: .8rem; color: var(--danger-text); }
    @media (max-width: 640px) {
      .pg-ov { align-items: flex-end; padding: 0; }
      .pg-sheet { max-width: none; border-radius: 22px 22px 0 0; }
      .pg-lista { padding: .2rem .85rem; }
    }
  </style>
</head>
<body class="inner-page">

  <div class="page-header">
    <div class="page-header-left">
      <h1>Pagamentos do mês</h1>
      <p>Tudo o que vence no mês: o que já foi pago e o que falta</p>
    </div>
    <div class="page-header-actions">
      <button class="btn-add" type="button" id="pg-nova">+ Conta fixa</button>
    </div>
  </div>

  <div class="pg-mes">
    <button type="button" id="pg-ant" aria-label="Mês anterior"></button>
    <h2 id="pg-titulo" aria-live="polite">—</h2>
    <button type="button" id="pg-prox" aria-label="Próximo mês"></button>
  </div>

  <div class="card pg-resumo" id="pg-resumo"><div class="pg-vazio">Carregando…</div></div>
  <div id="pg-secoes"></div>

  <div class="pg-ov" id="pg-ov">
    <form class="pg-sheet" id="pg-form" role="dialog" aria-modal="true" aria-labelledby="pg-form-tit">
      <h3 id="pg-form-tit">Nova conta fixa</h3>
      <label class="campo">Nome<input class="ctrl" id="f-nome" maxlength="80" required placeholder="Ex.: Energia, Água, Internet" /></label>
      <div class="row2">
        <label class="campo">Valor (R$)<input class="ctrl" id="f-valor" type="number" min="0.01" step="0.01" inputmode="decimal" required /></label>
        <label class="campo">Vence todo dia<input class="ctrl" id="f-dia" type="number" min="1" max="31" step="1" inputmode="numeric" required /></label>
      </div>
      <div class="pg-msg" id="f-msg" aria-live="polite"></div>
      <div class="pg-acoes">
        <button class="btn-sync secondary" type="button" id="f-excluir" hidden>Excluir</button>
        <button class="btn-sync secondary" type="button" id="f-cancelar">Cancelar</button>
        <button class="btn-sync" type="submit">Salvar</button>
      </div>
    </form>
  </div>

  <script>
    const $ = (id) => document.getElementById(id);
    const el = (tag, cls, txt) => { const e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; };
    const brl = (v) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v || 0);
    const dm = (iso) => iso ? `${iso.slice(8, 10)}/${iso.slice(5, 7)}` : '—';
    const ICONE = { fatura: 'banco', emprestimo: 'arquivo', parcelamento: 'prancheta', assinatura: 'trocar', fixa: 'chave' };
    const isoHoje = (() => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; })();

    // Semana de pagamento: a partir do dia 20, o mês que interessa já é o próximo.
    let mes = (() => { const d = new Date(); if (d.getDate() >= 20) d.setMonth(d.getMonth() + 1, 1); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`; })();
    let editandoFixa = null;

    function apiBase() {
      const { origin, pathname } = window.location;
      const root = pathname.replace(/\/views(?:\/pages)?\/[^/]*\.(?:html|php)$/, '').replace(/\/[^/]*\.(?:html|php)$/, '');
      return origin + root + '/backend/api';
    }
    async function api(body) {
      const res = await fetch(apiBase() + '/pagamentos.php' + (body ? '' : '?mes=' + mes), body
        ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : { cache: 'no-store' });
      const json = await res.json();
      if (!json.success) throw new Error(json.message || 'Erro ao falar com o servidor.');
      return json.data;
    }
    function mudarMes(delta) {
      const [y, m] = mes.split('-').map(Number);
      const d = new Date(y, m - 1 + delta, 1);
      mes = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
      carregar();
    }

    async function carregar() {
      const [y, m] = mes.split('-').map(Number);
      const rot = new Date(y, m - 1, 1).toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
      $('pg-titulo').textContent = rot.charAt(0).toUpperCase() + rot.slice(1);
      try { render(await api()); }
      catch (e) { $('pg-resumo').replaceChildren(el('div', 'pg-vazio', e.message)); $('pg-secoes').replaceChildren(); }
    }

    function render(d) {
      // Resumo
      const r = $('pg-resumo');
      r.replaceChildren();
      const topo = el('div');
      topo.append(el('small', null, d.pendente > 0.005 ? 'Falta pagar' : 'Tudo pago'), el('div', 'pg-falta' + (d.pendente > 0.005 ? '' : ' zero'), brl(d.pendente)));
      r.appendChild(topo);
      const barra = el('div', 'pg-barra'); const fill = el('i'); fill.style.width = (d.total > 0 ? Math.round(d.pago / d.total * 100) : 0) + '%'; barra.appendChild(fill);
      barra.setAttribute('role', 'img'); barra.setAttribute('aria-label', `${brl(d.pago)} pagos de ${brl(d.total)}`);
      r.appendChild(barra);
      const fx = el('div', 'pg-faixa');
      [['Total do mês', brl(d.total)], ['Pago', brl(d.pago), 'ok'], ['Saldo nas contas', brl(d.saldo_contas)]].forEach(([rot, v, c]) => {
        const x = el('div'); x.append(document.createTextNode(rot), el('b', c || null, v)); fx.appendChild(x);
      });
      r.appendChild(fx);
      const doMesAtual = mes === isoHoje.slice(0, 7) || mes > isoHoje.slice(0, 7);
      if (doMesAtual && d.pendente > d.saldo_contas + 0.005) {
        r.appendChild(el('div', 'pg-aviso ruim', `Hoje as contas têm ${brl(d.saldo_contas)}: faltam ${brl(d.pendente - d.saldo_contas)} para cobrir o que está pendente (o salário ainda pode entrar).`));
      }
      const abertas = d.itens.filter((i) => i.status === 'aberta');
      if (abertas.length) r.appendChild(el('div', 'pg-aviso info', `${abertas.length} fatura(s) ainda aberta(s): o valor pode subir até o fechamento.`));

      // Seções
      const box = $('pg-secoes');
      box.replaceChildren();
      const secao = (titulo, itens, vazio) => {
        const h = el('div', 'pg-h'); h.append(document.createTextNode(titulo), el('b', null, brl(itens.reduce((s, i) => s + i.valor, 0))));
        box.appendChild(h);
        const lista = el('div', 'card pg-lista');
        if (!itens.length) lista.appendChild(el('div', 'pg-vazio', vazio));
        itens.forEach((i) => lista.appendChild(item(i)));
        box.appendChild(lista);
      };
      secao('A pagar', d.itens.filter((i) => i.status === 'pendente' || i.status === 'aberta'), 'Nada pendente neste mês. 🎉');
      const pagos = d.itens.filter((i) => i.status === 'pago');
      if (pagos.length) secao('Já pago', pagos, '');
      const folha = d.itens.filter((i) => i.status === 'folha');
      if (folha.length) secao('Descontado do salário', folha, '');
    }

    function item(i) {
      const linha = el('div', 'pg-item' + (i.status === 'pago' ? ' pago' : ''));
      const ic = el('div', 'pg-ic');
      if (i.logo) { const img = el('img'); img.src = i.logo; img.alt = ''; img.loading = 'lazy'; img.onerror = () => { img.remove(); ic.appendChild(Icone.el(ICONE[i.tipo] || 'arquivo')); }; ic.appendChild(img); }
      else ic.appendChild(Icone.el(ICONE[i.tipo] || 'arquivo'));

      const meio = el('div');
      meio.append(el('div', 'pg-tit', i.titulo), el('div', 'pg-sub', i.sub));
      meio.firstChild.title = i.titulo;
      const chips = el('div', 'pg-chips');
      if (i.status === 'pago') chips.appendChild(el('span', 'pg-chip ok', i.pago_em ? `pago em ${dm(i.pago_em)}${i.auto ? ' · detectado' : ''}` : 'pago'));
      else if (i.status === 'folha') chips.appendChild(el('span', 'pg-chip', i.pago_em ? `salário caiu em ${dm(i.pago_em)} · pago` : `desconta em ${dm(i.vencimento)}`));
      else {
        const quando = i.vencimento < isoHoje ? ['atrasado', `venceu ${dm(i.vencimento)}`] : i.vencimento === isoHoje ? ['hoje', 'vence hoje'] : ['', `vence ${dm(i.vencimento)}`];
        chips.appendChild(el('span', 'pg-chip ' + quando[0], quando[1]));
        if (i.status === 'aberta') chips.appendChild(el('span', 'pg-chip', 'fatura aberta'));
      }
      meio.appendChild(chips);

      const dir = el('div', 'pg-dir');
      dir.appendChild(el('div', 'pg-valor', brl(i.valor)));
      if (i.status !== 'folha') {
        const b = el('button', 'pg-check', i.status === 'pago' ? '✓ Pago' : 'Marcar pago');
        b.type = 'button';
        b.setAttribute('aria-pressed', i.status === 'pago');
        b.setAttribute('aria-label', (i.status === 'pago' ? 'Desmarcar ' : 'Marcar como pago: ') + i.titulo);
        b.addEventListener('click', async (ev) => {
          ev.stopPropagation();
          b.disabled = true;
          try { await api({ acao: 'marcar', chave: i.chave, mes, pago: i.status !== 'pago' }); await carregar(); }
          catch (e) { alert(e.message); b.disabled = false; }
        });
        dir.appendChild(b);
      }
      linha.append(ic, meio, dir);
      if (i.tipo === 'fixa') { linha.style.cursor = 'pointer'; linha.addEventListener('click', () => abrirFixa(i)); }
      return linha;
    }

    /* ── Conta fixa ── */
    function abrirFixa(i) {
      editandoFixa = i || null;
      $('pg-form-tit').textContent = i ? 'Editar conta fixa' : 'Nova conta fixa';
      $('f-nome').value = i ? i.titulo : '';
      $('f-valor').value = i ? i.valor : '';
      $('f-dia').value = i ? i.dia : '';
      $('f-excluir').hidden = !i;
      $('f-msg').textContent = '';
      $('pg-ov').classList.add('open');
      setTimeout(() => $('f-nome').focus(), 50);
    }
    const fecharFixa = () => $('pg-ov').classList.remove('open');
    $('pg-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        await api({ acao: 'salvar_fixa', id: editandoFixa ? editandoFixa.fixa_id : undefined, nome: $('f-nome').value.trim(), valor: parseFloat($('f-valor').value), dia: parseInt($('f-dia').value, 10) });
        fecharFixa(); carregar();
      } catch (err) { $('f-msg').textContent = err.message; }
    });
    $('f-excluir').addEventListener('click', async () => {
      if (!editandoFixa || !confirm(`Remover "${editandoFixa.titulo}" das contas fixas?`)) return;
      try { await api({ acao: 'excluir_fixa', id: editandoFixa.fixa_id }); fecharFixa(); carregar(); }
      catch (err) { $('f-msg').textContent = err.message; }
    });
    $('f-cancelar').addEventListener('click', fecharFixa);
    $('pg-ov').addEventListener('click', (e) => { if (e.target === $('pg-ov')) fecharFixa(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') fecharFixa(); });
    $('pg-nova').addEventListener('click', () => abrirFixa(null));

    $('pg-ant').appendChild(Icone.el('seta-esq'));
    $('pg-prox').appendChild(Icone.el('seta-dir'));
    $('pg-ant').addEventListener('click', () => mudarMes(-1));
    $('pg-prox').addEventListener('click', () => mudarMes(1));
    carregar();
  </script>
</body>
</html>
