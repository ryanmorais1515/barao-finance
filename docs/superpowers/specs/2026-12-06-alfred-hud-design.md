# Tela do Alfred (HUD no monitor + resumo no celular) — design

Data: 2026-12-06 · Projeto 2 de 2 (o 1, memória no banco + cérebro do Obsidian, já está no ar).
Modelos aprovados pelo Ryan no navegador: `.superpowers/brainstorm/74129-1796601663/content/layout-v4.html`
(monitor, aba "A ajustada") e `celular.html` (opção 1 · Conversa primeiro).

## Intenção

O Ryan quer ver o Alfred "pensando", no espírito do JARVIS: o que ele ouve, as memórias e preferências sendo
salvas, as notas do Obsidian consultadas e escritas, e um pedido (feito por voz no Mac ou pelo celular) sendo
executado passo a passo. E quer **mexer** ali mesmo: falar/digitar, apagar/corrigir memória, aprovar mensagem.
A página Alfred atual do Barão (clara, com conversa + pilhas) repete o que ele já tem no WhatsApp; a tela nova
a substitui.

## Metas

1. **Monitor (≥ 1100 px de largura): layout "A ajustada"**, grade de 3 colunas (1 : 1,5 : 1):
   - Esquerda: **Memória** (fatos, regras, atalhos; o que acabou de ser salvo com etiqueta NOVA; × apaga, clicar
     no texto edita fatos/regras) em cima; **Ao vivo** (eventos com hora e etiqueta PEDIDO/AÇÃO/CÉREBRO/MEMÓRIA/
     REGRA) embaixo.
   - Centro: título ALFRED + "MAC ONLINE/OFFLINE"; **núcleo animado**; linha de estado (ex.: PENSANDO · pedido do
     celular · passo 2 · voz 0.81); **barra de comando** (texto + microfone do navegador).
   - Direita, de cima para baixo: **Mac** (4 medidores: CPU, RAM, bateria, rede), **Mensagens** compactas (uma
     linha por mensagem: etiqueta WHATS/E-MAIL, remetente, resumo, começo da resposta preparada, APROVAR e ⋯ /
     ABRIR), **Minhas solicitações** (histórico de pedidos por voz e celular com as respostas, mais recente
     embaixo) e **Trabalhando** (passos do pedido atual: ✓ feito, ◉ em andamento, ○ por fazer).
2. **Celular (< 1100 px): opção 1 "Conversa primeiro"**: núcleo pequeno + estado + bateria do Mac; "Precisa de
   você" (mensagens compactas com APROVAR/ABRIR); "Minhas solicitações" ocupando o resto; barra de comando fixa
   embaixo.
3. **Mensagem completa**: clicar numa mensagem abre um painel com o texto completo, resposta preparada editável
   e as ações (enviar, editar, lido, descartar, "isso é comigo"). **Mensagem nova** (chegou enquanto a tela está
   aberta) aparece num aviso em destaque **já com o texto completo**, sem clique (some sozinha em ~20 s ou ao
   fechar; continua na lista).
4. **Núcleo reage ao estado**: aguardando (giro lento, azul), ouvindo (pulsa com a semelhança de voz), pensando
   (giro rápido), falando (ondas), pausado (cinza, parado), Mac offline (vermelho apagado, "MAC OFFLINE").
5. **Telemetria do Mac** (nova): CPU %, RAM %, bateria % (e se está na tomada), latência até o Barão (ms).
6. **Menu**: o item "Alfred" do Barão abre a tela nova (tela cheia, fora do iframe), com um botão "voltar ao Barão".
   A linha "Alfred" do dashboard continua igual.

## Não metas

- Mudar o cérebro, a voz, as ações ou a triagem de mensagens.
- Ligar a leitura de mensagens (`ALFRED_CICLO`) — decisão separada do Ryan; sem ela o painel de mensagens mostra
  "Leitura de mensagens desligada no Mac".
- App nativo, notificação push do sistema, sons.

## Anti-metas

- Recriar o tema do Homem de Ferro: nada de "Stark", "Iron Man", logos ou desenhos do filme. Visual original
  (azul neon, anéis, linhas finas, fonte mono) — o que está nos modelos aprovados.
- Texto completo de mensagem ficar guardado além do necessário (ver Restrições).
- A tela travar ou pesar o Mac/celular (animações em CSS/SVG, sem canvas pesado; polling enxuto).
- Outro usuário do Barão ver qualquer coisa (mesma trava de dono do `alfred_painel.php`).
- Texto vindo do servidor inserido como HTML (sempre `textContent`).

## Restrições

- Barão: PHP 8 + PostgreSQL, JS vanilla, `jsonResponse()`, sessão + trava de dono iguais ao `alfred_painel.php`
  (uma API só para o painel, ampliada). Deploy `publicar.sh`. Sem bibliotecas novas no front.
- Mac: Python 3.12 stdlib (+ libs já instaladas). Telemetria sem dependência nova: `pmset -g batt`, `vm_stat`,
  `sysctl`/`top -l 1` ou `os.getloadavg`, latência medida na própria chamada à API.
- **Texto completo das mensagens** (decisão do Ryan, opção A): o Mac publica junto com o item; fica em texto
  normal no banco, só para o dono; **apagado quando a mensagem é resolvida** (enviar aprovado/enviado, lido,
  descartado) **ou após 7 dias**. Até 4000 caracteres.
- Acessibilidade mínima: botões de verdade (`<button>`), `aria-label` nos ícones, contraste legível do texto
  principal, `prefers-reduced-motion` desliga os giros.

## Abordagens consideradas

- **Página própria em tela cheia servida pelo Barão** (escolhida): mesmo login/banco; um endereço para monitor
  e celular (layout por largura); substitui `views/pages/alfred.php`.
- Subdomínio próprio: exige outro domínio/login/banco — o que travou o painel antigo. Descartada.
- Manter a página clara atual além da nova: duas telas fazendo o mesmo. Descartada.
Layouts: A (núcleo no centro) ajustada, B (3 colunas) e C (núcleo + gavetas) foram mostrados; o Ryan escolheu A
com mensagens compactas e o histórico de solicitações na direita. No celular: 1 (conversa primeiro) sobre 2
(painel de status).

## Desenho

### Página
- `views/alfred.php` (documento completo, fora de `pages/`), CSS e JS próprios da página (inline ou
  `css/alfred-hud.css` + `js/alfred-hud.js`). Sem login → `403` da API → manda para `../index.html`.
- `views/home.php`: o item "Alfred" deixa de carregar no iframe e abre `alfred.php` na janela inteira.
- `views/pages/alfred.php` sai (substituída); o dashboard continua usando `alfred_painel.php?acao=saude`.

### Dados (API do painel `alfred_painel.php`, só dono)
- `GET tela&desde=<id ao vivo>` — uma chamada só para a tela, a cada ~1,5 s com a aba visível (5 s escondida):
  `{mac: {online, estado, versao, ciclo, ao_vivo, telemetria{cpu, ram, bateria, na_tomada, latencia_ms, quando}},
    eventos: [...novos do ao vivo...], pedidos: [últimos 30 da conversa], mensagens: [itens abertos das pilhas
    voce e rascunho, sem texto completo], memoria_versao: {memoria, regras, atalhos}}`.
  Ao responder, o servidor anota "tela aberta agora" (`alfred_estado` chave `tela`).
- `GET mensagem&id=N` → item completo com `texto`.
- `GET memoria` (já existe) quando `memoria_versao` mudar; `POST memoria_editar` (já existe).
- `POST pedir`, `POST decidir` (já existem).

### Mac
- `ciclo.py`: cada item publicado leva `texto` = mensagens recebidas da conversa desde a última resposta do Ryan
  (cada uma com hora), até 4000 caracteres. Barão: coluna `alfred_itens.texto` (migração `alfred_v5`);
  `decidir` (lido/descartar/enviar) e `resultado` zeram `texto`; `faxina` zera `texto` de itens com
  `recebido_em` há mais de 7 dias.
- Telemetria: a resposta de `GET pedidos` (já consultada a cada 2 s) passa a trazer `tela_aberta` (tela
  consultada nos últimos 15 s). Enquanto `tela_aberta`, o Mac manda `POST telemetria {cpu, ram, bateria,
  na_tomada, latencia_ms}` a cada 5 s; fechada, nada além do sinal de vida de 60 s.
- Ao vivo: `ALFRED_AO_VIVO` passa a ser **ligado por padrão** (sem ele a tela fica parada); continua podendo ser
  desligado no `.env`. Estados (`Estado: ouvindo` etc.) já chegam pelo ao vivo.
- "Trabalhando": montado na página a partir dos eventos do ao vivo: começa em `pedido` ou `voce`, cada `acao`
  vira um passo (✓ quando chega o próximo passo ou a resposta), termina em `alfred`.

### Interação
- Memória: × pede confirmação curta ("Apagar 'X'?") e chama `memoria_editar`; clicar num fato/regra vira campo
  de edição (Enter salva, Esc cancela). Conflito (409) → recarrega a lista e avisa.
- Mensagem: clicar abre painel sobreposto (monitor: à direita; celular: tela cheia) com texto completo,
  resposta editável e ações; aprovar pede confirmação como hoje.
- Aviso de mensagem nova: quando aparece um item aberto com id maior que o maior já visto **depois** do primeiro
  carregamento, busca `mensagem&id` e mostra o aviso com o texto completo.
- Comando: mesmo comportamento da conversa atual (texto, voz `pt-BR` pelo navegador, "ler resposta em voz alta"
  como opção, desabilitado com Mac offline).

## Decisões minhas (para o Ryan conferir)
- Ponto de corte monitor/celular: 1100 px de largura.
- Polling único `tela` a cada 1,5 s (5 s com a aba escondida) em vez de várias chamadas.
- Telemetria a cada 5 s só com a tela aberta (detectada pelo servidor), via resposta de `pedidos`.
- Aviso de mensagem nova some em ~20 s; a mensagem continua na lista.
- A página atual do Alfred é removida (a nova faz tudo o que ela fazia).
- `ALFRED_AO_VIVO` ligado por padrão.

## Fica para quem constrói
- Detalhes finos de animação, espaçamentos, ícones, textos dos avisos e estados vazios (seguindo os modelos).
- Arquivos separados ou inline para CSS/JS da página.
- Como medir CPU/RAM no macOS sem dependência nova.

## Como conferir
1. Monitor 1440×900 e 1920×1080: layout igual ao modelo aprovado, sem rolagem da página, painéis com rolagem
   interna.
2. Celular 390×844: layout da opção 1; barra de comando sempre visível.
3. Falar com o Alfred no Mac → núcleo muda (ouvindo → pensando → falando), "Ao vivo" e "Trabalhando" mostram os
   passos, "Minhas solicitações" ganha a fala.
4. Pedido pela barra de comando → mesmo fluxo; resposta aparece.
5. "Alfred, lembra que …" → memória aparece com NOVA; apagar pelo × → some do Mac em até 60 s.
6. Medidores do Mac se mexem com a tela aberta; fechando a tela, o Mac para de mandar telemetria.
7. Com mensagens ligadas: mensagem nova no WhatsApp → aviso com texto completo; marcar lido → `texto` some do
   banco.
8. Conta que não é a do dono → 403 e volta para o login.
