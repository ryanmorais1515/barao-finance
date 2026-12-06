# Memória do Alfred no banco + cérebro do Obsidian — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Memórias/regras/preferências do Alfred com o banco do Barão como fonte principal (cópia local no Mac), Alfred consultando e escrevendo no cofre do Obsidian, backup do cofre no banco, e eventos novos no Ao vivo.

**Architecture:** Barão guarda documentos JSON versionados (`alfred_documentos`) e arquivos do cofre (`alfred_cerebro`). No Mac, `alfred/sincronia.py` aplica operações serializáveis no JSON local na hora, envia ao servidor com a versão base e reaplica em conflito; fila em disco quando sem rede. `alfred/cerebro_obsidian.py` busca, escreve, gera a nota pessoal e faz o backup.

**Tech Stack:** PHP 8 + PostgreSQL/SQLite, Python 3.12 stdlib (+ libs já em `requirements.txt`).

**Spec:** `docs/superpowers/specs/2026-12-06-alfred-memoria-no-banco-design.md`

Caminhos: **B** = `/Users/ryan/Projetos/Pessoal/Barao Finance`, **A** = `/Users/ryan/Projetos/Pessoal/alfred`, **C** = cofre `~/Projetos/cérebro`.
Testes: B → `php tests/alfred_service_test.php` (imprime `todos ok`); A → `.venv/bin/python -m unittest discover -s tests -t .` (`OK`).

## Global Constraints
- Documentos sincronizados: `memoria`, `regras`, `identidade`, `rotina`, `atalhos`, `sugestoes` (mesmos nomes dos JSON em `A/dados/`).
- Operações: `acrescentar {item}`, `remover_contendo {campo, trecho}` (case-insensitive), `remover_indice {indice}`, `editar_indice {indice, campo, texto}`, `remover_chave {campo, valor}`, `substituir_tudo {conteudo}`.
- Painel edita só `memoria`/`regras` (`remover_indice`, `editar_indice`) e `atalhos` (`remover_chave` campo `nome`); demais → 400.
- Gravação aceita só se `versao_base` == versão atual; senão conflito com o atual. Documento inexistente tem versão 0.
- Sincronia a cada 60 s; backup do cofre a cada 5 min e ao iniciar; arquivos > 5 MB ignorados; lote de upload ≤ 1 MB.
- Backup ignora: `.obsidian/workspace*`, `.git/`, `.trash/`, `99 Sistema/.estado*`, `.DS_Store`. Inclui `_alfred/historico_uso.jsonl` e `_alfred/melhorias.md` (de `A/dados/`).
- Apagados no cofre: `apagado_em` preenchido; removidos de vez após 30 dias.
- Nota pessoal: `C/00 Início/Alfred — Pessoal.md`. Nunca escrever em `07 Preferências/Preferências Globais.md`. Não alterar `brain.mjs`.
- Nota do dia: `C/03 Sessões/AAAA-MM/AAAA-MM-DD - Alfred.md`, frontmatter `tipo: sessao`, `fonte: alfred`, `sessao_id: alfred-AAAA-MM-DD`.
- Pastas por tipo (PROTOCOLO): `decisao`→`05 Decisões`, `padrao`→`04 Padrões`, `stack`→`06 Stack`, `erro`→`08 Erros e Soluções`, `snippet`→`09 Snippets`.
- Ao vivo: tipos novos `memoria`, `regra`, `cerebro`, `pedido`. Ações só com nome + passo, nunca argumentos.
- Falha de rede/banco nunca bloqueia nem atrasa a resposta por voz (tudo de rede em thread ou com fila).

## Review Focus
1. Celular apaga memória enquanto o Mac grava outra → as duas mudanças sobrevivem. Teste Task 3 (conflito reaplica).
2. Mac sem internet grava memória e é reiniciado antes da rede voltar → a memória sobe depois. Teste Task 3 (fila em disco).
3. Primeira execução com banco vazio → JSON local sobe como versão 1, nada se perde; banco com versão mais nova → local é substituído. Teste Task 3.
4. Anotar no cofre numa nota que já existe → corpo antigo intacto, só seção nova. Teste Task 4.
5. Arquivo apagado no cofre → backup ainda o devolve por 30 dias; `restaurar` não o recria. Teste Task 2 e Task 4.

---

### Task 1: Documentos versionados no Barão
**Files:** Modify `B/backend/services/AlfredService.php`, `B/backend/api/alfred.php`, `B/backend/api/alfred_painel.php`, `B/tests/alfred_service_test.php`

**Interfaces (produz):**
- `AlfredService::documentos(int $desde = 0): array` → `[{chave, versao, conteudo(array), atualizado_em}]` dos documentos com `atualizado_em > $desde` (timestamp; o Mac usa 0 — são só 6 documentos pequenos).
- `AlfredService::gravarDocumento(string $chave, int $versaoBase, array $op, string $origem): array` → `['ok'=>true,'versao'=>n,'conteudo'=>[...]]` ou `['ok'=>false,'conflito'=>true,'versao'=>atual,'conteudo'=>[...]]`. Chave fora da lista ou operação inválida → `DomainException` código 400.
- `AlfredService::memoria(): array` → `['memoria'=>{versao,conteudo},'regras'=>…,'atalhos'=>…,'identidade'=>…,'rotina'=>…]`.
- `AlfredService::editarMemoria(array $b): array` — valida a regra do painel (Global Constraints) e chama `gravarDocumento(..., 'painel')`; conflito → `DomainException` 409.
- Rotas Mac: `GET ?acao=documentos&desde=<int>` → `{ok, documentos}`; `POST ?acao=documento {chave, versao_base, op}` → resultado de `gravarDocumento` (conflito em 200 com `conflito:true`).
- Rotas painel: `GET ?acao=memoria`, `POST ?acao=memoria_editar {chave, versao_base, op}`.

- [ ] **Teste (RED)** em `alfred_service_test.php` (tabela `alfred_documentos` no DDL SQLite: `chave TEXT PRIMARY KEY, conteudo TEXT NOT NULL, versao INTEGER NOT NULL, atualizado_em INTEGER NOT NULL, origem TEXT NOT NULL`):
  - `gravarDocumento('memoria', 0, ['op'=>'substituir_tudo','conteudo'=>[['fato'=>'a']]], 'mac')` → `versao` 1.
  - de novo com base 0 → `conflito` true, `versao` 1, `conteudo` `[['fato'=>'a']]`.
  - base 1 `acrescentar` `['fato'=>'b']` → versao 2, 2 itens; `remover_contendo` campo `fato` trecho `A` → só `b`.
  - `editar_indice 0 campo fato texto 'c'` → `[['fato'=>'c']]`; `remover_indice 5` → `DomainException` 400.
  - `gravarDocumento('senhas', …)` → 400; `remover_chave` em `atalhos` por `nome`.
  - `editarMemoria(['chave'=>'identidade',…])` → 400; `editarMemoria` com base velha → 409.
  - `documentos(0)` devolve as 2 chaves gravadas com `conteudo` como array; `documentos(agora)` → vazio.
- [ ] Rodar → falha (método não existe).
- [ ] Implementar: migração `alfred_v3` em `migrar()` (PG: `conteudo TEXT`, `versao INT`, `atualizado_em BIGINT`); aplicar operação em PHP sobre o array decodificado; `UPDATE … WHERE chave=? AND versao=?` + `rowCount()` (ou `INSERT` para versão 0, tratando chave duplicada como conflito) para ser seguro contra corrida.
- [ ] Rotas nas duas APIs (adicionar às listas `$soGet`/`$soPost`; no painel, POST continua exigindo JSON). `php -l` nos 3 arquivos.
- [ ] Rodar suíte → `todos ok`. Commit `Alfred: documentos versionados (memória, regras, rotina…) no banco`.

### Task 2: Backup do cofre e tipos novos do Ao vivo no Barão
**Files:** Modify `AlfredService.php`, `alfred.php`, `tests/alfred_service_test.php`

**Interfaces (produz):**
- `cerebroHashes(): array` → `{caminho: hash}` só dos não apagados.
- `cerebroGravar(array $arquivos, array $apagados): int` — `arquivos` = `[{caminho, conteudo, binario(bool), hash}]` (upsert, zera `apagado_em`); `apagados` = caminhos → `apagado_em = agora`. Caminho vazio, absoluto ou com `..` → ignorado.
- `cerebroBaixar(int $pagina, int $porPagina = 50): array` → `{arquivos:[{caminho, conteudo, binario}], mais(bool)}` só não apagados, ordenado por caminho.
- `faxina()` também apaga `alfred_cerebro` com `apagado_em < agora - 30 dias`.
- `TIPOS_AO_VIVO` += `memoria`, `regra`, `cerebro`, `pedido`.
- Rotas Mac: `GET cerebro_hashes` → `{ok, hashes}`, `POST cerebro {arquivos, apagados}` → `{ok, gravados}`, `GET cerebro_baixar&pagina=N` → `{ok, arquivos, mais}`.

- [ ] **Teste (RED)** (DDL SQLite `alfred_cerebro`: `caminho TEXT PRIMARY KEY, conteudo TEXT NOT NULL, binario INTEGER NOT NULL, hash TEXT NOT NULL, tamanho INTEGER NOT NULL, atualizado_em INTEGER NOT NULL, apagado_em INTEGER`):
  - grava `a.md` e `../x.md` → `cerebroHashes()` só tem `a.md`.
  - apaga `a.md` → some de `cerebroHashes()` e de `cerebroBaixar(0)`; ainda existe na tabela; relógio +31 dias + `faxina()` → linha removida.
  - regrava `a.md` depois de apagado → volta (apagado_em nulo).
  - `cerebroBaixar` com 3 arquivos e `porPagina` 2 → página 0 `mais` true, página 1 `mais` false.
  - `gravarAoVivo([{tipo:'memoria',texto:'x'}])` → aparece em `aoVivo(0)`.
- [ ] Rodar → falha. Implementar (migração `alfred_v4`). Rotas. `php -l`. Suíte → `todos ok`. Commit.

### Task 3: Sincronia no Mac
**Files:** Create `A/alfred/sincronia.py`, `A/tests/test_sincronia.py`; Modify `A/alfred/mensagens/nuvem.py`, `A/alfred/memoria.py`, `A/alfred/perfil.py`, `A/alfred/aprendizado.py`, `A/main.py`

**Interfaces:**
- Consome: rotas da Task 1.
- `Nuvem.documentos(desde: int = 0) -> list[dict]`, `Nuvem.gravar_documento(chave: str, versao_base: int, op: dict) -> dict`.
- `alfred.sincronia.aplicar(conteudo, op: dict)` — mesma semântica do PHP (puro, testável).
- `alfred.sincronia.alterar(chave: str, op: dict) -> None` — aplica no JSON local já (sob trava), grava `dados/sincronia_estado.json` (`{chave: versao}`), acrescenta a op em `dados/sincronia_pendente.jsonl` e acorda a thread.
- `alfred.sincronia.enviar_pendentes(nuvem) -> int` — para cada op na ordem: `gravar_documento`; em conflito, atualiza o local com o `conteudo` do servidor, **reaplica a op** e tenta de novo (até 3x); sucesso remove da fila. Sem rede → para e mantém a fila.
- `alfred.sincronia.puxar(nuvem) -> list[str]` — chaves que mudaram; para cada documento com versão > local e **sem op pendente daquela chave**, regrava o JSON local. Banco sem a chave e JSON local existente → enfileira `substituir_tudo` com o local (primeira vez).
- `alfred.sincronia.ao_mudar(fn)` — callback com a lista de chaves alteradas (usado pela nota pessoal na Task 4).
- `alfred.sincronia.iniciar(intervalo=60)` — thread: `enviar_pendentes` + `puxar`; erros só em log (warning uma vez, info ao recuperar, como `mandar_sinal`).

- [ ] **Testes (RED)** com `PASTA_DADOS` temporária e nuvem falsa em memória que implementa a regra de versão:
  - `aplicar` cobre as 6 operações e índice inválido → `ValueError`.
  - `alterar('memoria', acrescentar)` sem rede (nuvem que lança `ErroServidor`) → JSON local já tem o fato; fila tem 1 linha; nova instância do módulo (recarregar) + nuvem ok → `enviar_pendentes` == 1 e servidor tem o fato.
  - conflito: servidor com versão 2 contendo fato apagado pelo "painel"; Mac com base 1 envia `acrescentar` → servidor final = conteúdo do painel + fato novo.
  - `puxar` com servidor mais novo → JSON local substituído; com op pendente da mesma chave → local não é sobrescrito.
  - primeira vez: servidor vazio, `memoria.json` local com 2 fatos → após `puxar` + `enviar_pendentes`, servidor versão 1 com os 2 fatos.
- [ ] Rodar → falha. Implementar `sincronia.py` + métodos da `Nuvem`.
- [ ] Trocar as gravações dos módulos por `sincronia.alterar` (leituras continuam no JSON local):
  `memoria.salvar_fato` → `acrescentar`; `memoria.esquecer` → `remover_contendo campo fato` (contar antes para o retorno);
  `perfil.adicionar_regra` → `acrescentar`; `perfil.apagar_regras` → `remover_contendo campo regra`;
  `aprendizado.apagar_atalho` → `remover_chave campo nome`; `aprendizado.criar_atalho` → `remover_chave` + `acrescentar`;
  `identidade`, `rotina`, `sugestoes` → `substituir_tudo`. Cada gravação de `memoria`/`regras` loga `Memória: salva — <60 chars>` / `Memória: apagada — …` / `Regra: criada — …` / `Regra: apagada — …`.
- [ ] `main.py`: `sincronia.iniciar()` junto do sinal de vida (menu e sem-menu, uma vez só). Sem `BARAO_URL`/`BARAO_TOKEN` → não inicia, Alfred funciona com o local.
- [ ] Suíte Python → OK (inclui as antigas). Sem commit (pasta A não é git).

### Task 4: Cérebro do Obsidian no Mac
**Files:** Create `A/alfred/cerebro_obsidian.py`, `A/alfred/acoes/cerebro_acoes.py`, `A/restaurar_cerebro.py`, `A/tests/test_cerebro_obsidian.py`; Modify `A/alfred/acoes/__init__.py` (import), `A/alfred/config.py` (`CEREBRO = Path(os.environ.get("ALFRED_CEREBRO", "~/Projetos/cérebro")).expanduser()`), `A/.env.example`, `A/main.py`, `A/README.md`

**Interfaces:**
- Consome: `Nuvem.cerebro_hashes() -> dict`, `Nuvem.cerebro_enviar(arquivos, apagados) -> int`, `Nuvem.cerebro_baixar(pagina) -> dict` (criar na Nuvem; rotas da Task 2); `sincronia.ao_mudar`.
- `buscar(pergunta: str, limite: int = 3, cofre: Path = CEREBRO) -> list[dict]` (`{titulo, caminho, texto}`; pontua termos ≥ 3 letras sem acento: título ×5, `resumo`/`tags` ×3, corpo ×1; ignora `00 Início` exceto a nota pessoal, `01 Índices`, `90 Templates`, `99 Sistema`).
- `anotar(tipo: str, titulo: str, conteudo: str, projeto: str | None = None, cofre=CEREBRO, hoje=None) -> Path`.
- `gerar_nota_pessoal(cofre=CEREBRO) -> Path` (lê `memoria.json` e `regras.json` locais).
- `backup(nuvem, cofre=CEREBRO) -> tuple[int, int]` (enviados, apagados) — lotes ≤ 1 MB; binários em base64 (`binario: true`); hash sha256 do conteúdo bruto.
- `restaurar(nuvem, destino: Path, sobrescrever: bool = False) -> int`.
- Ações: `consultar_cerebro(pergunta)` (devolve as notas formatadas, máx. 6000 chars; loga `Cérebro: consultou <título>` por nota) e `anotar_no_cerebro(tipo, titulo, conteudo, projeto?)` (loga `Cérebro: escreveu <caminho relativo>`; depois `brain index` em segundo plano, timeout 10 s, erro só em log). Sem cofre → "O cérebro do Obsidian não está configurado neste Mac."

- [ ] **Testes (RED)** com cofre temporário (pastas do PROTOCOLO + `99 Sistema/x.md` + `00 Início/Como funciona.md`):
  - `buscar('whatsapp qrcode')` acha a nota com o termo no título antes da que só tem no corpo; nunca devolve `99 Sistema` nem `00 Início/Como funciona.md`; devolve a nota pessoal se casar.
  - `anotar('decisao','Usar fila','texto', 'Barão')` → `05 Decisões/Usar fila.md` com frontmatter (`tipo: decisao`, `titulo`, `projetos: ["[[Barão]]"]`, `criado`, `atualizado`); anotar de novo → corpo original intacto + `## Atualização AAAA-MM-DD`; `atualizado` mudou.
  - `anotar('nota','Lembrete','x')` sem projeto → `03 Sessões/AAAA-MM/AAAA-MM-DD - Alfred.md` com `fonte: alfred`; segunda anotação no mesmo dia → mesma nota, 2 itens.
  - Título com `/` ou `..` → sanitizado, arquivo fica dentro do cofre.
  - `gerar_nota_pessoal` → `00 Início/Alfred — Pessoal.md` com fatos e regras; nada em `07 Preferências/Preferências Globais.md`.
  - `backup` com nuvem falsa: 1ª vez envia tudo exceto ignorados e > 5 MB; 2ª vez 0; editar 1 → 1; apagar 1 → `apagados` 1.
  - `restaurar` em pasta vazia recria os arquivos iguais (bytes); pasta não vazia sem `sobrescrever` → `FileExistsError`.
- [ ] Rodar → falha. Implementar. `sincronia.ao_mudar` chama `gerar_nota_pessoal` quando `memoria` ou `regras` mudam. `main.py`: thread de backup (ao iniciar + 5 min) se houver cofre e Nuvem. `restaurar_cerebro.py [destino] [--sobrescrever]` (padrão destino = `CEREBRO`).
- [ ] `.env.example`: `ALFRED_CEREBRO=~/Projetos/cérebro`. README: seção curta "Cérebro do Obsidian" (consultar, anotar, backup, restaurar).
- [ ] Suíte → OK.

### Task 5: Eventos para a tela
**Files:** Modify `A/alfred/mensagens/ao_vivo.py`, `A/alfred/cerebro.py`, `A/main.py`, `A/tests/test_ao_vivo.py` (criar se não existir)

**Interfaces:** `Transmissor` reconhece: `^Memória: (.+)` → `memoria`, `^Regra: (.+)` → `regra`, `^Cérebro: (.+)` → `cerebro`, `^Pedido do celular: (.+)` → `pedido`, `^Ação: (\w+)(?: \(passo (\d+(?:/\d+)?)\))?` → `acao` com texto `nome` ou `nome · passo i[/n]`.

- [ ] **Testes (RED)**: registro `Ação: abrir_app {'nome': 'Notas'} ` → evento `acao` texto `abrir_app` (sem argumentos); `Ação: abrir_app (passo 2)` → `abrir_app · passo 2`; `Memória: salva — gosta de lo-fi` → tipo `memoria`; `Pedido do celular: que horas são` → `pedido`.
- [ ] `cerebro.py`: contador de passos por pedido; log vira `Ação: <nome> (passo i)`; o log local completo com argumentos passa a ser `debug` (`Ação-args: …`). Atalhos: `(passo i/n)` onde são executados.
- [ ] `main.atender_pedidos`: loga `Pedido do celular: <texto[:120]>` ao pegar e `Alfred: <resposta[:300]>` ao responder (já vira evento `alfred`).
- [ ] Suíte → OK.

### Task 6: Publicar e conferir de verdade
- [ ] Barão: commit do spec + plano junto com as Tasks 1–2 (já commitadas) e `./publicar.sh`.
- [ ] Reiniciar o Alfred (`Sair` no menu e abrir o app; o Ryan abre se o app não estiver rodando). Log mostra sincronia iniciada e backup (`N arquivos enviados`).
- [ ] Conferências reais (via `php` CLI com o serviço ou `curl` na API do Mac com o token do `.env`, sem imprimir o token):
  1. `GET documentos` traz as 6 chaves com o conteúdo atual dos JSON.
  2. Apagar uma memória de teste pelo serviço (`editarMemoria`) → em ≤ 60 s some do `memoria.json` e da nota pessoal. (Criar a memória de teste antes com `memoria.salvar_fato('teste de sincronia — pode apagar')`.)
  3. `cerebro_hashes` tem ~todas as notas do cofre; `restaurar_cerebro.py /tmp/cerebro-teste` + `diff -r` com o cofre → só diferenças nos ignorados.
  4. `consultar_cerebro('alfred')` pelo `--texto` responde com base numa nota.
