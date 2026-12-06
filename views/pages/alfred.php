<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>Alfred</title>
  <link rel="stylesheet" href="../../css/app.css?v=<?= @filemtime(__DIR__ . '/../../css/app.css') ?>" />
  <script src="../../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../../js/app-runtime.js') ?>"></script>
  <style>
    .af { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 1rem; align-items: start; }
    .af-col { display: flex; flex-direction: column; gap: 1rem; min-width: 0; }
    @media (min-width: 901px) { .af-chat { position: sticky; top: 1rem; } }
    @media (max-width: 900px) { .af { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 760px) { .af-seg button, .af-aba, .af-chip, .af-btn { font-size: 14px !important; } }

    .panel { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); box-shadow: var(--shadow-card); padding: 1rem; }
    .panel-topo { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .8rem; flex-wrap: wrap; }
    .panel-title { font-size: .74rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; margin: 0;
                   color: color-mix(in srgb, var(--page-accent) 55%, var(--text-muted)); }

    /* Status no cabeçalho */
    .af-pill { display: inline-flex; align-items: center; gap: .45rem; padding: .4rem .8rem; border-radius: 999px; font-size: .8rem; font-weight: 700;
               background: var(--bg-input); border: 1px solid var(--border); color: var(--text-muted); position: relative; }
    .af-pill.ok { background: var(--success-light); border-color: transparent; color: var(--success-text); }
    .af-pill.erro { background: var(--danger-light); border-color: transparent; color: var(--danger-text); }
    .af-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; flex: none; }
    .af-pill.ok .af-dot { animation: af-pulso 2s ease-in-out infinite; }
    @keyframes af-pulso { 0%, 100% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--success) 45%, transparent); } 50% { box-shadow: 0 0 0 5px transparent; } }
    @media (prefers-reduced-motion: reduce) { .af-pill.ok .af-dot { animation: none; } }

    /* Cartão do Mac */
    .af-mac { display: flex; align-items: center; gap: .85rem; }
    .af-avatar { width: 46px; height: 46px; border-radius: 14px; flex: none; display: grid; place-items: center; color: #fff;
                 font-family: var(--f-titulo); font-weight: 800; font-size: 1.3rem;
                 background: linear-gradient(135deg, var(--accent), var(--primary-dark)); position: relative; }
    .af-avatar i { position: absolute; right: -3px; bottom: -3px; width: 14px; height: 14px; border-radius: 50%;
                   border: 3px solid var(--bg-card); background: var(--text-muted); }
    .af-avatar i.ok { background: var(--success); }
    .af-avatar i.erro { background: var(--danger); }
    .af-mac-txt { display: flex; flex-direction: column; gap: .15rem; min-width: 0; }
    .af-mac-txt b { color: var(--text-heading); font-size: 1rem; font-family: var(--f-titulo); }
    .af-mac-txt span { color: var(--text-muted); font-size: .82rem; }

    /* Conversa */
    .af-chat { display: flex; flex-direction: column; }
    .af-falas { list-style: none; margin: 0; padding: .25rem .1rem; display: flex; flex-direction: column; gap: .5rem; overflow-y: auto; }
    .af-chat .af-falas { min-height: 300px; max-height: 56vh; }
    .af-fala { max-width: 82%; padding: .6rem .85rem; border-radius: 16px; font-size: .9rem; line-height: 1.45; white-space: pre-wrap; word-wrap: break-word; }
    .af-fala small { display: block; font-size: .68rem; color: var(--text-muted); margin-top: .2rem; }
    .af-fala.voce { align-self: flex-end; background: var(--primary); color: #fff; border-bottom-right-radius: 5px; }
    .af-fala.voce small { color: rgba(255,255,255,.72); text-align: right; }
    .af-fala.alfred { align-self: flex-start; background: var(--bg-input); border: 1px solid var(--border); color: var(--text-body); border-bottom-left-radius: 5px; }
    .af-fala.pensando { color: var(--text-muted); }
    .af-fala.pensando::after { content: ''; display: inline-block; width: 1.2em; text-align: left; animation: af-pts 1.2s steps(4) infinite; }
    @keyframes af-pts { 0% { content: ''; } 25% { content: '.'; } 50% { content: '..'; } 75% { content: '...'; } }
    .af-fala.erro { background: var(--danger-light); border-color: transparent; color: var(--danger-text); }
    .af-sis { align-self: center; font-size: .76rem; color: var(--text-muted); background: var(--bg-input); padding: .25rem .65rem; border-radius: 999px; }
    .af-sis.erro { color: var(--danger-text); background: var(--danger-light); }

    .af-boasvindas { margin: auto; text-align: center; padding: 1.5rem .5rem; display: flex; flex-direction: column; align-items: center; gap: .5rem; }
    .af-boasvindas b { color: var(--text-heading); font-family: var(--f-titulo); font-size: 1.05rem; }
    .af-boasvindas span { color: var(--text-muted); font-size: .85rem; }
    .af-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: .4rem; margin-top: .35rem; }
    .af-chip { border: 1px solid var(--border); background: var(--bg-card); color: var(--text-body); border-radius: 999px;
               padding: .45rem .8rem; font: inherit; font-size: .8rem; cursor: pointer; transition: border-color var(--transition), color var(--transition); }
    .af-chip:hover { border-color: var(--primary); color: var(--primary); }
    .af-chip:disabled { opacity: .5; cursor: default; }

    .af-form { display: flex; align-items: center; gap: .35rem; margin-top: .8rem; padding: .3rem .3rem .3rem .9rem; border-radius: 16px;
               border: 1.5px solid var(--border); background: var(--bg-input); transition: border-color var(--transition); }
    .af-form:focus-within { border-color: var(--primary); }
    .af-form input { flex: 1; min-width: 0; min-height: 40px; border: 0; background: transparent; color: var(--text-heading); font: inherit; font-size: 16px; outline: none; }
    .af-ico { width: 40px; height: 40px; flex: none; display: grid; place-items: center; border-radius: 12px; border: 0; cursor: pointer;
              background: transparent; color: var(--text-muted); transition: background var(--transition), color var(--transition); }
    .af-ico:hover:not(:disabled) { background: var(--bg-card); color: var(--text-heading); }
    .af-ico svg { width: 20px; height: 20px; }
    .af-ico.enviar { background: var(--primary); color: #fff; }
    .af-ico.enviar:hover:not(:disabled) { background: var(--primary-dark); color: #fff; }
    .af-ico:disabled { opacity: .45; cursor: default; }
    .af-mic.gravando { background: var(--danger); color: #fff; animation: af-pulso-mic 1.4s ease-in-out infinite; }
    @keyframes af-pulso-mic { 50% { box-shadow: 0 0 0 6px color-mix(in srgb, var(--danger) 25%, transparent); } }

    .af-ler { display: inline-flex; align-items: center; gap: .5rem; margin-top: .65rem; font-size: .8rem; color: var(--text-muted); cursor: pointer; align-self: flex-start; }
    .af-ler input { appearance: none; width: 32px; height: 18px; border-radius: 999px; background: var(--border); position: relative; cursor: pointer; margin: 0; transition: background var(--transition); }
    .af-ler input::after { content: ''; position: absolute; top: 2px; left: 2px; width: 14px; height: 14px; border-radius: 50%; background: #fff; transition: transform var(--transition); box-shadow: 0 1px 2px rgba(0,0,0,.2); }
    .af-ler input:checked { background: var(--primary); }
    .af-ler input:checked::after { transform: translateX(14px); }
    .af-ler input:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }

    /* Abas (segmentado) */
    .af-seg { display: inline-flex; gap: 2px; padding: 3px; border-radius: 12px; background: var(--bg-input); border: 1px solid var(--border); }
    .af-seg button { min-height: 32px; padding: 0 .8rem; border: 0; border-radius: 9px; background: transparent; color: var(--text-muted);
                     font: inherit; font-size: .8rem; font-weight: 700; cursor: pointer; }
    .af-seg button[aria-pressed="true"] { background: var(--bg-card); color: var(--text-heading); box-shadow: 0 1px 3px rgba(15,23,42,.12); }
    .af-pilhas { display: flex; gap: .35rem; flex-wrap: wrap; margin-bottom: .75rem; }
    .af-aba { display: inline-flex; align-items: center; gap: .4rem; min-height: 34px; padding: 0 .75rem; border-radius: 999px; border: 1px solid var(--border);
              background: transparent; color: var(--text-body); font: inherit; font-size: .8rem; font-weight: 700; cursor: pointer; }
    .af-aba[aria-selected="true"] { background: color-mix(in srgb, var(--primary) 10%, var(--bg-card)); border-color: color-mix(in srgb, var(--primary) 35%, var(--border)); color: var(--primary); }
    :root[data-tema="escuro"] .af-aba[aria-selected="true"] { color: var(--accent); }
    .af-aba .n { min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px; display: inline-grid; place-items: center;
                 background: var(--bg-input); color: var(--text-muted); font-size: .7rem; }
    .af-aba[aria-selected="true"] .n { background: var(--primary); color: #fff; }

    /* Mensagens */
    .af-lista { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .6rem; }
    .af-item { padding: .85rem; border: 1px solid var(--border); border-radius: 14px; background: var(--surface-2); display: flex; flex-direction: column; gap: .5rem; }
    .af-item-topo { display: flex; align-items: center; gap: .6rem; }
    .af-ini { width: 32px; height: 32px; border-radius: 50%; flex: none; display: grid; place-items: center; font-size: .8rem; font-weight: 800;
              background: color-mix(in srgb, var(--primary) 12%, var(--bg-card)); color: var(--primary); }
    :root[data-tema="escuro"] .af-ini { color: var(--accent); }
    .af-item-topo b { color: var(--text-heading); font-size: .9rem; flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .af-item-topo small, .af-nota { color: var(--text-muted); font-size: .76rem; }
    .af-urgente { display: inline-block; color: var(--danger-text); background: var(--danger-light); font-size: .64rem; font-weight: 800; text-transform: uppercase;
                  letter-spacing: .04em; padding: .1rem .4rem; border-radius: 6px; margin-left: .4rem; vertical-align: 1px; }
    .af-resumo { color: var(--text-body); font-size: .88rem; line-height: 1.45; margin: 0; }
    .af-selo { font-size: .78rem; font-weight: 700; color: var(--success-text); }
    .af-selo.erro { color: var(--danger-text); }
    .af-texto { width: 100%; min-height: 84px; padding: .65rem .75rem; border-radius: 12px; border: 1.5px solid var(--border);
                background: var(--bg-card); color: var(--text-heading); font: inherit; font-size: .88rem; resize: vertical; box-sizing: border-box; }
    .af-texto:focus { outline: none; border-color: var(--primary); }
    .af-acoes { display: flex; flex-wrap: wrap; gap: .4rem; }
    .af-btn { min-height: 36px; padding: 0 .85rem; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card);
              color: var(--text-heading); font: inherit; font-weight: 700; font-size: .8rem; cursor: pointer; }
    .af-btn:hover:not(:disabled) { border-color: var(--primary); }
    .af-btn.pri { background: var(--primary); border-color: var(--primary); color: #fff; }
    .af-btn:disabled { opacity: .6; cursor: default; }
    .af-vazio { padding: 2rem 1rem; text-align: center; color: var(--text-muted); font-size: .85rem; border: 1px dashed var(--border); border-radius: 14px; }
    .af-vazio b { display: block; color: var(--text-heading); margin-bottom: .25rem; font-size: .92rem; }
    #af-falas { min-height: 220px; max-height: 50vh; }

    .af-ativ-det summary { cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center; }
    .af-ativ-det summary::-webkit-details-marker { display: none; }
    .af-ativ-det summary::after { content: '›'; font-size: 1.2rem; color: var(--text-muted); transition: transform var(--transition); }
    .af-ativ-det[open] summary::after { transform: rotate(90deg); }
    .af-ativ { list-style: none; margin: .6rem 0 0; padding: 0; font-size: .82rem; color: var(--text-body); }
    .af-ativ li { padding: .45rem 0; border-top: 1px solid var(--line-soft); }
    .af-ativ li.erro { color: var(--danger-text); }

    .af-toast { position: fixed; left: 50%; bottom: calc(1.25rem + env(safe-area-inset-bottom)); transform: translateX(-50%); background: var(--text-heading); color: var(--bg-card);
                padding: .7rem 1.1rem; border-radius: 12px; font-weight: 600; font-size: .88rem; z-index: 10; box-shadow: var(--shadow-soft); }
  </style>
</head>
<body class="inner-page">
  <div class="page-header">
    <div class="page-header-left">
      <h1>Alfred</h1>
      <p>Seu mordomo no Mac: converse, veja mensagens e o que ele está ouvindo</p>
    </div>
    <div class="page-header-actions">
      <span class="af-pill" id="af-pill"><span class="af-dot"></span><span id="af-pill-txt">Verificando…</span></span>
    </div>
  </div>

  <div class="af">
    <section class="panel af-chat" aria-labelledby="af-chat-titulo">
      <div class="panel-topo"><h2 class="panel-title" id="af-chat-titulo">Conversa</h2></div>
      <ul class="af-falas" id="af-conversa" aria-live="polite"></ul>
      <form class="af-form" id="af-form" autocomplete="off">
        <input id="af-pedido" maxlength="2000" placeholder="Peça algo ao Alfred…" aria-label="Pedido para o Alfred" enterkeyhint="send" />
        <button class="af-ico af-mic" id="af-mic" type="button" aria-label="Falar" aria-pressed="false" hidden>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
        </button>
        <button class="af-ico enviar" id="af-enviar" type="submit" aria-label="Enviar">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
        </button>
      </form>
      <label class="af-ler"><input type="checkbox" id="af-ler" /> Ler respostas em voz alta</label>
    </section>

    <div class="af-col">
      <div class="panel af-mac">
        <div class="af-avatar" aria-hidden="true">A<i id="af-dot"></i></div>
        <div class="af-mac-txt"><b id="af-mac-titulo">Verificando o Mac…</b><span id="af-mac-sub"></span></div>
      </div>

      <section class="panel" aria-label="Mensagens e ao vivo">
        <div class="panel-topo">
          <div class="af-seg" role="group" aria-label="Seções">
            <button type="button" data-vista="mensagens" aria-pressed="true">Mensagens</button>
            <button type="button" data-vista="ao-vivo" aria-pressed="false">Ao vivo</button>
          </div>
        </div>
        <div id="v-mensagens">
          <div class="af-pilhas" role="tablist" aria-label="Pilhas" id="af-pilhas"></div>
          <ul class="af-lista" id="af-lista" role="tabpanel"></ul>
        </div>
        <div id="v-ao-vivo" hidden>
          <ul class="af-falas" id="af-falas" aria-live="polite"></ul>
          <p class="af-nota" style="margin:.6rem 0 0">Aparece aqui quando o Alfred está ligado no Mac com <code>ALFRED_AO_VIVO=ligado</code>.</p>
        </div>
      </section>

      <details class="panel af-ativ-det">
        <summary><span class="panel-title">O que o Alfred fez</span></summary>
        <ul class="af-ativ" id="af-ativ"></ul>
      </details>
    </div>
  </div>
  <div class="af-toast" id="af-toast" role="status" hidden></div>

  <script>
    const $ = (id) => document.getElementById(id);
    const el = (tag, cls, txt) => { const e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; };
    function apiBase() {
      const { origin, pathname } = window.location;
      const root = pathname.replace(/\/views(?:\/pages)?\/[^/]*\.(?:html|php)$/, '').replace(/\/[^/]*\.(?:html|php)$/, '');
      return origin + root + '/backend/api/alfred_painel.php';
    }
    async function api(acao, corpo, extra = '') {
      const res = await fetch(apiBase() + '?acao=' + acao + extra, corpo
        ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corpo), cache: 'no-store' }
        : { cache: 'no-store' });
      const json = await res.json().catch(() => ({ success: false, message: 'Resposta inválida do servidor.' }));
      if (!json.success) { const e = new Error(json.message || 'Erro ao falar com o servidor.'); e.status = res.status; throw e; }
      return json.data;
    }
    const haQuanto = (s) => s == null ? '' : s < 60 ? 'agora há pouco' : s < 3600 ? `há ${Math.floor(s / 60)} min`
      : s < 86400 ? `há ${Math.floor(s / 3600)} h` : `há ${Math.floor(s / 86400)} dias`;
    const hora = (q) => new Date(q * 1000).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
    function toast(msg) { const t = $('af-toast'); t.textContent = msg; t.hidden = false; clearTimeout(toast.t); toast.t = setTimeout(() => (t.hidden = true), 3200); }

    const ESTADOS = { aguardando: 'esperando você chamar', ouvindo: 'ouvindo', pensando: 'pensando', falando: 'falando',
                      pausado: 'pausado', carregando: 'ligando', erro: 'parou com erro' };
    const PILHAS = [['voce', 'Para você'], ['rascunho', 'Prontas'], ['ignorar', 'De lado'], ['feitos', 'Resolvidos']];
    const VAZIO = {
      voce: ['Tudo em dia.', 'Quando algo precisar de você, aparece aqui.'],
      rascunho: ['Nenhuma resposta esperando.', 'Respostas que o Alfred preparar esperam aqui pela sua aprovação.'],
      ignorar: ['Nada deixado de lado.', 'Promoções, grupos e avisos automáticos vêm para cá.'],
      feitos: ['Nada resolvido hoje ainda.', 'O que você enviar, ler ou descartar fica aqui por 24 horas.'],
    };
    const ROTULO = { enviado: 'Resposta enviada', aprovado: 'Aprovada — o Mac envia no próximo ciclo', lido: 'Marcado como lido', descartado: 'Descartado', erro: 'Não consegui enviar' };
    let dados = null, pilha = 'voce', vista = 'mensagens', semAcesso = false;
    const editados = new Map();

    function desenharMac(mac) {
      const d = mac.detalhes || {};
      const est = mac.online ? 'ok' : 'erro';
      $('af-dot').className = est;
      $('af-pill').className = 'af-pill ' + est;
      $('af-pill-txt').textContent = mac.online ? 'Online' : mac.visto_ha == null ? 'Nunca conectou' : 'Offline ' + haQuanto(mac.visto_ha);
      const estado = ESTADOS[d.estado] || d.estado || 'online';
      $('af-mac-titulo').textContent = mac.online ? estado[0].toUpperCase() + estado.slice(1)
        : mac.visto_ha == null ? 'Alfred nunca conectou' : 'Alfred desligado no Mac';
      const partes = mac.online
        ? [d.ciclo_ligado ? 'Lendo mensagens' : 'Mensagens desligadas', d.versao]
        : [mac.visto_ha == null ? 'Ligue o Alfred no Mac' : 'Último sinal ' + haQuanto(mac.visto_ha)];
      $('af-mac-sub').textContent = partes.filter(Boolean).join(' · ');
    }

    function grupos() {
      const g = { voce: [], rascunho: [], ignorar: [], feitos: [] };
      for (const i of dados.itens) (i.estado === 'aberto' ? g[i.pilha] : g.feitos)?.push(i);
      return g;
    }

    function desenharMensagens() {
      const g = grupos();
      const abas = $('af-pilhas');
      abas.replaceChildren(...PILHAS.map(([k, nome]) => {
        const b = el('button', 'af-aba', nome);
        b.type = 'button'; b.setAttribute('role', 'tab'); b.setAttribute('aria-selected', String(k === pilha));
        b.appendChild(el('span', 'n', String(g[k].length)));
        b.onclick = () => { pilha = k; desenharMensagens(); };
        return b;
      }));
      const lista = $('af-lista');
      if (!g[pilha].length) {
        const li = el('li', 'af-vazio'); li.append(el('b', '', VAZIO[pilha][0]), VAZIO[pilha][1]);
        lista.replaceChildren(li);
      } else lista.replaceChildren(...g[pilha].map(item));
      const ativ = dados.atividade || [];
      $('af-ativ').replaceChildren(...(ativ.length ? ativ.slice(0, 20).map((a) => {
        const li = el('li', a.nivel, `${hora(a.quando)} · ${a.texto}`); return li;
      }) : [el('li', '', 'Ainda nada por aqui.')]));
    }

    function botao(txt, fn, pri) { const b = el('button', 'af-btn' + (pri ? ' pri' : ''), txt); b.type = 'button'; b.onclick = () => { b.disabled = true; fn(); }; return b; }

    function item(i) {
      const li = el('li', 'af-item');
      const topo = el('div', 'af-item-topo');
      topo.appendChild(el('span', 'af-ini', i.canal === 'email' ? '✉︎' : (String(i.remetente || '?').trim()[0] || '?').toUpperCase()));
      const quem = el('b', '', i.remetente);
      if (i.prioridade && i.estado === 'aberto') quem.appendChild(el('span', 'af-urgente', 'Urgente'));
      topo.append(quem, el('small', '', hora(i.recebido_em)));
      li.append(topo, el('p', 'af-resumo', (i.assunto ? i.assunto + '. ' : '') + i.resumo));
      const acoes = el('div', 'af-acoes');
      if (i.estado !== 'aberto') {
        li.appendChild(el('div', 'af-selo' + (i.estado === 'erro' ? ' erro' : ''), (ROTULO[i.estado] || i.estado) + (i.erro ? ': ' + i.erro : '')));
        if (i.texto_final) li.appendChild(el('p', 'af-nota', '“' + i.texto_final + '”'));
        if (['lido', 'descartado', 'erro'].includes(i.estado)) acoes.appendChild(botao('Reabrir', () => decidir(i.id, 'reabrir')));
      } else {
        const ta = el('textarea', 'af-texto'); ta.id = 'r-' + i.id;
        ta.value = editados.has(i.id) ? editados.get(i.id) : (i.rascunho || '');
        ta.setAttribute('aria-label', i.rascunho ? 'Resposta preparada pelo Alfred' : 'Sua resposta');
        ta.placeholder = 'Sua resposta';
        ta.oninput = () => editados.set(i.id, ta.value);
        li.appendChild(ta);
        acoes.appendChild(botao('Enviar resposta', () => {
          const txt = ta.value.trim();
          if (!txt) { toast('Escreva a resposta antes de enviar.'); desenharMensagens(); return; }
          if (!confirm(`Enviar para ${i.remetente}?\n\n${txt}`)) { desenharMensagens(); return; }
          decidir(i.id, 'enviar', { texto: txt });
        }, true));
        if (i.pilha !== 'voce') acoes.appendChild(botao('Isso é comigo', () => decidir(i.id, 'mover', { pilha: 'voce' })));
        acoes.appendChild(botao('Marcar como lido', () => decidir(i.id, 'lido')));
        acoes.appendChild(botao('Descartar', () => decidir(i.id, 'descartar')));
      }
      li.appendChild(acoes);
      return li;
    }

    async function decidir(id, decisao, extra = {}) {
      try {
        const r = await api('decidir', { id, decisao, ...extra });
        editados.delete(id);
        toast({ enviar: 'Aprovada. O Mac envia em seguida.', lido: 'Marcado como lido.', descartar: 'Descartado.', mover: 'Movido.', reabrir: 'Reaberto.' }[decisao] || 'Feito.');
      } catch (e) { toast(e.message); }
      await carregar();
    }

    function semPermissao(msg) {
      semAcesso = true;
      $('af-mac-titulo').textContent = msg; $('af-mac-sub').textContent = '';
      $('af-pill').className = 'af-pill erro'; $('af-pill-txt').textContent = 'Sem acesso';
      document.querySelectorAll('[data-vista]').forEach((b) => (b.disabled = true));
      $('af-lista').replaceChildren(); $('af-pilhas').replaceChildren(); estadoEnvio();
    }

    async function carregar() {
      if (semAcesso) return;
      try {
        dados = await api('resumo');
        desenharMac(dados.mac);
        macOnline = dados.mac.online; estadoEnvio();
        desenharMensagens();
      } catch (e) {
        if (e.status === 403) return semPermissao(e.message);
        $('af-mac-titulo').textContent = 'Não foi possível falar com o servidor'; $('af-mac-sub').textContent = e.message;
      }
    }

    // ── Ao vivo ──
    let ultimoId = 0, timerAv = null;
    function fala(e) {
      switch (e.tipo) {
        case 'chamado': case 'voce': case 'alfred': {
          const li = el('li', 'af-fala ' + (e.tipo === 'alfred' ? 'alfred' : 'voce'), e.texto);
          li.appendChild(el('small', '', hora(e.quando))); return li;
        }
        case 'acao': return el('li', 'af-sis', 'Usou: ' + e.texto);
        case 'erro': return el('li', 'af-sis erro', e.texto);
        case 'info': return el('li', 'af-sis', e.texto);
        default: return null;
      }
    }
    async function puxarAoVivo() {
      clearTimeout(timerAv);
      if (vista !== 'ao-vivo' || semAcesso) return;
      if (document.visibilityState === 'visible') {
        try {
          const r = await api('ao_vivo', null, '&desde=' + ultimoId);
          const lista = $('af-falas');
          const noFim = lista.scrollTop + lista.clientHeight >= lista.scrollHeight - 30;
          if (!ultimoId && !r.eventos.length) lista.replaceChildren(el('li', 'af-sis', r.online ? 'Nada falado ainda.' : 'O Alfred está sem sinal.'));
          else if (!ultimoId) lista.replaceChildren();
          for (const e of r.eventos) { ultimoId = Math.max(ultimoId, e.id); const li = fala(e); if (li) lista.appendChild(li); }
          if (noFim) lista.scrollTop = lista.scrollHeight;
        } catch (e) { if (e.status === 403) return semPermissao(e.message); }
      }
      timerAv = setTimeout(puxarAoVivo, 2000);
    }

    document.querySelectorAll('[data-vista]').forEach((b) => b.addEventListener('click', () => {
      vista = b.dataset.vista;
      document.querySelectorAll('[data-vista]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      $('v-mensagens').hidden = vista !== 'mensagens';
      $('v-ao-vivo').hidden = vista !== 'ao-vivo';
      puxarAoVivo();
    }));
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') { carregar(); puxarAoVivo(); puxarConversa(); } });

    // ── Falar com o Alfred (texto ou voz; a voz é transcrita pelo próprio navegador) ──
    let timerConversa = null, macOnline = null;
    const lidos = new Set();
    try { $('af-ler').checked = localStorage.getItem('alfred.lerVoz') === '1'; } catch (_) {}
    $('af-ler').onchange = () => { liberarVoz(); try { localStorage.setItem('alfred.lerVoz', $('af-ler').checked ? '1' : '0'); } catch (_) {} };

    function lerEmVozAlta(txt) {
      if (!$('af-ler').checked || !('speechSynthesis' in window)) return;
      const u = new SpeechSynthesisUtterance(txt);
      u.lang = 'pt-BR';
      const v = speechSynthesis.getVoices().find((x) => x.lang && x.lang.toLowerCase().startsWith('pt'));
      if (v) u.voice = v;
      speechSynthesis.speak(u);
    }

    function desenharConversa(pedidos, inicial) {
      const lista = $('af-conversa');
      if (!pedidos.length) { lista.replaceChildren(boasVindas()); return false; }
      const itens = [];
      let pendente = false;
      for (const p of pedidos) {
        const eu = el('li', 'af-fala voce', p.texto); eu.appendChild(el('small', '', hora(p.criado_em))); itens.push(eu);
        if (p.estado === 'novo' || p.estado === 'pegou') { pendente = true; itens.push(el('li', 'af-fala alfred pensando', 'pensando')); continue; }
        const ele = el('li', 'af-fala alfred' + (p.estado === 'erro' ? ' erro' : ''), p.resposta || '');
        if (p.respondido_em) ele.appendChild(el('small', '', hora(p.respondido_em)));
        itens.push(ele);
        if (!lidos.has(p.id)) { lidos.add(p.id); if (!inicial && p.estado === 'respondido') lerEmVozAlta(p.resposta || ''); }
      }
      lista.replaceChildren(...itens);
      lista.scrollTop = lista.scrollHeight;
      return pendente;
    }

    const SUGESTOES = ['Que horas são?', 'Qual meu saldo?', 'Toca uma música', 'Me lembra de beber água às 15h'];
    function boasVindas() {
      const li = el('li', 'af-boasvindas');
      li.append(el('div', 'af-avatar', 'A'), el('b', '', 'Às suas ordens, senhor.'),
        el('span', '', 'Escreva ou toque no microfone. O Alfred responde daqui mesmo.'));
      const chips = el('div', 'af-chips');
      for (const t of SUGESTOES) {
        const c = el('button', 'af-chip', t); c.type = 'button'; c.disabled = macOnline === false || semAcesso;
        c.onclick = () => { $('af-pedido').value = t; $('af-form').requestSubmit(); };
        chips.appendChild(c);
      }
      li.appendChild(chips);
      return li;
    }

    function estadoEnvio() {
      const off = macOnline === false;
      $('af-pedido').placeholder = off ? 'O Alfred está desligado no Mac' : 'Peça algo ao Alfred…';
      ['af-pedido', 'af-enviar', 'af-mic'].forEach((id) => ($(id).disabled = off || semAcesso));
      document.querySelectorAll('.af-chip').forEach((c) => (c.disabled = off || semAcesso));
    }

    async function puxarConversa(inicial = false) {
      clearTimeout(timerConversa);
      if (semAcesso) return;
      try {
        const r = await api('conversa');
        macOnline = r.online; estadoEnvio();
        if (desenharConversa(r.pedidos, inicial)) timerConversa = setTimeout(() => puxarConversa(), 2000);
      } catch (e) {
        if (e.status === 403) return semPermissao(e.message);
        timerConversa = setTimeout(() => puxarConversa(), 4000);   // rede do celular oscila: tenta de novo
      }
    }

    // O iPhone só deixa a página falar depois de um toque: libera a voz no envio e ao marcar a opção.
    function liberarVoz() {
      if ($('af-ler').checked && 'speechSynthesis' in window) speechSynthesis.speak(new SpeechSynthesisUtterance(''));
    }

    $('af-form').addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const txt = $('af-pedido').value.trim();
      if (!txt) return;
      liberarVoz();
      $('af-enviar').disabled = true;
      try { await api('pedir', { texto: txt }); $('af-pedido').value = ''; }
      catch (e) { toast(e.message); }
      $('af-enviar').disabled = false;
      puxarConversa();
    });

    const Reconhecer = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (Reconhecer) {
      const mic = $('af-mic');
      let rec = null;
      mic.hidden = false;
      mic.onclick = () => {
        if (rec) { rec.stop(); return; }
        rec = new Reconhecer();
        rec.lang = 'pt-BR'; rec.interimResults = true; rec.continuous = false;
        let final = '';
        rec.onresult = (e) => {
          let parcial = '';
          for (const r of e.results) (r.isFinal ? (final = r[0].transcript) : (parcial += r[0].transcript));
          $('af-pedido').value = final || parcial;
        };
        rec.onerror = (e) => { if (e.error !== 'no-speech' && e.error !== 'aborted') toast('Não consegui ouvir (' + e.error + ').'); };
        rec.onend = () => {
          rec = null; mic.classList.remove('gravando'); mic.setAttribute('aria-pressed', 'false');
          if (final.trim()) $('af-form').requestSubmit();
        };
        mic.classList.add('gravando'); mic.setAttribute('aria-pressed', 'true');
        rec.start();
      };
    }

    puxarConversa(true);
    carregar();
    setInterval(() => { if (document.visibilityState === 'visible' && !document.activeElement?.matches('textarea')) carregar(); }, 20000);
  </script>
</body>
</html>
