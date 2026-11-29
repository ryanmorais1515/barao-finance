<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>WhatsApp</title>
  <link rel="stylesheet" href="../../css/app.css?v=<?= @filemtime(__DIR__ . '/../../css/app.css') ?>" />
  <script src="../../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../../js/app-runtime.js') ?>"></script>
  <style>
    .wa { max-width: 560px; margin: 0 auto; display: flex; flex-direction: column; gap: 1rem; }
    .wa-hero { padding: 1.75rem 1.25rem 1.5rem; text-align: center; display: flex; flex-direction: column; align-items: center; gap: .35rem; }
    .wa-avatar { position: relative; width: 76px; height: 76px; margin-bottom: .5rem; }
    .wa-avatar img, .wa-avatar .ini { width: 76px; height: 76px; border-radius: 50%; object-fit: cover; background: var(--bg-input); display: grid; place-items: center; font-size: 1.8rem; font-weight: 800; color: var(--text-muted); }
    .wa-avatar .dot { position: absolute; right: 2px; bottom: 2px; width: 18px; height: 18px; border-radius: 50%; border: 3px solid var(--bg-card); background: var(--text-muted); }
    .wa-avatar .dot.ok { background: #25D366; }
    .wa-avatar .dot.erro { background: var(--danger); }
    .wa-avatar .dot.espera { background: #F5A524; }
    .wa-nome { font-size: 1.15rem; font-weight: 800; color: var(--text-heading); }
    .wa-num { font-size: .9rem; color: var(--text-muted); }
    .wa-estado { margin-top: .6rem; font-size: .95rem; font-weight: 700; }
    .wa-estado.ok { color: var(--success); }
    .wa-estado.erro { color: var(--danger-text); }
    .wa-estado.espera { color: var(--warning-text); }
    .wa-motivo { font-size: .84rem; color: var(--text-muted); max-width: 380px; line-height: 1.45; }
    .wa-btn { min-height: 48px; padding: 0 1.4rem; border-radius: 14px; border: 0; background: #25D366; color: #fff; font-size: .95rem; font-weight: 800; cursor: pointer; margin-top: .9rem; }
    .wa-btn:disabled { opacity: .6; cursor: default; }
    .wa-btn.sec { background: var(--bg-input); color: var(--text-heading); border: 1.5px solid var(--border); }
    .wa-link { background: none; border: 0; color: var(--primary); font-weight: 700; font-size: .85rem; cursor: pointer; padding: .4rem; }

    .wa-passo { padding: 1.25rem; display: flex; flex-direction: column; gap: .9rem; }
    .wa-passo h2 { margin: 0; font-size: 1rem; color: var(--text-heading); }
    .wa-codigo { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 2.1rem; font-weight: 800; letter-spacing: .18em; text-align: center; color: var(--text-heading); padding: 1rem .5rem; background: var(--bg-input); border-radius: 14px; user-select: all; }
    .wa-qr { display: block; width: 240px; max-width: 100%; margin: 0 auto; background: #fff; padding: 10px; border-radius: 14px; }
    .wa-steps { margin: 0; padding: 0; list-style: none; counter-reset: p; display: flex; flex-direction: column; gap: .55rem; }
    .wa-steps li { counter-increment: p; display: grid; grid-template-columns: 26px 1fr; gap: .6rem; font-size: .88rem; color: var(--text-body); line-height: 1.4; }
    .wa-steps li::before { content: counter(p); width: 26px; height: 26px; border-radius: 50%; background: var(--bg-input); color: var(--text-heading); font-weight: 800; font-size: .8rem; display: grid; place-items: center; }
    .wa-steps b { color: var(--text-heading); }
    .wa-aguarde { display: flex; align-items: center; justify-content: center; gap: .5rem; font-size: .84rem; color: var(--text-muted); }
    .wa-aguarde::before { content: ''; width: 14px; height: 14px; border: 2px solid var(--border); border-top-color: #25D366; border-radius: 50%; animation: gira .8s linear infinite; }
    @keyframes gira { to { transform: rotate(360deg); } }
    .wa-rodape { display: flex; justify-content: center; gap: .4rem; flex-wrap: wrap; }

    .wa-saude { padding: .4rem 1.1rem; }
    .wa [hidden] { display: none !important; }
    .wa-saude summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; min-height: 48px; font-size: .88rem; font-weight: 700; color: var(--text-heading); }
    .wa-saude summary::-webkit-details-marker { display: none; }
    .wa-saude summary .resumo { font-weight: 600; color: var(--text-muted); font-size: .82rem; }
    .wa-linha { display: flex; justify-content: space-between; align-items: center; gap: .75rem; padding: .7rem 0; border-top: 1px solid var(--border); font-size: .86rem; color: var(--text-body); }
    .wa-linha .st { font-weight: 700; white-space: nowrap; }
    .wa-linha .st.ok { color: var(--success); }
    .wa-linha .st.erro { color: var(--danger-text); }
    .wa-mini { min-height: 32px; padding: 0 .8rem; border-radius: 999px; border: 1.5px solid var(--border); background: var(--bg-card); color: var(--text-heading); font-size: .78rem; font-weight: 700; cursor: pointer; }
  </style>
</head>
<body class="inner-page">

  <div class="page-header">
    <div class="page-header-left">
      <h1>WhatsApp</h1>
      <p>Conexão do robô com o seu número</p>
    </div>
  </div>

  <div class="wa">
    <div class="card wa-hero" id="wa-hero" aria-live="polite">
      <div class="wa-aguarde">Verificando a conexão…</div>
    </div>
    <div class="card wa-passo" id="wa-passo" hidden></div>
    <details class="card wa-saude" id="wa-saude" hidden>
      <summary><span>Detalhes técnicos</span><span class="resumo" id="wa-saude-resumo"></span></summary>
      <div id="wa-saude-lista"></div>
    </details>
  </div>

  <script>
    const $ = (id) => document.getElementById(id);
    const el = (tag, cls, txt) => { const e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; };
    let info = null, espera = null, modo = null;   // modo: 'codigo' | 'qr' enquanto reconecta

    function apiBase() {
      const { origin, pathname } = window.location;
      const root = pathname.replace(/\/views(?:\/pages)?\/[^/]*\.(?:html|php)$/, '').replace(/\/[^/]*\.(?:html|php)$/, '');
      return origin + root + '/backend/api';
    }
    async function api(body) {
      const res = await fetch(apiBase() + '/whatsapp.php', body
        ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body), cache: 'no-store' }
        : { cache: 'no-store' });
      const json = await res.json();
      if (!json.success) throw new Error(json.message || 'Erro ao falar com o servidor.');
      return json.data;
    }
    const fmtNum = (n) => { const m = String(n || '').replace(/\D/g, '').match(/^55(\d{2})(\d{4,5})(\d{4})$/); return m ? `(${m[1]}) ${m[2]}-${m[3]}` : (n || ''); };
    const quando = (s) => { const d = new Date(s); return isNaN(d) ? '' : d.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }); };

    async function verificar() {
      try {
        info = await api();
        if (info.estado === 'open') { pararEspera(); modo = null; }
        render();
      } catch (e) {
        $('wa-hero').replaceChildren(el('div', 'wa-estado erro', 'Não foi possível verificar'), el('div', 'wa-motivo', e.message));
      }
    }

    function render() {
      const ok = info.estado === 'open', conectando = info.estado === 'connecting';
      const cls = ok ? 'ok' : conectando ? 'espera' : 'erro';
      const hero = $('wa-hero');
      hero.replaceChildren();

      const av = el('div', 'wa-avatar');
      if (info.foto) {
        const img = el('img'); img.src = info.foto; img.alt = ''; img.referrerPolicy = 'no-referrer';
        img.onerror = () => img.replaceWith(el('div', 'ini', (info.nome || '?')[0]));
        av.appendChild(img);
      } else av.appendChild(el('div', 'ini', (info.nome || '?')[0]));
      av.appendChild(el('span', 'dot ' + cls));
      hero.append(av, el('div', 'wa-nome', info.nome || 'Robô do WhatsApp'), el('div', 'wa-num', fmtNum(info.numero)));

      if (ok) {
        hero.append(el('div', 'wa-estado ok', 'Conectado e funcionando'),
          el('div', 'wa-motivo', 'Pode mandar mensagens e áudios para o robô normalmente.'));
      } else if (!info.servidor_ok) {
        hero.append(el('div', 'wa-estado erro', 'Servidor fora do ar'),
          el('div', 'wa-motivo', 'O servidor da Evolution não está respondendo. Quando ele voltar, esta tela mostra a conexão de novo.'));
      } else {
        hero.append(el('div', 'wa-estado ' + cls, conectando ? 'Conectando…' : 'Desconectado'
          + (info.desconectado_em ? ' desde ' + quando(info.desconectado_em) : '')));
        hero.appendChild(el('div', 'wa-motivo', (info.motivo ? info.motivo + ' ' : '') + 'Enquanto isso, o robô não recebe mensagens.'));
        if (!modo) {
          const b = el('button', 'wa-btn', 'Reconectar agora');
          b.type = 'button';
          b.onclick = () => gerar(window.matchMedia('(min-width: 900px)').matches ? 'qr' : 'codigo');
          hero.appendChild(b);
        }
      }
      $('wa-passo').hidden = ok || !modo;
      renderSaude();
    }

    function renderSaude() {
      const lista = $('wa-saude-lista');
      lista.replaceChildren();
      const linhas = [
        ['Servidor da Evolution', info.servidor_ok],
        ['Número conectado', info.estado === 'open'],
        ['Mensagens chegando no app (webhook)', info.webhook_ok, !info.webhook_ok && info.servidor_ok ? ['Corrigir', { acao: 'corrigir_webhook' }] : null],
        ['Número que pode dar comandos', !!info.numero_autorizado, null, fmtNum(info.numero_autorizado)],
      ];
      let problemas = 0;
      linhas.forEach(([rot, ok, acao, txt]) => {
        if (!ok) problemas++;
        const l = el('div', 'wa-linha');
        l.appendChild(el('span', null, rot));
        if (acao) {
          const b = el('button', 'wa-mini', acao[0]); b.type = 'button';
          b.onclick = () => executar(b, acao[1]);
          l.appendChild(b);
        } else l.appendChild(el('span', 'st ' + (ok ? 'ok' : 'erro'), txt || (ok ? 'OK' : 'Com problema')));
        lista.appendChild(l);
      });
      const r = el('div', 'wa-linha');
      r.appendChild(el('span', null, 'Instância ' + info.instancia));
      const br = el('button', 'wa-mini', 'Reiniciar'); br.type = 'button';
      br.onclick = () => executar(br, { acao: 'reiniciar' });
      r.appendChild(br);
      lista.appendChild(r);

      $('wa-saude-resumo').textContent = problemas ? `${problemas} item(ns) com problema` : 'tudo certo';
      $('wa-saude').hidden = false;
      if (problemas && info.estado === 'open') $('wa-saude').open = true;   // conectado mas com algo errado: mostra
    }

    async function executar(botao, corpo) {
      const txt = botao.textContent;
      botao.disabled = true; botao.textContent = '…';
      try { await api(corpo); setTimeout(verificar, 1500); }
      catch (e) { alert(e.message); }
      finally { botao.disabled = false; botao.textContent = txt; }
    }

    function pararEspera() { if (espera) { clearInterval(espera); espera = null; } }

    async function gerar(qual) {
      modo = qual;
      render();
      const passo = $('wa-passo');
      passo.hidden = false;
      passo.replaceChildren(el('div', 'wa-aguarde', qual === 'codigo' ? 'Gerando o código…' : 'Gerando o QR Code…'));
      try {
        const r = await api({ acao: 'conectar', numero: qual === 'codigo' ? (info.numero || info.numero_autorizado || '') : '' });
        if (r.conectado) { modo = null; return verificar(); }
        passo.replaceChildren();
        const steps = el('ol', 'wa-steps');
        // O texto do passo fica num único bloco: na grade do <li>, cada pedaço solto virava uma célula.
        const li = (html) => { const l = el('li'); const txt = el('span'); html.forEach((p) => txt.append(typeof p === 'string' ? p : el('b', null, p.b))); l.appendChild(txt); steps.appendChild(l); };
        if (qual === 'codigo') {
          if (!r.codigo) throw new Error('A Evolution não gerou o código. Tente pelo QR Code.');
          const c = String(r.codigo);
          passo.append(el('h2', null, 'Digite este código no WhatsApp'), el('div', 'wa-codigo', c.length === 8 ? c.slice(0, 4) + '-' + c.slice(4) : c));
          li(['Abra o WhatsApp e vá em ', { b: 'Configurações → Aparelhos conectados' }, '.']);
          li(['Toque em ', { b: 'Conectar um aparelho' }, ' e depois em ', { b: 'Conectar com número de telefone' }, '.']);
          li(['Digite o código acima.']);
        } else {
          if (!r.qr) throw new Error('A Evolution não gerou o QR Code. Tente de novo.');
          const img = el('img', 'wa-qr'); img.src = r.qr; img.alt = 'QR Code para conectar o WhatsApp';
          passo.append(el('h2', null, 'Leia este QR Code com o celular'), img);
          li(['No WhatsApp do celular, vá em ', { b: 'Configurações → Aparelhos conectados' }, '.']);
          li(['Toque em ', { b: 'Conectar um aparelho' }, ' e aponte a câmera para o código.']);
        }
        passo.append(steps, el('div', 'wa-aguarde', 'Aguardando o celular confirmar…'));
        const rod = el('div', 'wa-rodape');
        const outro = el('button', 'wa-link', qual === 'codigo' ? 'Prefiro QR Code' : 'Prefiro digitar um código'); outro.type = 'button';
        outro.onclick = () => gerar(qual === 'codigo' ? 'qr' : 'codigo');
        const novo = el('button', 'wa-link', 'Gerar outro'); novo.type = 'button';
        novo.onclick = () => gerar(qual);
        rod.append(novo, outro);
        passo.appendChild(rod);
        // Confere a cada 4 s se o celular já conectou (por até 3 min).
        pararEspera();
        let n = 0;
        espera = setInterval(() => { if (++n > 45) pararEspera(); verificar(); }, 4000);
      } catch (e) {
        passo.replaceChildren(el('div', 'wa-motivo', e.message));
        const de = el('button', 'wa-link', 'Tentar de novo'); de.type = 'button'; de.onclick = () => gerar(qual);
        passo.appendChild(de);
      }
    }

    verificar();
  </script>
</body>
</html>
