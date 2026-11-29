<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
  <title>WhatsApp</title>
  <link rel="stylesheet" href="../../css/app.css" />
  <script src="../../js/app-runtime.js"></script>
  <style>
    .wa-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem; align-items: start; }
    .wa-card { padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem; }
    .wa-perfil { display: flex; align-items: center; gap: .85rem; }
    .wa-foto { width: 52px; height: 52px; border-radius: 50%; object-fit: cover; background: var(--border); flex-shrink: 0; }
    .wa-nome { font-weight: 700; color: var(--text-heading); }
    .wa-num { font-size: .85rem; color: var(--text-muted); }
    .wa-pill { display: inline-flex; align-items: center; gap: .4rem; font-size: .8rem; font-weight: 700; padding: .3rem .7rem; border-radius: 999px; margin-left: auto; white-space: nowrap; }
    .wa-pill::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
    .wa-pill.ok { color: var(--success); background: color-mix(in srgb, var(--success) 12%, transparent); }
    .wa-pill.erro { color: var(--danger-text); background: var(--danger-light); }
    .wa-pill.espera { color: var(--warning-text); background: var(--warning-light); }
    .wa-checks { display: flex; flex-direction: column; gap: .55rem; margin: 0; padding: 0; list-style: none; }
    .wa-checks li { display: flex; gap: .6rem; align-items: flex-start; font-size: .88rem; color: var(--text-heading); }
    .wa-checks li small { display: block; color: var(--text-muted); font-size: .78rem; }
    .wa-checks .ic { flex-shrink: 0; width: 1.2em; text-align: center; }
    .wa-checks button { margin-top: .35rem; }
    .wa-aviso { font-size: .85rem; padding: .7rem .85rem; border-radius: 10px; background: var(--danger-light); color: var(--danger-text); }
    .wa-tabs { display: flex; gap: .4rem; background: var(--bg-input); padding: .25rem; border-radius: 12px; }
    .wa-tabs button { flex: 1; border: 0; background: transparent; padding: .5rem; border-radius: 9px; font-weight: 600; font-size: .85rem; color: var(--text-muted); cursor: pointer; }
    .wa-tabs button[aria-selected="true"] { background: var(--bg-card); color: var(--text-heading); box-shadow: var(--shadow-card); }
    .wa-passos { margin: 0; padding-left: 1.2rem; font-size: .88rem; color: var(--text-heading); display: flex; flex-direction: column; gap: .35rem; }
    .wa-codigo { font-family: ui-monospace, monospace; font-size: 1.8rem; font-weight: 700; letter-spacing: .2em; text-align: center; color: var(--text-heading); padding: .75rem; border: 2px dashed var(--border); border-radius: 12px; user-select: all; }
    .wa-qr { display: block; width: 240px; max-width: 100%; margin: 0 auto; background: #fff; padding: 8px; border-radius: 12px; }
    .wa-status-msg { font-size: .85rem; color: var(--text-muted); text-align: center; }
    .wa-botoes { display: flex; flex-wrap: wrap; gap: .5rem; }
    .acao { display: flex; gap: .55rem; padding: .55rem 0; border-top: 1px solid var(--border); font-size: .85rem; color: var(--text-heading); }
    .acao:first-child { border-top: none; }
    .acao small { display: block; color: var(--text-muted); font-size: .72rem; margin-top: 2px; }
    .wa-h { font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--text-muted); margin: 0; }
  </style>
</head>
<body class="inner-page">

  <div class="page-header">
    <div class="page-header-left">
      <h1>WhatsApp</h1>
      <p>Conexão do robô e o que ele fez a seu pedido</p>
    </div>
    <div class="page-header-actions">
      <button class="btn-sync secondary" type="button" id="wa-atualizar">↻ Verificar</button>
    </div>
  </div>

  <div class="wa-grid">
    <div class="card wa-card" id="wa-status" aria-live="polite"><p class="wa-status-msg">Verificando a conexão…</p></div>

    <div class="card wa-card" id="wa-reconectar" hidden>
      <h2 class="wa-h">Reconectar o número</h2>
      <div class="wa-tabs" role="tablist" aria-label="Forma de reconectar">
        <button type="button" role="tab" id="tab-codigo" aria-selected="true" aria-controls="pn-codigo">Pelo celular (código)</button>
        <button type="button" role="tab" id="tab-qr" aria-selected="false" aria-controls="pn-qr">Por QR Code</button>
      </div>
      <div id="pn-codigo" role="tabpanel" aria-labelledby="tab-codigo">
        <ol class="wa-passos">
          <li>Toque em <b>Gerar código</b>.</li>
          <li>No WhatsApp do celular: <b>Configurações → Aparelhos conectados → Conectar um aparelho</b>.</li>
          <li>Toque em <b>Conectar com número de telefone</b> e digite o código.</li>
        </ol>
        <div id="wa-codigo-area" style="margin-top:1rem"></div>
        <div class="wa-botoes" style="margin-top:1rem"><button class="btn-sync" type="button" id="wa-gerar-codigo">Gerar código</button></div>
      </div>
      <div id="pn-qr" role="tabpanel" aria-labelledby="tab-qr" hidden>
        <ol class="wa-passos">
          <li>Abra esta tela em outro aparelho (computador ou tablet).</li>
          <li>No WhatsApp do celular: <b>Configurações → Aparelhos conectados → Conectar um aparelho</b>.</li>
          <li>Aponte a câmera para o QR Code.</li>
        </ol>
        <div id="wa-qr-area" style="margin-top:1rem"></div>
        <div class="wa-botoes" style="margin-top:1rem"><button class="btn-sync" type="button" id="wa-gerar-qr">Gerar QR Code</button></div>
      </div>
    </div>

    <div class="card wa-card">
      <h2 class="wa-h">Últimas ações pedidas pelo WhatsApp</h2>
      <div id="wa-acoes"><p class="wa-status-msg">Carregando…</p></div>
    </div>
  </div>

  <script>
    const $ = (id) => document.getElementById(id);
    const el = (tag, cls, txt) => { const e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; };
    let info = null;
    let espera = null;   // verificação periódica enquanto aguarda o celular conectar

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

    const fmtNum = (n) => {
      const d = String(n || '').replace(/\D/g, '');
      const m = d.match(/^55(\d{2})(\d{4,5})(\d{4})$/);
      return m ? `+55 (${m[1]}) ${m[2]}-${m[3]}` : d;
    };
    const quando = (s) => { const d = new Date(String(s).replace(' ', 'T')); return isNaN(d) ? '' : d.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }); };

    async function verificar() {
      try {
        info = await api();
        renderStatus();
        renderAcoes(info.acoes);
        if (info.estado === 'open' && espera) { clearInterval(espera); espera = null; }
      } catch (e) {
        const s = $('wa-status');
        s.replaceChildren(el('p', 'wa-aviso', e.message));
        $('wa-acoes').replaceChildren(el('p', 'wa-status-msg', '—'));
      }
    }

    function renderStatus() {
      const s = $('wa-status');
      s.replaceChildren();
      const conectado = info.estado === 'open';
      const conectando = info.estado === 'connecting';

      const perfil = el('div', 'wa-perfil');
      if (info.foto) { const f = el('img', 'wa-foto'); f.src = info.foto; f.alt = ''; f.referrerPolicy = 'no-referrer'; f.onerror = () => f.remove(); perfil.append(f); }
      const quem = el('div');
      quem.append(el('div', 'wa-nome', info.nome || 'Instância ' + info.instancia), el('div', 'wa-num', fmtNum(info.numero)));
      perfil.append(quem, el('span', 'wa-pill ' + (conectado ? 'ok' : conectando ? 'espera' : 'erro'),
        conectado ? 'Conectado' : conectando ? 'Conectando…' : 'Desconectado'));
      s.append(perfil);

      if (!conectado && !conectando) {
        const desde = info.desconectado_em ? ` desde ${quando(info.desconectado_em)}` : '';
        s.append(el('p', 'wa-aviso', `O robô não está recebendo mensagens${desde}. ${info.motivo || ''} Reconecte ao lado.`));
      }

      const checks = el('ul', 'wa-checks');
      const item = (ok, titulo, sub, botao) => {
        const li = el('li');
        li.append(el('span', 'ic', ok ? '✅' : '❌'));
        const corpo = el('div', null, titulo);
        if (sub) corpo.append(el('small', null, sub));
        if (botao) corpo.append(botao);
        li.append(corpo);
        checks.append(li);
      };
      item(info.servidor_ok, 'Servidor da Evolution', info.servidor_ok ? 'Respondendo.' : 'Fora do ar ou inacessível.');
      item(conectado, 'Número conectado ao WhatsApp', conectado ? 'Recebendo e enviando mensagens.' : 'Precisa reconectar.');
      let btnWh = null;
      if (info.servidor_ok && !info.webhook_ok) {
        btnWh = el('button', 'btn-sync secondary', 'Corrigir webhook');
        btnWh.type = 'button';
        btnWh.onclick = () => acao(btnWh, { acao: 'corrigir_webhook' }, 'Webhook corrigido.');
      }
      item(info.webhook_ok, 'Mensagens chegando no app (webhook)', info.webhook_ok ? 'Configurado.' : 'A Evolution não está mandando as mensagens para cá.', btnWh);
      item(!!info.numero_autorizado, 'Número autorizado a dar comandos', info.numero_autorizado ? fmtNum(info.numero_autorizado) : 'Não definido no servidor.');
      s.append(checks);

      const botoes = el('div', 'wa-botoes');
      const reiniciar = el('button', 'btn-sync secondary', 'Reiniciar instância');
      reiniciar.type = 'button';
      reiniciar.onclick = () => acao(reiniciar, { acao: 'reiniciar' }, 'Reiniciada. Verificando…');
      botoes.append(reiniciar);
      s.append(botoes);

      $('wa-reconectar').hidden = conectado;
    }

    async function acao(botao, corpo, okMsg) {
      const txt = botao.textContent;
      botao.disabled = true;
      botao.textContent = 'Aguarde…';
      try {
        await api(corpo);
        botao.textContent = okMsg;
        setTimeout(verificar, 1500);
      } catch (e) {
        botao.textContent = txt;
        botao.disabled = false;
        alert(e.message);
      }
    }

    // Depois de gerar o código/QR, confere a cada 4 s se o celular já conectou (por até 3 min).
    function aguardarConexao() {
      if (espera) clearInterval(espera);
      let n = 0;
      espera = setInterval(() => { if (++n > 45) { clearInterval(espera); espera = null; } verificar(); }, 4000);
    }

    async function gerar(modo) {
      const area = $(modo === 'codigo' ? 'wa-codigo-area' : 'wa-qr-area');
      const botao = $(modo === 'codigo' ? 'wa-gerar-codigo' : 'wa-gerar-qr');
      botao.disabled = true;
      area.replaceChildren(el('p', 'wa-status-msg', 'Gerando…'));
      try {
        const r = await api({ acao: 'conectar', numero: modo === 'codigo' ? (info?.numero || info?.numero_autorizado || '') : '' });
        area.replaceChildren();
        if (r.conectado) { verificar(); return; }
        if (modo === 'codigo') {
          if (!r.codigo) throw new Error('A Evolution não devolveu o código. Tente pelo QR Code.');
          const c = String(r.codigo);
          area.append(el('div', 'wa-codigo', c.length === 8 ? c.slice(0, 4) + '-' + c.slice(4) : c));
        } else {
          if (!r.qr) throw new Error('A Evolution não devolveu o QR Code. Tente de novo.');
          const img = el('img', 'wa-qr'); img.src = r.qr; img.alt = 'QR Code para conectar o WhatsApp';
          area.append(img);
        }
        area.append(el('p', 'wa-status-msg', 'Aguardando o celular confirmar… o código vale por pouco tempo; se expirar, gere outro.'));
        botao.textContent = modo === 'codigo' ? 'Gerar outro código' : 'Gerar outro QR Code';
        aguardarConexao();
      } catch (e) {
        area.replaceChildren(el('p', 'wa-aviso', e.message));
      } finally {
        botao.disabled = false;
      }
    }

    function renderAcoes(lista) {
      const box = $('wa-acoes');
      box.replaceChildren();
      const doZap = (lista || []).filter((a) => String(a.canal).toLowerCase().includes('whats'));
      if (!doZap.length) { box.append(el('p', 'wa-status-msg', 'Nenhuma ação pedida pelo WhatsApp ainda.')); return; }
      doZap.forEach((a) => {
        const linha = el('div', 'acao');
        linha.append(el('span', null, a.ok ? '✅' : '⚠️'));
        const corpo = el('div', null, String(a.resultado || a.ferramenta).slice(0, 200));
        corpo.append(el('small', null, `${a.ferramenta} · ${quando(a.criado_em)}`));
        linha.append(corpo);
        box.append(linha);
      });
    }

    function aba(qual) {
      const codigo = qual === 'codigo';
      $('tab-codigo').setAttribute('aria-selected', codigo);
      $('tab-qr').setAttribute('aria-selected', !codigo);
      $('pn-codigo').hidden = !codigo;
      $('pn-qr').hidden = codigo;
    }
    $('tab-codigo').onclick = () => aba('codigo');
    $('tab-qr').onclick = () => aba('qr');
    $('wa-gerar-codigo').onclick = () => gerar('codigo');
    $('wa-gerar-qr').onclick = () => gerar('qr');
    $('wa-atualizar').onclick = verificar;
    // Em telas grandes o QR Code é o caminho mais rápido.
    if (window.matchMedia('(min-width: 900px)').matches) aba('qr');

    verificar();
  </script>
</body>
</html>
