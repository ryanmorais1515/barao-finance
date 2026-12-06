# Memória do Alfred no banco + cérebro do Obsidian — design

Data: 2026-12-06 · Projeto 1 de 2 (o 2 é a tela estilo HUD no monitor + resumo no celular, que mostra o que este
projeto produz).

## Intenção

Hoje o que o Alfred sabe sobre o Ryan (memórias, regras, nome, rotina, atalhos, aprendizado) vive só em arquivos
JSON no Mac (`alfred/dados/`). O segundo cérebro do Ryan no Obsidian (`~/Projetos/cérebro`, 96 notas, ~600 KB,
sem git) também só existe no Mac. Se o Mac morrer, tudo some. E nada disso pode ser visto ou corrigido de fora
do Mac.

O Ryan quer:
1. Que essas preferências e memórias morem no **banco do Barão** (fonte principal), editáveis pelo celular/monitor.
2. Que o Alfred **consulte** o Obsidian para responder e **escreva** nele quando aprender algo.
3. Que o cofre do Obsidian tenha **backup** no Alfred (banco do Barão).
4. Que tudo isso gere eventos que a tela do projeto 2 vai mostrar ("o Alfred trabalhando").

## Metas

1. **Documentos do Alfred no banco.** `memoria`, `regras`, `identidade`, `rotina`, `atalhos`, `sugestoes` passam a ter
   o banco do Barão como fonte principal; o Mac mantém os mesmos arquivos JSON como cópia local.
2. **Edição de fora do Mac.** API do painel para listar e apagar/editar memórias e regras (a interface vem no projeto 2).
   O Alfred segue a mudança em até ~60 s.
3. **Consultar o Obsidian.** Ação nova `consultar_cerebro(pergunta)`: usa `brain recall` do próprio cofre e lê as
   notas encontradas antes de responder. Funciona sem internet.
4. **Escrever no Obsidian.** Ação nova `anotar_no_cerebro(...)` seguindo o `99 Sistema/PROTOCOLO.md` do cofre
   (pasta e frontmatter por tipo; atualiza nota existente em vez de duplicar).
5. **Nota pessoal gerada.** `00 Início/Alfred — Pessoal.md`, reescrita a partir das memórias e regras sempre que
   mudam. Fica em `00 Início` porque o `brain` não busca nessa pasta: fatos pessoais não vazam para as sessões de
   programação (Claude Code/Codex), que é o motivo combinado com o Ryan. Nunca escrever fatos pessoais em
   `Preferências Globais.md`.
6. **Backup do cofre.** O Mac envia ao banco as notas e anexos que mudaram; `restaurar_cerebro.py` recria o cofre.
7. **Eventos para a tela.** Novos tipos no "Ao vivo": memória salva/apagada, regra criada, nota consultada, nota
   escrita, pedido do celular recebido/respondido, e cada ação executada (passo a passo).

## Não metas

- A interface (HUD no monitor e resumo no celular) — projeto 2.
- Mudar o cérebro (Claude), a voz ou as ações existentes além do necessário para ler/gravar pela nova camada.
- Sincronizar edições do Obsidian feitas fora do Mac de volta para o cofre (o banco é backup do cofre, não fonte).
- Busca nas notas pelo servidor (a consulta é no Mac).

## Anti-metas (falha mesmo funcionando)

- Perder uma memória/regra gravada sem internet (tem que subir quando a internet voltar).
- Uma edição feita no celular ser desfeita pelo Mac (ou vice-versa) por gravação concorrente.
- Apagar nota no Obsidian apagar o backup na hora.
- Escrever fatos pessoais em `Preferências Globais.md` ou estragar notas existentes do cofre.
- Falha do banco/rede travar ou atrasar a resposta do Alfred por voz.
- Outro usuário do Barão ver qualquer um desses dados.

## Restrições

- Barão: PHP 8 + PostgreSQL (produção) / SQLite (testes), `schemaOnce()`, `jsonResponse()`, padrões já usados em
  `AlfredService` (migrações `alfred_v1`, `alfred_v2`). Deploy por `publicar.sh`.
- Mac: Python 3.12, stdlib + o que já está em `requirements.txt`. API do Mac = `backend/api/alfred.php` com
  `X-Jarvis-Token` (classe `Nuvem`). Painel = `alfred_painel.php`, só o dono.
- Cofre: motor `99 Sistema/bin/brain` (Node, já instalado). `brain recall "<termos>"` e `brain index`.
- Dados em texto normal no banco, protegidos pelo login do dono (decidido pelo Ryan). O texto de mensagens do
  WhatsApp continua cifrado como hoje.

## Abordagens consideradas

- **Banco como fonte principal + cópia local no Mac** — escolhida pelo Ryan. Edita de qualquer lugar; o Mac
  funciona sem internet.
- Banco como espelho só de leitura — mais simples, mas não deixa corrigir memória pelo celular. Descartada.
- Cifrar memórias e notas como as mensagens — o celular não conseguiria ler sem a chave do Mac. Descartada pelo Ryan.

Como guardar (minha escolha): **documento por chave com versão**, não uma tabela por tipo. Cada arquivo JSON de
hoje vira uma linha `(chave, conteúdo JSON, versão)`. Mantém os módulos do Alfred quase iguais (trocam o
`_ler/_gravar` de arquivo por uma camada de sincronia) e serve para todos os seis documentos. Alternativa
descartada: tabelas normalizadas por tipo (mais SQL e mais código no Mac, sem ganho para o uso de uma pessoa).

## Desenho

### Banco (Barão) — migração `alfred_v3`
- `alfred_documentos (chave TEXT PK, conteudo TEXT /* JSON */, versao INT, atualizado_em INT, origem TEXT /* mac|painel */)`.
- `alfred_cerebro (caminho TEXT PK, conteudo TEXT, binario BOOL /* conteúdo em base64 */, hash TEXT, tamanho INT,
  atualizado_em INT, apagado_em INT NULL)`.
- Faxina: notas com `apagado_em` há mais de 30 dias são removidas de vez.

### Sincronia dos documentos
- **Versão por documento.** Toda gravação manda a `versao` em que se baseou; o servidor só aceita se for a atual
  (incrementa e devolve a nova). Se não for, responde conflito com o conteúdo atual.
- **Mac grava por "alteração", não por conteúdo.** Os módulos passam uma função (ex.: "acrescenta este fato",
  "remove fatos que contêm X") para `sincronia.alterar(chave, fn)`. Em conflito, o Mac pega o atual e reaplica a
  mesma função — assim edição do celular e gravação do Mac nunca se apagam.
- **Sem internet:** a alteração vale na hora no arquivo local e entra numa fila em disco
  (`dados/sincronia_pendente.jsonl`); a fila é reenviada (reaplicando as funções descritas como operações) quando a
  rede volta. As operações precisam ser serializáveis: `acrescentar`, `remover_contendo`, `substituir_tudo` (para
  documentos pequenos como `identidade`/`rotina`), `remover_indice`, `editar_indice`.
- **Leitura:** o Mac baixa o que mudou (`GET ?acao=documentos&desde=<maior versão conhecida>` ou por chave) ao
  iniciar e a cada 60 s, regrava os JSON locais. Os módulos continuam lendo os JSON locais (rápido, sem rede).
- **Primeira vez:** se o banco não tem o documento, o Mac sobe o arquivo local como versão 1 (migração automática).
- Painel edita pelo servidor com as mesmas operações (`remover_indice`, `editar_indice`) e a mesma checagem de versão.
- **O painel só edita `memoria` e `regras`** (apagar/editar item) **e apaga `atalhos`** (operação `remover_chave` por
  nome). Esses são os únicos documentos com operações que se combinam com segurança. `identidade`, `rotina` e
  `sugestoes` são só leitura no painel; o Mac grava esses com `substituir_tudo` e, como só ele escreve neles,
  conflito não acontece (última gravação vale).

### API
- Mac (`alfred.php`): `GET documentos`, `POST documento {chave, versao_base, operacao, ...}`,
  `GET cerebro_hashes` (caminho → hash), `POST cerebro {arquivos:[{caminho, conteudo, binario, hash}], apagados:[...]}`
  em lotes de até ~2 MB, `GET cerebro_baixar` (para restaurar, paginado).
- Painel (`alfred_painel.php`, só o dono): `GET memoria` (memórias + regras + identidade + atalhos, com versão),
  `POST memoria_editar {chave, versao_base, operacao, indice, texto}`. Conflito → 409 com o atual.

### Obsidian no Mac
- Caminho do cofre em `.env`: `ALFRED_CEREBRO=~/Projetos/cérebro` (padrão esse). Sem cofre → ações respondem que o
  cérebro não está configurado; nada quebra.
- `consultar_cerebro(pergunta)`: busca própria em Python sobre os `.md` do cofre (pontua título, `resumo`, `tags` e
  corpo; mesmas pastas que o `brain` ignora, menos a nota pessoal do Alfred), pega as até 3 notas mais relevantes e
  devolve ao Claude título + caminho + texto (máx. ~6000 caracteres no total). **Não alterar `brain.mjs`**: ele vem
  de um pacote (`99 Sistema/anexos/*.tgz`) e uma edição local se perderia na próxima atualização; e o `recall` dele
  devolve texto para humanos, ordenado pelo projeto da pasta atual.
- `anotar_no_cerebro(tipo, titulo, conteudo, projeto=None)`: tipos `decisao|padrao|erro|snippet|stack|sessao|nota`,
  pasta e frontmatter conforme o PROTOCOLO (`tipo`, `titulo`, `projetos`, `tags`, `resumo`, `criado`, `atualizado`).
  Se a nota já existe, acrescenta uma seção `## Atualização AAAA-MM-DD` e atualiza `atualizado`; nunca reescreve o
  corpo existente. Tipo `nota` (anotação solta) vai para `02 Projetos/<projeto>.md` (linha em `## Histórico`) se
  houver projeto; senão, para a nota do dia do Alfred `03 Sessões/AAAA-MM/AAAA-MM-DD - Alfred.md`
  (`tipo: sessao`, `fonte: alfred`, `sessao_id: alfred-AAAA-MM-DD`: uma por dia, cada anotação vira um item com a
  hora). Depois roda `brain index`.
- Nota pessoal: `07 Preferências/Alfred — Pessoal.md` (tipo `preferencia`), gerada a partir de `memoria` e `regras`
  toda vez que um dos dois muda (local ou vindo do banco). Cabeçalho avisa que é gerada pelo Alfred.
- Backup: a cada 5 min (e ao iniciar), varre o cofre (ignora `.obsidian/workspace*`, `.git`, `.trash`, arquivos
  > 5 MB), compara hash com `cerebro_hashes`, sobe o que mudou e marca como apagado o que sumiu.
- `restaurar_cerebro.py [destino]`: baixa tudo que não está apagado e recria as pastas e arquivos (recusa escrever
  por cima de um cofre existente sem `--sobrescrever`).

### Eventos (Ao vivo)
Linhas de log novas, lidas pelo `Transmissor` já existente:
`Memória: salva|apagada — <texto curto>`, `Regra: criada — ...`, `Cérebro: consultou <título>`,
`Cérebro: escreveu <caminho>`, `Pedido do celular: <texto>`, `Ação: <nome> (passo i)`. O total de passos só é
conhecido nos atalhos (`passo i/n`); nas ações decididas pelo Claude vai só o número do passo dentro do pedido.
Novos tipos no `alfred_ao_vivo`: `memoria`, `regra`, `cerebro`, `pedido`. Ações continuam só com o nome (nunca
argumentos com conteúdo de mensagem). Pedido do celular passa a aparecer no Ao vivo (muda a decisão do projeto
anterior: a tela do projeto 2 precisa mostrar).

## Decisões minhas (para o Ryan conferir)
- Documento por chave com versão (acima), em vez de tabela por tipo.
- `historico_uso.jsonl` e `melhorias.md` ficam só no Mac, mas entram no backup como arquivos (mesma tabela
  `alfred_cerebro`, caminho `_alfred/…`). São grandes e só o Mac usa.
- Sincronia a cada 60 s; backup do cofre a cada 5 min; anexos até 5 MB.
- Notas apagadas somem do backup após 30 dias.
- Consulta ao cofre só no Mac (pedido pelo celular também é respondido pelo Mac, então funciona igual).
- Nota pessoal em `00 Início` (fora da busca do `brain`), busca própria em Python, nota do dia do Alfred em
  `03 Sessões`, painel edita só memória/regras/atalhos.

## Fica para quem constrói
- Nomes exatos de funções e módulos (`alfred/sincronia.py`, `alfred/cerebro_obsidian.py` sugeridos).
- Texto das respostas e das linhas de log.
- Paginação/tamanho exato dos lotes de upload.

## Como conferir
1. Testes PHP (SQLite) da sincronia: conflito de versão, operações, faxina de apagados.
2. Testes Python: `alterar` com conflito reaplica a operação; sem rede grava local e enfileira; fila reenvia.
3. Real: apagar uma memória pela API do painel → em até 60 s some do `memoria.json` do Mac e da nota pessoal.
4. "Alfred, o que eu decidi sobre X?" responde com base numa nota do cofre.
5. "Alfred, anota que decidi Y no projeto Barão" → nota em `05 Decisões/` com frontmatter do protocolo.
6. `restaurar_cerebro.py /tmp/teste` recria o cofre igual ao original (diff vazio, fora os ignorados).
