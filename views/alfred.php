<?php
/*
 * VIEW — alfred.php (tela cheia do Alfred, fora do iframe do Barão)
 *
 * Monitor (≥ 1100 px): núcleo no centro, memória e ao vivo à esquerda, Mac, mensagens, solicitações e
 * "trabalhando" à direita. Celular: núcleo pequeno, "precisa de você", solicitações e comando fixo.
 * Dados: backend/api/alfred_painel.php (só o dono; 401/403 voltam para o login).
 * Todo texto do servidor entra com textContent.
 */
header('Cache-Control: no-store, no-cache, must-revalidate');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <meta name="theme-color" content="#010409" />
  <title>Alfred</title>
  <link rel="icon" type="image/svg+xml" href="../assets/icons/icon.svg?v=5" />
  <style>
    * { box-sizing: border-box; }
    html, body { margin: 0; height: 100%; }
    body { background: #010409; color: #8fd6ff; font-family: 'SF Mono', Menlo, Consolas, monospace;
           font-size: clamp(11px, .8vw, 15px); overflow: hidden; }
    button, input, textarea { font: inherit; color: inherit; }
    button { cursor: pointer; }
    button:disabled { cursor: not-allowed; opacity: .45; }
    :focus-visible { outline: 2px solid #ffd36b; outline-offset: 2px; }
    .sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

    .hud { position: relative; height: 100vh; height: 100dvh; display: grid; gap: 1.1vh 1%; padding: 1.2vh 1%;
           grid-template-columns: 1fr 1.5fr 1fr; grid-template-rows: auto auto 1fr 1fr auto;
           grid-template-areas: "mem tit mac" "mem nuc msg" "mem nuc his" "viv nuc his" "viv cmd trb";
           background: radial-gradient(ellipse at 50% 45%, #0a2340 0%, #030a15 55%, #01050b 100%); }
    .hud::before { content: ''; position: absolute; inset: 0; pointer-events: none;
                   background-image: linear-gradient(#0e2a4a22 1px, transparent 1px), linear-gradient(90deg, #0e2a4a22 1px, transparent 1px);
                   background-size: 3% 5.33%; }
    .a-mem { grid-area: mem; } .a-tit { grid-area: tit; } .a-nuc { grid-area: nuc; } .a-mac { grid-area: mac; }
    .a-msg { grid-area: msg; } .a-his { grid-area: his; } .a-viv { grid-area: viv; } .a-cmd { grid-area: cmd; } .a-trb { grid-area: trb; }

    .p { position: relative; border: 1px solid #1b5d92aa; background: linear-gradient(180deg, rgba(10, 45, 85, .55), rgba(5, 20, 40, .55));
         padding: .8em .9em; min-height: 0; display: flex; flex-direction: column;
         clip-path: polygon(0 0, calc(100% - 12px) 0, 100% 12px, 100% 100%, 12px 100%, 0 calc(100% - 12px)); }
    .p::after { content: ''; position: absolute; left: 0; top: 0; width: 40px; height: 2px; background: #3fb4ff; box-shadow: 0 0 8px #3fb4ff; }
    .p h2 { margin: 0 0 .6em; font-size: .78em; letter-spacing: .22em; color: #bfe8ff; font-weight: 600;
            display: flex; justify-content: space-between; gap: 1em; flex: none; }
    .p h2 small { color: #4e86b3; letter-spacing: .05em; font-weight: 400; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rola { flex: 1; min-height: 0; overflow-y: auto; scrollbar-width: thin; scrollbar-color: #1d5f93 transparent; }
    .vazio { color: #3f6b8f; padding: .4em 0; }

    .linha { display: flex; justify-content: space-between; gap: .6em; padding: .38em 0; border-bottom: 1px solid #0f3a60; align-items: center; }
    .linha:last-child { border-bottom: 0; }
    .linha.nova { background: #3a2f0a55; }
    .x { color: #ff6b7d; background: none; border: 1px solid #5a2030; padding: 0 .45em; font-size: .85em; flex: none; }
    .tag { font-size: .72em; padding: .1em .45em; border: 1px solid; border-radius: 2px; letter-spacing: .08em; margin-right: .4em; white-space: nowrap; }
    .t-mem { color: #ffd36b; border-color: #806020; } .t-cer { color: #c79bff; border-color: #5d3e8a; }
    .t-aca { color: #6bffb8; border-color: #1f7a52; } .t-ped { color: #6bd5ff; border-color: #1d5f93; }
    .t-voz { color: #e4f6ff; border-color: #3fb4ff; } .t-err { color: #ff6b7d; border-color: #5a2030; } .t-dim { color: #4e86b3; border-color: #173a5a; }
    .hora { color: #4e86b3; margin-right: .5em; }
    .ok { color: #6bffb8; } .run { color: #ffd36b; } .wait { color: #3f6b8f; }
    .mtxt { background: none; border: 0; padding: 0; text-align: left; color: #8fd6ff; flex: 1; min-width: 0; }
    .mtxt.reg { color: #6fa6cf; }
    .mtxt:hover { color: #e4f6ff; }
    .mem-edit { flex: 1; background: #02101f; border: 1px solid #3fb4ff; padding: .2em .4em; }

    .titulo { text-align: center; padding-top: .2em; position: relative; }
    .titulo h1 { margin: 0; font-size: 1.6em; font-weight: 400; letter-spacing: .5em; color: #e4f6ff; text-shadow: 0 0 12px #3fb4ff; }
    .titulo p { margin: .2em 0 0; font-size: .7em; letter-spacing: .3em; color: #4e86b3; }
    .titulo p.off { color: #ff6b7d; }
    .voltar { position: absolute; left: 0; top: .2em; color: #6fa6cf; text-decoration: none; border: 1px solid #1d5f93; padding: .25em .6em; font-size: .8em; }
    .voltar:hover { color: #e4f6ff; border-color: #3fb4ff; }

    /* núcleo */
    .nucleo { position: relative; display: grid; place-items: center; min-height: 0; overflow: hidden; }
    .nucleo svg { height: 88%; width: auto; max-width: 100%; overflow: visible; transition: filter .6s; }
    .gira { transform-origin: 200px 200px; animation: gira 18s linear infinite; }
    .gira2 { transform-origin: 200px 200px; animation: gira 9s linear infinite reverse; }
    .gira3 { transform-origin: 200px 200px; animation: gira 30s linear infinite; }
    .pulsa { transform-origin: 200px 200px; animation: pulsa 2.2s ease-in-out infinite; }
    .onda { transform-origin: 200px 200px; opacity: 0; }
    @keyframes gira { to { transform: rotate(360deg); } }
    @keyframes pulsa { 50% { transform: scale(1.08); opacity: .85; } }
    @keyframes onda { from { transform: scale(.5); opacity: .8; } to { transform: scale(1.25); opacity: 0; } }
    .est-pensando .gira { animation-duration: 3s; } .est-pensando .gira2 { animation-duration: 1.6s; } .est-pensando .gira3 { animation-duration: 8s; }
    .est-ouvindo .pulsa { animation-duration: .9s; }
    .est-falando .onda { animation: onda 1.6s ease-out infinite; } .est-falando .onda.o2 { animation-delay: .8s; }
    .est-pausado svg { filter: grayscale(1) brightness(.6); } .est-pausado svg * { animation-play-state: paused !important; }
    .est-offline svg { filter: grayscale(1) sepia(1) hue-rotate(-50deg) saturate(4) brightness(.45); }
    .est-offline svg * { animation-play-state: paused !important; }
    .estado { position: absolute; bottom: 3%; left: 0; right: 0; text-align: center; letter-spacing: .35em; color: #bfe8ff; font-size: 1.05em; text-shadow: 0 0 8px #3fb4ff; }
    .estado small { display: block; letter-spacing: .12em; color: #4e86b3; font-size: .75em; margin-top: .3em; }
    .est-offline .estado { color: #ff8a98; text-shadow: none; }
    .so-cel { display: none; }
    .so-mon { display: inline; }

    /* Mac */
    .gauges { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5em; text-align: center; }
    .gauge svg { width: 100%; max-width: 5.5em; }
    .gauge circle { transition: stroke-dasharray .8s; }
    .gauge b { display: block; color: #e4f6ff; font-size: 1em; font-weight: 500; margin-top: -.2em; }
    .gauge span { color: #4e86b3; font-size: .78em; letter-spacing: .1em; }

    /* mensagens */
    .msg { gap: .4em; }
    .mlinha { flex: 1; min-width: 0; background: none; border: 0; padding: 0; text-align: left; color: #8fd6ff;
              white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mlinha b { color: #e4f6ff; font-weight: 500; }
    .mlinha i { color: #6fa6cf; }
    .mlinha .pri { color: #ffd36b; }
    .btn { background: none; border: 1px solid #2fbf71; color: #c7ffe0; padding: .2em .6em; font-size: .85em; white-space: nowrap; }
    .btn.s { border-color: #1d5f93; color: #8fd6ff; }
    .btn.r { border-color: #5a2030; color: #ff8a98; }
    .btn:hover:not(:disabled) { box-shadow: 0 0 8px #3fb4ff66; }
    .acoes { display: flex; gap: .35em; flex: none; }

    /* solicitações */
    .bolhas { display: flex; flex-direction: column; }
    .bolhas > :first-child { margin-top: auto; }
    .bolha { max-width: 88%; padding: .5em .7em; margin: .35em 0; border: 1px solid #1d5f93; background: #06223f; white-space: pre-wrap; overflow-wrap: anywhere; }
    .bolha.eu { margin-left: auto; border-color: #3fb4ff; background: #0b3a66; color: #e4f6ff; }
    .bolha.esp { color: #ffd36b; } .bolha.erro { color: #ff8a98; border-color: #5a2030; }
    .bolha small { display: block; color: #4e86b3; font-size: .8em; margin-top: .2em; }

    /* comando */
    .cmd { display: flex; align-items: center; gap: .6em; border: 1px solid #3fb4ff; padding: .45em .6em .45em .8em;
           background: rgba(2, 14, 28, .92); box-shadow: 0 0 14px #1f8fe055; color: #6fa6cf; position: relative; }
    .cmd input[type=text] { flex: 1; min-width: 0; background: none; border: 0; outline: 0; color: #e4f6ff; padding: .4em 0; }
    .cmd input::placeholder { color: #4e86b3; }
    .offline-alt { flex: 1; display: flex; flex-wrap: wrap; align-items: center; gap: .5em .7em; color: #ffd2d8; font-size: .85em; }
    .offline-alt[hidden] { display: none; }
    .offline-alt #offline-txt { flex: 1 1 14em; }
    .offline-alt .btn { display: inline-flex; align-items: center; min-height: 44px; text-decoration: none; }
    .offline-alt .alt-pri { border-color: #3fb4ff; color: #e4f6ff; background: #3fb4ff22; }
    .offline-alt .alt-pri:disabled { opacity: .6; }
    /* Offline: o aviso ocupa a linha de cima e a barra de pedido continua usável (o pedido vai para a fila). */
    .cmd.off { flex-wrap: wrap; }
    .cmd.off .offline-alt { flex-basis: 100%; padding-bottom: .5em; border-bottom: 1px dashed #3fb4ff55; }
    .ler { display: flex; align-items: center; gap: .3em; font-size: .8em; color: #4e86b3; white-space: nowrap; cursor: pointer; }
    .mic, .enviar { width: 2.4em; height: 2.4em; border-radius: 50%; border: 1px solid #3fb4ff; background: none; display: grid; place-items: center;
                    color: #bfe8ff; box-shadow: 0 0 10px #3fb4ff88; flex: none; padding: 0; }
    .mic[aria-pressed=true] { background: #7a1f2e; border-color: #ff6b7d; box-shadow: 0 0 14px #ff6b7d; }
    .enviar { border-radius: 2px; width: auto; padding: 0 .8em; height: 2.4em; letter-spacing: .1em; font-size: .85em; }

    /* painel de mensagem e aviso */
    .painel { position: fixed; z-index: 20; top: 1.2vh; bottom: 1.2vh; right: 1%; width: min(34%, 560px);
              border-color: #3fb4ff; background: linear-gradient(180deg, #0a2f58, #04121f); box-shadow: -10px 0 30px #000a; }
    .painel[hidden], .aviso[hidden] { display: none; }
    .fechar { background: none; border: 1px solid #1d5f93; color: #8fd6ff; padding: 0 .5em; }
    .quem { color: #e4f6ff; font-size: 1.1em; margin: 0 0 .2em; }
    .quando { color: #4e86b3; font-size: .85em; margin-bottom: .6em; }
    .texto { white-space: pre-wrap; overflow-wrap: anywhere; color: #e4f6ff; background: #02101f99; border: 1px solid #0f3a60; padding: .7em; line-height: 1.45; }
    .rotulo { color: #4e86b3; font-size: .78em; letter-spacing: .15em; margin: .9em 0 .3em; }
    .painel textarea { width: 100%; min-height: 7em; resize: vertical; background: #02101f; border: 1px solid #1d5f93; color: #e4f6ff; padding: .6em; }
    .painel .acoes { flex-wrap: wrap; margin-top: .7em; }
    .aviso { position: fixed; z-index: 15; top: 1.2vh; left: 50%; transform: translateX(-50%); width: min(36%, 620px); max-height: 46vh;
             border-color: #ffd36b99; background: linear-gradient(180deg, rgba(40, 34, 8, .96), rgba(10, 18, 30, .97)); box-shadow: 0 10px 30px #000a; }
    .aviso::after { background: #ffd36b; box-shadow: 0 0 8px #ffd36b; }
    .aviso .texto { max-height: 22vh; overflow-y: auto; }
    .aviso .acoes { margin-top: .6em; }
    .toast { position: fixed; z-index: 30; bottom: 2vh; left: 50%; transform: translateX(-50%); background: #06223f; border: 1px solid #3fb4ff;
             color: #e4f6ff; padding: .6em 1em; max-width: 90vw; }
    .toast[hidden] { display: none; }

    /* mapa do cérebro (gráfico do Obsidian) */
    .abre-mapa { position: absolute; top: .4em; right: .4em; z-index: 2; letter-spacing: .15em; }
    .mapa { position: fixed; z-index: 25; inset: 1.2vh 1%; border-color: #3fb4ff; box-shadow: 0 0 40px #000c;
            background: radial-gradient(ellipse at 50% 45%, #0a2340 0%, #030a15 60%, #01050b 100%); }
    .mapa[hidden] { display: none; }
    .mapa h2 small { margin-right: auto; }
    .mapa-barra { display: flex; flex-wrap: wrap; gap: .5em; align-items: center; flex: none; margin-bottom: .6em; }
    .mapa-busca { position: relative; flex: 0 1 18em; }
    .mapa-busca input { width: 100%; min-height: 40px; background: #02101f; border: 1px solid #1d5f93; color: #e4f6ff; padding: .45em .6em; }
    .mapa-busca input:focus { border-color: #3fb4ff; outline: 0; box-shadow: 0 0 10px #3fb4ff55; }
    .mapa-achados { position: absolute; z-index: 4; left: 0; right: 0; top: 100%; background: #04182c; border: 1px solid #3fb4ff; box-shadow: 0 10px 20px #000a; }
    .mapa-achados[hidden] { display: none; }
    .mapa-achados button, .mlink { width: 100%; background: none; border: 0; border-bottom: 1px solid #0f3a60; color: #8fd6ff; text-align: left;
                                   padding: .45em .6em; display: flex; gap: .55em; align-items: center; min-height: 40px; }
    .mapa-achados button:hover, .mlink:hover, .mapa-achados button:focus-visible { color: #e4f6ff; background: #3fb4ff18; }
    .mapa-pastas { display: flex; flex-wrap: wrap; gap: .35em; flex: 1; min-width: 0; }
    .chip { background: none; border: 1px solid #1d5f93; color: #bfe8ff; padding: .2em .55em; font-size: .82em; display: inline-flex;
            gap: .4em; align-items: center; min-height: 32px; white-space: nowrap; }
    .chip span { color: #4e86b3; }
    .chip[aria-pressed=false] { opacity: .4; }
    .chip[aria-pressed=false] i { background: transparent !important; box-shadow: inset 0 0 0 1px #4e86b3; }
    .chip i, .mlink i, .mapa-achados i { width: .62em; height: .62em; border-radius: 50%; flex: none; }
    .mapa-area { position: relative; flex: 1; min-height: 0; border: 1px solid #0f3a60; overflow: hidden;
                 background-image: linear-gradient(#0e2a4a33 1px, transparent 1px), linear-gradient(90deg, #0e2a4a33 1px, transparent 1px);
                 background-size: 40px 40px; }
    .mapa-area canvas { width: 100%; height: 100%; display: block; touch-action: none; cursor: grab; }
    .mapa-area canvas.pega { cursor: pointer; }
    .mapa-zoom { position: absolute; left: .5em; bottom: .5em; display: flex; gap: .3em; }
    .mapa-zoom button { min-width: 40px; min-height: 40px; background: rgba(2, 14, 28, .9); border: 1px solid #1d5f93; color: #bfe8ff; letter-spacing: .1em; }
    .mapa-zoom button:hover { border-color: #3fb4ff; }
    .mapa-nota { position: absolute; top: .5em; right: .5em; width: min(36%, 400px); max-height: calc(100% - 1em); display: flex; flex-direction: column;
                 background: linear-gradient(180deg, rgba(10, 47, 88, .96), rgba(4, 18, 31, .96)); border: 1px solid #3fb4ff; padding: .8em; box-shadow: 0 10px 30px #000a; }
    .mapa-nota[hidden] { display: none; }
    .mapa-nota::after { content: ''; position: absolute; left: 0; top: 0; width: 40px; height: 2px; background: #3fb4ff; box-shadow: 0 0 8px #3fb4ff; }
    .mn-cab { display: flex; justify-content: space-between; gap: .5em; align-items: flex-start; flex: none; }
    .mn-cab .quem { overflow-wrap: anywhere; }
    .mapa-nota .texto { margin: .5em 0 .3em; }
    .mn-cam { color: #3f6b8f; font-size: .78em; overflow-wrap: anywhere; }

    @media (prefers-reduced-motion: reduce) {
      .gira, .gira2, .gira3, .pulsa, .onda { animation: none !important; }
    }

    /* ── Celular / telas estreitas ── */
    @media (max-width: 1099px) {
      body { font-size: 14px; overflow: hidden; }
      .hud { display: flex; flex-direction: column; gap: 10px; padding: max(10px, env(safe-area-inset-top)) 12px max(10px, env(safe-area-inset-bottom)); }
      .a-mem, .a-viv, .a-mac, .a-trb { display: none; }
      .titulo { order: 0; display: flex; align-items: center; justify-content: space-between; padding: 0; text-align: left; }
      .titulo h1 { font-size: 1em; letter-spacing: .35em; }
      .titulo p { margin: 0; font-size: .68em; letter-spacing: .12em; }
      .voltar { position: static; }
      .nucleo { order: 1; display: flex; align-items: center; gap: 12px; flex: none; overflow: visible; }
      .nucleo svg { height: 64px; width: 64px; }
      .estado { position: static; text-align: left; font-size: .95em; letter-spacing: .25em; }
      .estado small { letter-spacing: .05em; }
      .so-cel { display: inline; }
      .so-mon { display: none; }
      .a-msg { order: 2; flex: none; max-height: 34vh; }
      .a-his { order: 3; flex: 1; }
      .a-cmd { order: 4; flex: none; }
      .painel { inset: 0; width: auto; top: 0; bottom: 0; right: 0; clip-path: none; padding: max(14px, env(safe-area-inset-top)) 14px 14px; }
      .aviso { width: calc(100% - 20px); max-height: 60vh; }
      .ler span { display: none; }
      .nucleo .abre-mapa { position: static; margin-left: auto; min-height: 44px; }
      .mapa { inset: 0; clip-path: none; padding: max(12px, env(safe-area-inset-top)) 12px max(12px, env(safe-area-inset-bottom)); }
      .mapa-busca { flex: 1 1 100%; }
      .mapa-pastas { flex: 1 1 100%; flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
      .mapa-zoom { top: .5em; bottom: auto; }
      .mapa-nota { top: auto; left: .5em; right: .5em; bottom: .5em; width: auto; max-height: 50%; }
    }
  </style>
</head>
<body>
<main class="hud" id="hud">
  <section class="p a-mem" aria-labelledby="h-mem">
    <h2 id="h-mem">MEMÓRIA <small id="mem-sub">carregando…</small></h2>
    <div class="rola" id="mem-lista"></div>
  </section>

  <header class="titulo a-tit">
    <a class="voltar" href="home.php" aria-label="Voltar ao Barão Finance">← Barão</a>
    <h1>ALFRED</h1>
    <p id="tit-sub">SISTEMA PESSOAL · CONECTANDO…</p>
  </header>

  <div class="nucleo a-nuc est-aguardando" id="nucleo">
    <svg viewBox="0 0 400 400" aria-hidden="true">
      <defs><radialGradient id="g" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#e8f8ff"/><stop offset=".35" stop-color="#3fb4ff"/><stop offset="1" stop-color="#3fb4ff" stop-opacity="0"/></radialGradient></defs>
      <g class="gira3" opacity=".5" id="marcas"></g>
      <circle cx="200" cy="200" r="160" fill="none" stroke="#1d5f93" stroke-width="1"/>
      <g class="gira"><circle cx="200" cy="200" r="145" fill="none" stroke="#3fb4ff" stroke-width="3" stroke-dasharray="120 40 20 40" opacity=".9"/></g>
      <g class="gira2"><circle cx="200" cy="200" r="118" fill="none" stroke="#6fd0ff" stroke-width="1.5" stroke-dasharray="4 8"/>
        <path d="M200 82 A118 118 0 0 1 318 200" fill="none" stroke="#bfe8ff" stroke-width="4"/></g>
      <g class="gira"><circle cx="200" cy="200" r="92" fill="none" stroke="#3fb4ff" stroke-width="10" stroke-dasharray="2 6" opacity=".6"/></g>
      <circle class="onda" cx="200" cy="200" r="150" fill="none" stroke="#6fd0ff" stroke-width="2"/>
      <circle class="onda o2" cx="200" cy="200" r="150" fill="none" stroke="#6fd0ff" stroke-width="2"/>
      <circle cx="200" cy="200" r="70" fill="none" stroke="#3fb4ff" stroke-width="2"/>
      <g class="pulsa"><circle id="miolo" cx="200" cy="200" r="58" fill="url(#g)"/></g>
      <text x="200" y="196" text-anchor="middle" fill="#e8f8ff" font-size="22" letter-spacing="4" font-family="Menlo">A</text>
      <text id="relogio" x="200" y="218" text-anchor="middle" fill="#bfe8ff" font-size="9" letter-spacing="2" font-family="Menlo"></text>
    </svg>
    <div class="estado" id="estado" aria-live="polite"><span id="estado-nome">CONECTANDO</span><small id="estado-sub"></small></div>
    <button type="button" class="btn s abre-mapa" id="abre-mapa" aria-haspopup="dialog" aria-controls="mapa">MAPA</button>
  </div>

  <section class="p a-mac" aria-labelledby="h-mac">
    <h2 id="h-mac">MAC <small id="mac-sub"></small></h2>
    <div class="gauges" id="gauges"></div>
  </section>

  <section class="p a-msg" aria-labelledby="h-msg">
    <h2 id="h-msg"><span><span class="so-mon">MENSAGENS</span><span class="so-cel">PRECISA DE VOCÊ</span></span> <small id="msg-sub"></small></h2>
    <div class="rola" id="msg-lista"></div>
  </section>

  <section class="p a-his" aria-labelledby="h-his">
    <h2 id="h-his">MINHAS SOLICITAÇÕES <small>voz e celular</small></h2>
    <div class="rola bolhas" id="hist" aria-live="polite"></div>
  </section>

  <section class="p a-viv" aria-labelledby="h-viv">
    <h2 id="h-viv">AO VIVO <small id="viv-sub">o que ele está fazendo</small></h2>
    <div class="rola" id="vivo"></div>
  </section>

  <form class="cmd a-cmd" id="cmd" autocomplete="off">
    <div class="offline-alt" id="offline-alt" role="status" hidden>
      <span id="offline-txt">Mac offline.</span>
      <button type="button" class="btn alt-pri" id="alt-ligar">LIGAR O ALFRED</button>
      <a class="btn" id="alt-whats" href="#" target="_blank" rel="noopener" hidden>WHATSAPP</a>
      <a class="btn" href="home.php">BARÃO NA WEB</a>
    </div>
    <span aria-hidden="true">›</span>
    <label class="sr" for="cmd-txt">Pedido para o Alfred</label>
    <input type="text" id="cmd-txt" maxlength="2000" placeholder="Fale ou digite um pedido…" enterkeyhint="send" />
    <label class="ler" title="Ler a resposta em voz alta"><input type="checkbox" id="ler" /><span>ler</span></label>
    <button type="button" class="mic" id="mic" aria-label="Falar o pedido" aria-pressed="false" hidden>🎙</button>
    <button type="submit" class="enviar" id="enviar">ENVIAR</button>
  </form>

  <section class="p a-trb" aria-labelledby="h-trb">
    <h2 id="h-trb">TRABALHANDO <small id="trb-sub"></small></h2>
    <div id="trab"></div>
  </section>
</main>

<aside class="p painel" id="painel" role="dialog" aria-modal="true" aria-labelledby="pn-quem" hidden>
  <h2><span id="pn-canal">MENSAGEM</span> <button type="button" class="fechar" id="pn-fechar" aria-label="Fechar mensagem">×</button></h2>
  <div class="rola">
    <p class="quem" id="pn-quem"></p>
    <div class="quando" id="pn-quando"></div>
    <div class="texto" id="pn-texto"></div>
    <div class="rotulo">RESPOSTA PREPARADA</div>
    <label class="sr" for="pn-resp">Resposta</label>
    <textarea id="pn-resp" maxlength="4000" placeholder="Escreva a resposta…"></textarea>
    <div class="acoes" id="pn-acoes"></div>
  </div>
</aside>

<div class="p aviso" id="aviso" role="status" aria-live="polite" hidden>
  <h2>NOVA MENSAGEM <button type="button" class="fechar" id="av-fechar" aria-label="Fechar aviso">×</button></h2>
  <p class="quem" id="av-quem"></p>
  <div class="texto" id="av-texto"></div>
  <div class="acoes" id="av-acoes"></div>
</div>

<section class="p mapa" id="mapa" role="dialog" aria-modal="true" aria-labelledby="h-mapa" hidden>
  <h2 id="h-mapa">MAPA DO CÉREBRO <small id="mapa-sub"></small> <button type="button" class="fechar" id="mapa-fechar" aria-label="Fechar mapa">×</button></h2>
  <div class="mapa-barra">
    <div class="mapa-busca">
      <label class="sr" for="mapa-q">Buscar nota</label>
      <input type="search" id="mapa-q" placeholder="Buscar nota…" autocomplete="off" enterkeyhint="search" />
      <div class="mapa-achados" id="mapa-achados" hidden></div>
    </div>
    <div class="mapa-pastas" id="mapa-pastas" role="group" aria-label="Pastas mostradas no mapa"></div>
  </div>
  <div class="mapa-area">
    <canvas id="mapa-tela" role="img" aria-label="Cérebro do Alfred: cada pasta é uma região e as linhas são as ligações entre as notas. Use a busca para abrir uma nota."></canvas>
    <div class="mapa-zoom">
      <button type="button" id="mz-mais" aria-label="Aproximar">+</button>
      <button type="button" id="mz-menos" aria-label="Afastar">−</button>
      <button type="button" id="mz-ajustar">AJUSTAR</button>
    </div>
    <div class="mapa-nota" id="mapa-nota" role="region" aria-labelledby="mn-nome" hidden>
      <div class="mn-cab"><p class="quem" id="mn-nome"></p><button type="button" class="fechar" id="mn-fechar" aria-label="Fechar nota">×</button></div>
      <div class="rola">
        <span class="tag" id="mn-pasta"></span>
        <div class="texto" id="mn-resumo"></div>
        <div class="mn-cam" id="mn-cam"></div>
        <div class="rotulo">LIGAÇÕES <span id="mn-qtd"></span></div>
        <div id="mn-ligs"></div>
      </div>
    </div>
  </div>
</section>

<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>

<script>
(() => {
  'use strict';
  const $ = (id) => document.getElementById(id);
  const el = (tag, cls, txt) => { const e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; };
  const botao = (txt, cls, fn, rotulo) => { const b = el('button', cls, txt); b.type = 'button'; if (rotulo) b.setAttribute('aria-label', rotulo); b.onclick = fn; return b; };
  const hora = (q, seg) => new Date(q * 1000).toLocaleTimeString('pt-BR', seg ? undefined : { hour: '2-digit', minute: '2-digit' });
  const pertoDoFim = (box) => box.scrollHeight - box.scrollTop - box.clientHeight < 40;

  const API = (() => {
    const { origin, pathname } = location;
    return origin + pathname.replace(/\/views\/[^/]*$/, '') + '/backend/api/alfred_painel.php';
  })();
  async function api(acao, corpo, extra = '') {
    // rede do celular pode pendurar a requisição: corta em 10 s para o ciclo seguir
    const sinal = AbortSignal.timeout ? AbortSignal.timeout(10000) : undefined;
    const res = await fetch(API + '?acao=' + acao + extra, corpo
      ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corpo), cache: 'no-store', signal: sinal }
      : { cache: 'no-store', signal: sinal });
    if (res.status === 401 || res.status === 403) { location.href = '../index.html'; throw new Error('sem acesso'); }
    const json = await res.json().catch(() => ({ success: false, message: 'Resposta inválida do servidor.' }));
    if (!json.success) { const e = new Error(json.message || 'Erro ao falar com o servidor.'); e.status = res.status; throw e; }
    return json.data;
  }
  function toast(msg) { const t = $('toast'); t.textContent = msg; t.hidden = false; clearTimeout(toast.t); toast.t = setTimeout(() => (t.hidden = true), 3500); }

  // marcas do anel externo
  const NS = 'http://www.w3.org/2000/svg';
  for (let i = 0; i < 72; i++) {
    const l = document.createElementNS(NS, 'line');
    Object.entries({ x1: 200, y1: 8, x2: 200, y2: i % 6 ? 18 : 28, stroke: '#3fb4ff', 'stroke-width': i % 6 ? 1 : 2, transform: `rotate(${i * 5} 200 200)` })
      .forEach(([k, v]) => l.setAttribute(k, v));
    $('marcas').appendChild(l);
  }
  const relogio = () => ($('relogio').textContent = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }));
  relogio(); setInterval(relogio, 15000);

  // ── estado vindo do servidor ──
  let mac = null, estadoVoz = null, ultimoEvento = 0, primeira = true;
  const eventos = [];            // últimos 300 do ao vivo, em ordem
  let pedidos = [];
  let mensagens = [];
  const msgVistas = new Map();   // id → recebido_em já visto (mensagem nova na mesma conversa sobe o recebido_em)
  let ultimoOk = Date.now(), semRede = false;
  const meusPedidos = new Set(); // ids pedidos nesta aba (para ler a resposta em voz alta)
  const lidosEmVoz = new Set();

  const NOME_ESTADO = { aguardando: 'AGUARDANDO', ouvindo: 'OUVINDO', pensando: 'PENSANDO', falando: 'FALANDO',
                        pausado: 'PAUSADO', carregando: 'LIGANDO', erro: 'ERRO' };

  // ── Trabalhando: do último pedido/fala até a resposta ──
  function trabalhoAtual() {
    let ini = -1;
    for (let i = eventos.length - 1; i >= 0; i--) if (['pedido', 'voce', 'chamado'].includes(eventos[i].tipo)) { ini = i; break; }
    if (ini < 0) return null;
    const t = { origem: eventos[ini].tipo === 'pedido' ? 'pedido do celular' : 'voz', texto: eventos[ini].texto,
                quando: eventos[ini].quando, passos: [], fim: null };
    for (const e of eventos.slice(ini + 1)) {
      if (e.tipo === 'acao') t.passos.push({ nome: e.texto.replace(/ · passo .*$/, ''), quando: e.quando });
      else if (e.tipo === 'alfred' || e.tipo === 'erro') { t.fim = e; break; }
    }
    // sem resposta em 3 min: dá por encerrado (o Mac pode ter caído no meio)
    if (!t.fim && (!mac?.online || Date.now() / 1000 - (t.passos.at(-1)?.quando ?? t.quando) > 180)) t.fim = { tipo: 'velho' };
    return t;
  }
  function desenharTrabalho(t) {
    const box = $('trab'); box.replaceChildren();
    if (!t) { $('trb-sub').textContent = ''; box.appendChild(el('div', 'vazio', 'Nada em andamento.')); return; }
    $('trb-sub').textContent = t.fim ? 'último pedido' : `${t.origem} · passo ${Math.max(1, t.passos.length)}`;
    const linha = el('div');
    const partes = t.passos.map((p, i) => {
      const feito = t.fim || i < t.passos.length - 1;
      return el('span', feito ? 'ok' : 'run', (feito ? '✓ ' : '◉ ') + p.nome);
    });
    partes.push(t.fim && t.fim.tipo === 'alfred' ? el('span', 'ok', '✓ respondeu')
      : t.fim && t.fim.tipo === 'erro' ? el('span', 'run', '✕ erro')
      : t.fim ? el('span', 'wait', '○ sem resposta') : el('span', t.passos.length ? 'wait' : 'run', (t.passos.length ? '○' : '◉') + ' responder'));
    partes.forEach((p, i) => { if (i) linha.append(' · '); linha.appendChild(p); });
    const pedido = el('div', null, '“' + t.texto + '”'); pedido.style.cssText = 'color:#e4f6ff;margin-bottom:.4em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis';
    box.append(pedido, linha);
  }

  // ── Núcleo ──
  function desenharNucleo(t) {
    const online = !!mac?.online;
    const est = online ? (estadoVoz?.estado || mac?.estado || 'aguardando') : 'offline';
    const nuc = $('nucleo');
    nuc.className = 'nucleo a-nuc est-' + (NOME_ESTADO[est] ? est : online ? 'aguardando' : 'offline');
    $('estado-nome').textContent = online ? (NOME_ESTADO[est] || est.toUpperCase()) : semRede ? 'SEM CONEXÃO' : 'MAC OFFLINE';
    const sub = [];
    if (semRede) sub.push('tentando falar com o Barão…');
    else if (!online) sub.push(mac?.visto_ha_s != null ? 'visto há ' + haQuanto(mac.visto_ha_s) : 'sem sinal do Mac');
    else {
      if (t && !t.fim) { sub.push(t.origem); if (t.passos.length) sub.push('passo ' + t.passos.length); }
      const voz = [...eventos].reverse().find((e) => e.tipo === 'voz');
      if (voz && voz.valor != null && Date.now() / 1000 - voz.quando < 120) sub.push('voz ' + voz.valor.toFixed(2));
    }
    const tel = mac?.telemetria;
    const sm = $('estado-sub'); sm.replaceChildren(document.createTextNode(sub.join(' · ')));
    if (tel?.bateria != null) sm.appendChild(el('span', 'so-cel', (sub.length ? ' · ' : '') + '🔋 ' + Math.round(tel.bateria) + '%'));
    const tit = $('tit-sub');
    tit.textContent = 'SISTEMA PESSOAL · ' + (online ? 'MAC ONLINE' : 'MAC OFFLINE');
    tit.classList.toggle('off', !online);
    // Offline continua aceitando pedido (texto ou voz): fica na fila e o Mac executa quando o Alfred voltar.
    $('cmd-txt').disabled = $('enviar').disabled = $('mic').disabled = semRede;
    desenharAlternativa(online);
    $('cmd-txt').placeholder = online ? 'Fale ou digite um pedido…' : 'Mac offline: o pedido fica na fila e roda quando ele voltar';
  }
  // Mac offline: em vez de só desabilitar, diz desde quando e mostra o caminho que funciona (WhatsApp ou web).
  let numeroRobo;   // undefined = ainda não buscou; null = sem robô para esta conta
  function desenharAlternativa(online) {
    $('cmd').classList.toggle('off', !online && !semRede);
    $('offline-alt').hidden = online || semRede;
    if (online || semRede) return;
    const s = mac?.visto_ha_s;
    const hora = (seg) => new Date(Date.now() - seg * 1000).toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
    // O vigia (launchd no Mac) chama a cada minuto: com sinal dele o Mac está acordado e só o Alfred está fechado.
    const acordado = mac?.vigia_ha_s != null && mac.vigia_ha_s < 180;
    const partes = [s != null ? `Alfred offline desde ${hora(s)} (há ${haQuanto(s)}).` : 'Sem sinal do Alfred.'];
    partes.push(acordado ? 'O Mac está acordado: toque em Ligar o Alfred.'
      : mac?.vigia_ha_s != null ? `O Mac está dormindo ou desligado (último sinal há ${haQuanto(mac.vigia_ha_s)}): o pedido de ligar roda quando ele acordar.`
      : 'O vigia ainda não está instalado no Mac: o botão só funciona depois de instalar.');
    if (mac?.ativar_pedido_em) partes.push('Pedido de ligar enviado às ' + new Date(mac.ativar_pedido_em * 1000).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }) + '.');
    if (mac?.fila) partes.push(mac.fila === 1 ? '1 pedido na fila.' : mac.fila + ' pedidos na fila.');
    $('offline-txt').textContent = partes.join(' ');
    $('alt-ligar').disabled = !!mac?.ativar_pedido_em;
    $('alt-ligar').textContent = mac?.ativar_pedido_em ? 'LIGANDO…' : 'LIGAR O ALFRED';
    if (numeroRobo === undefined) {
      numeroRobo = null;
      fetch(API.replace('alfred_painel.php', 'whatsapp.php') + '?leve=1', { cache: 'no-store' })
        .then((r) => (r.ok ? r.json() : null))
        .then((j) => {
          numeroRobo = j?.success && j.data?.estado === 'open' ? String(j.data.numero || '').replace(/\D/g, '') || null : null;
          if (numeroRobo) { $('alt-whats').href = 'https://wa.me/' + numeroRobo; $('alt-whats').hidden = false; }
        })
        .catch(() => {});
    }
  }
  const haQuanto = (s) => s < 60 ? 'menos de 1 min' : s < 3600 ? Math.floor(s / 60) + ' min' : s < 86400 ? Math.floor(s / 3600) + ' h' : Math.floor(s / 86400) + ' dias';

  // ── Mac: medidores ──
  function gauge(nome, valor, texto) {
    const g = el('div', 'gauge');
    const svg = document.createElementNS(NS, 'svg'); svg.setAttribute('viewBox', '0 0 60 60'); svg.setAttribute('aria-hidden', 'true');
    const c1 = document.createElementNS(NS, 'circle'), c2 = document.createElementNS(NS, 'circle');
    [['cx', 30], ['cy', 30], ['r', 24], ['fill', 'none'], ['stroke-width', 5]].forEach(([k, v]) => { c1.setAttribute(k, v); c2.setAttribute(k, v); });
    c1.setAttribute('stroke', '#0f3a60');
    const v = valor == null ? 0 : Math.max(0, Math.min(100, valor));
    c2.setAttribute('stroke', valor == null ? '#0f3a60' : v > 85 ? '#ff6b7d' : '#3fb4ff');
    c2.setAttribute('stroke-dasharray', (v * 1.508).toFixed(1) + ' 151'); c2.setAttribute('transform', 'rotate(-90 30 30)');
    svg.append(c1, c2);
    g.append(svg, el('b', null, texto), el('span', null, nome));
    g.setAttribute('aria-label', nome + ': ' + texto); g.setAttribute('role', 'img');
    return g;
  }
  function desenharMac() {
    const tel = mac?.online ? mac.telemetria : null;
    const pct = (x) => x == null ? '—' : Math.round(x) + '%';
    $('gauges').replaceChildren(
      gauge('CPU', tel?.cpu, pct(tel?.cpu)),
      gauge('RAM', tel?.ram, pct(tel?.ram)),
      gauge(tel?.na_tomada ? 'BATERIA ⚡' : 'BATERIA', tel?.bateria, pct(tel?.bateria)),
      gauge('REDE', tel?.latencia_ms == null ? null : Math.min(100, tel.latencia_ms / 10), tel?.latencia_ms == null ? '—' : Math.round(tel.latencia_ms) + ' ms'));
    $('mac-sub').textContent = semRede ? 'sem conexão' : !mac ? '' : !mac.online ? 'offline' : !tel ? 'aguardando medidores…' : ('alfred-mac ' + (mac.versao || '')).trim();
  }

  // ── Ao vivo ──
  const TAG = { pedido: ['PEDIDO', 't-ped'], acao: ['AÇÃO', 't-aca'], cerebro: ['CÉREBRO', 't-cer'], memoria: ['MEMÓRIA', 't-mem'],
                regra: ['REGRA', 't-mem'], voce: ['VOCÊ', 't-voz'], chamado: ['VOCÊ', 't-voz'], alfred: ['ALFRED', 't-ped'],
                erro: ['ERRO', 't-err'], info: ['INFO', 't-dim'], ignorado: ['IGNOROU', 't-dim'] };
  function linhaEvento(e) {
    const [nome, cls] = TAG[e.tipo] || [e.tipo.toUpperCase(), 't-dim'];
    const l = el('div', 'linha'); const s = el('span');
    s.append(el('span', 'hora', hora(e.quando, true)), el('span', 'tag ' + cls, nome), document.createTextNode(e.texto));
    l.appendChild(s); return l;
  }
  function desenharVivo(novos) {
    const box = $('vivo'), fim = pertoDoFim(box);
    const visiveis = novos.filter((e) => e.tipo !== 'estado' && e.tipo !== 'voz');
    if (!visiveis.length && box.childElementCount) return;
    box.querySelector('.vazio')?.remove();
    visiveis.forEach((e) => box.appendChild(linhaEvento(e)));
    while (box.childElementCount > 60) box.firstChild.remove();
    if (!box.childElementCount) box.appendChild(el('div', 'vazio', 'Nada ainda. Fale com o Alfred no Mac ou faça um pedido.'));
    if (fim || primeira) requestAnimationFrame(() => (box.scrollTop = box.scrollHeight));
  }

  // ── Minhas solicitações: pedidos do celular + falas por voz ──
  function desenharHistorico() {
    const itens = pedidos.map((p) => ({ q: p.criado_em, eu: p.texto, via: 'celular', resp: p.resposta, rq: p.respondido_em,
                                        espera: p.estado === 'novo' || p.estado === 'pegou', erro: p.estado === 'erro' }));
    let ultimoInicio = null, atual = null;
    for (const e of eventos) {
      if (e.tipo === 'pedido') { ultimoInicio = 'pedido'; atual = null; }
      else if (e.tipo === 'voce' || e.tipo === 'chamado') { ultimoInicio = 'voz'; atual = { q: e.quando, eu: e.texto, via: 'voz', resp: null }; itens.push(atual); }
      else if (e.tipo === 'alfred' && ultimoInicio === 'voz' && atual && atual.resp == null) { atual.resp = e.texto; atual.rq = e.quando; }
    }
    itens.sort((a, b) => a.q - b.q);
    const box = $('hist'), fim = pertoDoFim(box);
    box.replaceChildren();
    if (!itens.length) box.appendChild(el('div', 'vazio', 'Seus pedidos por voz e pelo celular aparecem aqui.'));
    const t = trabalhoAtual();
    for (const i of itens.slice(-40)) {
      const eu = el('div', 'bolha eu', i.eu); eu.appendChild(el('small', null, hora(i.q) + ' · ' + i.via)); box.appendChild(eu);
      if (i.resp) { const r = el('div', 'bolha' + (i.erro ? ' erro' : ''), i.resp); r.appendChild(el('small', null, hora(i.rq || i.q))); box.appendChild(r); }
      else if (i.espera || (i.via === 'voz' && t && !t.fim && t.quando === i.q)) {
        const passos = t && !t.fim && t.passos.length ? ' · ' + t.passos.map((p, k) => (k < t.passos.length - 1 ? '✓ ' : '◉ ') + p.nome).join(' · ') : '';
        box.appendChild(el('div', 'bolha esp', 'pensando…' + passos));
      }
    }
    if (fim || primeira) requestAnimationFrame(() => (box.scrollTop = box.scrollHeight));
  }

  // ── Mensagens ──
  const CANAL = (c) => c === 'email' ? ['E-MAIL', 't-ped'] : ['WHATS', 't-aca'];
  function desenharMensagens() {
    const box = $('msg-lista'); box.replaceChildren();
    $('msg-sub').textContent = mensagens.length ? mensagens.length + ' para você' : '';
    if (!mensagens.length) {
      box.appendChild(el('div', 'vazio', mac && !mac.ciclo ? 'Leitura de mensagens desligada no Mac.' : 'Nada precisa de você.'));
      return;
    }
    for (const m of mensagens) {
      const l = el('div', 'linha msg');
      const [cn, cc] = CANAL(m.canal);
      const b = el('button', 'mlinha'); b.type = 'button';
      b.setAttribute('aria-label', `Abrir mensagem de ${m.remetente}: ${m.resumo}`);
      if (m.prioridade) b.appendChild(el('span', 'pri', '! '));
      b.append(el('span', 'tag ' + cc, cn), el('b', null, m.remetente), document.createTextNode(' · ' + (m.assunto || m.resumo)));
      if (m.rascunho) { b.append(' ↳ '); b.appendChild(el('i', null, '“' + m.rascunho + '”')); }
      b.onclick = () => abrirMensagem(m.id);
      const ac = el('span', 'acoes');
      if (m.rascunho) ac.append(botao('APROVAR', 'btn', () => aprovar(m, m.rascunho), `Aprovar resposta para ${m.remetente}`),
                                botao('⋯', 'btn s', () => abrirMensagem(m.id), `Mais opções para ${m.remetente}`));
      else ac.appendChild(botao('ABRIR', 'btn s', () => abrirMensagem(m.id), `Abrir mensagem de ${m.remetente}`));
      l.append(b, ac); box.appendChild(l);
    }
  }
  async function decidir(id, decisao, extra = {}) {
    try {
      await api('decidir', { id, decisao, ...extra });
      toast({ enviar: 'Aprovada. O Mac envia em seguida.', lido: 'Marcado como lido.', descartar: 'Descartado.', mover: 'Movido para você.' }[decisao] || 'Feito.');
      mensagens = mensagens.filter((m) => m.id !== id || decisao === 'mover'); desenharMensagens();
      return true;
    } catch (e) { toast(e.message); return false; }
  }
  async function aprovar(m, texto) {
    texto = (texto || '').trim();
    if (!texto) { toast('Escreva a resposta antes de enviar.'); return false; }
    if (!confirm(`Enviar para ${m.remetente}?\n\n${texto}`)) return false;
    return decidir(m.id, 'enviar', { texto });
  }

  let painelDe = null, focoAntes = null;
  function preencherMensagem(m, quem, texto) {
    const [cn] = CANAL(m.canal);
    quem.textContent = `${m.remetente} (${cn === 'WHATS' ? 'WhatsApp' : 'e-mail'})` + (m.assunto ? ' — ' + m.assunto : '');
    texto.textContent = m.texto || ('Texto completo indisponível (mensagem resolvida ou com mais de 7 dias).\n\nResumo: ' + m.resumo);
  }
  async function abrirMensagem(id) {
    fecharAviso();
    focoAntes = document.activeElement;
    const p = $('painel'); p.hidden = false; painelDe = id;
    $('pn-quem').textContent = 'carregando…'; $('pn-quando').textContent = ''; $('pn-texto').textContent = ''; $('pn-resp').value = ''; $('pn-acoes').replaceChildren();
    $('pn-fechar').focus();
    let m;
    try { m = await api('mensagem', null, '&id=' + id); } catch (e) { $('pn-quem').textContent = e.message; return; }
    if (painelDe !== id) return;
    $('pn-canal').textContent = CANAL(m.canal)[0] === 'WHATS' ? 'WHATSAPP' : 'E-MAIL';
    preencherMensagem(m, $('pn-quem'), $('pn-texto'));
    $('pn-quando').textContent = new Date(m.recebido_em * 1000).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
    $('pn-resp').value = m.rascunho || '';
    const aberta = m.estado === 'aberto' || m.estado === 'erro';
    const fim = (ok) => { if (ok) fecharPainel(); };
    $('pn-acoes').append(
      botao('ENVIAR', 'btn', async () => fim(await aprovar(m, $('pn-resp').value)), 'Enviar a resposta'),
      botao('LIDO', 'btn s', async () => fim(await decidir(m.id, 'lido')), 'Marcar como lido'),
      botao('DESCARTAR', 'btn r', async () => fim(await decidir(m.id, 'descartar')), 'Descartar'));
    if (m.pilha !== 'voce') $('pn-acoes').appendChild(botao('ISSO É COMIGO', 'btn s', async () => fim(await decidir(m.id, 'mover', { pilha: 'voce' })), 'Isso é comigo'));
    $('pn-acoes').querySelectorAll('button').forEach((b) => (b.disabled = !aberta));
    $('pn-resp').disabled = !aberta;
  }
  function fecharPainel() { $('painel').hidden = true; painelDe = null; focoAntes?.focus?.(); }
  $('pn-fechar').onclick = fecharPainel;

  // aviso de mensagem nova (só para as que chegam depois da primeira carga)
  let avisoTimer = null;
  function fecharAviso() { $('aviso').hidden = true; clearTimeout(avisoTimer); }
  $('av-fechar').onclick = fecharAviso;
  async function avisar(resumo) {
    let m;
    try { m = await api('mensagem', null, '&id=' + resumo.id); } catch { m = resumo; }
    if (painelDe != null) return;
    preencherMensagem(m, $('av-quem'), $('av-texto'));
    const ac = $('av-acoes'); ac.replaceChildren();
    if (m.rascunho) ac.appendChild(botao('APROVAR “' + (m.rascunho.length > 40 ? m.rascunho.slice(0, 40) + '…' : m.rascunho) + '”', 'btn',
      async () => { if (await aprovar(m, m.rascunho)) fecharAviso(); }, `Aprovar resposta para ${m.remetente}`));
    ac.appendChild(botao('ABRIR', 'btn s', () => abrirMensagem(m.id), `Abrir mensagem de ${m.remetente}`));
    $('aviso').hidden = false;
    clearTimeout(avisoTimer); avisoTimer = setTimeout(fecharAviso, 20000);
  }
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (!$('mapa').hidden) mapa.esc();
    else if (!$('painel').hidden) fecharPainel(); else if (!$('aviso').hidden) fecharAviso();
  });

  // ── Memória ──
  let versoesMem = null, docsMem = null, memVistos = null;
  const memNovas = new Set();
  const chaveMem = (c, t) => c + '|' + t;
  function itensMemoria() {
    const lista = [];
    const doc = (c) => Array.isArray(docsMem?.[c]?.conteudo) ? docsMem[c].conteudo : [];
    doc('memoria').forEach((x, i) => lista.push({ chave: 'memoria', i, texto: String(x?.fato ?? ''), rot: '', edita: true }));
    doc('regras').forEach((x, i) => lista.push({ chave: 'regras', i, texto: String(x?.regra ?? ''), rot: 'REGRA · ', edita: true }));
    doc('atalhos').forEach((x, i) => lista.push({ chave: 'atalhos', i, texto: String(x?.nome ?? ''), rot: 'ATALHO · ', edita: false }));
    return lista.filter((x) => x.texto);
  }
  function desenharMemoria() {
    const box = $('mem-lista');
    if (box.querySelector('.mem-edit')) return;   // não atrapalha quem está editando
    const lista = itensMemoria();
    if (!memVistos) memVistos = new Set(lista.map((x) => chaveMem(x.chave, x.texto)));
    lista.forEach((x) => { if (!memVistos.has(chaveMem(x.chave, x.texto))) memNovas.add(chaveMem(x.chave, x.texto)); });
    const ordem = { memoria: 0, regras: 1, atalhos: 2 };
    lista.sort((a, b) => (memNovas.has(chaveMem(b.chave, b.texto)) - memNovas.has(chaveMem(a.chave, a.texto)))
      || ordem[a.chave] - ordem[b.chave] || b.i - a.i);
    const n = (c) => lista.filter((x) => x.chave === c).length;
    $('mem-sub').textContent = `${n('memoria')} fatos · ${n('regras')} regras · ${n('atalhos')} atalhos`;
    box.replaceChildren();
    if (!lista.length) box.appendChild(el('div', 'vazio', 'Nada salvo ainda. Diga "Alfred, lembra que…".'));
    for (const x of lista) {
      const nova = memNovas.has(chaveMem(x.chave, x.texto));
      const l = el('div', 'linha' + (nova ? ' nova' : ''));
      const t = el('button', 'mtxt' + (x.rot ? ' reg' : '')); t.type = 'button';
      if (nova) t.appendChild(el('span', 'tag t-mem', 'NOVA'));
      t.appendChild(document.createTextNode(x.rot + x.texto));
      if (x.edita) { t.title = 'Clique para corrigir'; t.setAttribute('aria-label', 'Corrigir: ' + x.texto); t.onclick = () => editarMem(l, t, x); }
      else t.disabled = true, t.style.opacity = 1, t.style.cursor = 'default';
      l.append(t, botao('×', 'x', () => apagarMem(x), 'Apagar: ' + x.texto));
      box.appendChild(l);
    }
  }
  async function salvarMem(x, op) {
    try {
      await api('memoria_editar', { chave: x.chave, versao_base: docsMem[x.chave].versao, op });
      toast(op.op === 'editar_indice' ? 'Corrigido. O Mac recebe em até 1 min.' : 'Apagado. O Mac esquece em até 1 min.');
    } catch (e) { toast(e.message); }
    await carregarMemoria();
  }
  function apagarMem(x) {
    if (!confirm(`Apagar "${x.texto}"?`)) return;
    salvarMem(x, x.chave === 'atalhos' ? { op: 'remover_chave', valor: x.texto } : { op: 'remover_indice', indice: x.i });
  }
  function editarMem(l, t, x) {
    const inp = el('input', 'mem-edit'); inp.value = x.texto; inp.setAttribute('aria-label', 'Corrigir memória'); inp.maxLength = 2000;
    let feito = false;
    const sair = () => { if (feito) return; feito = true; desenharMemoria(); };
    inp.onkeydown = (e) => {
      if (e.key === 'Escape') { e.stopPropagation(); inp.remove(); sair(); }
      if (e.key === 'Enter') {
        e.preventDefault(); const novo = inp.value.trim(); feito = true; inp.remove();
        if (novo && novo !== x.texto) salvarMem(x, { op: 'editar_indice', indice: x.i, texto: novo }); else desenharMemoria();
      }
    };
    inp.onblur = () => { inp.remove(); sair(); };
    t.replaceWith(inp); inp.focus();
  }
  async function carregarMemoria() {
    try { docsMem = await api('memoria'); desenharMemoria(); } catch (e) { $('mem-sub').textContent = e.message; }
  }

  // ── Ciclo da tela ──
  async function puxar() {
    let espera = document.visibilityState === 'visible' ? 1500 : 5000;
    try {
      const d = await api('tela', null, '&desde=' + ultimoEvento);
      mac = d.mac; estadoVoz = d.estado;
      const novos = d.eventos || [];
      if (novos.length) { ultimoEvento = novos.at(-1).id; eventos.push(...novos); eventos.splice(0, Math.max(0, eventos.length - 300)); }
      pedidos = d.pedidos || [];
      // mensagem nova: id acima do maior visto depois da primeira carga
      const msgs = d.mensagens || [];
      if (!primeira) {
        const nova = msgs.filter((x) => !msgVistas.has(x.id) || x.recebido_em > msgVistas.get(x.id))
          .sort((a, b) => b.recebido_em - a.recebido_em)[0];
        if (nova) avisar(nova);
      }
      msgs.forEach((x) => msgVistas.set(x.id, Math.max(x.recebido_em, msgVistas.get(x.id) || 0)));
      mensagens = msgs;
      const v = JSON.stringify(['memoria', 'regras', 'atalhos'].map((c) => d.memoria_versao?.[c]));
      if (v !== versoesMem) { versoesMem = v; carregarMemoria(); }
      const t = trabalhoAtual();
      desenharNucleo(t); desenharMac(); desenharVivo(novos); desenharTrabalho(t); desenharHistorico(); desenharMensagens();
      lerRespostas();
      primeira = false; semRede = false; ultimoOk = Date.now();
    } catch (e) {
      if (e.message === 'sem acesso') return;
      // sem resposta há 8 s ou mais: o que está na tela já não vale como atual
      if (Date.now() - ultimoOk >= 8000) { semRede = true; mac = null; desenharNucleo(null); desenharMac(); }
      $('tit-sub').textContent = 'SEM CONEXÃO COM O BARÃO · tentando de novo…'; $('tit-sub').classList.add('off');
      espera = 4000;
    }
    setTimeout(puxar, espera);
  }

  // ── Comando: texto, voz do navegador e leitura em voz alta ──
  const lerOn = () => $('ler').checked && 'speechSynthesis' in window;
  try { $('ler').checked = localStorage.getItem('alfred_ler') === '1'; } catch { /* sem storage */ }
  $('ler').onchange = () => { try { localStorage.setItem('alfred_ler', $('ler').checked ? '1' : '0'); } catch { /* ok */ } };
  function lerRespostas() {
    for (const p of pedidos) {
      if (!meusPedidos.has(p.id) || !p.resposta || lidosEmVoz.has(p.id)) continue;
      lidosEmVoz.add(p.id);
      if (!lerOn()) continue;
      const u = new SpeechSynthesisUtterance(p.resposta); u.lang = 'pt-BR';
      const voz = speechSynthesis.getVoices().find((x) => x.lang && x.lang.toLowerCase().startsWith('pt')); if (voz) u.voice = voz;
      speechSynthesis.speak(u);
    }
  }
  $('cmd').addEventListener('submit', async (e) => {
    e.preventDefault();
    const txt = $('cmd-txt').value.trim();
    if (!txt) return;
    if (lerOn()) speechSynthesis.speak(new SpeechSynthesisUtterance(''));   // destrava a voz no iPhone (precisa de toque)
    $('enviar').disabled = true;
    try {
      const r = await api('pedir', { texto: txt }); meusPedidos.add(r.id); $('cmd-txt').value = '';
      if (r.na_fila) toast('Mac offline: o pedido ficou na fila e roda quando o Alfred voltar (até 12 h).');
    }
    catch (err) { toast(err.message); }
    $('enviar').disabled = semRede;
  });
  $('alt-ligar').addEventListener('click', async () => {
    $('alt-ligar').disabled = true;
    try { mac = Object.assign({}, mac, await api('ativar', {})); desenharNucleo(null); toast('Pedido enviado: o vigia do Mac abre o Alfred em até 1 min.'); }
    catch (err) { $('alt-ligar').disabled = false; toast(err.message); }
  });
  const Reconhecer = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (Reconhecer) {
    const mic = $('mic'); let rec = null;
    mic.hidden = false;
    mic.onclick = () => {
      if (rec) { rec.stop(); return; }
      rec = new Reconhecer(); rec.lang = 'pt-BR'; rec.interimResults = true; rec.continuous = false;
      let final = '';
      rec.onresult = (e) => {
        let parcial = '';
        for (const r of e.results) (r.isFinal ? (final = r[0].transcript) : (parcial += r[0].transcript));
        $('cmd-txt').value = final || parcial;
      };
      rec.onerror = (e) => { if (e.error !== 'no-speech' && e.error !== 'aborted') toast('Não consegui ouvir (' + e.error + ').'); };
      rec.onend = () => { rec = null; mic.setAttribute('aria-pressed', 'false'); if (final.trim()) $('cmd').requestSubmit(); };
      mic.setAttribute('aria-pressed', 'true'); rec.start();
    };
  }

  // ── Mapa do cérebro: cada pasta é uma região de um cérebro visto de cima; impulsos e raios correm pelas ligações ──
  const mapa = (() => {
    const CORES = ['#3fb4ff', '#ffd36b', '#c79bff', '#6bffb8', '#ffa86b', '#7ee8fa', '#9fb8ff', '#f5a3ff', '#b8f27c', '#e4f6ff'];
    // Coordenadas do cérebro: u = lado (− esquerdo, + direito), v = frente (−) / nuca (+).
    // Hemisférios: meia-largura HA para fora (INTERNO para o lado do meio, quase reto), meio-comprimento HB,
    // centros em ±CU: os dois quase se encostam na fissura do meio, como um cérebro visto de cima.
    const HA = 230, HB = 470, CU = 118, INTERNO = .5;
    const REGIAO = {
      'Preferências': [-95, -390], 'Decisões': [-190, -260], 'Padrões': [190, -260], 'Início': [0, -150],
      'Projetos': [-235, 0], 'Índices': [0, 40], 'Stack': [235, 0], 'Sessões': [-195, 275], 'Erros e Soluções': [195, 275],
    };
    const SOBRA = [[95, -390], [0, 380], [-110, 160], [110, 160], [0, -380]];
    const tela = $('mapa-tela'), ctx = tela.getContext('2d');
    const calmo = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let nos = [], ligs = [], viz = [], cor = {}, ancora = {}, sel = null, sobre = null, busca = '';
    let cam = { x: 0, y: 0, z: 1 }, calor = 0, quadro = 0, carregadoEm = 0, larg = 0, alt = 0, ultimo = 0;
    let pulsos = [], raios = [], acumulado = 0, proxRaio = 1, proxRajada = 0, gesto = null;
    const ocultas = new Set(), toques = new Map(), brilhos = {};
    const visivel = (n) => !ocultas.has(n.pasta);
    const raio = (n) => 3 + Math.sqrt(n.grau) * 1.9;
    const meiaLargura = (v) => HA * (.86 + .14 * v / HB);   // a frente é mais estreita que a nuca
    // cérebro → tela (a frente fica em cima). No monitor sobra espaço à direita para a ficha da nota.
    const sx = (u) => (u - cam.x) * cam.z + larg / 2;
    const sy = (u, v) => (v - cam.y) * cam.z + alt / 2;
    const paraMundo = (px, py) => ({ x: (px - larg / 2) / cam.z + cam.x, y: (py - alt / 2) / cam.z + cam.y });
    const celular = () => larg < 700;
    const pensando = () => /est-(pensando|falando|ouvindo)/.test($('nucleo').className);
    const rgba = (hex, a) => `rgba(${parseInt(hex.slice(1, 3), 16)},${parseInt(hex.slice(3, 5), 16)},${parseInt(hex.slice(5, 7), 16)},${a})`;
    function brilho(c) {   // halo pronto (desenhar imagem é bem mais leve que shadowBlur em cada nota)
      if (brilhos[c]) return brilhos[c];
      const b = document.createElement('canvas'); b.width = b.height = 64;
      const g = b.getContext('2d'), gr = g.createRadialGradient(32, 32, 0, 32, 32, 32);
      gr.addColorStop(0, rgba(c, 1)); gr.addColorStop(.3, rgba(c, .35)); gr.addColorStop(1, rgba(c, 0));
      g.fillStyle = gr; g.fillRect(0, 0, 64, 64);
      return (brilhos[c] = b);
    }

    async function abrir() {
      $('mapa').hidden = false;
      medir();
      if (Date.now() - carregadoEm > 300000) {
        $('mapa-sub').textContent = 'carregando…';
        try { montar(await api('mapa')); carregadoEm = Date.now(); }
        catch (e) { $('mapa-sub').textContent = e.message; }
      }
      pinta();
      $('mapa-q').focus({ preventScroll: true });
    }
    function fechar() { $('mapa').hidden = true; cancelAnimationFrame(quadro); quadro = 0; $('abre-mapa').focus(); }

    function montar(d) {
      const antes = new Map(nos.map((n) => [n.caminho, n]));
      const pastas = [...new Set(d.notas.map((n) => n.pasta))];
      let s = 0;
      cor = Object.fromEntries(pastas.map((p, i) => [p, CORES[i % CORES.length]]));
      ancora = Object.fromEntries(pastas.map((p) => [p, REGIAO[p] || SOBRA[s++ % SOBRA.length]]));
      nos = d.notas.map((n) => {
        const a = antes.get(n.caminho), [au, av] = ancora[n.pasta];
        return Object.assign(n, { x: a ? a.x : au + (Math.random() - .5) * 90, y: a ? a.y : av + (Math.random() - .5) * 90, vx: 0, vy: 0, grau: 0, flash: 0 });
      });
      ligs = d.ligacoes.map(([a, b]) => [nos[a], nos[b]]);
      viz = nos.map(() => []);
      for (const [a, b] of ligs) { a.grau++; b.grau++; viz[a.id].push(b); viz[b.id].push(a); }
      pulsos = []; raios = [];
      $('mapa-sub').textContent = `${nos.length} notas · ${ligs.length} ligações`;
      const box = $('mapa-pastas'); box.replaceChildren();
      for (const p of pastas) {
        const b = botao('', 'chip', () => {
          ocultas.has(p) ? ocultas.delete(p) : ocultas.add(p);
          b.setAttribute('aria-pressed', String(!ocultas.has(p)));
          if (sel && !visivel(sel)) selecionar(null);
          aquecer(.4);
        });
        const bola = el('i'); bola.style.background = cor[p];
        b.append(bola, p, el('span', '', String(nos.filter((n) => n.pasta === p).length)));
        b.setAttribute('aria-pressed', String(!ocultas.has(p)));
        box.append(b);
      }
      sel = sel && nos.find((n) => n.caminho === sel.caminho) || null;
      if (!antes.size) { calor = 1; while (calor > .03) passo(); ajustar(); }   // assenta antes de mostrar
      aquecer(.15);
    }

    function dentro(u, v) {
      if (Math.abs(u) < 45 && Math.abs(v) < HB * .8) return true;
      const lado = u < 0 ? -1 : 1, du = u - lado * CU, a = meiaLargura(v) * (Math.sign(du) === -lado ? INTERNO : 1);
      return (du / a) ** 2 + (v / HB) ** 2 <= .84;
    }
    // física: repulsão entre notas, mola fraca nas ligações, atração para a região da pasta, paredes do cérebro
    function passo() {
      const vis = nos.filter(visivel);
      for (let i = 0; i < vis.length; i++) {
        const a = vis[i];
        for (let j = i + 1; j < vis.length; j++) {
          const b = vis[j];
          let dx = a.x - b.x, dy = a.y - b.y; const d2 = dx * dx + dy * dy || .01;
          if (d2 > 90000) continue;
          const d = Math.sqrt(d2), f = 2600 / d2;
          dx /= d; dy /= d; a.vx += dx * f; a.vy += dy * f; b.vx -= dx * f; b.vy -= dy * f;
        }
      }
      for (const [a, b] of ligs) {
        if (!visivel(a) || !visivel(b)) continue;
        const dx = b.x - a.x, dy = b.y - a.y, d = Math.hypot(dx, dy) || 1, f = (d - 70) * .003;
        a.vx += dx / d * f; a.vy += dy / d * f; b.vx -= dx / d * f; b.vy -= dy / d * f;
      }
      for (const n of vis) {
        const [au, av] = ancora[n.pasta];
        n.vx += (au - n.x) * .012; n.vy += (av - n.y) * .012;
        if (!dentro(n.x, n.y)) { const c = n.x < 0 ? -CU : CU; n.vx += (c - n.x) * .03; n.vy -= n.y * .03; }
        n.vx *= .8; n.vy *= .8;
        if (gesto && gesto.no === n) { n.vx = n.vy = 0; continue; }
        const v = Math.hypot(n.vx, n.vy); if (v > 25) { n.vx *= 25 / v; n.vy *= 25 / v; }
        n.x += n.vx * calor; n.y += n.vy * calor;
      }
      calor *= .98;
    }

    // ── efeitos: impulsos que andam de nota em nota, rajada da nota escolhida, raios ──
    const vizinho = (a, exceto) => { const vs = viz[a.id].filter((v) => visivel(v) && v !== exceto); return vs.length ? vs[Math.random() * vs.length | 0] : null; };
    const impulso = (a, b, prof) => ({ a, b, t: 0, vel: .6 + Math.random() * .6, prof });
    function rajada(n) { for (const v of viz[n.id]) if (visivel(v)) pulsos.push(impulso(n, v, 2)); n.flash = 1; }
    function efeitos(dt) {
      const vis = nos.filter((n) => visivel(n) && n.grau);
      for (const n of nos) n.flash = Math.max(0, n.flash - dt * 2.2);
      raios = raios.filter((r) => (r.vida -= dt) > 0);
      const novos = [];
      for (const p of pulsos) {
        p.t += p.vel * dt;
        if (p.t < 1) continue;
        p.b.flash = Math.min(1, p.b.flash + .8);   // chegou: a nota acende e às vezes passa adiante
        const c = p.prof < 3 && Math.random() < .5 ? vizinho(p.b, p.a) : null;
        if (c) novos.push(impulso(p.b, c, p.prof + 1));
      }
      pulsos = pulsos.filter((p) => p.t < 1).concat(novos);
      if (!vis.length) return;
      const ritmo = pensando() ? 3 : 1;
      acumulado += dt * 2.2 * ritmo;
      for (; acumulado >= 1; acumulado--) {
        const a = vis[Math.random() * vis.length | 0], b = vizinho(a);
        if (b && pulsos.length < 140) pulsos.push(impulso(a, b, 0));
      }
      if (sel && (proxRajada -= dt) <= 0) { proxRajada = 1.6; rajada(sel); }
      if ((proxRaio -= dt * ritmo) <= 0) {
        proxRaio = .8 + Math.random() * 2;
        const a = vis[Math.random() * vis.length | 0], b = vizinho(a);
        if (b) { raios.push({ a, b, vida: .28, dura: .28 }); a.flash = b.flash = 1; }
      }
    }

    function ciclo(ts) {
      quadro = 0;
      if ($('mapa').hidden) return;
      const dt = Math.min(.05, ultimo ? (ts - ultimo) / 1000 : .016); ultimo = ts;
      if (calor > .03) passo();
      efeitos(dt); desenhar(ts);
      quadro = requestAnimationFrame(ciclo);
    }
    function pinta() {
      if (calmo) desenhar();
      else if (!quadro && !$('mapa').hidden) { ultimo = 0; quadro = requestAnimationFrame(ciclo); }
    }
    function aquecer(c) {
      calor = Math.max(calor, c);
      if (calmo) while (calor > .03) passo();
      pinta();
    }

    function medir() {
      const r = tela.getBoundingClientRect(), dpr = devicePixelRatio || 1;
      larg = r.width; alt = r.height;
      tela.width = Math.round(larg * dpr); tela.height = Math.round(alt * dpr);
    }
    function ajustar() {
      const comp = 2 * HB + 70, lado = 2 * (CU + HA) + 70;
      cam = { x: 0, y: 0, z: Math.min(larg / lado, alt / comp) };
    }
    function zoom(f, px = larg / 2, py = alt / 2) {
      const w = paraMundo(px, py);
      cam.z = Math.min(5, Math.max(.2, cam.z * f));
      cam.x = w.x - (px - larg / 2) / cam.z; cam.y = w.y - (py - alt / 2) / cam.z;
      pinta();
    }

    // contorno de um hemisfério (esc < 1 = sulcos de dentro); onda = dobras
    function contorno(lado, esc, onda, fase, junto) {
      if (!junto) ctx.beginPath();
      for (let i = 0; i <= 120; i++) {
        const th = i / 120 * Math.PI * 2, f = 1 + onda * Math.sin(th * 17 + fase) + onda * .6 * Math.sin(th * 7 - fase);
        const v = HB * esc * Math.sin(th), c = Math.cos(th), du = meiaLargura(v) * esc * c * f * (Math.sign(c) === -lado ? INTERNO : 1);
        const u = lado * CU + du, vv = v * f;
        i ? ctx.lineTo(sx(u, vv), sy(u, vv)) : ctx.moveTo(sx(u, vv), sy(u, vv));
      }
      ctx.closePath();
    }
    // ligação curva: as longas passam perto do centro, como fibras; as curtas ficam quase retas
    function curva(a, b) {
      const k = 1 - .45 * Math.min(1, Math.hypot(a.x - b.x, a.y - b.y) / 420);
      return [(a.x + b.x) / 2 * k, (a.y + b.y) / 2 * k];
    }
    function ponto(a, b, c, t) {
      const m = 1 - t;
      return [m * m * a.x + 2 * m * t * c[0] + t * t * b.x, m * m * a.y + 2 * m * t * c[1] + t * t * b.y];
    }
    function traco(a, b) {
      const c = curva(a, b);
      ctx.moveTo(sx(a.x, a.y), sy(a.x, a.y));
      ctx.quadraticCurveTo(sx(c[0], c[1]), sy(c[0], c[1]), sx(b.x, b.y), sy(b.x, b.y));
    }

    function desenhar(ts = performance.now()) {
      if ($('mapa').hidden) return;
      const dpr = devicePixelRatio || 1;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0); ctx.clearRect(0, 0, larg, alt);
      const foco = sel || sobre, perto = foco ? new Set([foco, ...viz[foco.id]]) : null;
      const achou = busca ? (n) => n.nome.toLowerCase().includes(busca) : null;
      const escala = Math.min(1.8, Math.max(.7, Math.sqrt(cam.z)));
      const fase = calmo ? 0 : ts / 7000;
      const cx = sx(0, 0), cy = sy(0, 0);

      // cérebro: hemisférios com dobras, sulcos que se mexem devagar e a fissura do meio
      const fundo = ctx.createRadialGradient(cx, cy, 0, cx, cy, HB * cam.z);
      fundo.addColorStop(0, 'rgba(30,110,190,.20)'); fundo.addColorStop(1, 'rgba(8,40,80,.06)');
      for (const lado of [-1, 1]) {
        contorno(lado, 1, .012, lado);
        ctx.fillStyle = fundo; ctx.fill();
        ctx.save(); ctx.shadowColor = '#3fb4ff'; ctx.shadowBlur = 14;
        ctx.strokeStyle = 'rgba(111,208,255,.6)'; ctx.lineWidth = 1.6; ctx.stroke(); ctx.restore();
        ctx.strokeStyle = 'rgba(63,180,255,.11)'; ctx.lineWidth = 1;
        [.82, .64, .46, .28].forEach((e, i) => { contorno(lado, e, .04 + i * .012, lado * 2 + i * 1.7 + fase * (i % 2 ? 1 : -1)); ctx.stroke(); });
      }
      ctx.beginPath();
      for (let i = 0; i <= 40; i++) { const v = -HB * .92 + i / 40 * HB * 1.84, u = Math.sin(i * 1.3 + fase * 3) * 5; i ? ctx.lineTo(sx(u, v), sy(u, v)) : ctx.moveTo(sx(u, v), sy(u, v)); }
      ctx.strokeStyle = 'rgba(111,208,255,.18)'; ctx.stroke();

      // varredura: uma faixa de luz atravessa o cérebro da frente para a nuca
      if (!calmo) {
        const v = (((ts / 5200) % 1) * 2.3 - 1.15) * HB, w = CU + HA;
        ctx.save(); contorno(-1, 1, .012, -1); contorno(1, 1, .012, 1, true); ctx.clip();
        ctx.beginPath(); ctx.moveTo(sx(-w, v), sy(-w, v)); ctx.lineTo(sx(w, v), sy(w, v));
        ctx.strokeStyle = 'rgba(63,180,255,.07)'; ctx.lineWidth = 34 * cam.z; ctx.stroke();
        ctx.strokeStyle = 'rgba(126,232,255,.28)'; ctx.lineWidth = 1; ctx.stroke();
        ctx.restore();
      }

      // nome das regiões
      ctx.font = '600 10px "SF Mono", Menlo, monospace'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
      if ('letterSpacing' in ctx) ctx.letterSpacing = '3px';
      for (const [p, [u, v]] of Object.entries(ancora)) {
        if (ocultas.has(p)) continue;
        ctx.globalAlpha = foco || achou ? .14 : .42; ctx.fillStyle = cor[p];
        ctx.fillText(p.toUpperCase(), sx(u, v), sy(u, v));
      }
      if ('letterSpacing' in ctx) ctx.letterSpacing = '0px';

      // ligações: um traço por cor (leve no celular)
      const grupos = {};
      for (const l of ligs) if (visivel(l[0]) && visivel(l[1])) (grupos[cor[l[0].pasta]] ??= []).push(l);
      ctx.lineWidth = 1; ctx.globalAlpha = foco || achou ? .05 : .17;
      for (const [c, ls] of Object.entries(grupos)) { ctx.strokeStyle = c; ctx.beginPath(); for (const [a, b] of ls) traco(a, b); ctx.stroke(); }
      if (foco) {
        for (const b of viz[foco.id]) {
          if (!visivel(b)) continue;
          ctx.globalAlpha = .6; ctx.strokeStyle = cor[b.pasta]; ctx.lineWidth = 1.5;
          ctx.beginPath(); traco(foco, b); ctx.stroke();
          if (!calmo) {   // tracejado andando da nota escolhida para as ligadas
            ctx.setLineDash([3, 9]); ctx.lineDashOffset = -ts / 30;
            ctx.globalAlpha = .9; ctx.strokeStyle = '#e4f6ff'; ctx.lineWidth = 1.6;
            ctx.beginPath(); traco(foco, b); ctx.stroke(); ctx.setLineDash([]);
          }
        }
      }

      // raios
      for (const r of raios) {
        if (!visivel(r.a) || !visivel(r.b)) continue;
        const c = curva(r.a, r.b);
        ctx.save(); ctx.globalAlpha = r.vida / r.dura * (.55 + Math.random() * .45);
        ctx.strokeStyle = '#e4f6ff'; ctx.shadowColor = '#7ee8fa'; ctx.shadowBlur = 12; ctx.lineWidth = 1.5;
        ctx.beginPath();
        for (let i = 0; i <= 12; i++) {
          const [u, v] = ponto(r.a, r.b, c, i / 12), j = i && i < 12 ? 16 : 0;
          const x = sx(u, v) + (Math.random() - .5) * j, y = sy(u, v) + (Math.random() - .5) * j;
          i ? ctx.lineTo(x, y) : ctx.moveTo(x, y);
        }
        ctx.stroke(); ctx.restore();
      }

      // impulsos com rastro
      for (const p of pulsos) {
        if (!visivel(p.a) || !visivel(p.b)) continue;
        const c = curva(p.a, p.b), spr = brilho(cor[p.a.pasta]);
        const fraco = perto && !(perto.has(p.a) && perto.has(p.b)) ? .25 : 1;
        let x = 0, y = 0;
        for (let k = 5; k >= 0; k--) {
          const t = p.t - k * .03; if (t < 0) continue;
          const [u, v] = ponto(p.a, p.b, c, t), s = (9 - k * 1.2) * escala;
          x = sx(u, v); y = sy(u, v);
          ctx.globalAlpha = (1 - k / 6) * .85 * fraco; ctx.drawImage(spr, x - s, y - s, s * 2, s * 2);
        }
        ctx.globalAlpha = fraco; ctx.fillStyle = '#ffffff';
        ctx.beginPath(); ctx.arc(x, y, 1.4 * escala, 0, Math.PI * 2); ctx.fill();
      }

      // notas: halo + núcleo (as maiores com centro claro, como um neurônio)
      for (const n of nos) {
        if (!visivel(n)) continue;
        const x = sx(n.x, n.y), y = sy(n.x, n.y), r = raio(n) * escala;
        if (x < -60 || y < -60 || x > larg + 60 || y > alt + 60) continue;
        const base = (perto && !perto.has(n)) || (achou && !achou(n)) ? .16 : 1;
        const destaque = n === foco || (achou && achou(n)) ? .5 : 0, s = r * (3 + n.flash * 2);
        ctx.globalAlpha = Math.min(1, (.3 + n.flash * .7 + destaque) * base);
        ctx.drawImage(brilho(cor[n.pasta]), x - s, y - s, s * 2, s * 2);
        ctx.globalAlpha = base; ctx.fillStyle = cor[n.pasta];
        ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.fill();
        if (n.grau >= 8 || n.flash > .2) {
          ctx.globalAlpha = base * (.5 + n.flash * .5); ctx.fillStyle = '#ffffff';
          ctx.beginPath(); ctx.arc(x, y, r * .4, 0, Math.PI * 2); ctx.fill();
        }
        if (n === sel) { ctx.globalAlpha = 1; ctx.strokeStyle = '#e4f6ff'; ctx.lineWidth = 1.5; ctx.beginPath(); ctx.arc(x, y, r + 4, 0, Math.PI * 2); ctx.stroke(); }
      }

      // nomes: a nota em foco primeiro, depois as mais ligadas; nome que cairia em cima de outro fica de fora
      ctx.font = '11px "SF Mono", Menlo, monospace'; ctx.textBaseline = 'top'; ctx.lineJoin = 'round';
      const feitos = [];
      const ordem = nos.filter(visivel).sort((a, b) => (b === foco) - (a === foco) || b.grau - a.grau);
      for (const n of ordem) {
        const mostra = perto ? perto.has(n) : achou ? achou(n) : cam.z > 1.6 || n.grau >= 20;
        if (!mostra) continue;
        const nome = n.nome.length > 30 ? n.nome.slice(0, 29) + '…' : n.nome, x = sx(n.x, n.y), y = sy(n.x, n.y) + raio(n) * escala + 4;
        const w = ctx.measureText(nome).width + 6, r = [x - w / 2, y, w, 14];
        if (n !== foco && feitos.some((o) => r[0] < o[0] + o[2] && o[0] < r[0] + r[2] && r[1] < o[1] + o[3] && o[1] < r[1] + r[3])) continue;
        feitos.push(r);
        ctx.globalAlpha = 1; ctx.lineWidth = 3; ctx.strokeStyle = 'rgba(1,5,11,.9)'; ctx.strokeText(nome, x, y);
        ctx.fillStyle = n === foco ? '#e4f6ff' : '#8fd6ff'; ctx.fillText(nome, x, y);
      }
      ctx.globalAlpha = 1; ctx.lineWidth = 1;
    }

    function noEm(px, py) {
      let melhor = null, dist = Infinity;
      for (const n of nos) {
        if (!visivel(n)) continue;
        const d = Math.hypot(sx(n.x, n.y) - px, sy(n.x, n.y) - py);
        if (d < Math.max(16, raio(n) * cam.z + 6) && d < dist) { melhor = n; dist = d; }
      }
      return melhor;
    }

    function selecionar(n, centrar) {
      sel = n;
      const card = $('mapa-nota');
      if (!n) { card.hidden = true; pinta(); return; }
      if (centrar) {   // enquadra a nota e as ligadas na parte livre da tela (no celular a ficha cobre a metade de baixo)
        const grupo = [n, ...viz[n.id].filter(visivel)], xs = grupo.map((g) => g.x), ys = grupo.map((g) => g.y);
        const livreL = celular() ? larg : larg - Math.min(larg * .36, 400) - 16, livreA = celular() ? alt * .5 : alt;
        const w = Math.max(...xs) - Math.min(...xs) + 140, h = Math.max(...ys) - Math.min(...ys) + 100;
        cam.z = Math.min(2.2, Math.max(.35, Math.min(livreL / w, livreA / h)));
        cam.x = (Math.max(...xs) + Math.min(...xs)) / 2 + (larg - livreL) / 2 / cam.z;
        cam.y = (Math.max(...ys) + Math.min(...ys)) / 2 + (alt - livreA) / 2 / cam.z;
      }
      $('mn-nome').textContent = n.nome;
      const tag = $('mn-pasta'); tag.textContent = n.pasta; tag.style.color = tag.style.borderColor = cor[n.pasta];
      $('mn-resumo').textContent = n.resumo || 'Nota sem texto.';
      $('mn-cam').textContent = n.caminho;
      $('mn-qtd').textContent = '(' + viz[n.id].length + ')';
      const lista = $('mn-ligs'); lista.replaceChildren();
      if (!viz[n.id].length) lista.append(el('div', 'vazio', 'Nenhuma ligação.'));
      for (const v of [...viz[n.id]].sort((a, b) => b.grau - a.grau)) {
        const b = botao('', 'mlink', () => { ocultas.delete(v.pasta); selecionar(v, true); });
        const bola = el('i'); bola.style.background = cor[v.pasta];
        b.append(bola, v.nome); lista.append(b);
      }
      card.hidden = false;
      if (!calmo) { rajada(n); proxRajada = 1.6; }
      pinta();
    }

    function buscar() {
      busca = $('mapa-q').value.trim().toLowerCase();
      const box = $('mapa-achados'); box.replaceChildren();
      const achados = busca ? nos.filter((n) => n.nome.toLowerCase().includes(busca)).sort((a, b) => b.grau - a.grau).slice(0, 8) : [];
      for (const n of achados) {
        const b = botao('', '', () => escolher(n));
        const bola = el('i'); bola.style.background = cor[n.pasta];
        b.append(bola, n.nome); box.append(b);
      }
      if (busca && !achados.length) box.append(el('div', 'vazio', ' Nenhuma nota com esse nome.'));
      box.hidden = !busca;
      pinta();
      return achados;
    }
    function escolher(n) {
      $('mapa-q').value = ''; busca = ''; $('mapa-achados').hidden = true;
      ocultas.delete(n.pasta); selecionar(n, true);
    }

    // toque e mouse: arrastar nota, mover o mapa, pinça/roda para zoom, toque para abrir a nota
    tela.addEventListener('pointerdown', (e) => {
      tela.setPointerCapture(e.pointerId);
      toques.set(e.pointerId, { x: e.offsetX, y: e.offsetY });
      if (toques.size === 2) {
        const [a, b] = [...toques.values()];
        gesto = { pinca: true, d0: Math.hypot(a.x - b.x, a.y - b.y) || 1, z0: cam.z };
        return;
      }
      const n = noEm(e.offsetX, e.offsetY);
      gesto = n ? { no: n, x0: e.offsetX, y0: e.offsetY, moveu: false }
                : { mover: true, x0: e.offsetX, y0: e.offsetY, cx: cam.x, cy: cam.y, moveu: false };
    });
    tela.addEventListener('pointermove', (e) => {
      if (!toques.has(e.pointerId)) {
        if (e.pointerType !== 'mouse') return;
        const n = noEm(e.offsetX, e.offsetY);
        tela.classList.toggle('pega', !!n);
        if (n !== sobre) { sobre = n; pinta(); }
        return;
      }
      toques.set(e.pointerId, { x: e.offsetX, y: e.offsetY });
      if (!gesto) return;
      if (gesto.pinca) {
        const [a, b] = [...toques.values()];
        zoom(gesto.z0 * Math.hypot(a.x - b.x, a.y - b.y) / gesto.d0 / cam.z, (a.x + b.x) / 2, (a.y + b.y) / 2);
        return;
      }
      if (Math.hypot(e.offsetX - gesto.x0, e.offsetY - gesto.y0) > 5) gesto.moveu = true;
      if (!gesto.moveu) return;
      if (gesto.no) { const p = paraMundo(e.offsetX, e.offsetY); gesto.no.x = p.x; gesto.no.y = p.y; aquecer(.35); }
      else { cam.x = gesto.cx - (e.offsetX - gesto.x0) / cam.z; cam.y = gesto.cy - (e.offsetY - gesto.y0) / cam.z; pinta(); }
    });
    const soltar = (e) => {
      toques.delete(e.pointerId);
      if (!gesto) return;
      if (gesto.pinca) { if (!toques.size) gesto = null; return; }
      if (!gesto.moveu && e.type === 'pointerup') selecionar(gesto.no || null);
      gesto = null;
    };
    tela.addEventListener('pointerup', soltar);
    tela.addEventListener('pointercancel', soltar);
    tela.addEventListener('pointerleave', () => { if (sobre) { sobre = null; pinta(); } });
    tela.addEventListener('wheel', (e) => { e.preventDefault(); zoom(Math.exp(-e.deltaY * .0015), e.offsetX, e.offsetY); }, { passive: false });

    $('abre-mapa').onclick = abrir;
    $('mapa-fechar').onclick = fechar;
    $('mn-fechar').onclick = () => selecionar(null);
    $('mz-mais').onclick = () => zoom(1.3);
    $('mz-menos').onclick = () => zoom(1 / 1.3);
    $('mz-ajustar').onclick = () => { ajustar(); pinta(); };
    $('mapa-q').oninput = buscar;
    $('mapa-q').onkeydown = (e) => {
      if (e.key === 'Enter') { e.preventDefault(); const a = buscar(); if (a[0]) escolher(a[0]); }
      if (e.key === 'Escape' && $('mapa-q').value) { e.stopPropagation(); $('mapa-q').value = ''; buscar(); }
    };
    addEventListener('resize', () => { if (!$('mapa').hidden) { medir(); pinta(); } });
    return { esc: () => (sel ? selecionar(null) : fechar()) };
  })();

  desenharMac(); desenharTrabalho(null);
  puxar();
})();
</script>
</body>
</html>
