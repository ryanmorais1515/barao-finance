# Alfred dentro do Barão — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Levar o painel do Alfred (Mensagens + Ao vivo) para dentro do Barão como página "Alfred", com linha de saúde no dashboard e sinal de vida do Mac.

**Architecture:** Um `AlfredService` (PHP, recebe `PDO`) concentra toda a lógica hoje espalhada em `alfred/subir_para_kinghost/{lib,api}/*.php`. Dois endpoints finos o expõem: `alfred.php` (Mac, token do Jarvis) e `alfred_painel.php` (navegador, sessão do dono). O webhook do WhatsApp chama o serviço direto. O Mac troca só a URL/token/cabeçalho do cliente `Nuvem` e ganha uma thread de sinal de vida.

**Tech Stack:** PHP 8 + PostgreSQL (produção) / pdo_sqlite (testes), JS vanilla, Python 3.12 stdlib + `cryptography`.

**Spec:** `docs/superpowers/specs/2026-12-06-alfred-no-barao-design.md`

## Global Constraints

- Mensagens do WhatsApp no banco: só `conversa` e hora em claro; resto em `cifrado` formato `v1.` (X25519 + ChaCha20-Poly1305 IETF, chave = sha256("alfred-v1" | comum | pub_ef | pub_mac)). Formato idêntico ao atual — `alfred/mensagens/nuvem.py::decifrar` não muda.
- Falha do Alfred nunca afeta o webhook do WhatsApp (try/catch silencioso, só `error_log`).
- Página e API do painel só para o dono: e-mail da sessão == `user_email` de `backend/config/jarvis.php`; senão 403.
- Mac autentica com `X-Jarvis-Token` (= `token` de `config/jarvis.php`, ≥ 32 chars, `hash_equals`); errado → 404 vazio.
- Online = último sinal do Mac há < 180 s. Mac manda sinal a cada 60 s.
- Tabelas com prefixo `alfred_`; migração por `schemaOnce($pdo, 'alfred_v1', …)`.
- SQL do serviço precisa rodar em PostgreSQL **e** SQLite (testes): nada de `::`, `ILIKE`, `NOW()`; usar `LIMIT n OFFSET m` nessa ordem; datas em segundos Unix passados por parâmetro.
- `backend/config/alfred.php` = `return ['chave_publica_mac' => '<base64 32 bytes>'];` (não versionado; já está no `.gitignore` e na exceção do `publicar.sh`).
- Envio de resposta aprovada no painel: sempre `estado = 'aprovado'` e o Mac envia (sem envio direto do servidor — o `WhatsappService` só envia com prefixo de robô).
- **Banco local = produção** (`config/database.php` aponta para a KingHost). Não rodar `php -S` contra ele antes do Task 8; testes usam SQLite em memória.
- Nenhum commit/publicação sem o ok do Ryan (Task 8).

## Review Focus

1. Evolution reenviando a mesma mensagem → não duplica (`ON CONFLICT (canal, msg_id) DO NOTHING`). Teste no Task 1.
2. `config/alfred.php` ausente ou chave inválida → webhook do Barão segue normal, nada é gravado. Teste no Task 1 + Task 4.
3. Usuário do Barão que não é o dono abre `alfred_painel.php` → 403, nenhum dado. Teste no Task 3.
4. Mac fora do ar há horas → dashboard mostra "offline há 3 h", não "verificando…" eterno. Teste no Task 1 (`saude`) e conferência manual no Task 6.
5. Painel decide um item que o Mac está atualizando → decisão do Ryan não é sobrescrita (`publicarItens` só mexe em `estado = 'aberto'`). Teste no Task 1.

---

## Arquivos

| Arquivo | Responsabilidade |
|---|---|
| `backend/services/AlfredService.php` (novo) | Migração, cifra, webhook→entrada, API do Mac, API do painel, faxina |
| `backend/api/alfred.php` (novo) | Rota do Mac → `AlfredService` |
| `backend/api/alfred_painel.php` (novo) | Rota do navegador (dono) → `AlfredService` |
| `backend/api/whatsapp_webhook.php` | Troca o `curl` de repasse por `AlfredService::guardarDoWebhook` |
| `views/pages/alfred.php` (novo) | Página com abas Mensagens / Ao vivo |
| `views/home.php` | Item "Alfred" na sidebar |
| `views/pages/dashboard.php` | Linha `cx-alfred` em Conexões |
| `tests/alfred_service_test.php` (novo) | Testes do serviço em SQLite |
| `alfred/alfred/mensagens/nuvem.py` | URL/token/cabeçalho do Barão |
| `alfred/main.py` | Thread de sinal de vida |
| `alfred/configurar_alfred.py`, `.env.example` | Só chave do Mac + `config/alfred.php`; sai `ALFRED_URL` |
| `alfred/tests/test_cifra.py` (novo) | PHP cifra → Python decifra |

---

### Task 1: AlfredService

**Files:**
- Create: `backend/services/AlfredService.php`
- Test: `tests/alfred_service_test.php`

**Interfaces:**
- Produces (todas públicas):
  - `__construct(PDO $pdo, ?string $chavePublicaMac = null, ?Closure $agora = null)` — `$agora` devolve `int` (padrão `time()`), para testes.
  - `static function doConfig(): self` — usa `getConnection()`, lê `config/alfred.php`, roda `migrar()`.
  - `static function migrar(PDO $pdo): void` — `schemaOnce('alfred_v1')` com o DDL de `alfred/subir_para_kinghost/sql/schema.pgsql.sql`, tabelas renomeadas `alfred_entrada|itens|atividade|estado|ao_vivo`, sem `tentativas`.
  - `cifrarParaMac(string $texto): string` — porte de `cifrar_para_mac`; lança `RuntimeException` sem chave válida.
  - `guardarDoWebhook(array $evt): int` — porte de `api/evolution.php` (filtros, `extrair_texto`, TTL 72 h); devolve quantas gravou; 0 sem chave.
  - Mac: `buscar(int $limite): array`, `confirmar(array $ids): int`, `publicarItens(array $itens): int`, `decisoes(): array`, `resultado(string $chave, bool $ok, string $erro): void`, `status(array $b): void`, `gravarAoVivo(array $eventos): void`, `atividade(array $linhas): void` — portes 1:1 de `api/mac.php`. `status` também guarda `estado` (aguardando/ouvindo/…, ≤ 20 chars), `ciclo_ligado` e `ao_vivo_ligado` (bool).
  - Painel: `resumo(): array` (como `painel.php?acao=resumo`, sem `envio_direto`), `aoVivo(int $desde): array`, `decidir(int $id, string $decisao, array $b): array` (lança `DomainException` com `getCode()` = HTTP 400/404/409), `saude(): array` → `['online'=>bool,'visto_ha_s'=>?int,'versao'=>string,'estado'=>string,'ciclo'=>bool,'ao_vivo'=>bool]`.
  - `faxina(): void` — chamada no fim de `guardarDoWebhook` e em cada chamada do Mac.

- [ ] **Step 1: Escrever `tests/alfred_service_test.php`** — script PHP puro (sem PHPUnit): função `ok($cond, $nome)`, cria PDO SQLite `:memory:` com as 5 tabelas em DDL SQLite equivalente (`INTEGER PRIMARY KEY AUTOINCREMENT`), gera par com `sodium_crypto_box_keypair()`, relógio fixo `fn() => 1_800_000_000`. Casos:
  - `guardarDoWebhook` com evento `messages.upsert` de texto "oi" → 1; mesmo evento de novo → 0; `buscar(10)[0]['cifrado']` começa com `v1.` e não contém `oi`; abrir com `sodium_crypto_aead_chacha20poly1305_ietf_decrypt` dá JSON com `texto = "oi"`.
  - `status@broadcast`, `@newsletter`, `reactionMessage` → 0.
  - Serviço sem chave → `guardarDoWebhook` devolve 0, sem exceção.
  - `publicarItens([chave k1, pilha voce])` → 1; `decidir(id, 'lido', [])` → estado `lido`; `publicarItens([k1, resumo novo])` → 0 e resumo antigo mantido.
  - `decidir(id, 'enviar', ['texto'=>''])` → `DomainException` código 400; id inexistente → 404; `enviar` em item já `lido` → 409; `enviar` com texto → `estado = 'aprovado'` e `decisoes()` devolve o item uma vez, segunda chamada vazia.
  - `saude()` sem status → `online=false, visto_ha_s=null`; após `status([...])` com relógio +100 s → `online=true`; +200 s → `online=false, visto_ha_s=200`.
  - `faxina()` com 1005 linhas em `alfred_ao_vivo` → sobram 1000.
  - Saída: uma linha por caso + `exit(1)` se algum falhar.

- [ ] **Step 2: Rodar e ver falhar** — `php tests/alfred_service_test.php` → erro "Class AlfredService not found".

- [ ] **Step 3: Implementar `AlfredService`** — portar a lógica dos arquivos citados trocando `db()/agora()/cfg()` pelos membros; `limpar_texto` vira `private static function limpar($v, int $max): string`; `estado_salvar/estado_ler` viram privados. O serviço **não** faz `require` de `config/database.php` no construtor (só `doConfig()`), para o teste rodar sem banco.

- [ ] **Step 4: Rodar e ver passar** — `php tests/alfred_service_test.php` → todas as linhas `ok`, exit 0. Também `php -l backend/services/AlfredService.php`.

- [ ] **Step 5: Teste cruzado PHP→Python** — `alfred/tests/test_cifra.py` (unittest): gera par com `nuvem.gerar_par()`, roda `php -r` que faz `require AlfredService.php` e imprime `(new AlfredService(new PDO('sqlite::memory:'), $pub))->cifrarParaMac('{"texto":"olá"}')`, e confere `nuvem.decifrar(saida, sk)["texto"] == "olá"`. Rodar: `.venv/bin/python -m unittest tests/test_cifra.py` → OK.

### Task 2: Endpoint do Mac `backend/api/alfred.php`

**Files:** Create `backend/api/alfred.php`

**Interfaces:**
- Consumes: `AlfredService::doConfig()` e métodos do Mac (Task 1).
- Produces: `GET|POST /backend/api/alfred.php?acao=<buscar|confirmar|itens|decisoes|resultado|status|atividade|ao_vivo>`, cabeçalho `X-Jarvis-Token`. Respostas no **formato atual do painel** (`{"ok":true, "mensagens":[…]}` etc.), não `jsonResponse`, para o `nuvem.py` não mudar o parsing.

- [ ] **Step 1:** Implementar: autenticação copiada de `jarvis.php` (404 vazio), checagem de método por ação (GET: buscar, decisoes; POST: resto), `json_decode` do corpo, `faxina()`, ação desconhecida → 404 `{"erro":"ação desconhecida"}`.
- [ ] **Step 2:** `php -l backend/api/alfred.php` → "No syntax errors".
- [ ] **Step 3:** O 404 sem token é conferido em produção no Task 8, Step 3 (rodar local tocaria o banco de produção).

### Task 3: Endpoint do painel `backend/api/alfred_painel.php`

**Files:** Create `backend/api/alfred_painel.php`; Modify `backend/utils/auth.php`, `tests/alfred_service_test.php`

**Interfaces:**
- Consumes: `requireAuthenticatedUserId()`, `UserModel`, `AlfredService` (Task 1).
- Produces: `GET ?acao=resumo|ao_vivo&desde=N|saude`, `POST ?acao=decidir {id, decisao, texto?, pilha?}`, via `jsonResponse(true, 'ok', $dados)`. Não dono → `jsonResponse(false, 'Só o dono vê o Alfred.', [], 403)`. `DomainException` → `jsonResponse(false, msg, [], code)`. POST exige `Content-Type: application/json`.
- Produces também `function alfredEhDono(string $userId): bool` em `backend/utils/auth.php` (compara e-mail do usuário com `user_email` de `config/jarvis.php`, case-insensitive; config ausente → false).

- [ ] **Step 1:** Acrescentar ao teste: `alfredEhDono` precisa de banco — em vez disso, extrair a comparação pura `alfredDonoPorEmail(string $email, ?array $cfgJarvis): bool` e testar: igual → true; maiúsculas diferentes → true; `null` cfg → false; e-mail diferente → false.
- [ ] **Step 2:** Rodar teste → falha (função não existe). Implementar em `auth.php`. Rodar → passa.
- [ ] **Step 3:** Implementar `alfred_painel.php`. `php -l` → OK.

### Task 4: Webhook do WhatsApp

**Files:** Modify `backend/api/whatsapp_webhook.php:40-60`

- [ ] **Step 1:** Trocar o bloco `curl` por: se `messages.upsert`, `try { AlfredService::doConfig()->guardarDoWebhook($evt); } catch (\Throwable $e) { error_log('[alfred] ' . $e->getMessage()); }`. Comentário de 1 linha explicando.
- [ ] **Step 2:** `php -l` → OK. Conferir que o resto do arquivo segue idêntico (`git diff` só nesse bloco).

### Task 5: Página Alfred + menu

**Files:** Create `views/pages/alfred.php`; Modify `views/home.php` (sidebar, após WhatsApp)

**Interfaces:** Consumes `alfred_painel.php` (Task 3).

- [ ] **Step 1:** Página no padrão de `views/pages/whatsapp.php` (mesmo `<head>`, `app.css`, `app-runtime.js`, `_apiBase()`), estilos inline prefixados `.af-`. Conteúdo:
  - Topo: bolinha + "Alfred online · visto há 20 s · v1.x" (de `resumo.mac`).
  - Abas `Mensagens` / `Ao vivo` (botões com `aria-pressed`).
  - Mensagens: sub-abas Para você / Prontas / De lado / Resolvidos com contador; cartão por item com remetente, resumo, rascunho editável (textarea) e botões conforme `alfred/subir_para_kinghost/painel/app.js` (enviar, mover, lido, descartar, reabrir). 403 → mensagem "Só o dono vê o Alfred."
  - Ao vivo: lista cronológica (tipo `voce` à direita, `alfred` à esquerda, `acao`/`info`/`erro` como linha pequena), polling `ao_vivo&desde=<ultimoId>` a cada 2 s só com `document.visibilityState === 'visible'` e a aba ativa; resumo a cada 20 s.
  - Textos com `textContent` (nunca `innerHTML` com dado do servidor).
- [ ] **Step 2:** Item na sidebar: `<a class="sidebar-nav-item" data-page="pages/alfred.php" href="#">` + SVG (monograma "A" simplificado do `icone.svg` antigo, `stroke="currentColor"`) + "Alfred". Sem item no menu mobile (barra já cheia).
- [ ] **Step 3:** `php -l views/pages/alfred.php` → OK. Conferência visual fica no Task 8.

### Task 6: Linha Alfred no dashboard

**Files:** Modify `views/pages/dashboard.php` (HTML ~linha 284, JS após `carregarWhats`)

- [ ] **Step 1:** HTML: `<button type="button" class="cx-linha" id="cx-alfred" onclick="abrirPagina('pages/alfred.php')">` com `cx-alfred-dot`, nome "Alfred", `cx-alfred-st` "verificando…".
- [ ] **Step 2:** `async function carregarAlfred()` no molde de `carregarWhats`: 403 → `hidden = true`; `online` → dot `ok`, texto "online"; senão dot `erro`, texto `visto_ha_s === null ? 'nunca conectou' : 'offline há ' + tempo` (`< 3600` → "N min", `< 86400` → "N h", senão "N dias"). Erro de rede → "não foi possível verificar". Chamar onde `carregarWhats()` é chamado.
- [ ] **Step 3:** `php -l` → OK.

### Task 7: Lado do Mac

**Files:** Modify `alfred/alfred/mensagens/nuvem.py:86-110`, `alfred/main.py`, `alfred/configurar_alfred.py`, `alfred/.env.example`, `alfred/.env` (remover `ALFRED_URL`); Test `alfred/tests/test_nuvem.py`

**Interfaces:**
- `Nuvem.__init__(url=None, token=None, timeout=20)`: `url` padrão = `os.environ["BARAO_URL"].rstrip("/") + "/backend/api/alfred.php"`; `token` padrão = `os.environ.get("BARAO_TOKEN")`. `_chamar` monta `f"{self.url}?{q}"` e manda `X-Jarvis-Token`.
- `main.py`: `def iniciar_sinal_de_vida() -> None` — thread daemon, a cada 60 s `Nuvem(timeout=10).status(versao=ciclo.VERSAO, estado=<estado atual do assistente>, ciclo_ligado=bool, ao_vivo_ligado=bool)`; exceções só em `log.debug` (sem spam no log quando offline). Chamada nos três modos, exceto `--texto`.

- [ ] **Step 1:** `tests/test_nuvem.py`: com `BARAO_URL=https://x.test/` e `BARAO_TOKEN=t`*32, patch `urllib.request.urlopen` capturando o `Request`; `Nuvem().status(versao="1")` → URL `https://x.test/backend/api/alfred.php?acao=status`, cabeçalho `X-jarvis-token` = token, corpo JSON com `versao`.
- [ ] **Step 2:** Rodar `.venv/bin/python -m unittest tests/test_nuvem.py` → FAIL (URL antiga).
- [ ] **Step 3:** Implementar `nuvem.py`; rodar → PASS.
- [ ] **Step 4:** `iniciar_sinal_de_vida` em `main.py`. De onde vem o estado: o callback `ao_mudar_estado` do `Assistente` já existe — guardar o último valor numa variável de módulo.
- [ ] **Step 5:** `configurar_alfred.py`: manter geração/Keychain da chave X25519; escrever só `Barao Finance/backend/config/alfred.php` com `chave_publica_mac`; remover geração do `config.php` do KingHost, tokens `token_mac`/`token_evolution` e textos de "subir para KingHost". `.env.example`: tirar `ALFRED_URL`, comentar que o painel fica no Barão.
- [ ] **Step 6:** `.venv/bin/python -c "import main"` não serve (efeitos colaterais) → `.venv/bin/python -m py_compile main.py configurar_alfred.py alfred/mensagens/nuvem.py` → sem saída.

### Task 8: Conferência ponta a ponta, commit e publicação (com o Ryan)

- [ ] **Step 1:** Rodar todos os testes: `php tests/alfred_service_test.php` e `.venv/bin/python -m unittest discover -s tests` → tudo OK.
- [ ] **Step 2:** Mostrar o diff ao Ryan e pedir ok para: commit no Barão, `./publicar.sh`, e rodar `configurar_alfred.py` (gera `config/alfred.php`) + subir esse config pelo FTP manualmente (não vai pelo `publicar.sh`).
- [ ] **Step 3:** Após publicar: `curl -s -o /dev/null -w '%{http_code}' -X POST https://baraofinance.elinka.com.br/backend/api/alfred.php?acao=status` → `404`; reiniciar o Alfred no Mac; em ≤ 60 s o dashboard mostra "Alfred · online"; abrir a página Alfred, ver estado; ligar `ALFRED_AO_VIVO=ligado`, falar com o Alfred e ver a fala na aba Ao vivo.
- [ ] **Step 4:** Com ok do Ryan: apagar `alfred/subir_para_kinghost/` e atualizar `alfred/README.md` (seção painel → "página Alfred no Barão").
