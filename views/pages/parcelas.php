<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>Parcelamentos</title>
  <link rel="stylesheet" href="../../css/app.css" />
  <script src="../../js/app-runtime.js"></script>
  <style>
    .pc-resumo { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: .75rem; margin-bottom: 1rem; }
    .pc-resumo .card { padding: 1rem; }
    .pc-resumo small { display: block; font-size: .72rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em; }
    .pc-resumo b { display: block; font-size: 1.2rem; color: var(--text-heading); margin-top: 2px; }
    .pc-resumo span { font-size: .78rem; color: var(--text-muted); }
    .pc-filtros { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1rem; }
    .pc-filtros button { border: 1.5px solid var(--border); background: var(--bg-card); color: var(--text-heading); border-radius: 999px; padding: .35rem .85rem; font-size: .82rem; cursor: pointer; }
    .pc-filtros button.on { background: var(--primary); border-color: var(--primary); color: #fff; }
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
    .pc-info { display: flex; justify-content: space-between; font-size: .78rem; color: var(--text-muted); }
    .pc-quem { display: flex; align-items: center; gap: .5rem; font-size: .8rem; color: var(--text-muted); }
    .pc-quem input { flex: 1; min-width: 0; border: 1.5px solid var(--border); border-radius: 8px; padding: .4rem .6rem; font-size: .85rem; background: var(--bg-card); color: var(--text-heading); }
    .pc-quem .ok { color: var(--success); font-size: .75rem; min-width: 3.5em; }
    .pc-vazio { padding: 2.5rem 1rem; text-align: center; color: var(--text-muted); font-size: .9rem; }
  </style>
</head>
<body class="inner-page">

  <div class="page-header">
    <div class="page-header-left">
      <h1>Parcelamentos</h1>
      <p>Compras parceladas nos cartões e de quem é cada uma</p>
    </div>
  </div>

  <div class="pc-resumo" id="pc-resumo"></div>
  <div class="pc-filtros" id="pc-filtros" role="group" aria-label="Filtrar parcelamentos"></div>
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
        resumo.appendChild(c);
      });

      // Filtros: ativas, concluídas e por pessoa.
      const filtros = document.getElementById('pc-filtros');
      filtros.textContent = '';
      [['ativas', 'Em andamento'], ['fim', 'Concluídas'], ...[EU, ...pessoas].map((q) => ['p:' + q, q])].forEach(([id, rot]) => {
        const b = el('button', filtro === id ? 'on' : '', rot);
        b.type = 'button';
        b.setAttribute('aria-pressed', filtro === id);
        b.onclick = () => { filtro = id; render(); };
        filtros.appendChild(b);
      });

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
                  el('span', null, p.ativa ? `faltam ${brl(p.restante)} · até ${mesAno(p.termina_em)}` : 'quitada'));

      const quem = el('label', 'pc-quem');
      const inp = document.createElement('input');
      inp.type = 'text';
      inp.maxLength = 80;
      inp.placeholder = 'Minha (ou nome de quem usou o cartão)';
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
      return c;
    }

    carregar();
  </script>
</body>
</html>
