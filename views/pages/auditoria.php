<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>Auditoria</title>
  <link rel="stylesheet" href="../../css/app.css?v=<?= @filemtime(__DIR__ . '/../../css/app.css') ?>" />
  <script src="../../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../../js/app-runtime.js') ?>"></script>
  <style>
    .au-filtro { display: flex; align-items: center; gap: .6rem; margin-bottom: 1rem; font-size: .8rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em; }
    .au-select { position: relative; display: inline-flex; align-items: center; }
    .au-select select {
      appearance: none; -webkit-appearance: none; min-height: 46px; min-width: 240px; padding: 0 2.6rem 0 1rem;
      border: 1.5px solid var(--border); border-radius: 12px; background: var(--bg-card); color: var(--text-heading);
      font: inherit; font-size: .92rem; font-weight: 600; text-transform: none; letter-spacing: 0; box-shadow: var(--shadow-card); cursor: pointer;
    }
    .au-select select:hover, .au-select select:focus-visible { outline: none; border-color: var(--primary); }
    .au-select svg { position: absolute; right: .85rem; width: 16px; height: 16px; color: var(--primary); pointer-events: none; }
    .au-dia { margin: 1.1rem 0 .4rem; font-size: .72rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--text-muted); }
    .au-lista { padding: .25rem 1rem; }
    .au-item { display: grid; grid-template-columns: 34px minmax(0, 1fr) auto; gap: .75rem; padding: .75rem 0; border-bottom: 1px solid var(--border); align-items: start; }
    .au-item:last-child { border-bottom: none; }
    .au-ic { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; background: var(--primary-light); color: var(--primary); }
    .au-ic svg { width: 18px; height: 18px; }
    .au-ic.falha { background: var(--danger-light); color: var(--danger-text); }
    .au-titulo { font-size: .9rem; font-weight: 700; color: var(--text-heading); display: flex; align-items: center; gap: .4rem; }
    .au-falha { font-size: .68rem; font-weight: 800; color: var(--danger-text); background: var(--danger-light); padding: .1rem .45rem; border-radius: 999px; }
    .au-det { font-size: .8rem; color: var(--text-body); margin-top: .15rem; white-space: pre-line; overflow-wrap: anywhere; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .au-det.aberto { -webkit-line-clamp: unset; }
    .au-hora { font-size: .75rem; color: var(--text-muted); white-space: nowrap; padding-top: .15rem; }
    .au-vazio { padding: 2.5rem 1rem; text-align: center; color: var(--text-muted); font-size: .9rem; }
    @media (max-width: 560px) {
      .au-filtro { flex-direction: column; align-items: stretch; gap: .35rem; }
      .au-select select { width: 100%; }
      .au-lista { padding: .25rem .85rem; }
    }
  </style>
</head>
<body class="inner-page">

  <div class="page-header">
    <div class="page-header-left">
      <h1>Auditoria</h1>
      <p>O que aconteceu no sistema, do mais recente ao mais antigo</p>
    </div>
  </div>

  <div class="au-filtro">
    <label for="au-tipo">Tipo</label>
    <span class="au-select">
      <select id="au-tipo">
        <option value="todos">Tudo</option>
        <option value="whatsapp">Solicitações via WhatsApp</option>
        <option value="bancos">Atualizações dos bancos</option>
        <option value="alertas">Alertas (limite e bancos)</option>
      </select>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
    </span>
  </div>

  <div id="au-conteudo" aria-live="polite"><div class="card au-vazio">Carregando…</div></div>

  <script>
    const $ = (id) => document.getElementById(id);
    const el = (tag, cls, txt) => { const e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; };
    const ICONE = { whatsapp: 'conversa', bancos: 'banco', alertas: 'alerta' };
    const FUSO = 'America/Sao_Paulo';

    function apiBase() {
      const { origin, pathname } = window.location;
      const root = pathname.replace(/\/views(?:\/pages)?\/[^/]*\.(?:html|php)$/, '').replace(/\/[^/]*\.(?:html|php)$/, '');
      return origin + root + '/backend/api';
    }

    function rotuloDia(d) {
      const dia = d.toLocaleDateString('pt-BR', { timeZone: FUSO });
      const hoje = new Date().toLocaleDateString('pt-BR', { timeZone: FUSO });
      const ontem = new Date(Date.now() - 864e5).toLocaleDateString('pt-BR', { timeZone: FUSO });
      if (dia === hoje) return 'Hoje';
      if (dia === ontem) return 'Ontem';
      return d.toLocaleDateString('pt-BR', { timeZone: FUSO, weekday: 'short', day: '2-digit', month: 'short' });
    }

    async function carregar() {
      const box = $('au-conteudo');
      box.replaceChildren(el('div', 'card au-vazio', 'Carregando…'));
      try {
        const res = await fetch(apiBase() + '/auditoria.php?tipo=' + encodeURIComponent($('au-tipo').value), { cache: 'no-store' });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        render(json.data.itens || []);
      } catch (e) {
        box.replaceChildren(el('div', 'card au-vazio', 'Não foi possível carregar a auditoria.'));
      }
    }

    function render(itens) {
      const box = $('au-conteudo');
      box.textContent = '';
      if (!itens.length) { box.appendChild(el('div', 'card au-vazio', 'Nada registrado para esse tipo.')); return; }
      let dia = '', lista = null;
      itens.forEach((i) => {
        const d = new Date(i.quando);
        const r = rotuloDia(d);
        if (r !== dia) {
          dia = r;
          box.appendChild(el('div', 'au-dia', r));
          lista = el('div', 'card au-lista');
          box.appendChild(lista);
        }
        const item = el('div', 'au-item');
        const ic = el('div', 'au-ic' + (i.ok ? '' : ' falha'));
        try { ic.appendChild(Icone.el(ICONE[i.tipo] || 'arquivo')); } catch (_) { /* ícone ausente não pode esconder a lista */ }
        const main = el('div');
        const titulo = el('div', 'au-titulo', i.titulo);
        if (!i.ok) titulo.appendChild(el('span', 'au-falha', i.tipo === 'bancos' ? 'atenção' : i.tipo === 'alertas' ? 'não enviado' : 'falhou'));
        main.appendChild(titulo);
        if (i.detalhe) {
          const det = el('div', 'au-det', i.detalhe);
          det.addEventListener('click', () => det.classList.toggle('aberto'));
          main.appendChild(det);
        }
        item.append(ic, main, el('div', 'au-hora', d.toLocaleTimeString('pt-BR', { timeZone: FUSO, hour: '2-digit', minute: '2-digit' })));
        lista.appendChild(item);
      });
    }

    $('au-tipo').addEventListener('change', carregar);
    carregar();
  </script>
</body>
</html>
