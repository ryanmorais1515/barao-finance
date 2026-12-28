<?php
/*
 * VIEW — alfred.php (tela cheia do Alfred, fora do iframe do Barão)
 *
 * Monitor (≥ 1100 px): núcleo no centro, ao vivo à esquerda, Mac e solicitações à direita; MAPA e MEMÓRIA
 * (cérebro + lista) abrem por cima. Celular: topo de uma linha, conversa de ponta a ponta e comando fixo.
 * Mensagens e "trabalhando" ficam ocultos (hidden): o JS continua preenchendo, mas não aparecem.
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
  <meta name="theme-color" content="#000000" />
  <title>Alfred</title>
  <link rel="icon" type="image/svg+xml" href="../assets/icons/icon.svg?v=5" />
  <script src="../js/app-runtime.js?v=<?= @filemtime(__DIR__ . '/../js/app-runtime.js') ?>"></script>
  <style>
    /* Cores: escuro é o padrão; no claro valem as do Barão (branco com azul-marinho). O tema é o mesmo do Barão (js/app-runtime.js). */
    :root {
      --tinta: #ffffff; --tinta-2: #f2f2f2; --texto-forte: #ececec; --texto: #d6d6d6; --texto-2: #b3b3b3; --texto-3: #a3a3a3; --fraco: #8c8c8c; --apagado: #6b6b6b;
      --borda-2: #4a4a4a; --borda: #3d3d3d; --linha: #262626; --realce: #262626; --botao: #ececec;
      --cartao: #141414; --campo: #0a0a0a; --meio: #060606; --fundo: #000000; --luz: 255 255 255; --base: 0 0 0; --halo: #ffffff; --sombra: #000a; --veu: #000000cc;
      --painel: linear-gradient(180deg, rgba(22, 22, 22, .6), rgba(8, 8, 8, .6)); --aviso: linear-gradient(180deg, rgba(40, 34, 8, .96), rgba(10, 10, 10, .97));
      --bom: #6bffb8; --bom-borda: #1f7a52; --atencao: #ffd36b; --atencao-borda: #ffd36b99; --nova: #3a2f0a55;
      --mal: #ff6b7d; --mal-2: #ff8a98; --mal-claro: #ffd2d8; --mal-borda: #5a2030; --mal-fundo: #7a1f2e;
      --miolo: #ffffff; --miolo-2: #8c8c8c; --globo-1: 46 46 46; --globo-2: 14 14 14; --globo-3: 3 3 3;
      --f-pausado: grayscale(1) brightness(.6); --f-offline: grayscale(1) sepia(1) hue-rotate(-50deg) saturate(4) brightness(.45);
    }
    :root[data-tema="claro"] {
      --tinta: #1f3a68; --tinta-2: #1f3a68; --texto-forte: #1a2333; --texto: #3a4556; --texto-2: #4a5568; --texto-3: #566173; --fraco: #5f697a; --apagado: #6b7586;
      --borda-2: #aeb8c8; --borda: #c5cdd9; --linha: #e5e8ee; --realce: #e6ecf6; --botao: #1f3a68;
      --cartao: #ffffff; --campo: #ffffff; --meio: #f9fafb; --fundo: #eff2f7; --luz: 31 58 104; --base: 255 255 255; --halo: transparent; --sombra: rgba(15, 23, 42, .18); --veu: rgba(15, 23, 42, .45);
      --painel: #ffffff; --aviso: #fffaf0;
      --bom: #146b3f; --bom-borda: #9bd3b5; --atencao: #9a4a07; --atencao-borda: #e3b57c; --nova: #fef3e2;
      --mal: #b42323; --mal-2: #b42323; --mal-claro: #b42323; --mal-borda: #ebb4b4; --mal-fundo: #c93838;
      --miolo: #b9c8e2; --miolo-2: #8fa6cc; --globo-1: 255 255 255; --globo-2: 238 242 248; --globo-3: 212 221 235;
      --f-pausado: grayscale(1) opacity(.55); --f-offline: none;
    }
    * { box-sizing: border-box; }
    html, body { margin: 0; height: 100%; }
    body { background: var(--fundo); color: var(--texto); font-family: 'SF Mono', Menlo, Consolas, monospace;
           font-size: clamp(11px, .8vw, 15px); overflow: hidden; }
    button, input, textarea { font: inherit; color: inherit; }
    button { cursor: pointer; }
    button:disabled { cursor: not-allowed; opacity: .45; }
    :focus-visible { outline: 2px solid var(--atencao); outline-offset: 2px; }
    .sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

    .hud { position: relative; height: 100vh; height: 100dvh; display: grid; gap: 1.1vh 1%; padding: 1.2vh 1%;
           grid-template-columns: minmax(0, 1fr) minmax(0, 1.5fr) minmax(0, 1fr); grid-template-rows: auto auto 1fr 1fr auto;
           grid-template-areas: "viv tit mac" "viv nuc his" "viv nuc his" "viv nuc his" "viv cmd his";
           background: radial-gradient(ellipse at 50% 45%, var(--cartao) 0%, var(--meio) 55%, var(--fundo) 100%); }
    .a-tit { grid-area: tit; } .a-nuc { grid-area: nuc; } .a-mac { grid-area: mac; }
    .a-msg { display: none; } .a-his { grid-area: his; } .a-viv { grid-area: viv; } .a-cmd { grid-area: cmd; } .a-trb { display: none; }

    .hud > * { min-width: 0; }   /* nenhum painel estica a grade */
    .p { position: relative; border: 1px solid rgb(var(--luz) / .22); background: var(--painel);
         padding: .8em .9em; min-height: 0; display: flex; flex-direction: column;
         clip-path: polygon(0 0, calc(100% - 12px) 0, 100% 12px, 100% 100%, 12px 100%, 0 calc(100% - 12px)); }
    .p[hidden] { display: none; }   /* o display: flex do .p anularia o hidden */
    .p::after { content: ''; position: absolute; left: 0; top: 0; width: 40px; height: 2px; background: var(--tinta); box-shadow: 0 0 8px var(--halo); }
    .p h2 { margin: 0 0 .6em; font-size: .78em; letter-spacing: .22em; color: var(--tinta-2); font-weight: 600;
            display: flex; justify-content: space-between; gap: 1em; flex: none; }
    .p h2 small { color: var(--fraco); letter-spacing: .05em; font-weight: 400; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rola { flex: 1; min-height: 0; overflow-y: auto; scrollbar-width: thin; scrollbar-color: var(--borda) transparent; }
    .vazio { color: var(--apagado); padding: .4em 0; }

    .linha { display: flex; justify-content: space-between; gap: .6em; padding: .38em 0; border-bottom: 1px solid var(--linha); align-items: center; }
    .linha:last-child { border-bottom: 0; }
    .linha.nova { background: var(--nova); }
    .ign { padding: .38em 0; border-bottom: 1px solid var(--linha); color: var(--fraco); } .ign:last-child { border-bottom: 0; }
    .ign summary { cursor: pointer; } .ign div { padding: .3em 0 0 1em; font-size: .92em; overflow-wrap: anywhere; }
    .x { color: var(--mal); background: none; border: 1px solid var(--mal-borda); padding: 0 .45em; font-size: .85em; flex: none; }
    .tag { font-size: .72em; padding: .1em .45em; border: 1px solid; border-radius: 2px; letter-spacing: .08em; margin-right: .4em; white-space: nowrap; }
    .t-mem { color: var(--tinta); border-color: var(--borda-2); } .t-cer { color: var(--texto); border-color: var(--borda-2); }
    .t-aca { color: var(--bom); border-color: var(--bom-borda); } .t-ped { color: var(--texto-2); border-color: var(--borda); }
    .t-voz { color: var(--tinta); border-color: var(--tinta); } .t-err { color: var(--mal); border-color: var(--mal-borda); } .t-dim { color: var(--fraco); border-color: var(--linha); }
    .hora { color: var(--fraco); margin-right: .5em; }
    .ok { color: var(--bom); } .run { color: var(--atencao); } .wait { color: var(--apagado); }
    .mtxt { background: none; border: 0; padding: 0; text-align: left; color: var(--texto); flex: 1; min-width: 0; }
    .mtxt.reg { color: var(--texto-2); }
    .mtxt:hover { color: var(--tinta); }
    .mem-edit { flex: 1; background: var(--campo); border: 1px solid var(--tinta); padding: .2em .4em; }

    .titulo { text-align: center; padding-top: .2em; position: relative; }
    .titulo h1 { margin: 0; font-size: 1.6em; font-weight: 400; letter-spacing: .5em; color: var(--tinta); text-shadow: 0 0 12px var(--halo); }
    .titulo p { margin: .2em 0 0; font-size: .7em; letter-spacing: .3em; color: var(--fraco); }
    .titulo p.off { color: var(--mal); }
    .voltar { position: absolute; left: 0; top: .2em; color: var(--texto-2); text-decoration: none; border: 1px solid var(--borda); padding: .25em .6em; font-size: .8em; }
    .tema { position: absolute; right: 0; top: .2em; width: 2.2em; height: 2.2em; padding: 0; display: grid; place-items: center; background: none; border: 1px solid var(--borda); color: var(--texto-2); }
    .tema:hover { color: var(--tinta); border-color: var(--tinta); }
    .tema svg { width: 1.25em; height: 1.25em; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .tema .lua, :root[data-tema="claro"] .tema .sol { display: none; } :root[data-tema="claro"] .tema .lua { display: block; }
    .voltar:hover { color: var(--tinta); border-color: var(--tinta); }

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
    /* gravata-borboleta e barras: cada estado mexe de um jeito */
    .barra { transform-origin: 200px 116px; }
    .gravata { transform-origin: 200px 190px; animation: gravata 4s ease-in-out infinite; }
    .est-ouvindo .barra { animation: barra .8s ease-in-out var(--a) infinite alternate; } .est-ouvindo .gravata { animation: gravata .9s ease-in-out infinite; }
    .est-falando .barra { animation: barra .38s ease-in-out var(--b) infinite alternate; } .est-falando .gravata { animation: fala .38s ease-in-out infinite alternate; }
    .est-pensando .barras { animation: gira 5s linear infinite; } .est-pensando .gravata { animation: ajeita 1.6s ease-in-out infinite; }
    .barras { transform-origin: 200px 200px; }
    @keyframes barra { from { transform: scaleY(.5); } to { transform: scaleY(2.1); } }
    @keyframes gravata { 50% { transform: scale(1.07); } }
    @keyframes fala { from { transform: scale(.92, 1.05); } to { transform: scale(1.08, .97); } }
    @keyframes ajeita { 25% { transform: rotate(-9deg); } 75% { transform: rotate(9deg); } }
    .est-pausado svg { filter: var(--f-pausado); } .est-pausado svg * { animation-play-state: paused !important; }
    .est-offline svg { filter: var(--f-offline); }
    :root[data-tema="claro"] .est-offline > svg { --tinta: #a65a5a; --tinta-2: #a65a5a; --borda: #ebb4b4; --miolo: #f6dede; --miolo-2: #e9bcbc; }
    .est-offline svg * { animation-play-state: paused !important; }
    .estado { position: absolute; bottom: 3%; left: 0; right: 0; text-align: center; letter-spacing: .35em; color: var(--tinta-2); font-size: 1.05em; text-shadow: 0 0 8px var(--halo); }
    .estado small { display: block; letter-spacing: .12em; color: var(--texto-3); font-size: .75em; margin-top: .3em; text-shadow: none; }
    .est-offline .estado { color: var(--mal-2); text-shadow: none; }
    .so-cel { display: none; }
    .so-cel-bloco { display: none; }
    .so-mon { display: inline; }

    /* Mac */
    .gauges { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5em; text-align: center; }
    .gauge svg { width: 100%; max-width: 5.5em; }
    .gauge circle { transition: stroke-dasharray .8s; }
    .gauge b { display: block; color: var(--tinta); font-size: 1em; font-weight: 500; margin-top: -.2em; }
    .gauge span { color: var(--fraco); font-size: .78em; letter-spacing: .1em; }

    /* mensagens */
    .msg { gap: .4em; }
    .mlinha { flex: 1; min-width: 0; background: none; border: 0; padding: 0; text-align: left; color: var(--texto);
              white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mlinha b { color: var(--tinta); font-weight: 500; }
    .mlinha i { color: var(--texto-2); }
    .mlinha .pri { color: var(--atencao); }
    .btn { background: none; border: 1px solid var(--tinta); color: var(--tinta); padding: .2em .6em; font-size: .85em; white-space: nowrap; }
    .btn.s { border-color: var(--borda); color: var(--texto); }
    .btn.r { border-color: var(--mal-borda); color: var(--mal-2); }
    .btn:hover:not(:disabled) { box-shadow: 0 0 8px rgb(var(--luz) / .27); }
    .acoes { display: flex; gap: .35em; flex: none; }

    /* solicitações */
    .bolhas { display: flex; flex-direction: column; }
    .bolhas > :first-child { margin-top: auto; }
    .bolha { max-width: 88%; padding: .5em .7em; margin: .35em 0; border: 1px solid var(--borda); background: var(--cartao); white-space: pre-wrap; overflow-wrap: anywhere; }
    .bolha.eu { margin-left: auto; border-color: var(--tinta); background: var(--realce); color: var(--tinta); }
    .bolha.esp { color: var(--atencao); } .bolha.erro { color: var(--mal-2); border-color: var(--mal-borda); }
    .bolha small { display: block; color: var(--fraco); font-size: .8em; margin-top: .2em; }
    .dia { align-self: center; margin: .9em 0 .4em; color: var(--texto-3); font-size: .8em; letter-spacing: .14em; text-transform: uppercase; }

    /* comando */
    .cmd { display: flex; align-items: center; gap: .6em; border: 1px solid var(--tinta); padding: .45em .6em .45em .8em;
           background: rgb(var(--base) / .92); box-shadow: 0 0 14px rgb(var(--luz) / .13); color: var(--texto-2); position: relative; }
    .cmd textarea { flex: 1; min-width: 0; background: none; border: 0; outline: 0; color: var(--tinta); padding: .4em 0;
                    resize: none; line-height: 1.35; max-height: 8em; overflow-y: auto; overflow-wrap: anywhere; field-sizing: content; }
    .cmd textarea::placeholder { color: var(--fraco); }
    .offline-alt { flex: 1; display: flex; flex-wrap: wrap; align-items: center; gap: .5em .7em; color: var(--mal-claro); font-size: .85em; }
    .offline-alt[hidden] { display: none; }
    .offline-alt #offline-txt { flex: 1 1 14em; }
    .offline-alt .btn { display: inline-flex; align-items: center; min-height: 44px; text-decoration: none; }
    .offline-alt .alt-pri { border-color: var(--tinta); color: var(--tinta); background: rgb(var(--luz) / .10); }
    .offline-alt .alt-pri:disabled { opacity: .6; }
    /* Offline: o aviso ocupa a linha de cima e a barra de pedido continua usável (o pedido vai para a fila). */
    .cmd.off { flex-wrap: wrap; }
    .cmd.off .offline-alt { flex-basis: 100%; padding-bottom: .5em; border-bottom: 1px dashed rgb(var(--luz) / .25); }
    .ler { display: flex; align-items: center; gap: .3em; font-size: .8em; color: var(--fraco); white-space: nowrap; cursor: pointer; }
    .mic, .enviar { width: 2.4em; height: 2.4em; border-radius: 50%; border: 1px solid var(--tinta); background: none; display: grid; place-items: center;
                    color: var(--tinta-2); box-shadow: 0 0 10px rgb(var(--luz) / .33); flex: none; padding: 0; }
    .mic[aria-pressed=true] { background: var(--mal-fundo); color: #fff; border-color: var(--mal); box-shadow: 0 0 14px var(--mal); }
    .mic[hidden], .offline-alt .btn[hidden] { display: none; }   /* o display das classes anularia o hidden */
    .enviar { border-radius: 2px; width: auto; padding: 0 .8em; height: 2.4em; letter-spacing: .1em; font-size: .85em; }

    /* painel de mensagem e aviso */
    .painel { position: fixed; z-index: 20; top: 1.2vh; bottom: 1.2vh; right: 1%; width: min(34%, 560px);
              border-color: var(--tinta); background: linear-gradient(180deg, var(--cartao), var(--campo)); box-shadow: -10px 0 30px var(--sombra); }
    .painel[hidden], .aviso[hidden] { display: none; }
    .fechar { background: none; border: 1px solid var(--borda); color: var(--texto); padding: 0 .5em; }
    .quem { color: var(--tinta); font-size: 1.1em; margin: 0 0 .2em; }
    .quando { color: var(--fraco); font-size: .85em; margin-bottom: .6em; }
    .texto { white-space: pre-wrap; overflow-wrap: anywhere; color: var(--tinta); background: var(--meio); border: 1px solid var(--linha); padding: .7em; line-height: 1.45; }
    .rotulo { color: var(--fraco); font-size: .78em; letter-spacing: .15em; margin: .9em 0 .3em; }
    .painel textarea { width: 100%; min-height: 7em; resize: vertical; background: var(--campo); border: 1px solid var(--borda); color: var(--tinta); padding: .6em; }
    .painel .acoes { flex-wrap: wrap; margin-top: .7em; }
    .aviso { position: fixed; z-index: 15; top: 1.2vh; left: 50%; transform: translateX(-50%); width: min(36%, 620px); max-height: 46vh;
             border-color: var(--atencao-borda); background: var(--aviso); box-shadow: 0 10px 30px var(--sombra); }
    .aviso::after { background: var(--atencao); box-shadow: 0 0 8px var(--atencao); }
    .aviso .texto { max-height: 22vh; overflow-y: auto; }
    .aviso .acoes { margin-top: .6em; }
    .toast { position: fixed; z-index: 30; bottom: 2vh; left: 50%; transform: translateX(-50%); background: var(--cartao); border: 1px solid var(--tinta);
             color: var(--tinta); padding: .6em 1em; max-width: 90vw; }
    .toast[hidden] { display: none; }

    /* área das IAs: planos e APIs */
    #ias:not([hidden]) { inset: 0; border: 0; clip-path: none; background: var(--veu); padding: 24px; align-items: center; justify-content: center; }
    #ias::after { display: none; }
    #ias:focus { outline: 0; }   /* recebe o foco ao abrir, sem marcar o botão de fechar */
    .ias-caixa { width: min(920px, 100%); max-height: 100%; display: flex; flex-direction: column; min-height: 0; padding: 20px 22px 22px;
                 border: 1px solid var(--tinta); background: var(--campo); font-size: 15px; }
    .ias-caixa h2 { align-items: center; margin-bottom: 8px; font-size: 13px; }
    .ias-caixa .fechar { width: 36px; height: 36px; padding: 0; font-size: 18px; }
    .ias-resumo { margin: 0 0 18px; font-size: 1.2em; line-height: 1.4; color: var(--tinta); }
    .ia-grade { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 12px; align-content: start; }
    .ia { border: 1px solid var(--borda); background: var(--campo); padding: 1em; }
    .ia.uso { border-color: var(--tinta); }
    .ia-uso { margin-left: .2em; padding: .1em .5em; background: var(--tinta); color: var(--fundo); font-size: .75em; font-weight: 600; }
    .ia-topo { display: flex; justify-content: space-between; align-items: baseline; gap: .6em; flex-wrap: wrap; }
    .ia h3 { margin: 0; font-size: 1.05em; font-weight: 600; color: var(--tinta); }
    .ia p { margin: .2em 0 1em; color: var(--texto-3); }
    .ia dl { margin: 0; } .ia dl > div { margin-bottom: .8em; }
    .ia dt, .ia dd { display: inline; margin: 0; } .ia dd { float: right; color: var(--tinta); }
    .ia-barra { height: 6px; background: var(--linha); margin: .4em 0; }
    .ia-barra i { display: block; height: 100%; background: var(--tinta); } .ia-barra.alto i { background: var(--atencao); } .ia-barra.cheio i { background: var(--mal); }
    .ia small, .ia-nota { font-size: 13px; color: var(--texto-3); }
    .ia .btn { min-height: 40px; padding: 0 14px; }
    .ia-saldo { display: grid; gap: 8px; } .ia-saldo > div { display: flex; flex-wrap: wrap; gap: 8px; }
    .ia-saldo input { flex: 1 1 7em; min-width: 0; min-height: 40px; background: var(--fundo); border: 1px solid var(--apagado); padding: 0 10px; color: var(--tinta); }
    .s-ok { color: var(--bom); } .s-at { color: var(--atencao); } .s-mal { color: var(--mal-2); } .s-nd { color: var(--texto-3); }

    /* mapa do cérebro (gráfico do Obsidian) */
    .abre { position: absolute; top: .4em; right: .4em; z-index: 2; display: flex; gap: .9em; }
    .abre-mapa { background: none; border: 0; padding: 0; color: var(--texto); display: flex; flex-direction: column; align-items: center;
                 gap: .35em; font-size: .68em; letter-spacing: .18em; }
    .abre-mapa .ico { width: 46px; height: 46px; border-radius: 50%; border: 1px solid rgb(var(--luz) / .50); background: rgb(var(--base) / .65);
                      display: grid; place-items: center; box-shadow: 0 0 10px rgb(var(--luz) / .15); transition: box-shadow .2s, border-color .2s; }
    .abre-mapa svg { width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 1.5; stroke-linecap: round; stroke-linejoin: round; }
    .abre-mapa:hover, .abre-mapa:focus-visible { color: var(--tinta); }
    .abre-mapa:hover .ico, .abre-mapa:focus-visible .ico { border-color: var(--tinta); box-shadow: 0 0 16px rgb(var(--luz) / .40); }
    .mapa { position: fixed; z-index: 25; inset: 1.2vh 1%; border-color: var(--tinta); box-shadow: 0 0 40px var(--sombra);
            background: radial-gradient(ellipse at 50% 45%, var(--cartao) 0%, var(--meio) 60%, var(--fundo) 100%); }
    .mapa[hidden] { display: none; }
    .mapa h2 small { margin-right: auto; }
    .mapa-barra { display: flex; flex-wrap: wrap; gap: .5em; align-items: center; flex: none; margin-bottom: .6em; }
    .mapa-busca { position: relative; flex: 0 1 18em; }
    .mapa-busca input { width: 100%; min-height: 40px; background: var(--campo); border: 1px solid var(--borda); color: var(--tinta); padding: .45em .6em; }
    .mapa-busca input:focus { border-color: var(--tinta); outline: 0; box-shadow: 0 0 10px rgb(var(--luz) / .25); }
    .mapa-achados { position: absolute; z-index: 4; left: 0; right: 0; top: 100%; background: var(--campo); border: 1px solid var(--tinta); box-shadow: 0 10px 20px var(--sombra); }
    .mapa-achados[hidden] { display: none; }
    .mapa-achados button, .mlink { width: 100%; background: none; border: 0; border-bottom: 1px solid var(--linha); color: var(--texto); text-align: left;
                                   padding: .45em .6em; display: flex; gap: .55em; align-items: center; min-height: 40px; }
    .mapa-achados button:hover, .mlink:hover, .mapa-achados button:focus-visible { color: var(--tinta); background: rgb(var(--luz) / .08); }
    .mapa-pastas { display: flex; flex-wrap: wrap; gap: .35em; flex: 1; min-width: 0; }
    .chip { background: none; border: 1px solid var(--borda); color: var(--tinta-2); padding: .2em .55em; font-size: .82em; display: inline-flex;
            gap: .4em; align-items: center; min-height: 32px; white-space: nowrap; }
    .chip span { color: var(--fraco); }
    .chip:hover { border-color: var(--tinta); }
    .chip i, .mlink i, .mapa-achados i { width: .5em; height: .5em; border-radius: 50%; flex: none; background: var(--tinta); box-shadow: 0 0 6px var(--halo); }
    .mlink span { margin-left: auto; color: var(--fraco); font-size: .8em; white-space: nowrap; }
    .mapa-area { position: relative; flex: 1; min-height: 0; border: 1px solid var(--linha); overflow: hidden; }
    .mapa-area canvas { width: 100%; height: 100%; display: block; touch-action: none; cursor: grab; }
    .mapa-area canvas.pega { cursor: pointer; }
    .mapa-zoom { position: absolute; left: .5em; bottom: .5em; display: flex; gap: .3em; }
    .mapa-zoom button { min-width: 40px; min-height: 40px; background: rgb(var(--base) / .9); border: 1px solid var(--borda); color: var(--tinta-2); letter-spacing: .1em; }
    .mapa-zoom button:hover { border-color: var(--tinta); }
    .mapa-nota { position: absolute; top: .5em; right: .5em; width: min(36%, 400px); max-height: calc(100% - 1em); display: flex; flex-direction: column;
                 background: linear-gradient(180deg, var(--cartao), var(--meio)); border: 1px solid var(--tinta); padding: .8em; box-shadow: 0 10px 30px var(--sombra); }
    .mapa-nota[hidden] { display: none; }
    .mapa-nota::after { content: ''; position: absolute; left: 0; top: 0; width: 40px; height: 2px; background: var(--tinta); box-shadow: 0 0 8px var(--halo); }
    .mn-cab { display: flex; justify-content: space-between; gap: .5em; align-items: flex-start; flex: none; }
    .mn-cab .quem { overflow-wrap: anywhere; }
    .mapa-nota .texto { margin: .5em 0 .3em; }
    .mn-cam { color: var(--apagado); font-size: .78em; overflow-wrap: anywhere; }

    /* memória: cérebro azul (regiões = tipos de lembrança, pontos = memórias) */
    .cb-area { background: radial-gradient(ellipse at 50% 45%, var(--cartao) 0%, var(--meio) 60%, var(--fundo) 100%); }
    .cb-area[hidden], .cb-lista[hidden] { display: none; }
    .cb-abas { display: flex; gap: .35em; flex: none; }
    .cb-abas .chip[aria-selected="true"], .cerebro .chip.ativa { border-color: var(--tinta); color: var(--tinta); box-shadow: 0 0 8px rgb(var(--luz) / .27); }
    .cb-lista { flex: 1; min-height: 0; border: 1px solid var(--linha); padding: 0 .7em; }
    .cb-busca { position: absolute; left: .7em; top: .55em; max-width: 60%; color: var(--tinta); font-size: .85em; letter-spacing: .05em;
                text-shadow: 0 0 8px rgb(var(--luz) / .53); pointer-events: none; }
    .cb-ficha textarea, .cb-ficha select { width: 100%; background: var(--campo); border: 1px solid var(--borda); color: var(--tinta); padding: .4em .5em; font: inherit; }
    .cb-ficha textarea { min-height: 6em; resize: vertical; }
    .cb-ficha textarea:focus, .cb-ficha select:focus { border-color: var(--tinta); outline: 0; box-shadow: 0 0 10px rgb(var(--luz) / .25); }
    .cb-ficha label.rotulo { display: block; }
    .cb-ficha .acoes { display: flex; flex-wrap: wrap; gap: .5em; margin: .8em 0 .2em; }
    .cb-ficha .acoes .btn { min-height: 36px; }
    .cb-leitura { white-space: pre-wrap; overflow-wrap: anywhere; color: var(--texto); margin: .5em 0; }
    @media (prefers-reduced-motion: reduce) {
      .gira, .gira2, .gira3, .pulsa, .onda, .barra, .barras, .gravata { animation: none !important; }
    }

    /* ── Celular / telas estreitas ── */
    @media (max-width: 1099px) {
      body { --letra: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 14px; background: var(--meio); }
      .so-cel { display: inline; }
      .so-cel-bloco { display: block; }
      .so-mon { display: none; }
      .a-viv, .a-mac, .a-trb { display: none; }
      input, textarea, select { font-size: 16px !important; }   /* menos de 16 px faz o iPhone dar zoom ao tocar no campo */

      /* topo de uma linha: título e núcleo entram na mesma grade */
      .hud { gap: 0; padding: env(safe-area-inset-top) env(safe-area-inset-right) env(safe-area-inset-bottom) env(safe-area-inset-left);
             grid-template-columns: auto auto minmax(0, 1fr) auto auto; grid-template-rows: auto auto minmax(0, 1fr) auto;
             grid-template-areas: "vol nuc tit tem abr" "vol nuc est tem abr" "his his his his his" "cmd cmd cmd cmd cmd"; }
      .titulo, .nucleo { display: contents; }
      .titulo p { display: none; }   /* o estado ao lado do núcleo já diz se o Mac está online */
      .voltar { grid-area: vol; position: static; align-self: center; display: grid; place-items: center; width: 44px; height: 44px;
                margin: 6px 0; border: 0; padding: 0; font-size: 1.5em; }
      .tema { grid-area: tem; position: static; align-self: center; width: 40px; height: 44px; border: 0; color: var(--texto); }
      .tema svg { width: 22px; height: 22px; stroke-width: 1.5; }
      .nucleo > svg { grid-area: nuc; align-self: center; width: 44px; height: 44px; margin-right: 6px; }
      .nucleo > svg .so-grande { display: none; } .gravata-tam { transform-origin: 200px 190px; transform: translateY(10px) scale(2.3); }
      .titulo h1 { grid-area: tit; align-self: end; text-align: left; font-size: 1em; letter-spacing: .3em; line-height: 1.4; }
      .estado { grid-area: est; position: static; align-self: start; min-width: 0; text-align: left; font-family: var(--letra); font-size: .76em; letter-spacing: 0;
                line-height: 1.4; text-shadow: none; color: var(--texto-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
      .est-offline .estado { color: var(--mal-2); }
      .estado small { display: inline; font-size: 1em; letter-spacing: 0; margin: 0; }
      #estado-nome { display: inline-block; text-transform: lowercase; } #estado-nome::first-letter { text-transform: uppercase; }   /* maiúsculas não caberiam ao lado da bateria */
      .estado .so-mon { display: none; }
      .est-offline .estado .so-cel { display: none; }   /* bateria de antes de cair já não vale */
      .est-offline .abre svg, .est-pausado .abre svg { filter: none; }
      .estado small:not(:empty)::before { content: ' · '; }
      .abre { grid-area: abr; position: static; align-self: center; gap: 0; }
      .abre-mapa { gap: 0; font-size: 0; min-width: 40px; min-height: 44px; justify-content: center; }   /* só o ícone; o nome segue para leitores de tela */
      .abre-mapa .ico { width: 40px; height: 44px; border: 0; background: none; box-shadow: none; }

      /* conversa de ponta a ponta */
      .a-his { padding: 0; border: 0; border-top: 1px solid var(--linha); background: none; clip-path: none; }
      .a-his::after { display: none; }
      .a-his h2 { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
      .bolhas { padding: 14px; overscroll-behavior: contain; font-family: var(--letra); }
      .bolha { max-width: min(94%, 42em); margin: 0 0 18px; padding: 0; border: 0; background: none; font-size: 16px; line-height: 1.45; color: var(--texto-forte); }
      .bolha.eu { max-width: min(82%, 34em); margin-bottom: 10px; padding: 9px 13px; background: var(--realce); border-radius: 16px 16px 4px 16px; }
      .bolha small { font-size: 12px; margin-top: 3px; }
      .bolha.esp { color: var(--atencao); } .bolha.erro { color: var(--mal-2); }

      /* comando: microfone com o campo vazio, enviar quando há texto */
      .cmd { gap: 2px; align-items: flex-end; margin: 6px 10px 10px; padding: 4px; border-color: var(--borda-2); border-radius: 26px; background: var(--cartao); box-shadow: none; }
      .cmd:focus-within { border-color: var(--texto-2); }
      .cmd > .seta { display: none; }
      .cmd textarea { font-family: var(--letra); padding: 11px 6px 11px 14px; line-height: 22px; max-height: 132px; }
      .cmd .ico { width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
      .ler { position: relative; flex: none; width: 44px; height: 44px; justify-content: center; border-radius: 50%; }
      .ler input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
      .ler:has(:focus-visible) { outline: 2px solid var(--atencao); }
      .ler .som { display: none; }
      .ler input:checked ~ .ico { color: var(--tinta); }
      .ler input:checked ~ .ico .som { display: inline; }
      .ler input:checked ~ .ico .mudo { display: none; }
      .mic, .enviar { width: 44px; height: 44px; padding: 0; border: 0; border-radius: 50%; background: var(--botao); color: var(--campo); box-shadow: none; }
      .mic[aria-pressed=true] { background: var(--mal-fundo); color: #fff; }
      .cmd:not(.tem-texto) .mic:not([hidden]) ~ .enviar, .mic[aria-pressed=true] ~ .enviar, .cmd.tem-texto .mic[aria-pressed=false] { display: none; }

      /* offline: faixa curta; o resto abre ao tocar */
      .cmd.off .offline-alt { padding: 0 0 4px; margin-bottom: 4px; border-bottom: 1px solid var(--borda); gap: 6px; }
      .offline-mais { flex: 1; min-width: 0; min-height: 44px; display: flex; align-items: center; gap: 8px; padding: 0 6px 0 14px; background: none; border: 0;
                      text-align: left; font-family: var(--letra); font-size: 14px; color: var(--mal-claro); }
      .offline-mais::after { content: ''; flex: none; width: 7px; height: 7px; margin-top: -4px; border: solid currentColor; border-width: 0 1.5px 1.5px 0; transform: rotate(45deg); }
      .offline-mais[aria-expanded=true]::after { margin-top: 4px; transform: rotate(225deg); }
      .offline-alt .btn { border-radius: 22px; padding: 0 14px; font-size: 12px; }
      .offline-alt #offline-txt { order: 1; flex: 1 1 100%; padding: 0 14px 4px; font-family: var(--letra); font-size: 14px; line-height: 1.45; }
      .offline-alt a.btn { order: 2; margin-left: 6px; }
      .offline-mais[aria-expanded=false] ~ #offline-txt, .offline-mais[aria-expanded=false] ~ a.btn { display: none; }

      /* o que abre por cima */
      .painel { inset: 0; width: auto; clip-path: none; padding: max(14px, env(safe-area-inset-top)) 14px max(14px, env(safe-area-inset-bottom)); }
      .aviso { width: calc(100% - 20px); max-height: 60vh; }
      .toast { bottom: calc(80px + env(safe-area-inset-bottom)); width: max-content; border-radius: 12px; font-family: var(--letra); }
      .fechar { flex: none; width: 44px; height: 44px; padding: 0; border: 0; font-size: 22px; font-weight: 400; }
      .mapa { inset: 0; border: 0; clip-path: none; padding: env(safe-area-inset-top) 12px max(12px, env(safe-area-inset-bottom)); }
      .mapa::after { display: none; }
      #ias:not([hidden]) { background: var(--fundo); display: block; padding: env(safe-area-inset-top) 12px max(12px, env(safe-area-inset-bottom)); }
      .ias-caixa { height: 100%; padding: 0; border: 0; background: none; font-size: 14px; }
      .ias-caixa .fechar { width: 44px; height: 44px; font-size: 22px; }
      .ias-resumo { margin-bottom: 12px; }
      .mapa h2 { align-items: center; margin: 0 -8px 4px 0; font-size: 13px; }
      .mapa-barra { gap: 8px; }
      .mapa-busca { flex: 1 1 100%; }
      .mapa-busca input, .mapa-achados button, .mlink { min-height: 44px; }
      .mapa-pastas { order: 1; flex: 1 1 100%; flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
      .mapa .chip, .mapa .btn, .mapa-zoom button { min-height: 44px; }
      .mapa .chip { padding: 0 14px; border-radius: 22px; }
      .mapa .btn { padding: 0 14px; }
      .mapa-zoom button { min-width: 44px; }
      .mapa-zoom { top: .5em; bottom: auto; }
      #cb-novo { margin-left: auto; border-radius: 22px; }
      .mapa-nota { top: auto; left: .5em; right: .5em; bottom: .5em; width: auto; max-height: 50%; }
      .cb-busca { max-width: 92%; top: auto; bottom: .6em; }
      .cb-lista { border: 0; padding: 0; font-family: var(--letra); font-size: 15px; line-height: 1.4; }
      .cb-lista .linha { padding: 2px 0; }
      .cb-lista .mtxt { padding: 10px 0; overflow-wrap: anywhere; }
      .cb-lista .x { width: 44px; height: 44px; border: 0; font-size: 20px; }
    }
    @media (max-width: 350px) { .nucleo > svg { display: none; } }   /* tela bem estreita: o espaço fica para o título e o estado */
  </style>
</head>
<body>
<main class="hud" id="hud">
  <header class="titulo a-tit">
    <a class="voltar" href="home.php" aria-label="Voltar ao Barão Finance">←<span class="so-mon"> Barão</span></a>
    <h1>ALFRED</h1>
    <button type="button" class="tema" id="tema">
      <svg class="lua" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
      <svg class="sol" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
    </button>
    <p id="tit-sub">SISTEMA PESSOAL · CONECTANDO…</p>
  </header>

  <div class="nucleo a-nuc est-aguardando" id="nucleo">
    <svg viewBox="0 0 400 400" aria-hidden="true">
      <defs><radialGradient id="g" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="var(--miolo)" stop-opacity=".55"/><stop offset=".35" stop-color="var(--miolo-2)" stop-opacity=".45"/><stop offset="1" stop-color="var(--miolo-2)" stop-opacity="0"/></radialGradient></defs>
      <g class="gira3" opacity=".5" id="marcas"></g>
      <circle cx="200" cy="200" r="160" fill="none" stroke="var(--borda)" stroke-width="1"/>
      <g class="gira"><circle cx="200" cy="200" r="145" fill="none" stroke="var(--tinta)" stroke-width="3" stroke-dasharray="120 40 20 40" opacity=".9"/></g>
      <g class="gira2"><circle cx="200" cy="200" r="118" fill="none" stroke="var(--tinta-2)" stroke-width="1.5" stroke-dasharray="4 8"/>
        <path d="M200 82 A118 118 0 0 1 318 200" fill="none" stroke="var(--tinta-2)" stroke-width="4"/></g>
      <g class="barras so-grande" id="barras" opacity=".7"></g>
      <circle class="onda" cx="200" cy="200" r="150" fill="none" stroke="var(--tinta-2)" stroke-width="2"/>
      <circle class="onda o2" cx="200" cy="200" r="150" fill="none" stroke="var(--tinta-2)" stroke-width="2"/>
      <circle class="so-grande" cx="200" cy="200" r="70" fill="none" stroke="var(--tinta)" stroke-width="2"/>
      <g class="pulsa"><circle id="miolo" cx="200" cy="200" r="58" fill="url(#g)"/></g>
      <g class="gravata-tam"><g class="gravata" fill="var(--tinta)" stroke="var(--campo)" stroke-width="2.5" stroke-linejoin="round">
        <path d="M195 187 Q176 170 157 167 Q151 166 151 173 Q154 190 151 207 Q151 214 157 213 Q176 210 195 193 Z"/>
        <path d="M205 187 Q224 170 243 167 Q249 166 249 173 Q246 190 249 207 Q249 214 243 213 Q224 210 205 193 Z"/>
        <path d="M190 187 L174 182 M190 193 L174 198 M210 187 L226 182 M210 193 L226 198" fill="none" stroke-width="2" stroke-linecap="round"/>
        <rect x="190" y="180" width="20" height="20" rx="6"/></g></g>
      <text id="relogio" class="so-grande" x="200" y="236" text-anchor="middle" fill="var(--tinta)" stroke="var(--fundo)" stroke-opacity=".55" stroke-width="2.5" paint-order="stroke" font-size="11" letter-spacing="2" font-family="Menlo"></text>
    </svg>
    <div class="estado" id="estado" aria-live="polite"><span id="estado-nome">CONECTANDO</span><small id="estado-sub"></small><small id="estado-ia" class="so-mon"></small></div>
    <div class="abre">
      <button type="button" class="abre-mapa" id="abre-mapa" aria-haspopup="dialog" aria-controls="mapa"><span class="ico" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18M5 7h14M5 17h14"/></svg></span>MAPA</button>
      <button type="button" class="abre-mapa" id="abre-cerebro" aria-haspopup="dialog" aria-controls="cerebro"><span class="ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 5a3 3 0 0 0-5.6-1.5A3 3 0 0 0 4 8a3 3 0 0 0-1 5 3 3 0 0 0 2 5 3 3 0 0 0 4 2.5A3 3 0 0 0 12 19z"/><path d="M12 5a3 3 0 0 1 5.6-1.5A3 3 0 0 1 20 8a3 3 0 0 1 1 5 3 3 0 0 1-2 5 3 3 0 0 1-4 2.5A3 3 0 0 1 12 19z"/><path d="M12 5v14M8 9.5c1 0 2 .7 2 2M16 9.5c-1 0-2 .7-2 2M7.5 15c1.2 0 2 .6 2.5 1.5M16.5 15c-1.2 0-2 .6-2.5 1.5"/></svg></span>MEMÓRIA</button>
      <button type="button" class="abre-mapa" id="abre-ias" aria-haspopup="dialog" aria-controls="ias"><span class="ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 18a8.5 8.5 0 1 1 16 0M12 15l4-5"/><circle cx="12" cy="15.5" r="1.2"/></svg></span>IAS</button>
    </div>
  </div>

  <section class="p a-mac" aria-labelledby="h-mac">
    <h2 id="h-mac">MAC <small id="mac-sub"></small></h2>
    <div class="gauges" id="gauges"></div>
  </section>

  <section class="p a-msg" aria-labelledby="h-msg" hidden>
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
      <button type="button" class="offline-mais so-cel" id="offline-mais" aria-expanded="false" aria-controls="offline-txt"></button>
      <span id="offline-txt">Mac offline.</span>
      <button type="button" class="btn alt-pri" id="alt-ligar">LIGAR O ALFRED</button>
      <a class="btn" id="alt-whats" href="#" target="_blank" rel="noopener" hidden>WHATSAPP</a>
      <a class="btn" href="home.php">BARÃO NA WEB</a>
    </div>
    <span class="seta" aria-hidden="true">›</span>
    <label class="sr" for="cmd-txt">Pedido para o Alfred</label>
    <textarea id="cmd-txt" rows="1" maxlength="2000" placeholder="Fale ou digite um pedido…" enterkeyhint="send"></textarea>
    <label class="ler" title="Ler a resposta em voz alta"><input type="checkbox" id="ler" aria-label="Ler a resposta em voz alta" /><span class="so-mon">ler</span>
      <svg class="ico so-cel" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5z"/><path class="som" d="M15.5 9a4 4 0 0 1 0 6M18 6.5a8 8 0 0 1 0 11"/><path class="mudo" d="M16 9.5l5 5M21 9.5l-5 5"/></svg></label>
    <button type="button" class="mic" id="mic" aria-label="Falar o pedido" aria-pressed="false" hidden><span class="so-mon">🎙</span><svg class="ico so-cel" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11.5a6.5 6.5 0 0 0 13 0M12 18v3"/></svg></button>
    <button type="submit" class="enviar" id="enviar" aria-label="Enviar"><span class="so-mon">ENVIAR</span><svg class="ico so-cel" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg></button>
  </form>

  <section class="p a-trb" aria-labelledby="h-trb" hidden>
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
    <div class="mapa-pastas" id="mapa-pastas" role="group" aria-label="Regiões do globo"></div>
  </div>
  <div class="mapa-area">
    <canvas id="mapa-tela" role="img" aria-label="Globo do cérebro do Alfred: cada pasta é uma região e as rotas são as ligações entre as notas. Use a busca ou os botões das regiões."></canvas>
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

<section class="p mapa" id="ias" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="h-ias" hidden>
  <div class="ias-caixa">
    <h2 id="h-ias">IAS <small id="ias-sub"></small> <button type="button" class="fechar" id="ias-fechar" aria-label="Fechar área das IAs">×</button></h2>
    <p class="ias-resumo" id="ias-resumo" role="status"></p>
    <div class="rola" id="ias-corpo" tabindex="0" role="region" aria-labelledby="h-ias"><div class="ia-grade" id="ias-grade"></div></div>
  </div>
</section>

<section class="p mapa cerebro" id="cerebro" role="dialog" aria-modal="true" aria-labelledby="h-cerebro" hidden>
  <h2 id="h-cerebro">MEMÓRIA <small id="mem-sub">carregando…</small> <button type="button" class="fechar" id="cb-fechar" aria-label="Fechar memória">×</button></h2>
  <div class="mapa-barra">
    <div class="cb-abas" id="cb-abas" role="tablist" aria-label="Como ver a memória">
      <button type="button" class="chip" role="tab" id="cb-tab-cerebro" aria-selected="true" aria-controls="cb-p-cerebro">CÉREBRO</button>
      <button type="button" class="chip" role="tab" id="cb-tab-lista" aria-selected="false" aria-controls="cb-p-lista">LISTA</button>
    </div>
    <div class="mapa-pastas" id="cb-regioes" role="group" aria-label="Regiões do cérebro"></div>
    <button type="button" class="btn" id="cb-novo">+ LEMBRAR</button>
  </div>
  <div class="mapa-area cb-area" id="cb-p-cerebro" role="tabpanel" aria-labelledby="cb-tab-cerebro">
    <canvas id="cb-tela" role="img" aria-label="Cérebro da memória do Alfred: cada região guarda um tipo de lembrança e cada ponto é uma memória. Os botões das regiões e a aba Lista mostram tudo em texto."></canvas>
    <div class="cb-busca" id="cb-busca" aria-live="polite"></div>
    <div class="mapa-zoom">
      <button type="button" id="cz-mais" aria-label="Aproximar">+</button>
      <button type="button" id="cz-menos" aria-label="Afastar">−</button>
      <button type="button" id="cz-ajustar">AJUSTAR</button>
    </div>
    <div class="mapa-nota cb-ficha" id="cb-ficha" role="region" aria-labelledby="cb-f-tit" hidden>
      <div class="mn-cab"><p class="quem" id="cb-f-tit"></p><button type="button" class="fechar" id="cb-f-fechar" aria-label="Fechar ficha">×</button></div>
      <div class="rola" id="cb-f-corpo"></div>
    </div>
  </div>
  <div class="rola cb-lista" id="cb-p-lista" role="tabpanel" aria-labelledby="cb-tab-lista" hidden>
    <div id="mem-lista"></div>
  </div>
</section>

<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>

<script>
(() => {
  'use strict';
  const $ = (id) => document.getElementById(id);
  const celular = matchMedia('(max-width: 1099px)');   // mesmo corte do CSS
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

  // ── tema: o mesmo do Barão; os desenhos em canvas leem as cores do CSS ──
  const COR = {}, brilho = document.createElement('canvas');   // brilho: halo pronto (imagem é bem mais leve que shadowBlur em cada ponto)
  const tom = (a) => `rgb(${COR.luz} / ${a})`;
  brilho.width = brilho.height = 64;
  function lerTema() {
    const css = getComputedStyle(document.documentElement), claro = BFTema.atual() === 'claro';
    for (const k of ['tinta', 'texto', 'texto-2', 'atencao', 'luz', 'base', 'globo-1', 'globo-2', 'globo-3']) COR[k] = css.getPropertyValue('--' + k).trim();
    const g = brilho.getContext('2d'), gr = g.createRadialGradient(32, 32, 0, 32, 32, 32);
    gr.addColorStop(0, tom(1)); gr.addColorStop(.3, tom(.3)); gr.addColorStop(1, tom(0));
    g.clearRect(0, 0, 64, 64); g.fillStyle = gr; g.fillRect(0, 0, 64, 64);
    document.querySelector('meta[name="theme-color"]').content = css.getPropertyValue(claro ? '--meio' : '--fundo').trim();
    $('tema').title = claro ? 'Tema escuro' : 'Tema claro'; $('tema').setAttribute('aria-label', claro ? 'Usar tema escuro' : 'Usar tema claro');
  }
  lerTema();
  $('tema').onclick = () => BFTema.definir(BFTema.atual() === 'claro' ? 'escuro' : 'claro');

  // marcas do anel externo
  const NS = 'http://www.w3.org/2000/svg';
  for (let i = 0; i < 72; i++) {
    const l = document.createElementNS(NS, 'line');
    Object.entries({ x1: 200, y1: 8, x2: 200, y2: i % 6 ? 18 : 28, stroke: 'var(--tinta)', 'stroke-width': i % 6 ? 1 : 2, transform: `rotate(${i * 5} 200 200)` })
      .forEach(([k, v]) => l.setAttribute(k, v));
    $('marcas').appendChild(l);
  }
  // barras em volta da gravata: paradas viram um anel; ouvindo e falando, sobem e descem
  for (let i = 0; i < 72; i++) {
    const g = document.createElementNS(NS, 'g'), l = document.createElementNS(NS, 'line');
    g.setAttribute('transform', `rotate(${i * 5} 200 200)`);
    Object.entries({ class: 'barra', x1: 200, x2: 200, y1: 116, y2: 104, stroke: 'var(--tinta)', 'stroke-width': 2.4 }).forEach(([k, v]) => l.setAttribute(k, v));
    l.style.setProperty('--a', -((i * 37) % 16) / 10 + 's'); l.style.setProperty('--b', -(Math.abs(i % 24 - 12) * .06).toFixed(2) + 's');
    g.appendChild(l); $('barras').appendChild(g);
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
    for (let i = eventos.length - 1; i >= 0; i--) if (['pedido', 'voce', 'chamado', 'convidado'].includes(eventos[i].tipo)) { ini = i; break; }
    if (ini < 0) return null;
    const t = { origem: { pedido: 'pedido do celular', convidado: 'convidado' }[eventos[ini].tipo] || 'voz', texto: eventos[ini].texto,
                quando: eventos[ini].quando, passos: [], fim: null };
    for (const e of eventos.slice(ini + 1)) {
      if (e.tipo === 'acao') t.passos.push({ nome: nomeAcao(e.texto), quando: e.quando });
      else if (e.tipo === 'alfred' || e.tipo === 'erro') { t.fim = e; break; }
    }
    // sem resposta em 3 min: dá por encerrado (o Mac pode ter caído no meio)
    if (!t.fim && (!mac?.online || Date.now() / 1000 - (t.passos.at(-1)?.quando ?? t.quando) > 180)) t.fim = { tipo: 'velho' };
    return t;
  }
  // Tarefa longa (iFood, barbearia…): o Mac publica objetivo, plano, feitos e o que aguarda; vale se for mais nova que o último pedido.
  function tarefaAtual(t) {
    const e = [...eventos].reverse().find((x) => x.tipo === 'tarefa');
    if (!e || (t && e.quando < t.quando)) return null;
    return lerTarefa(e.texto);
  }
  function desenharTarefa(box, tf) {
    const plano = (tf.plano || []).map(String), feitos = Math.max(0, Number(tf.feitos) || 0);
    const ag = tf.aguardando && typeof tf.aguardando === 'object' ? tf.aguardando : null;
    $('trb-sub').textContent = tf.fim ? 'tarefa · ' + tf.fim : ag ? 'aguardando você'
      : 'tarefa · passo ' + Math.min(feitos + 1, Math.max(plano.length, 1)) + (plano.length ? '/' + plano.length : '');
    const obj = el('div', null, String(tf.objetivo || 'Tarefa'));
    obj.style.cssText = 'color:var(--tinta);margin-bottom:.4em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis';
    box.appendChild(obj);
    if (plano.length) {
      const linha = el('div');
      plano.forEach((passo, i) => {
        if (i) linha.append(' · ');
        const feito = tf.fim || i < feitos;
        linha.appendChild(el('span', feito ? 'ok' : i === feitos ? 'run' : 'wait', (feito ? '✓ ' : i === feitos ? '◉ ' : '○ ') + passo));
      });
      box.appendChild(linha);
    }
    if (tf.agora && !tf.fim) box.appendChild(el('div', 'wait', String(tf.agora)));
    if (ag) box.appendChild(el('div', 'run', 'aguardando você — ' + String(ag.resumo || '')));
  }
  function desenharTrabalho(t) {
    const box = $('trab'); box.replaceChildren();
    const tf = tarefaAtual(t);
    if (tf) { desenharTarefa(box, tf); return; }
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
    const pedido = el('div', null, '“' + t.texto + '”'); pedido.style.cssText = 'color:var(--tinta);margin-bottom:.4em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis';
    box.append(pedido, linha);
  }

  // ── Núcleo ──
  function iaAgora() {   // quem pensa e o que sobra do limite mais apertado
    if (!ias) return '';
    const agora = Date.now() / 1000, p = { plano: ias.claude, chatgpt: ias.chatgpt }[ias.em_uso];
    const j = agora - ias.quando > 3600 ? null : (p?.janelas || [])
      .map((x) => ({ nome: x.nome, resta: x.renova_em && x.renova_em <= agora ? 100 : 100 - x.pct })).sort((a, b) => a.resta - b.resta)[0];
    return (QUEM_PENSA[ias.em_uso] || QUEM_PENSA.api) + (j ? ` · ${j.resta}% livre ${j.nome === '5h' ? 'nas 5 horas' : 'na semana'}` : '');
  }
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
    if (tel?.bateria != null) sm.appendChild(el('span', 'so-cel', (sub.length ? ' · ' : '') + '🔋' + Math.round(tel.bateria) + '%'));
    $('estado-ia').textContent = online ? iaAgora() : '';
    const tit = $('tit-sub');
    tit.textContent = 'SISTEMA PESSOAL · ' + (online ? 'MAC ONLINE' : 'MAC OFFLINE');
    tit.classList.toggle('off', !online);
    // Offline continua aceitando pedido (texto ou voz): fica na fila e o Mac executa quando o Alfred voltar.
    $('cmd-txt').disabled = $('enviar').disabled = $('mic').disabled = semRede;
    desenharAlternativa(online);
    $('cmd-txt').placeholder = celular.matches ? (online ? 'Peça algo ao Alfred…' : 'Deixe um pedido na fila…')
      : online ? 'Fale ou digite um pedido…' : 'Mac offline: o pedido fica na fila e roda quando ele voltar';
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
    $('offline-mais').textContent = (acordado ? 'O Mac está acordado' : mac?.vigia_ha_s != null ? 'O Mac está dormindo' : 'Sem sinal do Mac')
      + (mac?.fila ? ` · ${mac.fila} na fila` : '');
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
  function gauge(nome, valor, texto, alerta = valor > 85) {
    const g = el('div', 'gauge');
    const svg = document.createElementNS(NS, 'svg'); svg.setAttribute('viewBox', '0 0 60 60'); svg.setAttribute('aria-hidden', 'true');
    const c1 = document.createElementNS(NS, 'circle'), c2 = document.createElementNS(NS, 'circle');
    [['cx', 30], ['cy', 30], ['r', 24], ['fill', 'none'], ['stroke-width', 5]].forEach(([k, v]) => { c1.setAttribute(k, v); c2.setAttribute(k, v); });
    c1.setAttribute('stroke', 'var(--linha)');
    const v = valor == null ? 0 : Math.max(0, Math.min(100, valor));
    c2.setAttribute('stroke', valor == null ? 'var(--linha)' : alerta ? 'var(--mal)' : 'var(--tinta)');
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
      gauge(tel?.na_tomada ? 'BATERIA ⚡' : 'BATERIA', tel?.bateria, pct(tel?.bateria), tel?.bateria <= 20 && !tel?.na_tomada),
      gauge('REDE', tel?.latencia_ms == null ? null : Math.min(100, tel.latencia_ms / 10), tel?.latencia_ms == null ? '—' : Math.round(tel.latencia_ms) + ' ms'));
    $('mac-sub').textContent = semRede ? 'sem conexão' : !mac ? '' : !mac.online ? 'offline' : !tel ? 'aguardando medidores…' : mac.versao || 'alfred-mac';
  }

  // ── Ao vivo ──
  const TAG = { pedido: ['PEDIDO', 't-ped'], acao: ['AÇÃO', 't-aca'], cerebro: ['CÉREBRO', 't-cer'], memoria: ['MEMÓRIA', 't-mem'],
                regra: ['REGRA', 't-mem'], voce: ['VOCÊ', 't-voz'], chamado: ['VOCÊ', 't-voz'], convidado: ['CONVIDADO', 't-voz'], alfred: ['ALFRED', 't-ped'],
                erro: ['ERRO', 't-err'], info: ['INFO', 't-dim'], ignorado: ['IGNOROU', 't-dim'], lembranca: ['MEMÓRIA', 't-mem'] };
  function lerLembranca(texto) {
    try { const j = JSON.parse(texto); return j && typeof j === 'object' && Array.isArray(j.termos) ? j : null; } catch { return null; }
  }
  function resumoLembranca(j) {
    const n = ['memoria', 'regras', 'receitas'].reduce((s, c) => s + (Array.isArray(j[c]) ? j[c].length : 0), 0);
    return 'procurou “' + j.termos.map(String).join(', ') + '” · ' + (n ? n + (n > 1 ? ' achadas' : ' achada') : 'nada guardado sobre isso');
  }
  function lerTarefa(texto) {
    try { const j = JSON.parse(texto); return j && typeof j === 'object' && Array.isArray(j.plano ?? []) ? j : null; } catch { return null; }
  }
  function resumoTarefa(tf) {
    const n = (tf.plano || []).length, f = Math.max(0, Number(tf.feitos) || 0);
    return String(tf.objetivo || 'tarefa') + ' · ' + (tf.fim ? String(tf.fim) : tf.aguardando ? 'aguardando você'
      : 'passo ' + Math.min(f + 1, Math.max(n, 1)) + (n ? '/' + n : ''));
  }
  // no gerúndio: a linha aparece quando a ação começa, antes de saber se deu certo
  const ACOES = Object.fromEntries(`abrir_app:Abrindo um app|abrir_site:Abrindo um site|abrir_ifood:Abrindo o iFood|abrir_barbearia:Abrindo a barbearia
abrir_no_vscode:Abrindo no VS Code|fechar_app:Fechando um app|ajustar_volume:Ajustando o volume|volume_youtube:Ajustando o volume do YouTube
ajustar_voz_jarvis:Ajustando a voz|anotar_melhoria:Anotando uma melhoria|anotar_no_cerebro:Anotando no cérebro|consultar_cerebro:Consultando o cérebro
apagar_tela:Apagando a tela|aprender_correcao:Aprendendo um nome|aprender_regra:Aprendendo uma regra|esquecer_regra:Esquecendo uma regra|listar_regras:Vendo as regras
lembrar_fato:Guardando na memória|esquecer_fato:Esquecendo um fato|guardar_receita:Guardando uma receita|esquecer_receita:Esquecendo uma receita|ver_receita:Vendo uma receita
atualizar_jarvis:Atualizando o Alfred|programar_funcao:Programando uma função|propor_funcao:Propondo uma função|buscar_no_codigo:Buscando no código
atualizar_tarefa:Atualizando a tarefa|concluir_tarefa:Concluindo a tarefa|cancelar_tarefa:Cancelando a tarefa|pedir_confirmacao:Pedindo sua confirmação
confirmar_comando:Rodando o que você aprovou|confirmar_envio:Enviando o que você aprovou|clique_final:Dando o clique final
avisos_recentes:Olhando os avisos|mensagens_recebidas:Olhando as mensagens|whatsapp_abrir_conversa:Abrindo o WhatsApp
ver_agenda:Olhando a agenda|horarios_livres:Procurando horários livres|criar_evento:Criando um compromisso|criar_lembrete:Criando um lembrete|criar_nota:Criando uma nota
ver_rotina_trabalho:Vendo sua rotina|registrar_excecao_trabalho:Anotando uma mudança na rotina|data_hora:Vendo a hora|ver_clima:Vendo o clima
perguntar_ao_barao:Perguntando ao Barão|perguntar_ao_claude:Perguntando ao Claude|ver_sites_no_ar:Conferindo os sites
controlar_musica:Controlando a música|tocar_no_youtube:Tocando no YouTube|falar_em_voz_alta:Falando em voz alta|modo_espera:Entrando em espera|mudar_nome:Mudando o nome
remover_apelido:Tirando um apelido|criar_palavra_atalho:Criando um atalho|apagar_palavra_atalho:Apagando um atalho|listar_palavras_atalho:Vendo os atalhos
listar_atalhos:Vendo os atalhos do Mac|executar_atalho:Rodando um atalho|executar_terminal:Usando o Terminal|executar_applescript:Controlando o Mac
listar_menus_do_app:Vendo os menus do app|menu_do_app:Usando um menu do app|localizar_pasta:Procurando uma pasta|listar_senhas_salvas:Vendo os logins salvos
preencher_login:Preenchendo um login|monitor_entrada:Trocando a entrada do monitor|status_bateria:Vendo a bateria
ligar_pc:Ligando o PC|pc_desligar:Desligando o PC|pc_cancelar_desligar:Cancelando o desligamento|pc_status:Vendo o estado do PC|pc_abrir_steam:Abrindo a Steam
pc_abrir_discord:Abrindo o Discord|pc_abrir_jogo:Abrindo um jogo|pc_instalar_jogo:Instalando um jogo|pc_listar_jogos:Vendo os jogos
ver_tela:Olhando a tela|screenshot:Olhando a tela|zoom:Olhando a tela de perto|wait:Esperando a tela|mouse_move:Movendo o mouse|clicar:Clicando|left_click:Clicando
right_click:Clicando|middle_click:Clicando|double_click:Clicando|triple_click:Clicando|left_click_drag:Arrastando|digitar:Digitando|type:Digitando
pressionar_teclas:Usando o teclado|key:Usando o teclado|rolar:Rolando a tela|scroll:Rolando a tela`.split(/[|\n]/).map((x) => x.split(':')));
  const nomeAcao = (texto) => { const n = texto.replace(/ · passo .*$/, ''); return ACOES[n] || n.replaceAll('_', ' '); };
  function linhaEvento(e) {
    if (e.tipo === 'ignorado') {
      const d = el('details', 'ign'), s = el('summary'); d.dataset.tipo = 'ignorado';
      s.append(el('span', 'hora', hora(e.quando, true)), el('span')); d.appendChild(s); return maisIgnorado(d, e);
    }
    const [nome, cls] = TAG[e.tipo] || [e.tipo.toUpperCase(), 't-dim'];
    const l = el('div', 'linha'); const s = el('span');
    const texto = e.tipo === 'tarefa' ? resumoTarefa(lerTarefa(e.texto)) : e.tipo === 'lembranca' ? resumoLembranca(lerLembranca(e.texto)) : e.tipo === 'acao' ? nomeAcao(e.texto) : e.texto;
    s.append(el('span', 'hora', hora(e.quando, true)), el('span', 'tag ' + cls, nome), document.createTextNode(texto));
    l.appendChild(s); l.dataset.tipo = e.tipo; l.dataset.fim = e.quando; return l;
  }
  function maisIgnorado(d, e) {   // ruídos seguidos ficam numa linha só; tocar mostra quais foram
    d.appendChild(el('div', null, hora(e.quando, true) + ' ' + e.texto));
    const n = d.dataset.n = Number(d.dataset.n || 0) + 1;
    d.querySelector('summary > :last-child').textContent = n + (n > 1 ? ' ruídos ignorados' : ' ruído ignorado');
    if (n > 40) d.children[1].remove();
    return d;
  }
  function porEvento(box, e) {
    const u = box.lastElementChild;
    if (e.tipo === 'ignorado' && u?.dataset.tipo === 'ignorado') maisIgnorado(u, e);
    else if (e.tipo === 'alfred' && u?.dataset.tipo === 'alfred' && e.quando - u.dataset.fim < 30) {   // frases da mesma resposta
      u.firstChild.append(' ' + e.texto); u.dataset.fim = e.quando;
    } else box.appendChild(linhaEvento(e));
  }
  function desenharVivo(novos) {
    const box = $('vivo'), fim = pertoDoFim(box);
    const visiveis = novos.filter((e) => e.tipo !== 'estado' && e.tipo !== 'voz' && (e.tipo !== 'tarefa' || lerTarefa(e.texto))
      && (e.tipo !== 'lembranca' || lerLembranca(e.texto)) && !(e.tipo === 'ignorado' && /:\s*$/.test(e.texto)));
    if (!visiveis.length && box.childElementCount) return;
    box.querySelector('.vazio')?.remove();
    visiveis.forEach((e) => porEvento(box, e));
    while (box.childElementCount > 60) box.firstChild.remove();
    if (!box.childElementCount) box.appendChild(el('div', 'vazio', 'Nada ainda. Fale com o Alfred no Mac ou faça um pedido.'));
    if (fim || primeira) requestAnimationFrame(() => (box.scrollTop = box.scrollHeight));
  }

  // ── Minhas solicitações: pedidos do celular + falas por voz ──
  function diaDe(q) {
    const d = new Date(q * 1000), dias = Math.round((new Date().setHours(0, 0, 0, 0) - new Date(d).setHours(0, 0, 0, 0)) / 864e5);
    return dias <= 0 ? 'Hoje' : dias === 1 ? 'Ontem' : d.toLocaleDateString('pt-BR', { weekday: 'short', day: '2-digit', month: '2-digit' });
  }
  function desenharHistorico() {
    const itens = pedidos.map((p) => ({ q: p.criado_em, eu: p.texto, via: 'celular', resp: p.resposta, rq: p.respondido_em,
                                        espera: p.estado === 'novo' || p.estado === 'pegou', erro: p.estado === 'erro' }));
    let ultimoInicio = null, atual = null;
    for (const e of eventos) {
      if (e.tipo === 'pedido') { ultimoInicio = 'pedido'; atual = null; }
      else if (e.tipo === 'voce' || e.tipo === 'chamado' || e.tipo === 'convidado') { ultimoInicio = 'voz'; atual = { q: e.quando, eu: e.texto, via: 'voz', convidado: e.tipo === 'convidado', resp: null, chamado: e.tipo === 'chamado' }; itens.push(atual); }
      else if (e.tipo === 'estado') { if (atual?.resp != null && /^(ouvindo|aguardando)/.test(e.texto)) atual = null; }   // terminou de responder
      else if (e.tipo === 'alfred' && ultimoInicio === 'voz' && atual) { atual.resp = atual.resp == null ? e.texto : atual.resp + ' ' + e.texto; atual.rq ??= e.quando; }
    }
    // "Alfred?" sozinho não tem resposta: some quando vem outra fala ou depois de 3 min
    const falas = itens.filter((i) => i.via === 'voz');
    const agoraS = Date.now() / 1000;
    for (let k = itens.length - 1; k >= 0; k--) {
      const i = itens[k];
      if (i.chamado && !i.resp && (falas.some((f) => f.q > i.q) || agoraS - i.q > 180)) itens.splice(k, 1);
    }
    itens.sort((a, b) => a.q - b.q);
    const box = $('hist'), fim = pertoDoFim(box);
    box.replaceChildren();
    if (!itens.length) box.appendChild(el('div', 'vazio', 'Seus pedidos por voz e pelo celular aparecem aqui.'));
    const t = trabalhoAtual();
    let dia = '';
    for (const i of itens.slice(-40)) {
      if (diaDe(i.q) !== dia) { dia = diaDe(i.q); box.appendChild(el('div', 'dia', dia)); }
      const eu = el('div', 'bolha eu', i.eu); eu.appendChild(el('small', null, hora(i.q) + ' · ' + i.via + (i.convidado ? ' · convidado' : ''))); box.appendChild(eu);
      if (i.resp) { const r = el('div', 'bolha' + (i.erro ? ' erro' : ''), i.resp); r.appendChild(el('small', null, hora(i.rq || i.q))); box.appendChild(r); }
      else if (i.espera || (i.via === 'voz' && t && !t.fim && t.quando === i.q)) {
        const passos = t && !t.fim && t.passos.length ? ' · ' + t.passos.map((p, k) => (k < t.passos.length - 1 ? '✓ ' : '◉ ') + p.nome).join(' · ') : '';
        box.appendChild(el('div', 'bolha esp', 'pensando…' + passos));
      }
    }
    const tf = tarefaAtual(t);   // no celular não há "Trabalhando": o que aguarda aparece aqui
    if (tf && tf.aguardando && !tf.fim) box.appendChild(el('div', 'bolha esp so-cel-bloco', 'aguardando você — ' + String(tf.aguardando.resumo || '')));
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
    // Tab não sai do painel de mensagem aberto (diálogo modal)
    if (e.key === 'Tab' && !$('painel').hidden) {
      const f = [...$('painel').querySelectorAll('button, textarea')].filter((x) => !x.disabled);
      if (!f.length) return;
      const i = f.indexOf(document.activeElement);
      if (e.shiftKey && i <= 0) { e.preventDefault(); f.at(-1).focus(); }
      else if (!e.shiftKey && (i === -1 || i === f.length - 1)) { e.preventDefault(); f[0].focus(); }
      return;
    }
    // Tab também não sai da tela de memória nem da área das IAs
    if (e.key === 'Tab' && (!$('cerebro').hidden || !$('ias').hidden)) {
      const f = [...$($('ias').hidden ? 'cerebro' : 'ias').querySelectorAll('button, textarea, select, input, [tabindex="0"]')].filter((x) => !x.disabled && x.offsetParent !== null);
      if (!f.length) return;
      const i = f.indexOf(document.activeElement);
      if (e.shiftKey && i <= 0) { e.preventDefault(); f.at(-1).focus(); }
      else if (!e.shiftKey && (i === -1 || i === f.length - 1)) { e.preventDefault(); f[0].focus(); }
      return;
    }
    if (e.key !== 'Escape') return;
    if (!$('mapa').hidden) mapa.esc();
    else if (!$('ias').hidden) fecharIas();
    else if (!$('cerebro').hidden) mente.esc();
    else if (!$('painel').hidden) fecharPainel(); else if (!$('aviso').hidden) fecharAviso();
  });

  // ── Área das IAs: planos (medidos no Mac) e APIs (créditos conferidos pelo Barão) ──
  let ias = null, creditos = null, erroCreditos = '', iasDesenho = '', saldoDe = null;   // saldoDe: provedor com o campo de saldo aberto
  const quandoFoi = (q) => { const d = new Date(q * 1000), hoje = d.toDateString() === new Date().toDateString();
    return (hoje ? 'hoje às ' : d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' }) + ' às ') + hora(q); };
  const faltam = (q) => {
    const m = Math.ceil((q - Date.now() / 1000) / 60), h = Math.floor(m / 60), d = Math.floor(h / 24);
    const dois = (a, b) => (b ? a + ' ' + b : a);
    return m < 60 ? m + ' min' : h < 24 ? dois(h + ' h', m % 60 && m % 60 + ' min') : dois(d + (d > 1 ? ' dias' : ' dia'), h % 24 && 'e ' + h % 24 + ' h');
  };
  const usd = (v) => 'US$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const QUEM_PENSA = { api: 'API do Claude', plano: 'Claude', chatgpt: 'ChatGPT' };
  function cartaoIa(nome, uso, [cls, situacao], linhas, nota, extra) {
    const emUso = !!ias && nome === (QUEM_PENSA[ias.em_uso] || QUEM_PENSA.api);
    const c = el('article', 'ia' + (emUso ? ' uso' : '')), topo = el('div', 'ia-topo'), dl = el('dl');
    const tit = el('h3', null, nome); if (emUso) tit.append(' ', el('span', 'ia-uso', 'em uso'));
    topo.append(tit, el('span', cls, '● ' + situacao));
    for (const l of linhas) {
      const d = el('div'); d.append(el('dt', null, l.nome), el('dd', null, l.valor));
      if (l.pct != null) { const b = el('div', 'ia-barra' + (l.pct >= 100 ? ' cheio' : l.pct >= 80 ? ' alto' : '')), i = el('i'); i.style.width = l.pct + '%'; b.setAttribute('aria-hidden', 'true'); b.appendChild(i); d.appendChild(b); }
      if (l.nota) d.appendChild(el('small', null, l.nota));
      dl.appendChild(d);
    }
    c.append(topo, el('p', null, uso), dl); if (nota) c.appendChild(el('div', 'ia-nota', nota)); if (extra) c.appendChild(extra);
    return { c, nome, cls, situacao, emUso, semSaldo: !!extra };
  }
  function cartaoPlano(nome, p, uso, nota) {
    if (!ias) return cartaoIa(nome, uso, ['s-nd', 'Sem medição'], [], 'O uso aparece quando o Alfred estiver ligado no Mac.');
    if (!p) return cartaoIa(nome, uso, ['s-nd', 'Não consegui conferir'], []);
    if (!p.conectado) return cartaoIa(nome, uso, ['s-mal', 'Sem login no Mac'], []);
    const agora = Date.now() / 1000;
    const linhas = p.janelas.map((j) => {
      const renovou = j.renova_em && j.renova_em <= agora;   // medição antiga: a janela já virou
      return { nome: j.nome === '5h' ? 'Limite de 5 horas' : 'Limite da semana', valor: renovou ? 'renovado' : j.pct + '%', pct: renovou ? 0 : j.pct,
               nota: j.renova_em ? (renovou ? 'Renovou ' : 'Renova em ' + faltam(j.renova_em) + ' · ') + quandoFoi(j.renova_em) : '' };
    });
    const maior = Math.max(-1, ...linhas.map((l) => l.pct));
    return cartaoIa(nome, (p.plano ? 'Plano ' + p.plano[0].toUpperCase() + p.plano.slice(1) + ' · ' : '') + uso,
      maior < 0 ? ['s-nd', 'Uso não informado'] : maior >= 100 ? ['s-mal', 'Limite atingido'] : maior >= 80 ? ['s-at', 'Perto do limite'] : ['s-ok', 'Disponível'], linhas, nota);
  }
  function cartaoApi(nome, provedor, uso) {
    const c = creditos?.provedores?.find((x) => x.provedor === provedor);
    if (!c) return cartaoIa(nome, uso, ['s-nd', erroCreditos ? 'Não consegui conferir' : 'Conferindo…'], [], erroCreditos);
    const linhas = [{ nome: 'Resta cerca de', valor: c.restante != null ? usd(c.restante) : 'saldo não informado' }];
    if (c.mede_gasto && c.recarga_em) linhas.push({ nome: 'Gasto desde a recarga', valor: usd(c.gasto) });
    const baixo = c.restante != null && c.restante < creditos.alerta_usd;
    return cartaoIa(nome, uso, c.esgotado ? ['s-mal', 'Sem crédito'] : baixo ? ['s-at', 'Saldo baixo'] : c.consultado_em ? ['s-ok', 'Ativa'] : ['s-nd', 'Ainda não conferida'],
      linhas, c.erro ? 'Não consegui conferir o gasto agora.' : c.restante != null && !c.mede_gasto ? 'Saldo da última recarga: o gasto desta API não é medido.' : '',
      c.restante == null ? campoSaldo(nome, provedor) : null);
  }
  function campoSaldo(nome, provedor) {
    if (saldoDe !== provedor) {
      const b = botao('Informar saldo', 'btn', () => { saldoDe = provedor; desenharIas(true); $('ia-saldo').focus(); }, 'Informar saldo da ' + nome);
      b.id = 'saldo-' + provedor; return b;
    }
    const f = el('form', 'ia-saldo'), rot = el('label', null, 'Saldo atual na conta, em dólar'), linha = el('div'), inp = el('input');
    rot.htmlFor = inp.id = 'ia-saldo'; inp.inputMode = 'decimal'; inp.autocomplete = 'off'; inp.placeholder = 'Ex.: 12,50';
    const salvar = el('button', 'btn', 'Salvar'); salvar.type = 'submit';
    linha.append(inp, salvar, botao('Cancelar', 'btn s', () => { saldoDe = null; desenharIas(true); $('saldo-' + provedor)?.focus(); }));
    f.append(rot, linha);
    f.onsubmit = async (e) => {
      e.preventDefault();
      const v = inp.value.trim();
      if (!/^\d{1,6}([.,]\d{1,2})?$/.test(v)) { toast('Digite só o valor, por exemplo 12,50.'); inp.focus(); return; }
      salvar.disabled = true;
      try {
        creditos = await pedirCreditos({ provedor, saldo: v.replace(',', '.') });
        saldoDe = null; desenharIas(true); $('ias').focus(); toast('Saldo registrado.');
      } catch (erro) { salvar.disabled = false; toast(erro.message || 'Não consegui registrar o saldo.'); }
    };
    return f;
  }
  function resumoIas(cartoes) {
    if (!creditos && !erroCreditos) return 'Conferindo…';
    const usada = cartoes.find((c) => c.emUso), lista = (f, t) => cartoes.filter(f).map(t).join('; ');
    const mal = lista((c) => c.cls === 's-mal' || c.cls === 's-at', (c) => c.nome + ', ' + c.situacao[0].toLowerCase() + c.situacao.slice(1));
    const nd = lista((c) => c.cls === 's-nd', (c) => c.nome), sem = lista((c) => c.semSaldo, (c) => c.nome);
    return [mal ? 'Atenção: ' + mal + '.' : nd ? '' : 'Tudo certo.', nd && 'Sem conferir: ' + nd + '.',
      usada && (mac?.online ? 'O Alfred está usando ' : 'O Alfred está desligado. Quando ligado, usa ') + (usada.nome === 'API do Claude' ? 'a API do Claude' : 'o plano do ' + usada.nome) + '.',
      sem && 'Falta informar o saldo: ' + sem + '.'].filter(Boolean).join(' ');
  }
  function desenharIas(jaPedido = false) {
    if (saldoDe && !jaPedido) return;   // campo de saldo aberto: não apaga o que ele digita
    const usa = ias?.em_uso;
    const chave = JSON.stringify([ias, creditos, erroCreditos, mac?.online, Math.floor(Date.now() / 60000)]);
    if (chave === iasDesenho && !jaPedido) return;   // sem mudança: não mexe na tela a cada 1,5 s
    iasDesenho = chave;
    $('ias-sub').textContent = !ias ? '' : (mac?.online ? '' : 'Mac offline · ') + 'planos medidos ' + quandoFoi(ias.quando);
    const foco = $('ias-grade').contains(document.activeElement) ? document.activeElement.id : '';
    const cartoes = [
      cartaoPlano('Claude', ias?.claude, !ias ? 'plano ligado ao Mac' : usa === 'plano' ? 'o Alfred pensa por aqui'
        : usa === 'chatgpt' ? 'o Alfred volta quando o limite renovar' : 'o Alfred não está usando',
        usa === 'api' ? 'Para o Alfred usar: no Mac, clique no ícone dele na barra de cima e marque “Usar meu plano do Claude (teste)”.' : ''),
      cartaoPlano('ChatGPT', ias?.chatgpt, usa === 'chatgpt' ? 'o Alfred pensa por aqui' : 'reserva quando o limite do Claude acaba'),
      cartaoApi('API do Claude', 'anthropic', (usa === 'api' ? 'Alfred e assistente do Barão' : 'Assistente do Barão')),
      cartaoApi('API da OpenAI', 'openai', 'Áudios do WhatsApp')];
    $('ias-grade').replaceChildren(...cartoes.map((c) => c.c));
    if (foco) $(foco)?.focus();
    const resumo = resumoIas(cartoes); if ($('ias-resumo').textContent !== resumo) $('ias-resumo').textContent = resumo;
  }
  async function pedirCreditos(corpo) {
    const r = await fetch(API.replace('alfred_painel.php', 'creditos_ia.php'), { cache: 'no-store', signal: AbortSignal.timeout ? AbortSignal.timeout(30000) : undefined,
      ...(corpo && { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corpo) }) });
    const j = await r.json();
    if (!j.success) throw new Error(j.message);
    return j.data;
  }
  async function carregarCreditos() {
    try {
      creditos = await pedirCreditos(); erroCreditos = '';
    } catch (e) { erroCreditos = /dono/.test(e?.message || '') ? e.message : 'Tente abrir de novo em instantes.'; }
    if (!$('ias').hidden) desenharIas();
  }
  function abrirIas() { $('ias').hidden = false; iasDesenho = ''; saldoDe = null; desenharIas(); $('ias').focus(); carregarCreditos(); }
  function fecharIas() { $('ias').hidden = true; $('abre-ias').focus(); }
  $('abre-ias').onclick = abrirIas;
  $('ias-fechar').onclick = fecharIas;

  // ── Memória ──
  let versoesMem = null, docsMem = null, memVistos = null;
  const memNovas = new Set();
  const chaveMem = (c, t) => c + '|' + t;
  function itensMemoria() {
    const lista = [];
    const doc = (c) => Array.isArray(docsMem?.[c]?.conteudo) ? docsMem[c].conteudo : [];
    doc('memoria').forEach((x, i) => lista.push({ chave: 'memoria', i, texto: String(x?.fato ?? ''), rot: '', edita: true }));
    doc('regras').forEach((x, i) => lista.push({ chave: 'regras', i, texto: String(x?.regra ?? ''), rot: 'REGRA · ', edita: true }));
    doc('atalhos').forEach((x, i) => lista.push({ chave: 'atalhos', i, texto: String(x?.nome ?? ''), valor: String(x?.nome ?? ''), rot: 'ATALHO · ', edita: false }));
    doc('receitas').forEach((x, i) => lista.push({ chave: 'receitas', i, texto: String(x?.nome ?? ''), valor: String(x?.nome ?? ''), rot: 'RECEITA · ', edita: false }));
    doc('correcoes').forEach((x, i) => x?.errado && lista.push({ chave: 'correcoes', i, texto: String(x.errado) + ' → ' + String(x?.certo ?? ''),
      valor: String(x.errado), rot: 'CORREÇÃO · ', edita: false }));
    return lista.filter((x) => x.texto);
  }
  function desenharMemoria() {
    const box = $('mem-lista');
    if (box.querySelector('.mem-edit')) return;   // não atrapalha quem está editando
    const lista = itensMemoria();
    if (!memVistos) memVistos = new Set(lista.map((x) => chaveMem(x.chave, x.texto)));
    lista.forEach((x) => { if (!memVistos.has(chaveMem(x.chave, x.texto))) memNovas.add(chaveMem(x.chave, x.texto)); });
    const ordem = { memoria: 0, regras: 1, atalhos: 2, receitas: 3, correcoes: 4 };
    lista.sort((a, b) => (memNovas.has(chaveMem(b.chave, b.texto)) - memNovas.has(chaveMem(a.chave, a.texto)))
      || ordem[a.chave] - ordem[b.chave] || b.i - a.i);
    const n = (c) => lista.filter((x) => x.chave === c).length;
    $('mem-sub').textContent = `${n('memoria')} fatos · ${n('regras')} regras · ${n('atalhos')} atalhos · ${n('receitas')} receitas · ${n('correcoes')} correções`;
    box.replaceChildren();
    if (!lista.length) box.appendChild(el('div', 'vazio', 'Nada salvo ainda. Diga "Alfred, lembra que…".'));
    for (const x of lista) {
      const nova = memNovas.has(chaveMem(x.chave, x.texto));
      const l = el('div', 'linha' + (nova ? ' nova' : ''));
      const t = el(x.edita ? 'button' : 'span', 'mtxt' + (x.rot ? ' reg' : '')); if (x.edita) t.type = 'button';
      if (nova) t.appendChild(el('span', 'tag t-mem', 'NOVA'));
      t.appendChild(document.createTextNode(x.rot + x.texto));
      if (x.edita) { t.title = 'Clique para corrigir'; t.setAttribute('aria-label', 'Corrigir: ' + x.texto); t.onclick = () => editarMem(l, t, x); }
      l.append(t, botao('×', 'x', () => apagarMem(x), 'Apagar: ' + x.texto));
      box.appendChild(l);
    }
  }
  async function salvarMem(x, op) {
    let ok = true;
    try {
      await api('memoria_editar', { chave: x.chave, versao_base: docsMem[x.chave].versao, op });
      toast(op.op === 'editar_indice' ? 'Corrigido. O Mac recebe em até 1 min.' : op.op === 'acrescentar' ? 'Guardado. O Mac recebe em até 1 min.'
        : 'Apagado. O Mac esquece em até 1 min.');
    } catch (e) { toast(e.message); ok = false; }
    await carregarMemoria();
    return ok;
  }
  function apagarMem(x) {
    if (!confirm(`Apagar "${x.texto}"?`)) return;
    salvarMem(x, x.valor != null ? { op: 'remover_chave', valor: x.valor } : { op: 'remover_indice', indice: x.i });
  }
  function editarMem(l, t, x) {
    const inp = el('input', 'mem-edit'); inp.value = x.texto; inp.setAttribute('aria-label', 'Corrigir memória'); inp.maxLength = 2000;
    let feito = false;
    const sair = () => { if (feito) return; feito = true; desenharMemoria(); };
    inp.onkeydown = (e) => {
      if (e.key === 'Escape') { e.stopPropagation(); inp.remove(); sair(); }
      if (e.key === 'Enter') {
        e.preventDefault(); const novo = inp.value.trim(); feito = true; inp.remove();
        if (novo && novo !== x.texto) salvarMem(x, { op: 'editar_indice', indice: x.i, texto: novo, se_valor: x.texto }); else desenharMemoria();
      }
    };
    inp.onblur = () => { inp.remove(); sair(); };
    t.replaceWith(inp); inp.focus();
  }
  async function carregarMemoria() {
    try { docsMem = await api('memoria'); desenharMemoria(); mente.dados(); } catch (e) { $('mem-sub').textContent = e.message; }
  }

  // ── Ciclo da tela ──
  async function puxar() {
    let espera = document.visibilityState === 'visible' ? 1500 : 5000;
    try {
      const d = await api('tela', null, '&desde=' + ultimoEvento);
      mac = d.mac; estadoVoz = d.estado; ias = d.ias || null;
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
      const v = JSON.stringify(['memoria', 'regras', 'atalhos', 'receitas', 'correcoes', 'rotina'].map((c) => d.memoria_versao?.[c]));
      if (v !== versoesMem) { versoesMem = v; carregarMemoria(); }
      const t = trabalhoAtual();
      desenharNucleo(t); desenharMac(); desenharVivo(novos); mente.eventos(novos); desenharTrabalho(t); desenharHistorico(); desenharMensagens();
      lerRespostas();
      if (!$('ias').hidden) desenharIas();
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
  const cmdTxt = $('cmd-txt');
  const ajustarAltura = () => { cmdTxt.style.height = 'auto'; cmdTxt.style.height = cmdTxt.scrollHeight + 'px';
    $('cmd').classList.toggle('tem-texto', !!cmdTxt.value.trim()); };
  cmdTxt.addEventListener('input', ajustarAltura);
  cmdTxt.addEventListener('keydown', (e) => {   // Enter envia; Shift+Enter pula linha
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); $('cmd').requestSubmit(); }
  });
  $('cmd').addEventListener('submit', async (e) => {
    e.preventDefault();
    const txt = $('cmd-txt').value.trim();
    if (!txt) return;
    if (lerOn()) speechSynthesis.speak(new SpeechSynthesisUtterance(''));   // destrava a voz no iPhone (precisa de toque)
    $('enviar').disabled = true;
    try {
      const r = await api('pedir', { texto: txt }); meusPedidos.add(r.id); $('cmd-txt').value = ''; ajustarAltura();
      if (r.na_fila) toast('Mac offline: o pedido ficou na fila e roda quando o Alfred voltar (até 12 h).');
    }
    catch (err) { toast(err.message); }
    $('enviar').disabled = semRede;
  });
  // Celular: campo que cresce, aviso aberto ou teclado encolhem a conversa; quem estava no fim continua no fim.
  const hist = $('hist'); let noFim = true;
  hist.addEventListener('scroll', () => { noFim = pertoDoFim(hist); }, { passive: true });
  new ResizeObserver(() => { if (celular.matches && noFim) hist.scrollTop = hist.scrollHeight; }).observe(hist);
  $('offline-mais').onclick = (e) => { const b = e.currentTarget; b.setAttribute('aria-expanded', String(b.getAttribute('aria-expanded') !== 'true')); };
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
        $('cmd-txt').value = final || parcial; ajustarAltura();
      };
      rec.onerror = (e) => { if (e.error !== 'no-speech' && e.error !== 'aborted') toast('Não consegui ouvir (' + e.error + ').'); };
      rec.onend = () => { rec = null; mic.setAttribute('aria-pressed', 'false'); if (final.trim()) $('cmd').requestSubmit(); };
      mic.setAttribute('aria-pressed', 'true'); rec.start();
    };
  }

  // ── Mapa do cérebro: um globo; cada pasta é um continente e as ligações são rotas que passam por cima dele ──
  const mapa = (() => {
    const SOBRE = {
      'Início': 'por onde o Alfred começa', 'Índices': 'listas que apontam para tudo', 'Projetos': 'cada projeto e o que tem nele',
      'Sessões': 'o que foi feito em cada sessão', 'Padrões': 'jeitos de fazer que funcionam', 'Decisões': 'escolhas tomadas e o porquê',
      'Stack': 'tecnologias usadas', 'Preferências': 'como você gosta das coisas', 'Erros e Soluções': 'problemas e como foram resolvidos',
      '_alfred': 'arquivos do próprio Alfred',
    };
    const TAU = Math.PI * 2;
    const tela = $('mapa-tela'), ctx = tela.getContext('2d');
    const calmo = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let nos = [], ligs = [], viz = [], regioes = [], sel = null, sobre = null, busca = '';
    let giro = { yaw: 0, pitch: .2 }, alvo = null, zoomG = 1, centro = null, R = 100, T = null;
    let quadro = 0, carregadoEm = 0, larg = 0, alt = 0, ultimo = 0, mexeuEm = 0, acesa = -1, acesaAte = 0;
    let pulsos = [], raios = [], acumulado = 0, proxRaio = 1, proxRajada = 0, gesto = null, rotulos = [], estrelas = [];
    const toques = new Map();
    const raio = (n) => 2.4 + Math.sqrt(n.grau) * 1.6;
    const celular = () => larg < 700;
    const pensando = () => /est-(pensando|falando|ouvindo)/.test($('nucleo').className);

    // ── esfera ──
    const unit = (lat, lon) => [Math.cos(lat) * Math.cos(lon), Math.sin(lat), Math.cos(lat) * Math.sin(lon)];
    const norm = (v) => { const l = Math.hypot(v[0], v[1], v[2]) || 1; return [v[0] / l, v[1] / l, v[2] / l]; };
    const cruz = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
    function aoRedor(c, r, th) {   // ponto a r radianos de c, na direção th (π/2 = para cima)
      const e1 = norm(cruz([0, 1, 0], c)), e2 = cruz(c, e1), k = Math.sin(r);
      return [0, 1, 2].map((i) => c[i] * Math.cos(r) + (e1[i] * Math.cos(th) + e2[i] * Math.sin(th)) * k);
    }
    // projeção ortográfica: [x, y, profundidade, visível]; o que sobe da superfície aparece além da borda
    function proj(v) {
      const x1 = v[0] * T.cy + v[2] * T.sy, z1 = -v[0] * T.sy + v[2] * T.cy;
      const y2 = v[1] * T.cp - z1 * T.sp, z2 = v[1] * T.sp + z1 * T.cp;
      return [centro.x + x1 * R, centro.y - y2 * R, z2, z2 > 0 || (z2 > -.12 && x1 * x1 + y2 * y2 > 1)];
    }
    function noArco(a, b, t) {   // rota: arco do círculo máximo, levantado no meio (rotas longas sobem mais)
      const d = Math.min(1, Math.max(-1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2])), w = Math.acos(d);
      if (w < 1e-4) return a;
      const s = Math.max(.08, Math.sin(w)), ka = Math.sin((1 - t) * w) / s, kb = Math.sin(t * w) / s, h = 1 + Math.min(.2, w * .12) * Math.sin(Math.PI * t);
      return [(ka * a[0] + kb * b[0]) * h, (ka * a[1] + kb * b[1]) * h, (ka * a[2] + kb * b[2]) * h];
    }
    const olhar = (v) => ({ yaw: Math.atan2(-v[0], v[2]), pitch: Math.atan2(v[1], Math.hypot(v[0], v[2])) });
    const GRADE = [
      ...[-60, -30, 0, 30, 60].map((g) => Array.from({ length: 73 }, (_, i) => unit(g * Math.PI / 180, i / 72 * TAU))),
      ...Array.from({ length: 12 }, (_, m) => Array.from({ length: 37 }, (_, i) => unit((i / 36 - .5) * Math.PI, m / 12 * TAU))),
    ];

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

    // cada pasta vira um continente em volta do equador; a nota mais ligada fica no centro e as outras em espiral
    function montar(d) {
      const caminhoSel = sel && sel.caminho;
      const pastas = [...new Set(d.notas.map((n) => n.pasta))], N = pastas.length, K = .06;
      nos = d.notas.map((n) => Object.assign(n, { grau: 0, flash: 0 }));
      ligs = d.ligacoes.map(([a, b]) => ({ a: nos[a], b: nos[b], pts: [] }));
      viz = nos.map(() => []);
      for (const { a, b } of ligs) { a.grau++; b.grau++; viz[a.id].push(b); viz[b.id].push(a); }
      regioes = pastas.map((p, i) => {
        const c = unit(N > 2 ? (i % 4 < 2 ? .36 : -.36) * (i % 2 ? .6 : 1) : 0, i / N * TAU);   // nunca dois continentes opostos
        const membros = nos.filter((n) => n.pasta === p).sort((a, b) => b.grau - a.grau);
        membros.forEach((n, j) => { n.p = j ? aoRedor(c, K * Math.sqrt(j + .3), j * 2.39996) : c; n.regiao = i; });
        const r = K * Math.sqrt(membros.length) + .07;
        const borda = Array.from({ length: 57 }, (_, k) => {
          const th = k / 56 * TAU;
          return aoRedor(c, r * (1 + .13 * Math.sin(3 * th + i * 1.7) + .07 * Math.sin(5 * th + i)), th);
        });
        return { nome: p, c, r, borda, topo: aoRedor(c, r + .06, Math.PI / 2), qtd: membros.length, desc: SOBRE[p] || `${membros.length} notas` };
      });
      pulsos = []; raios = [];
      $('mapa-sub').textContent = `${nos.length} notas · ${ligs.length} ligações`;
      const box = $('mapa-pastas'); box.replaceChildren();
      regioes.forEach((g, i) => {
        const b = botao('', 'chip', () => irRegiao(i), `Ir para a região ${g.nome}: ${g.desc}`);
        b.append(el('i'), g.nome, el('span', '', String(g.qtd)));
        box.append(b);
      });
      sel = caminhoSel && nos.find((n) => n.caminho === caminhoSel) || null;
    }

    function irRegiao(i) {
      alvo = olhar(regioes[i].c); acesa = i; acesaAte = performance.now() + 2600; mexeuEm = performance.now();
      if (sel && sel.regiao !== i) selecionar(null);
      pinta();
    }

    // ── efeitos: impulsos que andam de nota em nota, rajada da nota escolhida, raios ──
    const vizinho = (a, exceto) => { const vs = viz[a.id].filter((v) => v !== exceto); return vs.length ? vs[Math.random() * vs.length | 0] : null; };
    const impulso = (a, b, prof) => ({ a, b, t: 0, vel: .45 + Math.random() * .45, prof });
    function rajada(n) { for (const v of viz[n.id]) pulsos.push(impulso(n, v, 2)); n.flash = 1; }
    function efeitos(dt) {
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
      const vis = nos.filter((n) => n.grau);
      if (!vis.length) return;
      const ritmo = pensando() ? 3 : 1;
      acumulado += dt * 2.4 * ritmo;
      for (; acumulado >= 1; acumulado--) {
        const a = vis[Math.random() * vis.length | 0], b = vizinho(a);
        if (b && pulsos.length < 140) pulsos.push(impulso(a, b, 0));
      }
      if (sel && (proxRajada -= dt) <= 0) { proxRajada = 1.6; rajada(sel); }
      if ((proxRaio -= dt * ritmo) <= 0) {
        proxRaio = .7 + Math.random() * 1.8;
        for (let tentativa = 0; tentativa < 6; tentativa++) {   // raio só do lado que se vê
          const l = ligs[Math.random() * ligs.length | 0];
          if (l && l.a.Z > 0 && l.b.Z > 0) { raios.push({ l, vida: .28, dura: .28 }); l.a.flash = l.b.flash = 1; break; }
        }
      }
    }

    function girar(dt) {
      if (alvo) {
        const k = calmo ? 1 : Math.min(1, dt * 4);
        const d = ((alvo.yaw - giro.yaw) % TAU + TAU * 1.5) % TAU - Math.PI;
        giro.yaw += d * k; giro.pitch += (alvo.pitch - giro.pitch) * k;
        if (Math.abs(d) < .002 && Math.abs(alvo.pitch - giro.pitch) < .002) alvo = null;
      } else if (!calmo && !sel && !gesto && performance.now() - mexeuEm > 4000) giro.yaw += dt * .07;   // gira sozinho, devagar
    }
    // o globo vai para a parte livre da tela quando a ficha da nota abre
    function enquadrar(dt) {
      const ficha = !$('mapa-nota').hidden, cel = celular();
      const livreL = ficha && !cel ? larg - Math.min(larg * .36, 400) - 16 : larg, livreA = ficha && cel ? alt * .5 : alt;
      const a = { x: livreL / 2, y: livreA / 2, r: Math.min(livreL, livreA) * (cel ? .44 : .38) * zoomG };
      if (!centro || calmo || !dt) centro = a;
      else { const k = Math.min(1, dt * 6); centro = { x: centro.x + (a.x - centro.x) * k, y: centro.y + (a.y - centro.y) * k, r: centro.r + (a.r - centro.r) * k }; }
      R = centro.r;
    }

    function ciclo(ts) {
      quadro = 0;
      if ($('mapa').hidden) return;
      const dt = Math.min(.05, ultimo ? (ts - ultimo) / 1000 : .016); ultimo = ts;
      girar(dt); enquadrar(dt); efeitos(dt); desenhar(ts);
      quadro = requestAnimationFrame(ciclo);
    }
    function pinta() {
      if (calmo) { girar(0); enquadrar(0); desenhar(); }
      else if (!quadro && !$('mapa').hidden) { ultimo = 0; quadro = requestAnimationFrame(ciclo); }
    }

    function medir() {
      const r = tela.getBoundingClientRect(), dpr = devicePixelRatio || 1;
      larg = r.width; alt = r.height;
      tela.width = Math.round(larg * dpr); tela.height = Math.round(alt * dpr);
      if (!estrelas.length) estrelas = Array.from({ length: 110 }, () => [Math.random(), Math.random(), .15 + Math.random() * .5, Math.random() < .15 ? 1.6 : 1]);
      centro = null;
    }
    function zoom(f) { zoomG = Math.min(3.5, Math.max(.6, zoomG * f)); mexeuEm = performance.now(); pinta(); }

    function caminho(pts, cond) {   // linha só nos trechos em que cond vale (frente ou trás do globo)
      let antes = false;
      for (const p of pts) {
        const ok = cond(p);
        if (ok && antes) ctx.lineTo(p[0], p[1]); else if (ok) ctx.moveTo(p[0], p[1]);
        antes = ok;
      }
    }
    const frente = (p) => p[3], tras = (p) => !p[3];

    function desenhar(ts = performance.now()) {
      if ($('mapa').hidden || !centro) return;
      const dpr = devicePixelRatio || 1;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0); ctx.clearRect(0, 0, larg, alt);
      T = { cy: Math.cos(giro.yaw), sy: Math.sin(giro.yaw), cp: Math.cos(giro.pitch), sp: Math.sin(giro.pitch) };
      const foco = sel || sobre, perto = foco ? new Set([foco, ...viz[foco.id]]) : null;
      const achou = busca ? (n) => n.nome.toLowerCase().includes(busca) : null;
      const escala = Math.min(1.7, Math.max(.75, R / 260)), { x: cx, y: cy } = centro;
      const luz = acesaAte > ts ? acesa : -1;

      // estrelas
      ctx.fillStyle = COR.tinta;
      for (const [x, y, a, s] of estrelas) { ctx.globalAlpha = a * (calmo ? 1 : .75 + .25 * Math.sin(ts / 900 + x * 40)); ctx.fillRect(x * larg, y * alt, s, s); }

      // projeta notas e rotas uma vez por quadro
      for (const n of nos) { const q = proj(n.p); n.X = q[0]; n.Y = q[1]; n.Z = q[2]; }
      for (const l of ligs) { const pts = []; for (let i = 0; i <= 12; i++) pts.push(proj(noArco(l.a.p, l.b.p, i / 12))); l.pts = pts; }

      // atmosfera
      const atm = ctx.createRadialGradient(cx, cy, R * .96, cx, cy, R * 1.28);
      atm.addColorStop(0, tom(.12)); atm.addColorStop(1, tom(0));
      ctx.globalAlpha = 1; ctx.fillStyle = atm; ctx.beginPath(); ctx.arc(cx, cy, R * 1.28, 0, TAU); ctx.fill();

      // lado de trás, bem fraco: grade, rotas e notas (dá a sensação de volume)
      ctx.lineWidth = 1; ctx.strokeStyle = COR.tinta;
      ctx.globalAlpha = .035; ctx.beginPath(); for (const g of GRADE) caminho(g.map(proj), tras); ctx.stroke();
      ctx.globalAlpha = .03; ctx.beginPath(); for (const l of ligs) caminho(l.pts, tras); ctx.stroke();
      ctx.fillStyle = COR.tinta;
      for (const n of nos) if (n.Z <= 0) { ctx.globalAlpha = .1; ctx.beginPath(); ctx.arc(n.X, n.Y, raio(n) * escala * .45, 0, TAU); ctx.fill(); }

      // o globo
      const disco = ctx.createRadialGradient(cx - R * .35, cy - R * .4, R * .05, cx, cy, R);
      disco.addColorStop(0, `rgb(${COR['globo-1']} / .9)`); disco.addColorStop(.6, `rgb(${COR['globo-2']} / .9)`); disco.addColorStop(1, `rgb(${COR['globo-3']} / .92)`);
      ctx.globalAlpha = 1; ctx.fillStyle = disco; ctx.beginPath(); ctx.arc(cx, cy, R, 0, TAU); ctx.fill();
      ctx.save(); ctx.shadowColor = COR.tinta; ctx.shadowBlur = 18; ctx.strokeStyle = tom(.55); ctx.lineWidth = 1.4; ctx.stroke(); ctx.restore();
      ctx.lineWidth = 1; ctx.strokeStyle = COR.tinta;
      ctx.globalAlpha = .08; ctx.beginPath(); for (const g of GRADE) caminho(g.map(proj), frente); ctx.stroke();

      // varredura: um meridiano de luz dá a volta no globo
      if (!calmo) {
        const lon = (ts / 6500 % 1) * TAU, m = Array.from({ length: 37 }, (_, i) => proj(unit((i / 36 - .5) * Math.PI, lon)));
        ctx.globalAlpha = .07; ctx.lineWidth = 10 * escala; ctx.beginPath(); caminho(m, (p) => p[2] > 0); ctx.stroke();
        ctx.globalAlpha = .4; ctx.lineWidth = 1; ctx.beginPath(); caminho(m, (p) => p[2] > 0); ctx.stroke();
      }

      // continentes
      regioes.forEach((g, i) => {
        const pts = g.borda.map(proj), cz = proj(g.c)[2];
        const ativo = i === luz || (foco && foco.regiao === i), apagado = (foco && foco.regiao !== i && !perto.has(foco)) || false;
        if (cz > .15) {
          ctx.globalAlpha = ativo ? .09 : .045; ctx.fillStyle = COR.tinta;
          ctx.beginPath(); pts.forEach((p, k) => (k ? ctx.lineTo(p[0], p[1]) : ctx.moveTo(p[0], p[1]))); ctx.fill();
        }
        ctx.globalAlpha = ativo ? .85 : foco ? .18 : .38; ctx.lineWidth = ativo ? 1.4 : 1;
        if (apagado) ctx.globalAlpha = .18;
        ctx.setLineDash(ativo ? [] : [2, 4]); ctx.beginPath(); caminho(pts, (p) => p[2] > 0); ctx.stroke(); ctx.setLineDash([]);
      });

      // rotas da frente
      ctx.lineWidth = 1; ctx.globalAlpha = foco || achou ? .04 : .1;
      ctx.beginPath(); for (const l of ligs) caminho(l.pts, frente); ctx.stroke();
      if (foco) {
        for (const l of ligs) {
          if (l.a !== foco && l.b !== foco) continue;
          const pts = l.a === foco ? l.pts : [...l.pts].reverse();
          ctx.globalAlpha = .55; ctx.lineWidth = 1.4; ctx.beginPath(); caminho(pts, frente); ctx.stroke();
          if (!calmo) {   // tracejado andando da nota escolhida para as ligadas
            ctx.setLineDash([3, 9]); ctx.lineDashOffset = -ts / 30;
            ctx.globalAlpha = .95; ctx.lineWidth = 1.6; ctx.beginPath(); caminho(pts, frente); ctx.stroke(); ctx.setLineDash([]);
          }
        }
      }

      // raios
      for (const r of raios) {
        ctx.save(); ctx.globalAlpha = r.vida / r.dura * (.55 + Math.random() * .45);
        ctx.strokeStyle = COR.tinta; ctx.shadowColor = COR.tinta; ctx.shadowBlur = 12; ctx.lineWidth = 1.5;
        ctx.beginPath();
        r.l.pts.forEach((p, i) => {
          const j = i && i < 12 ? 14 : 0, x = p[0] + (Math.random() - .5) * j, y = p[1] + (Math.random() - .5) * j;
          i ? ctx.lineTo(x, y) : ctx.moveTo(x, y);
        });
        ctx.stroke(); ctx.restore();
      }

      // impulsos com rastro
      for (const p of pulsos) {
        const fraco = perto && !(perto.has(p.a) && perto.has(p.b)) ? .25 : 1;
        let q = null;
        for (let k = 5; k >= 0; k--) {
          const t = p.t - k * .03; if (t < 0) continue;
          q = proj(noArco(p.a.p, p.b.p, t)); if (!q[3]) continue;
          const s = (8 - k * 1.1) * escala;
          ctx.globalAlpha = (1 - k / 6) * .8 * fraco; ctx.drawImage(brilho, q[0] - s, q[1] - s, s * 2, s * 2);
        }
        if (q && q[3]) { ctx.globalAlpha = fraco; ctx.fillStyle = COR.tinta; ctx.beginPath(); ctx.arc(q[0], q[1], 1.3 * escala, 0, TAU); ctx.fill(); }
      }

      // notas da frente: halo + núcleo; as mais ligadas com anel
      for (const n of nos) {
        if (n.Z <= 0) continue;
        const r = raio(n) * escala * (.7 + .3 * n.Z), base = ((perto && !perto.has(n)) || (achou && !achou(n)) ? .16 : 1) * Math.min(1, .35 + n.Z);
        const destaque = n === foco || (achou && achou(n)) ? .5 : 0, s = r * (3 + n.flash * 2);
        ctx.globalAlpha = Math.min(1, (.22 + n.flash * .7 + destaque) * base);
        ctx.drawImage(brilho, n.X - s, n.Y - s, s * 2, s * 2);
        ctx.globalAlpha = base; ctx.fillStyle = COR.tinta;
        ctx.beginPath(); ctx.arc(n.X, n.Y, r, 0, TAU); ctx.fill();
        if (n.grau >= 10) { ctx.strokeStyle = COR.tinta; ctx.globalAlpha = base * .5; ctx.lineWidth = 1; ctx.beginPath(); ctx.arc(n.X, n.Y, r + 3, 0, TAU); ctx.stroke(); }
        if (n === sel) { ctx.globalAlpha = 1; ctx.lineWidth = 1.5; ctx.beginPath(); ctx.arc(n.X, n.Y, r + 6, 0, TAU); ctx.stroke(); }
      }

      // nome e função de cada região: as mais de frente primeiro; se bater em outra, fica só o nome (ou nada)
      rotulos = [];
      ctx.textAlign = 'center'; ctx.textBaseline = 'bottom'; ctx.lineJoin = 'round'; ctx.strokeStyle = `rgb(${COR.base} / .85)`;
      const espaco = (on) => { if ('letterSpacing' in ctx) ctx.letterSpacing = on ? (celular() ? '1px' : '3px') : '0px'; };
      const bate = (r) => rotulos.some((o) => r.x < o.x + o.w && o.x < r.x + r.w && r.y < o.y + o.h && o.y < r.y + r.h);
      regioes.map((g, i) => ({ g, i, q: proj(g.topo) })).filter((o) => o.q[2] >= .2).sort((a, b) => b.q[2] - a.q[2]).forEach(({ g, i, q }) => {
        const [x0, y, z] = q, a = Math.min(1, (z - .2) * 3) * (foco && foco.regiao !== i ? .35 : 1), nome = g.nome.toUpperCase();
        ctx.font = '600 11px "SF Mono", Menlo, monospace'; espaco(true);
        const wn = ctx.measureText(nome).width / 2 + 4; espaco(false);
        ctx.font = '10px "SF Mono", Menlo, monospace';
        const wd = ctx.measureText(g.desc).width / 2 + 4;
        let desc = z > .5 ? g.desc : '', w = Math.max(wn, desc ? wd : 0), x = Math.min(larg - w, Math.max(w, x0));
        let r = { i, x: x - w, y: y - (desc ? 28 : 15), w: w * 2, h: desc ? 30 : 16 };
        if (desc && bate(r)) { desc = ''; w = wn; x = Math.min(larg - w, Math.max(w, x0)); r = { i, x: x - w, y: y - 15, w: w * 2, h: 16 }; }
        if (bate(r)) return;
        ctx.lineWidth = 3;
        if (desc) { ctx.globalAlpha = a * .6; ctx.fillStyle = COR['texto-2']; ctx.strokeText(desc, x, y); ctx.fillText(desc, x, y); }
        ctx.font = '600 11px "SF Mono", Menlo, monospace'; espaco(true);
        const yn = desc ? y - 13 : y;
        ctx.globalAlpha = a * (i === luz ? 1 : .85); ctx.fillStyle = COR.tinta; ctx.strokeText(nome, x, yn); ctx.fillText(nome, x, yn);
        espaco(false);
        rotulos.push(r);
      });

      // nomes das notas: a em foco primeiro, depois as mais ligadas; nome que cairia em cima de outro fica de fora
      ctx.font = '11px "SF Mono", Menlo, monospace'; ctx.textBaseline = 'top'; ctx.lineJoin = 'round';
      const feitos = rotulos.map((r) => [r.x, r.y, r.w, r.h]);
      const ordem = nos.filter((n) => n.Z > .2).sort((a, b) => (b === foco) - (a === foco) || b.grau - a.grau);
      for (const n of ordem) {
        const mostra = perto ? perto.has(n) : achou ? achou(n) : zoomG > 1.6 || n.grau >= 20;
        if (!mostra) continue;
        const nome = n.nome.length > 30 ? n.nome.slice(0, 29) + '…' : n.nome, y = n.Y + raio(n) * escala + 5;
        const w = ctx.measureText(nome).width + 6, r = [n.X - w / 2, y, w, 14];
        if (n !== foco && feitos.some((o) => r[0] < o[0] + o[2] && o[0] < r[0] + r[2] && r[1] < o[1] + o[3] && o[1] < r[1] + r[3])) continue;
        feitos.push(r);
        ctx.globalAlpha = 1; ctx.lineWidth = 3; ctx.strokeStyle = `rgb(${COR.base} / .9)`; ctx.strokeText(nome, n.X, y);
        ctx.fillStyle = n === foco ? COR.tinta : COR.texto; ctx.fillText(nome, n.X, y);
      }
      ctx.globalAlpha = 1; ctx.lineWidth = 1;
    }

    function noEm(px, py) {
      let melhor = null, dist = Infinity;
      for (const n of nos) {
        if (!(n.Z > 0)) continue;
        const d = Math.hypot(n.X - px, n.Y - py);
        if (d < Math.max(16, raio(n) + 8) && d < dist) { melhor = n; dist = d; }
      }
      return melhor;
    }
    const rotuloEm = (px, py) => rotulos.find((r) => px >= r.x && px <= r.x + r.w && py >= r.y && py <= r.y + r.h);

    function selecionar(n, girarPara = true) {
      sel = n;
      const card = $('mapa-nota');
      if (!n) { card.hidden = true; pinta(); return; }
      if (girarPara) alvo = olhar(n.p);
      $('mn-nome').textContent = n.nome;
      $('mn-pasta').textContent = n.pasta;
      $('mn-resumo').textContent = n.resumo || 'Nota sem texto.';
      $('mn-cam').textContent = n.caminho;
      $('mn-qtd').textContent = '(' + viz[n.id].length + ')';
      const lista = $('mn-ligs'); lista.replaceChildren();
      if (!viz[n.id].length) lista.append(el('div', 'vazio', 'Nenhuma ligação.'));
      for (const v of [...viz[n.id]].sort((a, b) => (a.regiao !== n.regiao) - (b.regiao !== n.regiao) || b.grau - a.grau)) {
        const b = botao('', 'mlink', () => selecionar(v));
        b.append(el('i'), v.nome, el('span', '', v.pasta));
        lista.append(b);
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
        b.append(el('i'), n.nome); box.append(b);
      }
      if (busca && !achados.length) box.append(el('div', 'vazio', ' Nenhuma nota com esse nome.'));
      box.hidden = !busca;
      pinta();
      return achados;
    }
    function escolher(n) { $('mapa-q').value = ''; busca = ''; $('mapa-achados').hidden = true; selecionar(n); }

    // toque e mouse: arrastar gira o globo, pinça/roda dá zoom, toque abre a nota ou leva à região
    tela.addEventListener('pointerdown', (e) => {
      tela.setPointerCapture(e.pointerId);
      toques.set(e.pointerId, { x: e.offsetX, y: e.offsetY });
      mexeuEm = performance.now();
      if (toques.size === 2) {
        const [a, b] = [...toques.values()];
        gesto = { pinca: true, d0: Math.hypot(a.x - b.x, a.y - b.y) || 1, z0: zoomG };
        return;
      }
      gesto = { x0: e.offsetX, y0: e.offsetY, yaw0: giro.yaw, pitch0: giro.pitch, moveu: false };
    });
    tela.addEventListener('pointermove', (e) => {
      if (!toques.has(e.pointerId)) {
        if (e.pointerType !== 'mouse') return;
        const n = noEm(e.offsetX, e.offsetY);
        tela.classList.toggle('pega', !!n || !!rotuloEm(e.offsetX, e.offsetY));
        if (n !== sobre) { sobre = n; pinta(); }
        return;
      }
      toques.set(e.pointerId, { x: e.offsetX, y: e.offsetY });
      if (!gesto) return;
      mexeuEm = performance.now();
      if (gesto.pinca) {
        const [a, b] = [...toques.values()];
        zoomG = Math.min(3.5, Math.max(.6, gesto.z0 * Math.hypot(a.x - b.x, a.y - b.y) / gesto.d0)); pinta();
        return;
      }
      if (Math.hypot(e.offsetX - gesto.x0, e.offsetY - gesto.y0) > 5) gesto.moveu = true;
      if (!gesto.moveu) return;
      alvo = null;
      giro.yaw = gesto.yaw0 + (e.offsetX - gesto.x0) / R;
      giro.pitch = Math.min(1.2, Math.max(-1.2, gesto.pitch0 + (e.offsetY - gesto.y0) / R));
      pinta();
    });
    const soltar = (e) => {
      toques.delete(e.pointerId);
      if (!gesto) return;
      if (gesto.pinca) { if (!toques.size) gesto = null; return; }
      if (!gesto.moveu && e.type === 'pointerup') {
        const n = noEm(e.offsetX, e.offsetY), r = !n && rotuloEm(e.offsetX, e.offsetY);
        if (r) irRegiao(r.i); else selecionar(n);
      }
      gesto = null;
    };
    tela.addEventListener('pointerup', soltar);
    tela.addEventListener('pointercancel', soltar);
    tela.addEventListener('pointerleave', () => { if (sobre) { sobre = null; pinta(); } });
    tela.addEventListener('wheel', (e) => { e.preventDefault(); zoom(Math.exp(-e.deltaY * .0015)); }, { passive: false });

    $('abre-mapa').onclick = abrir;
    $('mapa-fechar').onclick = fechar;
    $('mn-fechar').onclick = () => selecionar(null);
    $('mz-mais').onclick = () => zoom(1.3);
    $('mz-menos').onclick = () => zoom(1 / 1.3);
    $('mz-ajustar').onclick = () => { zoomG = 1; alvo = { yaw: giro.yaw, pitch: .2 }; selecionar(null); mexeuEm = 0; };
    $('mapa-q').oninput = buscar;
    $('mapa-q').onkeydown = (e) => {
      if (e.key === 'Enter') { e.preventDefault(); const a = buscar(); if (a[0]) escolher(a[0]); }
      if (e.key === 'Escape' && $('mapa-q').value) { e.stopPropagation(); $('mapa-q').value = ''; buscar(); }
    };
    addEventListener('resize', () => { if (!$('mapa').hidden) { medir(); pinta(); } });
    return { pinta, esc: () => (sel ? selecionar(null) : fechar()) };
  })();

  // ── Memória: um cérebro de partículas em 3D (como o globo do mapa); as memórias são os pontos que brilham ──
  const mente = (() => {
    const TAU = Math.PI * 2;
    // regiões: alvo em coordenadas do cérebro (x: frente − / nuca +, y: cima +, z: lado de quem olha +)
    const REG = [
      { id: 'pessoas', nome: 'Pessoas', desc: 'gente da sua vida', alvo: [-.4, .1, .3], r: .1, lobo: 'frontal' },
      { id: 'geral', nome: 'Fatos gerais', desc: 'o resto que ele sabe', alvo: [-.18, .3, .3], r: .09, lobo: 'frontal' },
      { id: 'preferencias', nome: 'Preferências', desc: 'do que você gosta ou não', alvo: [.1, .32, .3], r: .1, lobo: 'parietal' },
      { id: 'receitas', nome: 'Receitas', desc: 'passo a passo que ele aprendeu', alvo: [.3, .2, .3], r: .08, lobo: 'parietal' },
      { id: 'atalhos', nome: 'Atalhos', desc: 'sequências salvas', alvo: [.46, .02, .25], r: .07, lobo: 'occipital' },
      { id: 'regras', nome: 'Regras', desc: 'como você ensinou a agir', alvo: [-.05, -.2, .35], r: .09, lobo: 'temporal' },
      { id: 'correcoes', nome: 'Correções', desc: 'nomes que ele ouvia errado', alvo: [.33, -.2, .26], r: .07, lobo: 'cerebelo' },
      { id: 'rotina', nome: 'Rotina', desc: 'seus horários', alvo: [.17, -.02, .36], r: .06, lobo: 'temporal' },
    ];
    const DE = Object.fromEntries(REG.map((g) => [g.id, g]));
    const FATOS = ['pessoas', 'preferencias', 'geral'];
    const DIAS = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
    const CENTRO = [0, 0, 0];
    const PARADAS = new Set('para como quando onde quem qual sobre ryan alfred senhor depois antes sempre nunca muito mais menos esse essa este esta isso aqui pela pelo pelas pelos entre ainda porque tambem fazer deixar quer quero gosta prefere nao'.split(' '));
    const tela = $('cb-tela'), ctx = tela.getContext('2d');
    const calmo = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const pensando = () => /est-(pensando|falando|ouvindo)/.test($('nucleo').className);
    let pts = [], ligs = [], pulsos = [], larg = 0, alt = 0, quadro = 0, ultimo = 0, acum = 0;
    let giro = { yaw: -.25, pitch: .12 }, alvoG = null, z = 1, alvoZ = 1, centro = null, mexeuEm = 0;
    let sel = null, regSel = null, sobre = null, gesto = null, achou = null;
    const toques = new Map();

    // ── a nuvem: o córtex numa peça só, com as dobras, o cerebelo encaixado atrás e um pouco de volume.
    // Sem tronco e sem hemisférios soltos: de frente ou de baixo, a silhueta antiga lembrava outra coisa ──
    const sorte = ((s) => () => { s |= 0; s = s + 0x6D2B79F5 | 0; let t = Math.imul(s ^ s >>> 15, 1 | s); t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t; return ((t ^ t >>> 14) >>> 0) / 4294967296; })(7);
    const N = matchMedia('(max-width: 700px)').matches ? 6000 : 13000;
    const P = new Float32Array(N * 3), PX = new Float32Array(N), PY = new Float32Array(N), PZ = new Float32Array(N);
    const PR = new Uint8Array(N).fill(255), PV = new Uint8Array(N);   // região da partícula; 1 = volume (mais fraca)
    const direcao = () => { const u = sorte() * 2 - 1, t = sorte() * TAU, r = Math.sqrt(1 - u * u); return [r * Math.cos(t), u, r * Math.sin(t)]; };
    const noElipsoide = (c, R, d) => { const k = 1 / Math.hypot(d[0] / R[0], d[1] / R[1], d[2] / R[2]); return [c[0] + d[0] * k, c[1] + d[1] * k, c[2] + d[2] * k]; };
    function cortice(d) {   // direção → [ponto, altura na dobra (0 = fundo do sulco), vão]
      const p = noElipsoide([0, .06, 0], [.5, d[1] < 0 ? .2 : .33, .4 - .1 * Math.max(0, -d[0])], d);
      const temporal = Math.exp(-(((p[0] + .1) / .24) ** 2)) * Math.max(0, -d[1]) * Math.abs(d[2]);
      p[1] -= .13 * temporal + .018 * Math.exp(-((p[2] / .03) ** 2)) * Math.max(0, d[1]);   // lobo temporal desce; em cima, só um sulco raso
      const lado = Math.abs(p[2]), k = 30;
      const x = p[0] * k + 1.3 * Math.sin(p[1] * 13 + 1), y = p[1] * k + 1.3 * Math.sin(p[2] * 14), z = p[2] * k + 1.3 * Math.sin(p[0] * 12 + 2);
      const dobra = Math.abs(Math.sin(x) * Math.cos(y) + Math.sin(y) * Math.cos(z) + Math.sin(z) * Math.cos(x));
      const e = .97 + .03 * Math.min(1, dobra); p[0] *= e; p[1] = .06 + (p[1] - .06) * e; p[2] *= e;
      const vao = (lado < .008 && d[1] > 0)   // entre os hemisférios e a fissura lateral
        || (lado > .18 && p[0] > -.3 && p[0] < .18 && Math.abs(p[1] - (-.03 + .26 * (p[0] + .24))) < .016);
      return [p, dobra, vao];
    }
    const nrm = (v) => { const l = Math.hypot(...v) || 1; return [v[0] / l, v[1] / l, v[2] / l]; };
    const cruz = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
    const anda = (d, u, a, v, b) => nrm([d[0] + u[0] * a + v[0] * b, d[1] + u[1] * a + v[1] * b, d[2] + u[2] * a + v[2] * b]);
    const SOBE = -.05;   // centro da peça em y = 0
    let n = 0;
    const guardar = (p, volume) => { P[n * 3] = p[0]; P[n * 3 + 1] = p[1] + SOBE; P[n * 3 + 2] = p[2]; PV[n] = volume ? 1 : 0; n++; };
    const cheias = new Map(), casa = (p) => p.map((v) => Math.round(v / .011)).join();
    for (let tr = 0; tr < 6000 && n < N * .8; tr++) {   // cada trilha contorna uma dobra; para ao encontrar outra trilha
      let d = direcao(), ini = null; const antes = n;
      if (cheias.has(casa(cortice(d)[0]))) continue;
      for (let k = 0; k < 160 && n < N * .8; k++) {
        const u = nrm(cruz(d, Math.abs(d[1]) < .9 ? [0, 1, 0] : [1, 0, 0])), v = cruz(d, u), h = .004, f = cortice(d)[1];
        const gu = (cortice(anda(d, u, h, v, 0))[1] - f) / h, gv = (cortice(anda(d, u, 0, v, h))[1] - f) / h, g = Math.hypot(gu, gv);
        if (g < .4) break;
        const volta = Math.max(-.03, Math.min(.03, (.34 - f) / g));   // volta para a borda da dobra
        d = anda(d, u, (gu * volta - gv * .012) / g, v, (gv * volta + gu * .012) / g);
        const [p, , vao] = cortice(d), c = casa(p);
        if (k < 4) continue;   // primeiros passos: ainda chegando na borda
        if (cheias.has(c) && cheias.get(c) !== tr) break;
        ini ??= p;
        if (k > 14 && Math.hypot(p[0] - ini[0], p[1] - ini[1], p[2] - ini[2]) < .008) { if (k < 90) n = antes; break; }   // oval pequeno fechado: fora
        cheias.set(c, tr); if (!vao) guardar(p);
      }
    }
    while (n < N * .87) { const [p, dobra, vao] = cortice(direcao()); if (!vao && dobra > .45) guardar(p); }   // alto das dobras, salpicado
    while (n < N * .96) {   // cerebelo: lâminas horizontais, baixo e largo, debaixo da parte de trás
      const d = direcao(); if (d[1] > .45) continue;
      const p = noElipsoide([.27, -.12, 0], [.19, .12, .28], d);
      if (Math.sin(p[1] * 190 + p[0] * 30) > .3) guardar(p);
    }
    while (n < N) { const p = noElipsoide([0, .06, 0], [.42, .22, .33], direcao()), k = Math.cbrt(sorte()); guardar(p.map((v) => v * k), true); }
    function naSuperficie(alvo, usados) {   // partícula de superfície mais perto do alvo (memória fica "presa" no cérebro)
      let melhor = -1, dist = Infinity;
      for (let i = 0; i < N; i++) {
        if (PV[i] || usados?.has(i)) continue;
        const d = (P[i * 3] - alvo[0]) ** 2 + (P[i * 3 + 1] - alvo[1]) ** 2 + (P[i * 3 + 2] - alvo[2]) ** 2;
        if (d < dist) { dist = d; melhor = i; }
      }
      usados?.add(melhor);
      return [P[melhor * 3], P[melhor * 3 + 1], P[melhor * 3 + 2]];
    }
    REG.forEach((g, k) => { g.p = naSuperficie([g.alvo[0], g.alvo[1] + SOBE, g.alvo[2]]); });
    for (let i = 0; i < N; i++) {   // cada partícula de superfície pertence à região mais perto (para acender em bloco)
      if (PV[i]) continue;
      let m = 255, dm = .2 ** 2;
      REG.forEach((g, k) => { const d = (P[i * 3] - g.p[0]) ** 2 + (P[i * 3 + 1] - g.p[1]) ** 2 + (P[i * 3 + 2] - g.p[2]) ** 2; if (d < dm) { dm = d; m = k; } });
      PR[i] = m;
    }

    // ── dados: memória, regras, atalhos, receitas, correções e rotina viram pontos ──
    const semAcento = (t) => t.normalize('NFKD').replace(/[̀-ͯ]/g, '').toLowerCase();
    function itens() {
      const d = (c) => Array.isArray(docsMem?.[c]?.conteudo) ? docsMem[c].conteudo : [];
      const s = (v) => (v == null ? '' : String(v));
      const r = [];
      d('memoria').forEach((x, i) => r.push({ chave: 'memoria', i, texto: s(x?.fato), reg: FATOS.includes(x?.regiao) ? x.regiao : 'geral',
        semRegiao: !FATOS.includes(x?.regiao), info: x?.quando ? 'guardada em ' + s(x.quando).replace('T', ' ') : '' }));
      d('regras').forEach((x, i) => r.push({ chave: 'regras', i, texto: s(x?.regra), reg: 'regras', info: x?.desde ? 'desde ' + s(x.desde) : '' }));
      d('atalhos').forEach((x, i) => r.push({ chave: 'atalhos', i, texto: s(x?.nome), valor: s(x?.nome), reg: 'atalhos',
        info: Array.isArray(x?.passos) ? x.passos.length + ' passos' : '' }));
      d('receitas').forEach((x, i) => r.push({ chave: 'receitas', i, texto: s(x?.nome), valor: s(x?.nome), reg: 'receitas',
        leitura: [x?.quando_usar ? 'Quando usar: ' + s(x.quando_usar) : '', s(x?.passos)].filter(Boolean).join('\n\n'),
        info: 'usada ' + (Number(x?.usos) || 0) + 'x' }));
      d('correcoes').forEach((x, i) => r.push({ chave: 'correcoes', i, texto: s(x?.errado) + ' → ' + s(x?.certo), valor: s(x?.errado), reg: 'correcoes' }));
      const ro = docsMem?.rotina?.conteudo;
      if (ro && typeof ro === 'object') {
        Object.entries(ro.expediente || {}).forEach(([k, v]) => Array.isArray(v) && r.push({ chave: 'rotina', texto: (DIAS[k] || k) + ': ' + v.join('–'), reg: 'rotina' }));
        if (Array.isArray(ro.almoco)) r.push({ chave: 'rotina', texto: 'Almoço: ' + ro.almoco.join('–'), reg: 'rotina' });
        if (ro.trajeto_minutos) r.push({ chave: 'rotina', texto: 'Trajeto: ' + ro.trajeto_minutos + ' min', reg: 'rotina' });
      }
      return r.filter((x) => x.texto.trim() && x.texto !== ' → ');
    }
    function dados() {
      const antes = new Map(pts.map((p) => [p.chave + '|' + p.texto, p]));
      pts = itens();
      const usados = new Set();
      for (const g of REG) {   // espiral em volta do centro da região, presa na superfície do cérebro
        const m = pts.filter((p) => p.reg === g.id);
        m.forEach((p, j) => {
          const k = g.r * Math.sqrt((j + .5) / Math.max(m.length, 1)), a = j * 2.39996;
          p.p = m.length === 1 ? g.p : naSuperficie([g.p[0] + Math.cos(a) * k, g.p[1] + Math.sin(a) * k * .8, g.p[2]], usados);
          const v = antes.get(p.chave + '|' + p.texto); p.flash = v ? v.flash : 0;
          p.nova = memNovas.has(chaveMem(p.chave, p.texto));
        });
      }
      // linhas: memórias que falam da mesma coisa (palavra forte em 2 a 6 itens), até 4 por ponto
      const pal = pts.map((p) => new Set((semAcento(p.texto).match(/[a-z0-9]{4,}/g) || []).filter((w) => !PARADAS.has(w)).map((w) => w.slice(0, 6))));
      const onde = new Map();
      pal.forEach((ws, i) => ws.forEach((w) => onde.set(w, [...(onde.get(w) || []), i])));
      ligs = []; const grau = pts.map(() => 0), feito = new Set();
      for (const [w, is] of [...onde].sort((a, b) => a[1].length - b[1].length)) {
        if (is.length < 2 || is.length > 6) continue;
        for (let x = 0; x < is.length; x++) for (let y = x + 1; y < is.length; y++) {
          const [a, b] = [is[x], is[y]], k = a + '-' + b;
          if (feito.has(k) || grau[a] >= 4 || grau[b] >= 4) continue;
          feito.add(k); grau[a]++; grau[b]++; ligs.push({ a: pts[a], b: pts[b], w });
        }
      }
      pts.forEach((p, i) => (p.grau = grau[i]));
      if (sel) sel = pts.find((p) => p.chave === sel.chave && p.texto === sel.texto) || null;
      chips();
      // não refaz a ficha enquanto ele está editando nela (apagaria o que ele digitou)
      if (!$('cb-ficha').hidden && modo === 'ponto' && !$('cb-ficha').contains(document.activeElement)) { if (sel) ficharPonto(sel, false); else fecharFicha(); }
      if (!$('cb-ficha').hidden && modo === 'regiao' && regSel) ficharRegiao(regSel);
      pinta();
    }
    function chips() {
      const box = $('cb-regioes'); box.replaceChildren();
      for (const g of REG) {
        const n = pts.filter((p) => p.reg === g.id).length;
        const b = botao('', 'chip' + (regSel === g ? ' ativa' : ''), () => { aba('cerebro'); ficharRegiao(g); }, `Região ${g.nome}: ${g.desc}, ${n} itens`);
        b.append(el('i'), g.nome, el('span', '', String(n)));
        box.append(b);
      }
    }

    // ── busca ao vivo: o Alfred procurou na memória ──
    function lembrou(j) {
      const ids = (c) => new Set((Array.isArray(j[c]) ? j[c] : []).filter(Number.isInteger));
      const m = ids('memoria'), r = ids('regras'), rc = ids('receitas');
      const achados = pts.filter((p) => (p.chave === 'memoria' && m.has(p.i)) || (p.chave === 'regras' && r.has(p.i)) || (p.chave === 'receitas' && rc.has(p.i)));
      const termos = (Array.isArray(j.termos) ? j.termos : []).map(String).slice(0, 6);
      achou = { pontos: new Set(achados), regioes: new Set(achados.map((p) => p.reg)), ate: performance.now() + 6000, termos };
      $('cb-busca').textContent = 'Procurando: ' + termos.join(', ') + ' → ' + (achados.length ? achados.length + (achados.length > 1 ? ' lembranças' : ' lembrança') : 'nada guardado sobre isso');
      if (calmo) setTimeout(pinta, 6100);
      else if (achados.length) achados.forEach((p, k) => pulsos.push({ de: CENTRO, para: p, t: -k * .12, vel: 1.1, busca: true }));
      else for (let k = 0; k < 8; k++) { const i = sorte() * N | 0; pulsos.push({ de: CENTRO, para: { p: [P[i * 3], P[i * 3 + 1], P[i * 3 + 2]] }, t: -k * .08, vel: 1 }); }
      pinta();
    }
    function eventos(novos) {
      for (const e of novos) {
        if (e.tipo === 'lembranca') { const j = lerLembranca(e.texto); if (j) lembrou(j); }
      }
    }

    // ── vista: giro como o globo do mapa ──
    function medir() {
      const r = tela.getBoundingClientRect(), dpr = devicePixelRatio || 1;
      larg = r.width; alt = r.height; tela.width = Math.round(larg * dpr); tela.height = Math.round(alt * dpr); centro = null;
    }
    function olharPara(p) {
      alvoG = { yaw: Math.atan2(-p[0], p[2]), pitch: Math.max(-.45, Math.min(.6, Math.atan2(p[1], Math.hypot(p[0], p[2])) * .6)) };
      mexeuEm = performance.now();
    }
    function mover(dt) {
      const k = calmo || !dt ? 1 : Math.min(1, dt * 4);
      if (alvoG) {
        const d = ((alvoG.yaw - giro.yaw) % TAU + TAU * 1.5) % TAU - Math.PI;
        giro.yaw += d * k; giro.pitch += (alvoG.pitch - giro.pitch) * k;
        if (Math.abs(d) < .002 && Math.abs(alvoG.pitch - giro.pitch) < .002 && (sel || regSel)) alvoG = { ...giro };
        else if (Math.abs(d) < .002) alvoG = null;
      } else if (!calmo && !sel && !regSel && !gesto && performance.now() - mexeuEm > 3500) giro.yaw += dt * (pensando() ? .3 : .12);
      z += (alvoZ - z) * k;
      const ficha = !$('cb-ficha').hidden, cel = larg < 700;
      const L = ficha && !cel ? larg - Math.min(larg * .36, 400) - 16 : larg, A = ficha && cel ? alt * .5 : alt;
      const a = { x: L / 2, y: A / 2, s: Math.min(L / 1.15, A / .95) };
      centro = !centro || calmo || !dt ? a : { x: centro.x + (a.x - centro.x) * k, y: centro.y + (a.y - centro.y) * k, s: centro.s + (a.s - centro.s) * k };
    }
    let T = null;
    function proj(x, y, zz) {   // perspectiva leve: o que está na frente fica um pouco maior
      const x1 = x * T.cy + zz * T.sy, z1 = -x * T.sy + zz * T.cy;
      const y2 = y * T.cp - z1 * T.sp, z2 = y * T.sp + z1 * T.cp, k = 1 / (1 - z2 * .3);
      return [centro.x + x1 * centro.s * z * k, centro.y - y2 * centro.s * z * k, z2];
    }
    const raioP = () => Math.min(6, Math.max(3, centro.s * z / 200));

    function efeitos(dt) {
      const agora = performance.now();
      for (const p of pts) p.flash = Math.max(0, p.flash - dt * (achou && achou.pontos.has(p) && achou.ate > agora ? .15 : 1.4));
      const vivos = [];
      for (const q of pulsos) {
        q.t += q.vel * dt;
        if (q.t < 1) { vivos.push(q); continue; }
        if (q.para.texto != null) {
          q.para.flash = 1;
          if (q.busca) for (const l of ligs) if (l.a === q.para || l.b === q.para) vivos.push({ de: q.para.p, para: l.a === q.para ? l.b : l.a, t: 0, vel: .9 });
        }
      }
      pulsos = vivos.slice(-120);
      acum += dt * (pensando() ? 2.4 : .8);
      for (; acum >= 1; acum--) {
        const l = ligs[sorte() * ligs.length | 0];
        if (l) { const ida = sorte() < .5; pulsos.push({ de: (ida ? l.a : l.b).p, para: ida ? l.b : l.a, t: 0, vel: .5 + sorte() * .4 }); }
        else if (pts.length) pulsos.push({ de: CENTRO, para: pts[sorte() * pts.length | 0], t: 0, vel: .6 });
      }
    }

    function desenhar(ts = performance.now()) {
      if ($('cerebro').hidden || $('cb-p-cerebro').hidden || !centro) return;
      const dpr = devicePixelRatio || 1;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0); ctx.clearRect(0, 0, larg, alt);
      T = { cy: Math.cos(giro.yaw), sy: Math.sin(giro.yaw), cp: Math.cos(giro.pitch), sp: Math.sin(giro.pitch) };
      const buscando = achou && achou.ate > ts, focoP = sel || sobre;
      const acesas = new Set(); REG.forEach((g, k) => { if (regSel === g || (buscando && achou.regioes.has(g.id)) || (focoP && focoP.reg === g.id)) acesas.add(k); });
      const pulso = calmo ? 1 : .8 + .2 * Math.sin(ts / 220);

      // brilho atrás do cérebro
      const S = centro.s * z, aura = ctx.createRadialGradient(centro.x, centro.y, S * .1, centro.x, centro.y, S * .75);
      aura.addColorStop(0, tom(pensando() ? .09 : .06)); aura.addColorStop(1, tom(0));
      ctx.fillStyle = aura; ctx.fillRect(0, 0, larg, alt);

      // partículas: projeta uma vez e desenha em poucos lotes (por profundidade), como o globo do mapa
      for (let i = 0; i < N; i++) { const q = proj(P[i * 3], P[i * 3 + 1], P[i * 3 + 2]); PX[i] = q[0]; PY[i] = q[1]; PZ[i] = q[2]; }
      const tam = Math.max(1.1, Math.min(2, S / 480));
      ctx.fillStyle = COR.tinta;
      for (let b = 0; b < 4; b++) {
        ctx.globalAlpha = [.1, .25, .55, .95][b] * (focoP || regSel ? .6 : 1);
        ctx.beginPath();
        for (let i = 0; i < N; i++) {
          if (acesas.has(PR[i])) continue;
          const zb = PZ[i] < -.15 ? 0 : PZ[i] < .05 ? 1 : PZ[i] < .2 ? 2 : 3;
          if ((PV[i] ? 0 : zb) !== b) continue;
          ctx.rect(PX[i], PY[i], tam, tam);
        }
        ctx.fill();
      }
      if (acesas.size) {   // região ativa acende em bloco
        ctx.globalAlpha = .95 * pulso; ctx.beginPath();
        for (let i = 0; i < N; i++) if (acesas.has(PR[i]) && PZ[i] > -.2) ctx.rect(PX[i] - .3, PY[i] - .3, tam + .8, tam + .8);
        ctx.fill();
        ctx.globalAlpha = .22 * pulso;
        for (let i = 0; i < N; i += 3) if (acesas.has(PR[i]) && PZ[i] > 0) { const h = 7 * tam; ctx.drawImage(brilho, PX[i] - h, PY[i] - h, h * 2, h * 2); }
      }

      // memórias projetadas
      for (const p of pts) { const q = proj(...p.p); p.X = q[0]; p.Y = q[1]; p.Z = q[2]; }
      // ligações
      ctx.strokeStyle = COR.tinta; ctx.lineWidth = 1;
      for (const l of ligs) {
        const destaque = (focoP && (l.a === focoP || l.b === focoP)) || (buscando && (achou.pontos.has(l.a) || achou.pontos.has(l.b)));
        ctx.globalAlpha = destaque ? .8 : focoP ? .05 : .16 * Math.min(1, .5 + (l.a.Z + l.b.Z));
        ctx.beginPath(); ctx.moveTo(l.a.X, l.a.Y); ctx.lineTo(l.b.X, l.b.Y); ctx.stroke();
      }
      // impulsos com rastro
      for (const q of pulsos) {
        if (q.t < 0) continue;
        for (let k = 4; k >= 0; k--) {
          const t = q.t - k * .035; if (t < 0) continue;
          const a = q.de, b = q.para.p, s = proj(a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t, a[2] + (b[2] - a[2]) * t);
          const h = (q.busca ? 10 : 6) - k * 1.1;
          ctx.globalAlpha = (1 - k / 5) * (q.busca ? 1 : .6) * (s[2] > -.2 ? 1 : .4); ctx.drawImage(brilho, s[0] - h, s[1] - h, h * 2, h * 2);
        }
      }
      // pontos: os de trás mais fracos; achados, novos e escolhido com anel
      const r = raioP();
      for (const p of [...pts].sort((a, b) => a.Z - b.Z)) {
        const fundo = p.Z < -.1 ? .35 : 1, aceso = buscando && achou.pontos.has(p);
        const apagado = ((focoP && p !== focoP && !ligs.some((l) => (l.a === focoP && l.b === p) || (l.b === focoP && l.a === p))) || (regSel && regSel.id !== p.reg)) ? .35 : 1;
        const h = r * (3 + p.flash * 2.5 + (aceso ? 1.8 : 0));
        ctx.globalAlpha = Math.min(1, (.5 + p.flash * .5 + (aceso ? .4 : 0)) * apagado * fundo);
        ctx.drawImage(brilho, p.X - h, p.Y - h, h * 2, h * 2);
        ctx.globalAlpha = apagado * fundo; ctx.fillStyle = COR.tinta;
        ctx.beginPath(); ctx.arc(p.X, p.Y, r * (p.Z > 0 ? 1 : .8), 0, TAU); ctx.fill();
        if (p === sel || aceso || p.nova) {
          ctx.strokeStyle = p.nova && !aceso && p !== sel ? COR.atencao : COR.tinta; ctx.lineWidth = 1.3;
          ctx.globalAlpha = (p === sel ? 1 : .5 + .5 * (calmo ? 1 : Math.abs(Math.sin(ts / 300)))) * fundo;
          ctx.beginPath(); ctx.arc(p.X, p.Y, r + 5, 0, TAU); ctx.stroke();
        }
      }
      // rótulos das regiões (só as de frente), com um fio até o ponto, como nas referências
      ctx.font = '600 11px "SF Mono", Menlo, monospace'; ctx.textBaseline = 'middle'; ctx.lineJoin = 'round'; ctx.textAlign = 'left';
      const feitos = [];
      REG.map((g, k) => ({ g, k, q: proj(...g.p) })).filter((o) => o.q[2] > -.05 && !(focoP && focoP.reg === o.g.id)).sort((a, b) => b.q[2] - a.q[2]).forEach(({ g, k, q }) => {
        const n = pts.filter((p) => p.reg === g.id).length, txt = g.nome.toUpperCase() + ' · ' + n;
        const w = ctx.measureText(txt).width, x = Math.min(larg - w - 8, q[0] + 18), y = q[1] - 16;
        const caixa = [x - 3, y - 8, w + 6, 16];
        if (feitos.some((o) => caixa[0] < o[0] + o[2] && o[0] < caixa[0] + caixa[2] && caixa[1] < o[1] + o[3] && o[1] < caixa[1] + caixa[3])) return;
        feitos.push(caixa);
        const ativa = acesas.has(k), a = Math.min(1, (q[2] + .05) * 4) * (ativa ? 1 : .8);
        ctx.globalAlpha = a * .6; ctx.strokeStyle = COR.tinta; ctx.lineWidth = 1;
        ctx.beginPath(); ctx.moveTo(q[0], q[1]); ctx.lineTo(x - 4, y); ctx.stroke();
        ctx.globalAlpha = a; ctx.lineWidth = 3; ctx.strokeStyle = `rgb(${COR.base} / .9)`; ctx.strokeText(txt, x, y);
        ctx.fillStyle = ativa ? COR.tinta : COR.texto; ctx.fillText(txt, x, y);
      });
      if (focoP) {   // texto do ponto em foco
        const t = focoP.texto.length > 60 ? focoP.texto.slice(0, 59) + '…' : focoP.texto;
        ctx.font = '12px "SF Mono", Menlo, monospace'; ctx.textAlign = 'center'; ctx.textBaseline = 'top'; ctx.globalAlpha = 1;
        const w = ctx.measureText(t).width / 2, x = Math.min(larg - w - 6, Math.max(w + 6, focoP.X)), y = focoP.Y + r + 9;
        ctx.lineWidth = 3; ctx.strokeStyle = `rgb(${COR.base} / .9)`; ctx.strokeText(t, x, y); ctx.fillStyle = COR.tinta; ctx.fillText(t, x, y);
      }
      ctx.globalAlpha = 1;
      if (!buscando && achou && $('cb-busca').textContent) $('cb-busca').textContent = '';
    }

    function ciclo(ts) {
      quadro = 0;
      if ($('cerebro').hidden || $('cb-p-cerebro').hidden) return;   // fechado ou na aba LISTA: não gasta nada
      const dt = Math.min(.05, ultimo ? (ts - ultimo) / 1000 : .016); ultimo = ts;
      mover(dt); efeitos(dt); desenhar(ts);
      quadro = requestAnimationFrame(ciclo);
    }
    function pinta() {
      if ($('cerebro').hidden || $('cb-p-cerebro').hidden) return;
      if (calmo) { mover(0); desenhar(); }
      else if (!quadro) { ultimo = 0; quadro = requestAnimationFrame(ciclo); }
    }

    // ── ficha: ponto, região ou memória nova ──
    let modo = null;
    const corpo = () => $('cb-f-corpo');
    function mostrarFicha(titulo) { $('cb-f-tit').textContent = titulo; $('cb-ficha').hidden = false; corpo().replaceChildren(); corpo().scrollTop = 0; }
    function fecharFicha() { $('cb-ficha').hidden = true; modo = null; sel = null; regSel = null; alvoZ = 1; alvoG = null; mexeuEm = performance.now(); chips(); pinta(); }
    const campo = (rotulo, id, no) => { const l = el('label', 'rotulo', rotulo); l.htmlFor = id; no.id = id; return [l, no]; };
    function seletor(valor, comAuto) {
      const s = el('select');
      const opcoes = [...(comAuto ? [['', 'Alfred escolhe']] : []), ...FATOS.map((id) => [id, DE[id].nome]), ...(comAuto ? [['correcao', 'Correção de nome']] : [])];
      for (const [v, t] of opcoes) { const o = el('option', '', t); o.value = v; s.append(o); }
      s.value = valor; return s;
    }
    function ficharPonto(p, focar = true) {
      modo = 'ponto'; sel = p; regSel = null;
      const g = DE[p.reg]; mostrarFicha(g.nome.toUpperCase());
      const tag = el('span', 'tag', ({ memoria: 'MEMÓRIA', regras: 'REGRA', atalhos: 'ATALHO', receitas: 'RECEITA', correcoes: 'CORREÇÃO', rotina: 'ROTINA' })[p.chave]);
      corpo().append(tag);
      const edita = p.chave === 'memoria' || p.chave === 'regras';
      let txt = null, reg = null;
      if (edita) {
        txt = el('textarea'); txt.value = p.texto; txt.maxLength = 2000;
        corpo().append(...campo('TEXTO', 'cb-f-txt', txt));
        if (p.chave === 'memoria') {
          reg = seletor(p.reg, false); corpo().append(...campo('REGIÃO', 'cb-f-reg', reg));
          if (p.semRegiao) corpo().append(el('div', 'mn-cam', 'Sem região ainda: o Alfred escolhe quando o Mac sincronizar.'));
        }
      } else {
        corpo().append(el('div', 'cb-leitura', p.texto));
        if (p.leitura) corpo().append(el('div', 'cb-leitura', p.leitura));
      }
      if (p.info) corpo().append(el('div', 'mn-cam', p.info));
      const ac = el('div', 'acoes');
      if (edita) ac.append(botao('SALVAR', 'btn', async () => {
        // cada edição leva o texto esperado: se o item mudou de lugar, o servidor recusa em vez de editar outro
        const novo = txt.value.trim(), mudouTexto = novo && novo !== p.texto;
        if (mudouTexto && !(await salvarMem(p, { op: 'editar_indice', indice: p.i, texto: novo, se_valor: p.texto }))) return;
        if (reg && reg.value !== p.reg && !(await salvarMem(p, { op: 'editar_indice', indice: p.i, campo: 'regiao', texto: reg.value,
                                                                  se_valor: mudouTexto ? novo : p.texto }))) return;
        fecharFicha();
      }, 'Salvar a correção'));
      if (p.chave !== 'rotina') ac.append(botao('APAGAR', 'btn r', () => { apagarMem(p); fecharFicha(); }, 'Apagar: ' + p.texto));
      if (p.chave === 'rotina') corpo().append(el('div', 'mn-cam', 'A rotina muda pela voz: "Alfred, meu expediente amanhã é…".'));
      corpo().append(ac);
      const viz = ligs.filter((l) => l.a === p || l.b === p).map((l) => (l.a === p ? l.b : l.a));
      if (viz.length) {
        corpo().append(el('div', 'rotulo', 'LIGADA A (' + viz.length + ')'));
        for (const v of viz) { const b = botao('', 'mlink', () => ficharPonto(v)); b.append(el('i'), v.texto, el('span', '', DE[v.reg].nome)); corpo().append(b); }
      }
      olharPara(p.p); alvoZ = Math.max(alvoZ, 1.25);
      if (!calmo) p.flash = 1;
      chips(); pinta();
      if (focar) (txt || $('cb-f-fechar')).focus({ preventScroll: true });
    }
    function ficharRegiao(g) {
      modo = 'regiao'; regSel = g; sel = null;
      mostrarFicha(g.nome.toUpperCase());
      corpo().append(el('div', 'mn-cam', g.desc));
      const m = pts.filter((p) => p.reg === g.id);
      if (!m.length) corpo().append(el('div', 'vazio', 'Nada aqui ainda.'));
      for (const p of m) { const b = botao('', 'mlink', () => ficharPonto(p)); b.append(el('i'), p.texto); corpo().append(b); }
      olharPara(g.p); alvoZ = g.r < .06 ? 1.9 : 1.45;
      chips(); pinta();
      $('cb-f-fechar').focus({ preventScroll: true });
    }
    function ficharNovo() {
      modo = 'novo'; sel = null; regSel = null;
      mostrarFicha('LEMBRAR DE ALGO');
      const txt = el('textarea'); txt.maxLength = 2000; txt.placeholder = 'Ex.: A Alice faz aniversário em 12 de março';
      const reg = seletor('', true);
      const dica = el('div', 'mn-cam', '');
      reg.onchange = () => { dica.textContent = reg.value === 'correcao' ? 'Escreva assim: como ele ouve = o certo (ex.: Data Force = Delta Force)' : ''; };
      corpo().append(...campo('O QUE ELE DEVE LEMBRAR', 'cb-f-txt', txt), ...campo('ONDE GUARDAR', 'cb-f-reg', reg), dica);
      const ac = el('div', 'acoes');
      ac.append(botao('GUARDAR', 'btn', async () => {
        const t = txt.value.trim();
        if (!t) { txt.focus(); return; }
        if (reg.value === 'correcao') {
          const m = t.match(/^(.+?)\s*(?:=|→|->)\s*(.+)$/);
          if (!m) { toast('Use: como ele ouve = o certo'); txt.focus(); return; }
          await salvarMem({ chave: 'correcoes' }, { op: 'acrescentar', item: { errado: m[1].trim(), certo: m[2].trim() } });
        } else await salvarMem({ chave: 'memoria' }, { op: 'acrescentar', item: reg.value ? { fato: t, regiao: reg.value } : { fato: t } });
        fecharFicha();
      }, 'Guardar na memória'));
      ac.append(botao('CANCELAR', 'btn s', fecharFicha));
      corpo().append(ac);
      pinta(); txt.focus();
    }

    // ── abrir, fechar, abas ──
    function aba(qual) {
      const cer = qual === 'cerebro';
      $('cb-tab-cerebro').setAttribute('aria-selected', String(cer)); $('cb-tab-lista').setAttribute('aria-selected', String(!cer));
      $('cb-tab-cerebro').tabIndex = cer ? 0 : -1; $('cb-tab-lista').tabIndex = cer ? -1 : 0;
      $('cb-p-cerebro').hidden = !cer; $('cb-p-lista').hidden = cer;
      if (cer) { medir(); pinta(); } else { desenharMemoria(); }
    }
    let abriu = false;
    function abrir() {
      $('cerebro').hidden = false;
      if (!abriu && celular.matches) aba('lista');   // no celular a lista é mais fácil de ler; depois vale a última aba
      abriu = true;
      if (!docsMem) carregarMemoria(); else dados();
      aba($('cb-p-lista').hidden ? 'cerebro' : 'lista');
      (($('cb-p-lista').hidden ? $('cb-tab-cerebro') : $('cb-tab-lista'))).focus({ preventScroll: true });
    }
    function fechar() { $('cerebro').hidden = true; cancelAnimationFrame(quadro); quadro = 0; $('abre-cerebro').focus(); }

    // ── toque e mouse: arrastar gira, pinça/roda dá zoom, tocar abre o ponto ──
    function pontoEm(px, py) {
      let melhor = null, nota = Infinity;
      for (const p of pts) {
        if (p.X == null) continue;
        const d = Math.hypot(p.X - px, p.Y - py);
        if (d < Math.max(14, raioP() + 8) && d - p.Z * 20 < nota) { melhor = p; nota = d - p.Z * 20; }   // empate: o da frente
      }
      return melhor;
    }
    tela.addEventListener('pointerdown', (e) => {
      tela.setPointerCapture(e.pointerId); toques.set(e.pointerId, { x: e.offsetX, y: e.offsetY }); mexeuEm = performance.now();
      if (toques.size === 2) { const [a, b] = [...toques.values()]; gesto = { pinca: true, d0: Math.hypot(a.x - b.x, a.y - b.y) || 1, z0: alvoZ }; return; }
      gesto = { x0: e.offsetX, y0: e.offsetY, yaw0: giro.yaw, pitch0: giro.pitch, moveu: false };
    });
    tela.addEventListener('pointermove', (e) => {
      if (!toques.has(e.pointerId)) {
        if (e.pointerType !== 'mouse' || !centro) return;
        const p = pontoEm(e.offsetX, e.offsetY); tela.classList.toggle('pega', !!p);
        if (p !== sobre) { sobre = p; pinta(); }
        return;
      }
      toques.set(e.pointerId, { x: e.offsetX, y: e.offsetY });
      if (!gesto) return;
      mexeuEm = performance.now();
      if (gesto.pinca) { const [a, b] = [...toques.values()]; alvoZ = Math.min(3, Math.max(.6, gesto.z0 * Math.hypot(a.x - b.x, a.y - b.y) / gesto.d0)); pinta(); return; }
      if (Math.hypot(e.offsetX - gesto.x0, e.offsetY - gesto.y0) > 5) gesto.moveu = true;
      if (!gesto.moveu || !centro) return;
      alvoG = null;
      giro.yaw = gesto.yaw0 + (e.offsetX - gesto.x0) / (centro.s * .6);
      giro.pitch = Math.min(1.1, Math.max(-.45, gesto.pitch0 + (e.offsetY - gesto.y0) / (centro.s * .6)));   // por baixo não há o que ver
      pinta();
    });
    const soltar = (e) => {
      toques.delete(e.pointerId);
      if (!gesto) return;
      if (gesto.pinca) { if (!toques.size) gesto = null; return; }
      if (!gesto.moveu && e.type === 'pointerup' && centro) { const p = pontoEm(e.offsetX, e.offsetY); if (p) ficharPonto(p); else if (modo === 'ponto') fecharFicha(); }
      if (gesto.moveu && (sel || regSel)) alvoG = { ...giro };   // girou com a ficha aberta: fica onde ele deixou
      gesto = null;
    };
    tela.addEventListener('pointerup', soltar);
    tela.addEventListener('pointercancel', soltar);
    tela.addEventListener('pointerleave', () => { if (sobre) { sobre = null; pinta(); } });
    tela.addEventListener('wheel', (e) => { e.preventDefault(); alvoZ = Math.min(3, Math.max(.6, alvoZ * Math.exp(-e.deltaY * .0015))); mexeuEm = performance.now(); pinta(); }, { passive: false });

    $('abre-cerebro').onclick = abrir;
    $('cb-fechar').onclick = fechar;
    $('cb-f-fechar').onclick = fecharFicha;
    $('cb-novo').onclick = () => { aba('cerebro'); ficharNovo(); };
    $('cb-tab-cerebro').onclick = () => aba('cerebro');
    $('cb-tab-lista').onclick = () => aba('lista');
    $('cb-abas').onkeydown = (e) => {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      const proxima = $('cb-p-lista').hidden ? 'lista' : 'cerebro'; aba(proxima); $(proxima === 'lista' ? 'cb-tab-lista' : 'cb-tab-cerebro').focus();
    };
    $('cz-mais').onclick = () => { alvoZ = Math.min(3, alvoZ * 1.3); pinta(); };
    $('cz-menos').onclick = () => { alvoZ = Math.max(.6, alvoZ / 1.3); pinta(); };
    $('cz-ajustar').onclick = () => { fecharFicha(); alvoG = { yaw: -.25, pitch: .12 }; };
    addEventListener('resize', () => { if (!$('cerebro').hidden && !$('cb-p-cerebro').hidden) { medir(); pinta(); } });
    return { pinta, dados, eventos, esc: () => (!$('cb-ficha').hidden ? fecharFicha() : fechar()) };
  })();

  // troca pelo botão ou em outra aba do Barão: relê as cores e redesenha o que estiver aberto
  new MutationObserver(() => { lerTema(); if (!$('mapa').hidden) mapa.pinta(); mente.pinta(); }).observe(document.documentElement, { attributeFilter: ['data-tema'] });

  desenharMac(); desenharTrabalho(null);
  puxar();
})();
</script>
</body>
</html>
