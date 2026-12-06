<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>Alfred</title>
  <link rel="stylesheet" href="../../css/app.css?v=<?= @filemtime(__DIR__ . '/../../css/app.css') ?>" />
  <script src="../../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../../js/app-runtime.js') ?>"></script>
  <style>
    .af { max-width: 760px; margin: 0 auto; display: flex; flex-direction: column; gap: 1rem; }
    .af-mac { display: flex; align-items: center; gap: .75rem; padding: 1rem 1.25rem; }
    .af-dot { width: 12px; height: 12px; border-radius: 50%; background: var(--text-muted); flex: none; }
    .af-dot.ok { background: var(--success); box-shadow: 0 0 0 4px color-mix(in srgb, var(--success) 20%, transparent); }
    .af-dot.erro { background: var(--danger); }
    .af-mac-txt { display: flex; flex-direction: column; gap: .1rem; min-width: 0; }
    .af-mac-txt b { color: var(--text-heading); font-size: 1rem; }
    .af-mac-txt span { color: var(--text-muted); font-size: .84rem; }
    .af-abas { display: flex; gap: .4rem; flex-wrap: wrap; }
    .af-aba { min-height: 40px; padding: 0 1rem; border-radius: 999px; border: 1.5px solid var(--border); background: var(--bg-card);
              color: var(--text-heading); font-weight: 700; font-size: .88rem; cursor: pointer; }
    .af-aba[aria-pressed="true"], .af-aba[aria-selected="true"] { background: var(--primary); border-color: var(--primary); color: #fff; }
    .af-aba .n { opacity: .75; margin-left: .3rem; font-weight: 600; }
    .af-lista { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .6rem; }
    .af-item { padding: 1rem 1.1rem; display: flex; flex-direction: column; gap: .45rem; }
    .af-item-topo { display: flex; justify-content: space-between; gap: .75rem; align-items: baseline; }
    .af-item-topo b { color: var(--text-heading); }
    .af-item-topo small, .af-nota { color: var(--text-muted); font-size: .8rem; }
    .af-urgente { color: var(--danger-text); font-size: .72rem; font-weight: 800; text-transform: uppercase; margin-left: .4rem; }
    .af-resumo { color: var(--text-body, inherit); font-size: .92rem; line-height: 1.45; margin: 0; }
    .af-selo { font-size: .8rem; font-weight: 700; color: var(--text-muted); }
    .af-selo.erro { color: var(--danger-text); }
    .af-texto { width: 100%; min-height: 90px; padding: .7rem .8rem; border-radius: 12px; border: 1.5px solid var(--border);
                background: var(--bg-input); color: var(--text-heading); font: inherit; resize: vertical; box-sizing: border-box; }
    .af-acoes { display: flex; flex-wrap: wrap; gap: .4rem; }
    .af-btn { min-height: 40px; padding: 0 1rem; border-radius: 12px; border: 1.5px solid var(--border); background: var(--bg-input);
              color: var(--text-heading); font-weight: 700; font-size: .86rem; cursor: pointer; }
    .af-btn.pri { background: var(--primary); border-color: var(--primary); color: #fff; }
    .af-btn:disabled { opacity: .6; cursor: default; }
    .af-vazio { padding: 1.5rem 1.25rem; text-align: center; color: var(--text-muted); }
    .af-vazio b { display: block; color: var(--text-heading); margin-bottom: .25rem; }
    .af-falas { list-style: none; margin: 0; padding: 1rem; display: flex; flex-direction: column; gap: .5rem; max-height: 62vh; overflow-y: auto; }
    .af-fala { max-width: 82%; padding: .55rem .8rem; border-radius: 14px; font-size: .92rem; line-height: 1.4; }
    .af-fala small { display: block; font-size: .7rem; color: var(--text-muted); margin-top: .2rem; }
    .af-fala.voce { align-self: flex-end; background: var(--primary); color: #fff; border-bottom-right-radius: 4px; }
    .af-fala.voce small { color: rgba(255,255,255,.75); }
    .af-fala.alfred { align-self: flex-start; background: var(--bg-input); color: var(--text-heading); border-bottom-left-radius: 4px; }
    .af-sis { align-self: center; font-size: .78rem; color: var(--text-muted); }
    .af-sis.erro { color: var(--danger-text); }
    .af-ativ { list-style: none; margin: .5rem 0 0; padding: 0; font-size: .84rem; color: var(--text-muted); }
    .af-ativ li { padding: .35rem 0; border-bottom: 1px solid var(--border); }
    .af-ativ li.erro { color: var(--danger-text); }
    .af-chat { padding: 1rem; display: flex; flex-direction: column; gap: .75rem; }
    .af-chat h2 { margin: 0; font-size: 1rem; color: var(--text-heading); }
    .af-chat .af-falas { max-height: 46vh; padding: 0; }
    .af-fala.pensando { opacity: .7; font-style: italic; }
    .af-fala.erro { background: color-mix(in srgb, var(--danger) 14%, var(--bg-input)); color: var(--danger-text); }
    .af-form { display: flex; gap: .4rem; }
    .af-form input { flex: 1; min-width: 0; min-height: 44px; padding: 0 .9rem; border-radius: 12px; border: 1.5px solid var(--border);
                     background: var(--bg-input); color: var(--text-heading); font: inherit; font-size: 16px; }
    .af-mic { width: 44px; padding: 0; font-size: 1.15rem; }
    .af-mic.gravando { background: var(--danger); border-color: var(--danger); color: #fff; }
    .af-ler { display: flex; align-items: center; gap: .45rem; font-size: .84rem; color: var(--text-muted); }
    .af-toast { position: fixed; left: 50%; bottom: 1.25rem; transform: translateX(-50%); background: var(--text-heading); color: var(--bg-card);
                padding: .7rem 1.1rem; border-radius: 12px; font-weight: 600; font-size: .9rem; z-index: 10; }
  </style>
</head>
<body class="inner-page">
  <div class="page-header">
    <div class="page-header-left">
      <h1>Alfred</h1>
      <p>Seu assistente no Mac: mensagens e o que ele está ouvindo</p>
    </div>
  </div>

  <div class="af">
    <div class="card af-mac" aria-live="polite">
      <span class="af-dot" id="af-dot"></span>
      <div class="af-mac-txt"><b id="af-mac-titulo">Verificando o Mac…</b><span id="af-mac-sub"></span></div>
    </div>

    <section class="card af-chat" aria-labelledby="af-chat-titulo">
      <h2 id="af-chat-titulo">Falar com o Alfred</h2>
      <ul class="af-falas" id="af-conversa" aria-live="polite"></ul>
      <form class="af-form" id="af-form" autocomplete="off">
        <input id="af-pedido" maxlength="2000" placeholder="Peça algo ao Alfred…" aria-label="Pedido para o Alfred" enterkeyhint="send" />
        <button class="af-btn af-mic" id="af-mic" type="button" aria-label="Falar" aria-pressed="false" hidden>🎤</button>
        <button class="af-btn pri" id="af-enviar" type="submit">Enviar</button>
      </form>
      <label class="af-ler"><input type="checkbox" id="af-ler" /> Ler respostas em voz alta</label>
    </section>

    <div class="af-abas" role="group" aria-label="Seções">
      <button class="af-aba" type="button" data-vista="mensagens" aria-pressed="true">Mensagens</button>
      <button class="af-aba" type="button" data-vista="ao-vivo" aria-pressed="false">Ao vivo</button>
    </div>

    <section id="v-mensagens">
      <div class="af-abas" role="tablist" aria-label="Pilhas" id="af-pilhas" style="margin-bottom:.75rem"></div>
      <ul class="af-lista" id="af-lista" role="tabpanel"></ul>
      <details class="card" style="margin-top:1rem">
        <summary style="cursor:pointer;font-weight:700">O que o Alfred fez</summary>
        <ul class="af-ativ" id="af-ativ"></ul>
      </details>
    </section>

    <section id="v-ao-vivo" hidden>
      <div class="card">
        <ul class="af-falas" id="af-falas" aria-live="polite"></ul>
      </div>
      <p class="af-nota" style="margin-top:.5rem">Aparece aqui quando o Alfred está ligado no Mac com <code>ALFRED_AO_VIVO=ligado</code>.</p>
    </section>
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
      $('af-dot').className = 'af-dot ' + (mac.online ? 'ok' : 'erro');
      $('af-mac-titulo').textContent = mac.online ? 'Alfred online' : mac.visto_ha == null ? 'Alfred nunca conectou' : 'Alfred offline';
      const partes = mac.online
        ? [ESTADOS[d.estado] || d.estado, d.ciclo_ligado ? 'lendo mensagens' : 'mensagens desligadas', d.versao]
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
        const li = el('li', 'card af-vazio'); li.append(el('b', '', VAZIO[pilha][0]), VAZIO[pilha][1]);
        lista.replaceChildren(li);
      } else lista.replaceChildren(...g[pilha].map(item));
      const ativ = dados.atividade || [];
      $('af-ativ').replaceChildren(...(ativ.length ? ativ.slice(0, 20).map((a) => {
        const li = el('li', a.nivel, `${hora(a.quando)} · ${a.texto}`); return li;
      }) : [el('li', '', 'Ainda nada por aqui.')]));
    }

    function botao(txt, fn, pri) { const b = el('button', 'af-btn' + (pri ? ' pri' : ''), txt); b.type = 'button'; b.onclick = () => { b.disabled = true; fn(); }; return b; }

    function item(i) {
      const li = el('li', 'card af-item');
      const topo = el('div', 'af-item-topo');
      const quem = el('b', '', (i.canal === 'email' ? '✉︎ ' : '') + i.remetente);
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
      if (!pedidos.length) { lista.replaceChildren(el('li', 'af-sis', 'Pergunte qualquer coisa: hora, saldo, música, lembretes…')); return false; }
      const itens = [];
      let pendente = false;
      for (const p of pedidos) {
        const eu = el('li', 'af-fala voce', p.texto); eu.appendChild(el('small', '', hora(p.criado_em))); itens.push(eu);
        if (p.estado === 'novo' || p.estado === 'pegou') { pendente = true; itens.push(el('li', 'af-fala alfred pensando', 'pensando…')); continue; }
        const ele = el('li', 'af-fala alfred' + (p.estado === 'erro' ? ' erro' : ''), p.resposta || '');
        if (p.respondido_em) ele.appendChild(el('small', '', hora(p.respondido_em)));
        itens.push(ele);
        if (!lidos.has(p.id)) { lidos.add(p.id); if (!inicial && p.estado === 'respondido') lerEmVozAlta(p.resposta || ''); }
      }
      lista.replaceChildren(...itens);
      lista.scrollTop = lista.scrollHeight;
      return pendente;
    }

    function estadoEnvio() {
      const off = macOnline === false;
      $('af-pedido').placeholder = off ? 'O Alfred está desligado no Mac' : 'Peça algo ao Alfred…';
      ['af-pedido', 'af-enviar', 'af-mic'].forEach((id) => ($(id).disabled = off || semAcesso));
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
