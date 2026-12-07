# Tela do Alfred (HUD) — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tela cheia do Alfred no Barão (`views/alfred.php`): HUD no monitor (layout "A ajustada") e resumo no celular (opção 1), interativa, com telemetria do Mac e texto completo das mensagens.

**Architecture:** Uma chamada `GET tela` agrega estado do Mac, telemetria, eventos do ao vivo, pedidos e mensagens; a página desenha tudo em JS vanilla (só `textContent`). O Mac publica `texto` nos itens e manda telemetria a cada 5 s enquanto a tela está aberta (sinal vem na resposta de `pedidos`).

**Tech Stack:** PHP 8 + PostgreSQL/SQLite, JS vanilla + SVG/CSS, Python 3.12 stdlib.

**Spec:** `docs/superpowers/specs/2026-12-06-alfred-hud-design.md` · Modelos: `.superpowers/brainstorm/74129-1796601663/content/layout-v4.html` (aba A) e `celular.html` (opção 1).

Caminhos: **B** = Barão, **A** = `~/Projetos/Pessoal/alfred`. Testes: B `php tests/alfred_service_test.php` → `todos ok`; A `.venv/bin/python -m unittest discover -s tests -t .` → `OK`.

## Global Constraints
- Texto completo: ≤ 4000 chars; zerado (`NULL`) em `decidir` lido/descartar/enviar, em `resultado`, em item `resolvido` e na `faxina` quando `recebido_em` < agora − 7 dias.
- Telemetria: `{cpu, ram, bateria, na_tomada, latencia_ms}` (números 0–100 / ms; `bateria` null em Mac sem bateria); guardada em `alfred_estado` chave `telemetria` com `quando`.
- `tela_aberta` = `GET tela` chamada nos últimos 15 s (`alfred_estado` chave `tela`).
- Polling da página: `tela` a cada 1,5 s visível / 5 s escondida; Mac manda telemetria a cada 5 s só com `tela_aberta`.
- Monitor ≥ 1100 px de largura; abaixo disso, layout celular.
- Server text só via `textContent`; `prefers-reduced-motion` desliga giros; botões são `<button>` com `aria-label` quando só ícone.
- Sem "Stark"/"Iron Man"/logos; visual dos modelos aprovados.
- `ALFRED_AO_VIVO` padrão ligado (código) e `.env` do Ryan passa a `ligado`. `ALFRED_CICLO` não é mexido.

## Review Focus
1. Mac offline → núcleo "MAC OFFLINE", comando desabilitado, medidores mostram "—" (não valores velhos como se fossem atuais). Telemetria com `quando` > 30 s é tratada como sem dado (Task 1 teste + Task 3 conferência).
2. Mensagem resolvida → `GET mensagem` não devolve mais o texto (Task 1 teste).
3. Primeira carga com itens já abertos → nenhum aviso de "mensagem nova" (só itens que surgem depois) (Task 3 conferência).
4. Rede do celular oscila → polling continua depois de erro (Task 3).
5. Texto com HTML/script nas mensagens, memórias ou pedidos → aparece como texto (Task 3 conferência com mock `<b>x</b>`).

---

### Task 1: Barão — texto completo, telemetria e `tela`
**Files:** `B/backend/services/AlfredService.php`, `B/backend/api/alfred.php`, `B/backend/api/alfred_painel.php`, `B/tests/alfred_service_test.php`

**Interfaces (produz):**
- `publicarItens` aceita `texto` (coluna `alfred_itens.texto TEXT`, migração `alfred_v5`; DDL de teste idem).
- `mensagem(int $id): array` → item com `texto` (404 `DomainException` se não existe).
- `telemetria(array $b): void`; `tela(int $desde): array` →
  `{agora, mac: saude() + {telemetria: {..., quando} | null (se > 30 s)}, estado: voz_estado, eventos: aoVivo($desde)['eventos'], pedidos: conversa(), mensagens: [abertos pilha voce|rascunho: id, canal, remetente, assunto, resumo, rascunho, prioridade, recebido_em], memoria_versao: {memoria, regras, atalhos}}` e grava `tela` = agora.
- `telaAberta(): bool`.
- Rotas Mac: `GET pedidos` → `{ok, pedidos, tela_aberta}`; `POST telemetria`. Painel: `GET tela&desde=`, `GET mensagem&id=`.

- [ ] Teste (RED): item publicado com `texto` → `mensagem(id)['texto']`; `decidir lido` → `texto` null; outro item com relógio +8 dias + `faxina` → `texto` null (item continua); `telemetria` + `tela(0)['mac']['telemetria']['cpu']`; relógio +31 s → `telemetria` null; `telaAberta()` false → `tela(0)` → true; +16 s → false; `tela(0)['mensagens']` não tem chave `texto` e só abertos de voce/rascunho; `memoria_versao` reflete `gravarDocumento`.
- [ ] Implementar, rotas, `php -l`, suíte → `todos ok`. Commit.

### Task 2: Mac — texto, telemetria, ao vivo ligado
**Files:** `A/alfred/mensagens/ciclo.py`, `A/alfred/mensagens/nuvem.py`, `A/alfred/telemetria.py` (novo), `A/main.py`, `A/.env`, `A/.env.example`, tests `A/tests/test_telemetria.py`

**Interfaces:** `alfred.telemetria.medir(nuvem_latencia_ms: float | None) -> dict` (`cpu`, `ram`, `bateria`, `na_tomada`, `latencia_ms`); `Nuvem.pedidos()` guarda `self.tela_aberta` (bool) e mede `self.latencia_ms` de cada chamada; `Nuvem.telemetria(**campos)`; `main.iniciar_pedidos_do_celular` manda telemetria a cada 5 s quando `nuvem.tela_aberta`. `ciclo.py` item ganha `texto` = mensagens não minhas desde a última minha, `"HH:MM texto"` por linha, ≤ 4000.

- [ ] Testes (RED): `medir` com `subprocess.run` falso (`pmset -g batt` → "84%; discharging", `vm_stat` página/livre, `top -l 1` "CPU usage: 12.5% user, 9.5% sys") → `bateria` 84, `na_tomada` False, `cpu` 22.0, `ram` 0–100; falha de comando → campo None, sem exceção. Ciclo: função pura `texto_completo(mensagens)` → só não-minhas após a última minha, formato e limite.
- [ ] Implementar; `_ligado("ALFRED_AO_VIVO", "ligado")` nos usos; `.env` `ALFRED_AO_VIVO=ligado`; `.env.example` atualizado. Suíte → OK.

### Task 3: Página `views/alfred.php`
**Files:** Create `B/views/alfred.php`; Modify `B/views/home.php` (item Alfred → `<a href="alfred.php">` sem `data-page`), `B/views/pages/dashboard.php` (linha Alfred abre `alfred.php` na janela de cima); Delete `B/views/pages/alfred.php`.

- Estrutura e CSS a partir de `layout-v4.html` (aba A) e `celular.html` (opção 1). Componentes: núcleo SVG (classes por estado: `aguardando|ouvindo|pensando|falando|pausado|offline`), Memória (lista de `memoria`/`regras`/`atalhos`, NOVA para itens surgidos depois da 1ª carga, × com `confirm`, clique edita fatos/regras via `memoria_editar` `editar_indice`), Ao vivo (últimos 60 eventos, etiquetas), Mac (4 medidores SVG; "—" sem telemetria), Mensagens compactas (clique → painel com `mensagem&id`, resposta editável, Enviar/Lido/Descartar/Isso é comigo via `decidir`), aviso de mensagem nova (id maior que o maior visto após a 1ª carga; busca texto; some em 20 s), Minhas solicitações (pedidos do celular de `pedidos` + falas por voz do ao vivo: `voce`/`chamado` → minha fala, `alfred` seguinte → resposta; `alfred` depois de `pedido` é ignorado porque o pedido do celular já traz a resposta), Trabalhando (último `pedido`/`voce` e as `acao` seguintes até `alfred`), barra de comando (texto, microfone `webkitSpeechRecognition` pt-BR, ler resposta em voz alta opcional, desabilitada offline), botão "← Barão" (`home.php`).
- Celular (< 1100 px): núcleo pequeno + estado + bateria; Precisa de você; Minhas solicitações; comando fixo; painel de mensagem em tela cheia.
- Polling `tela` com `desde` = maior id de evento; erro → tenta de novo em 4 s; 403 → `../index.html`.
- [ ] Mock local (router PHP no scratchpad) com dados variados incluindo `<b>x</b>` e Mac offline; screenshots 1440×900, 1920×1080, 390×844 e offline; ajustar até bater com os modelos.
- [ ] `php -l`; commit.

### Task 4: Publicar e conferir
- [ ] Revisão final (subagente) → corrigir Critical/Important com teste.
- [ ] Merge na main, `publicar.sh`, reiniciar o Alfred, conferir: `GET tela` real, telemetria chegando com a tela aberta (abrir a página real autenticada não é possível sem a senha → conferir via serviço no CLI: chamar `tela()` e ver `telaAberta` e a telemetria do Mac em ≤ 10 s), pedido real pela API do painel aparece em `pedidos`, ao vivo recebendo eventos.
