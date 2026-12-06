# Alfred pelo celular + microfone do Mac — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pedidos ao Alfred por texto/voz na página Alfred do Barão; Alfred usa o microfone do MacBook e não abre sozinho.

**Architecture:** Fila `alfred_pedidos` no `AlfredService`; página grava e lê a conversa; thread no Mac busca pedidos e responde com `Assistente.responder()`. Microfone escolhido por nome via `sounddevice.query_devices()`.

**Tech Stack:** PHP 8 + PG/SQLite, JS vanilla (Web Speech API, speechSynthesis), Python 3.12 + sounddevice.

**Spec:** `docs/superpowers/specs/2026-12-06-alfred-pelo-celular-design.md`

## Global Constraints
- Pedido: 1–2000 caracteres após `trim`; vazio → `DomainException` 400.
- Pedido sem resposta em 120 s → `estado='erro'`, `resposta='O Alfred não respondeu a tempo.'`.
- `conversa()` = últimos 30 pedidos em ordem crescente de id.
- Resposta do Mac: até 4000 chars, sem `[fim]`/`[ignorar]`; não fala no Mac.
- Textos do servidor na página só via `textContent`.
- `JARVIS_MICROFONE`: padrão `MacBook`; `padrao` = dispositivo do sistema; sem correspondência → `None` + warning.
- Mesmo SQL portátil PG/SQLite do plano anterior.

## Review Focus
1. Mac desligado → pedido vira erro em 120 s e a página mostra isso (não fica "pensando" para sempre). Teste Task 1.
2. Mac busca o mesmo pedido duas vezes (resposta perdida) → não responde duas vezes. Teste Task 1.
3. Nenhum microfone com "MacBook" (ex.: Mac mini) → usa o padrão, não quebra. Teste Task 3.
4. Navegador sem reconhecimento de voz (Firefox) → botão de microfone some, texto funciona. Conferência visual Task 2.
5. Resposta com marcador `[fim]` → marcador não aparece no celular. Teste Task 3.

---

### Task 1: Fila de pedidos no Barão
**Files:** Modify `backend/services/AlfredService.php`, `backend/api/alfred.php`, `backend/api/alfred_painel.php`, `tests/alfred_service_test.php`

**Interfaces (produz):** `pedir(string $texto): int`, `pedidosNovos(): array` (`[{id, texto}]`, marca `pegou`), `responderPedido(int $id, string $texto, bool $ok): void`, `conversa(): array` (`[{id, texto, estado, resposta, criado_em, respondido_em}]`). Rotas: Mac `GET ?acao=pedidos` → `{ok, pedidos}`, `POST ?acao=resposta {id, texto, ok}`; painel `POST ?acao=pedir {texto}` → `{id}`, `GET ?acao=conversa` → `{online, pedidos}`.

- [ ] Teste (RED): `pedir('  ')` → 400; `pedir(str_repeat('a',2001))` → 400; `pedir('que horas são')` → id; `pedidosNovos()` devolve 1, segunda chamada 0; `responderPedido(id,'São 10h',true)` → `conversa()[0]` estado `respondido`, resposta `São 10h`; novo pedido + relógio +121 s + `faxina()` → estado `erro` com a mensagem fixa; `responderPedido` em pedido já respondido não muda nada.
- [ ] Implementar (migração `alfred_v2` em `migrar()`; tabela também no DDL SQLite do teste). Faxina apaga pedidos com mais de 7 dias.
- [ ] Rotas nas duas APIs; `php -l`; suíte → todos ok.

### Task 2: Conversa na página
**Files:** Modify `views/pages/alfred.php`

- [ ] Bloco `card` "Falar com o Alfred" acima das abas: lista de balões (pedido à direita, resposta à esquerda; `pegou`/`novo` = "pensando…"; `erro` em vermelho), formulário com `<input>` + botão Enviar + botão microfone (`webkitSpeechRecognition || SpeechRecognition`, `lang='pt-BR'`, `interimResults=true` preenchendo o campo, envia ao terminar), checkbox "Ler respostas em voz alta" (`localStorage['alfred.lerVoz']`, `speechSynthesis` com voz `pt-BR`).
- [ ] Polling de `conversa` a cada 2 s só enquanto há pedido pendente; ao carregar, uma vez. Offline (do `resumo`) → aviso "O Alfred está desligado no Mac" e envio desabilitado.
- [ ] Conferência visual com o mock (desktop e 420 px) incluindo um navegador sem reconhecimento (botão some).

### Task 3: Mac — responder pedidos e escolher microfone
**Files:** Modify `alfred/mensagens/nuvem.py`, `main.py`, `alfred/voz.py`, `cadastrar_voz.py`, `.env.example`; Create `alfred/microfone.py`; Tests `tests/test_pedidos.py`, `tests/test_microfone.py`

**Interfaces:** `Nuvem.pedidos() -> list[dict]`, `Nuvem.responder_pedido(id: int, texto: str, ok: bool = True)`; `main.atender_pedidos(nuvem, assistente) -> int` (quantos respondeu; exceção do assistente vira `ok=False` com texto amigável); `main.iniciar_pedidos_do_celular(assistente)` (thread, 2 s); `alfred.microfone.escolher(nome: str | None = None) -> int | None`.

- [ ] Testes (RED): `atender_pedidos` com nuvem falsa (2 pedidos, assistente falso devolvendo `"Até logo [fim]"`) → respostas `"Até logo"`, ok True; assistente que lança → `ok=False`; `escolher('MacBook')` com `query_devices` falso (`AirPods` in=1, `Microfone (MacBook Air)` in=1, `Alto-falantes` in=0) → índice do MacBook; `escolher('padrao')` → None; `escolher('Inexistente')` → None + warning.
- [ ] Implementar; `voz.py` passa `device=microfone.escolher()` ao `InputStream`; `cadastrar_voz.py` idem no `sd.rec`. Thread iniciada onde o `Assistente` é criado (menu e sem-menu).
- [ ] Suíte Python → OK.

### Task 4: Publicar e ativar (com o ok já dado)
- [ ] Commit no Barão + `./publicar.sh`.
- [ ] Remover "Alfred" dos Itens de Início (`osascript … delete login item "Alfred"`).
- [ ] Reiniciar o Alfred; log mostra o microfone escolhido; pedido real pela API do painel (via serviço no CLI) é respondido.
