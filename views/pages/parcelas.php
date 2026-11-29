<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>Parcelamentos</title>
  <link rel="stylesheet" href="../../css/app.css?v=<?= @filemtime(__DIR__ . '/../../css/app.css') ?>" />
  <script src="../../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../../js/app-runtime.js') ?>"></script>
  <style>
    .pc-resumo { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: .75rem; margin-bottom: 1rem; }
    .pc-resumo .card { padding: 1rem; }
    .pc-resumo small { display: block; font-size: .72rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em; }
    .pc-resumo b { display: block; font-size: 1.2rem; color: var(--text-heading); margin-top: 2px; }
    .pc-resumo span { font-size: .78rem; color: var(--text-muted); }
    .pc-filtros { display: flex; align-items: center; gap: .6rem; margin-bottom: 1rem; font-size: .8rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em; }
    .pc-select { position: relative; display: inline-flex; align-items: center; }
    .pc-select select {
      appearance: none; -webkit-appearance: none;
      min-height: 46px; min-width: 220px; padding: 0 2.6rem 0 1rem;
      border: 1.5px solid var(--border); border-radius: 12px;
      background: var(--bg-card); color: var(--text-heading);
      font: inherit; font-size: .92rem; font-weight: 600; text-transform: none; letter-spacing: 0;
      box-shadow: var(--shadow-card); cursor: pointer; transition: border-color .15s, box-shadow .15s;
    }
    .pc-select select:hover { border-color: var(--primary); }
    .pc-select select:focus-visible { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 22%, transparent); }
    .pc-select svg { position: absolute; right: .85rem; width: 16px; height: 16px; color: var(--primary); pointer-events: none; }
    @media (max-width: 640px) { .pc-filtros { flex-direction: column; align-items: stretch; gap: .35rem; } .pc-select select { width: 100%; } }
    .pc-form input:not(.ctrl) { border: 1.5px solid var(--border); border-radius: 8px; padding: .45rem .6rem; font-size: .9rem; background: var(--bg-card); color: var(--text-heading); }
    .pc-form { padding: 1rem; margin-bottom: 1rem; display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: .75rem; }
    .pc-form[hidden] { display: none; }
    .pc-form label { display: flex; flex-direction: column; gap: .25rem; font-size: .78rem; color: var(--text-muted); }
    .pc-form .pc-form-acoes { grid-column: 1 / -1; display: flex; gap: .5rem; justify-content: flex-end; align-items: center; }
    .pc-form .erro { color: var(--danger-text); font-size: .8rem; margin-right: auto; }
    .pc-lista { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: .75rem; }
    .pc-item { padding: 1rem; display: flex; flex-direction: column; gap: .5rem; }
    .pc-item.fim { opacity: .65; }
    .pc-top { display: flex; justify-content: space-between; gap: .5rem; align-items: flex-start; }
    .pc-desc { font-weight: 700; color: var(--text-heading); font-size: .92rem; word-break: break-word; }
    .pc-cartao { font-size: .75rem; color: var(--text-muted); }
    .pc-valor { font-weight: 700; color: var(--text-heading); white-space: nowrap; text-align: right; }
    .pc-valor small { display: block; font-weight: 400; font-size: .72rem; color: var(--text-muted); }
    .pc-barra { height: 6px; background: var(--border); border-radius: 3px; overflow: hidden; }
    .pc-barra i { display: block; height: 100%; background: var(--primary); }
    .pc-info { display: flex; justify-content: space-between; flex-wrap: wrap; gap: .15rem .75rem; font-size: .78rem; color: var(--text-muted); }
    .pc-quem { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: .5rem; font-size: .8rem; color: var(--text-muted); }

    .pc-quem .ok { color: var(--success); font-size: .75rem; }
    .pc-rec { display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; font-size: .75rem; color: var(--text-muted); }
    .pc-rec button { border: 1.5px solid var(--border); background: var(--bg-card); color: var(--text-heading); border-radius: 6px; padding: .2rem .5rem; font-size: .75rem; cursor: pointer; }
    .pc-rec button[aria-pressed="true"] { background: var(--success); border-color: var(--success); color: #fff; }
    .pc-acoes { display: flex; justify-content: flex-end; }
    .pc-link { background: none; border: 0; color: var(--text-muted); font-size: .78rem !important; font-weight: 600; cursor: pointer; padding: .25rem 0; }
    .pc-link:hover { color: var(--primary); }
    .pc-vazio { padding: 2.5rem 1rem; text-align: center; color: var(--text-muted); font-size: .9rem; }
  </style>
</head>
<body class="inner-page">

  <div class="page-header">
    <div class="page-header-left">
      <h1>Parcelamentos</h1>
      <p>Compras parceladas nos cartões e de quem é cada uma</p>
    </div>
    <div class="page-header-actions">
      <button class="btn-sync" type="button" id="pc-novo" aria-expanded="false" aria-controls="pc-form">+ Adicionar parcelamento</button>
    </div>
  </div>

  <form class="card pc-form" id="pc-form" hidden>
    <label class="campo">Descrição *<input class="ctrl" name="descricao" required maxlength="200" placeholder="Ex.: MacBook" /></label>
    <label class="campo">Cartão ou loja<input class="ctrl" name="cartao" maxlength="80" placeholder="Ex.: cartão da Maria" /></label>
    <label class="campo">Valor da parcela (R$) *<input class="ctrl" name="valor_parcela" required type="number" min="0.01" step="0.01" inputmode="decimal" /></label>
    <label class="campo">Nº de parcelas *<input class="ctrl" name="parcelas" required type="number" min="1" max="120" step="1" inputmode="numeric" /></label>
    <label class="campo">Mês da 1ª parcela *<input class="ctrl" name="primeiro_mes" required type="month" /></label>
    <label class="campo">De quem<input class="ctrl" name="responsavel" maxlength="80" list="pc-pessoas" placeholder="Vazio = minha" /></label>
    <div class="pc-form-acoes">
      <span class="erro" id="pc-form-erro" aria-live="polite"></span>
      <button class="btn-sync secondary" type="button" id="pc-cancelar">Cancelar</button>
      <button class="btn-sync" type="submit">Salvar</button>
    </div>
  </form>

  <div class="pc-resumo" id="pc-resumo"></div>
  <div class="pc-filtros">
    <label for="pc-filtro">Mostrar</label>
    <span class="pc-select">
      <select id="pc-filtro"></select>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
    </span>
  </div>
  <div class="pc-lista" id="pc-lista"><div class="card pc-vazio">Carregando…</div></div>
  <datalist id="pc-pessoas"></datalist>

  <script>
    const EU = 'Eu';
    let parcelas = [];
    let filtro = 'ativas';

    const brl = (v) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(v || 0);
    const mesAno = (ym) => { const [y, m] = ym.split('-'); return new Date(+y, +m - 1, 1).toLocaleDateString('pt-BR', { month: 'short', year: 'numeric' }); };
    const el = (tag, cls, txt) => { const e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; };
    const dono = (p) => p.responsavel || EU;

    function _apiBase() {
      const { origin, pathname } = window.location;
      const root = pathname.replace(/\/views(?:\/pages)?\/[^/]*\.(?:html|php)$/, '').replace(/\/[^/]*\.(?:html|php)$/, '');
      return origin + root + '/backend/api';
    }

    async function carregar() {
      try {
        const res = await fetch(_apiBase() + '/pierre/parcelas.php', { cache: 'no-store' });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        parcelas = json.data.parcelas || [];
        render();
      } catch (e) {
        const l = document.getElementById('pc-lista');
        l.textContent = '';
        l.appendChild(el('div', 'card pc-vazio', 'Não foi possível carregar os parcelamentos. Tente de novo.'));
      }
    }

    function render() {
      const ativas = parcelas.filter((p) => p.ativa);
      const pessoas = [...new Set(parcelas.map((p) => p.responsavel).filter(Boolean))].sort((a, b) => a.localeCompare(b));

      // Resumo: por pessoa, quanto vem por mês e quanto ainda falta.
      const resumo = document.getElementById('pc-resumo');
      resumo.textContent = '';
      [EU, ...pessoas].forEach((quem) => {
        const dela = ativas.filter((p) => dono(p) === quem);
        if (!dela.length) return;
        const mes = dela.reduce((s, p) => s + p.valor_parcela, 0);
        const resta = dela.reduce((s, p) => s + p.restante, 0);
        const c = el('div', 'card');
        c.append(el('small', null, quem === EU ? 'Minhas parcelas' : 'A cobrar de ' + quem),
                 el('b', null, brl(mes) + '/mês'),
                 el('span', null, `${dela.length} compra(s) · faltam ${brl(resta)}`));
        if (quem !== EU) {
          // Parcelas já cobradas no cartão que a pessoa ainda não pagou (de todas as compras dela, inclusive quitadas).
          const aberto = parcelas.filter((p) => dono(p) === quem)
            .reduce((s, p) => s + (p.parcela_atual - p.recebidas.length) * p.valor_parcela, 0);
          c.appendChild(el('span', null, aberto > 0.005 ? ` · em aberto ${brl(aberto)}` : ' · tudo recebido'));
        }
        resumo.appendChild(c);
      });

      // Filtro: ativas, concluídas e por pessoa.
      const sel = document.getElementById('pc-filtro');
      const qtd = (f) => parcelas.filter(f).length;
      const opcoes = [
        ['ativas', `Em andamento (${ativas.length})`],
        ['fim', `Concluídas (${qtd((p) => !p.ativa)})`],
        ...[EU, ...pessoas].map((q) => ['p:' + q, `${q === EU ? 'Só as minhas' : 'De ' + q} (${ativas.filter((p) => dono(p) === q).length})`]),
      ];
      if (!opcoes.some(([id]) => id === filtro)) filtro = 'ativas';
      sel.textContent = '';
      opcoes.forEach(([id, rot]) => { const o = el('option', null, rot); o.value = id; sel.appendChild(o); });
      sel.value = filtro;

      const dl = document.getElementById('pc-pessoas');
      dl.textContent = '';
      pessoas.forEach((p) => { const o = document.createElement('option'); o.value = p; dl.appendChild(o); });

      const visiveis = parcelas.filter((p) => filtro === 'ativas' ? p.ativa
        : filtro === 'fim' ? !p.ativa
        : p.ativa && dono(p) === filtro.slice(2));

      const lista = document.getElementById('pc-lista');
      lista.textContent = '';
      if (!visiveis.length) {
        lista.appendChild(el('div', 'card pc-vazio', filtro === 'fim' ? 'Nenhuma compra parcelada concluída.' : 'Nenhuma compra parcelada em andamento.'));
        return;
      }
      visiveis.forEach((p) => lista.appendChild(cartao(p)));
    }

    function cartao(p) {
      const c = el('div', 'card pc-item' + (p.ativa ? '' : ' fim'));

      const top = el('div', 'pc-top');
      const esq = el('div');
      esq.append(el('div', 'pc-desc', p.descricao), el('div', 'pc-cartao', p.cartao));
      const val = el('div', 'pc-valor', brl(p.valor_parcela));
      val.appendChild(el('small', null, `parcela ${p.parcela_atual}/${p.total_parcelas}`));
      top.append(esq, val);

      const barra = el('div', 'pc-barra');
      const i = el('i');
      i.style.width = Math.round(100 * p.parcela_atual / p.total_parcelas) + '%';
      barra.appendChild(i);
      barra.setAttribute('role', 'img');
      barra.setAttribute('aria-label', `${p.parcela_atual} de ${p.total_parcelas} parcelas`);

      const info = el('div', 'pc-info');
      const compra = new Date(p.compra + 'T12:00:00').toLocaleDateString('pt-BR');
      info.append(el('span', null, `Compra ${compra} · total ${brl(p.valor_total)}`),
                  el('span', null, p.cancelada_desde ? `cancelada na parcela ${p.cancelada_desde}`
                    : p.ativa ? `faltam ${brl(p.restante)} · até ${mesAno(p.termina_em)}` : 'quitada'));

      const quem = el('label', 'pc-quem');
      const inp = document.createElement('input');
      inp.type = 'text';
      inp.className = 'ctrl';
      inp.maxLength = 80;
      inp.placeholder = 'Minha';
      inp.setAttribute('aria-label', 'De quem é esta compra (vazio = minha)');
      inp.value = p.responsavel || '';
      inp.setAttribute('list', 'pc-pessoas');
      const ok = el('span', 'ok');
      ok.setAttribute('aria-live', 'polite');
      inp.onchange = async () => {
        const novo = inp.value.trim();
        ok.textContent = '…';
        try {
          const res = await fetch(_apiBase() + '/pierre/parcelas.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ chave: p.chave, responsavel: novo }),
          });
          const json = await res.json();
          if (!json.success) throw new Error(json.message);
          p.responsavel = novo || null;
          ok.textContent = 'salvo';
          setTimeout(render, 600);
        } catch (e) {
          ok.textContent = 'erro';
        }
      };
      quem.append(el('span', null, 'De quem:'), inp, ok);

      c.append(top, barra, info, quem);

      // De outra pessoa: cada parcela já cobrada no cartão pode ser marcada como recebida.
      if (p.responsavel && p.parcela_atual > 0) {
        const rec = el('div', 'pc-rec');
        rec.appendChild(el('span', null, 'Recebido:'));
        for (let n = 1; n <= p.parcela_atual; n++) {
          const feito = p.recebidas.includes(n);
          const b = el('button', null, `${n}/${p.total_parcelas}` + (feito ? ' ✓' : ''));
          b.type = 'button';
          b.setAttribute('aria-pressed', feito);
          b.setAttribute('aria-label', `Parcela ${n} de ${p.total_parcelas}: ${feito ? 'recebida' : 'não recebida'}`);
          b.onclick = () => enviar({ acao: 'recebida', chave: p.chave, parcela: n, recebida: !feito }, () => {
            p.recebidas = feito ? p.recebidas.filter((x) => x !== n) : [...p.recebidas, n];
          });
          rec.appendChild(b);
        }
        c.appendChild(rec);
      }

      const acoes = el('div', 'pc-acoes');
      const lk = el('button', 'pc-link', p.manual ? 'Excluir' : p.cancelada_desde ? 'Desfazer cancelamento' : 'Compra cancelada?');
      lk.type = 'button';
      lk.onclick = () => {
        if (p.manual) {
          if (confirm(`Excluir "${p.descricao}"?`)) enviar({ acao: 'excluir', id: p.id }, null, true);
          return;
        }
        if (p.cancelada_desde) return enviar({ acao: 'cancelar', chave: p.chave, desde: null }, null, true);
        const r = prompt(`A partir de qual parcela o banco não cobra mais? (1 a ${p.total_parcelas})\nEssa e as seguintes saem da fatura.`, p.parcela_atual);
        const desde = parseInt(r, 10);
        if (!desde || desde < 1 || desde > p.total_parcelas) return;
        enviar({ acao: 'cancelar', chave: p.chave, desde }, null, true);
      };
      acoes.appendChild(lk);
      c.appendChild(acoes);
      return c;
    }

    // Grava e redesenha; recarregar = os números (parcela atual, quanto falta) mudam no servidor.
    async function enviar(corpo, aplicar, recarregar) {
      try {
        const res = await fetch(_apiBase() + '/pierre/parcelas.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corpo),
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        if (recarregar) return carregar();
        if (aplicar) aplicar();
        render();
      } catch (e) {
        alert('Não foi possível salvar. Tente de novo.');
      }
    }

    document.getElementById('pc-filtro').onchange = (e) => { filtro = e.target.value; render(); };

    // Formulário de parcelamento lançado à mão.
    const form = document.getElementById('pc-form');
    const btnNovo = document.getElementById('pc-novo');
    const abrirForm = (abrir) => {
      form.hidden = !abrir;
      btnNovo.setAttribute('aria-expanded', abrir);
      if (abrir) {
        form.reset();
        form.primeiro_mes.value = new Date().toISOString().slice(0, 7);
        document.getElementById('pc-form-erro').textContent = '';
        form.descricao.focus();
      }
    };
    btnNovo.onclick = () => abrirForm(form.hidden);
    document.getElementById('pc-cancelar').onclick = () => abrirForm(false);
    form.onsubmit = async (e) => {
      e.preventDefault();
      const erro = document.getElementById('pc-form-erro');
      const dados = Object.fromEntries(new FormData(form));
      try {
        const res = await fetch(_apiBase() + '/pierre/parcelas.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ acao: 'adicionar', ...dados, valor_parcela: parseFloat(dados.valor_parcela), parcelas: parseInt(dados.parcelas, 10) }),
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        abrirForm(false);
        filtro = 'ativas';
        carregar();
      } catch (err) {
        erro.textContent = err.message || 'Não foi possível salvar.';
      }
    };

    carregar();
  </script>
</body>
</html>
