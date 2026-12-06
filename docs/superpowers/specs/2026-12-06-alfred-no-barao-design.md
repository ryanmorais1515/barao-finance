# Alfred dentro do Barão Finance — design

Data: 2026-12-06

## Intenção

O Alfred (assistente de voz no Mac, projeto `~/Projetos/Pessoal/alfred`) tem um painel web pronto
(`alfred/subir_para_kinghost/`: abas Mensagens e Ao vivo) que nunca foi publicado, porque depende de
um subdomínio próprio (`alfred.elinka.com.br`, hoje fora do ar) e de um banco separado.
O Barão já está no ar, tem login, PostgreSQL e o webhook do WhatsApp. O objetivo é ter **um site só e
um login só**: o painel do Alfred vira uma página do Barão, e o dashboard do Barão mostra se o Alfred
está bem.

## Metas

1. Menu **Alfred** no Barão (sidebar e, se couber, mobile) abrindo `views/pages/alfred.php` com:
   - **Mensagens**: as 4 pilhas (Para você, Prontas, De lado, Resolvidos) com as ações atuais
     (enviar rascunho, mover, descartar, marcar lido, reabrir).
   - **Ao vivo**: o que o Alfred ouve, entende e fala.
   - Estado do Mac no topo (online/offline, última vez visto, versão, ciclo ligado ou não).
2. Linha **Alfred** no bloco "Conexões" do dashboard, junto de WhatsApp e Bancos, no mesmo padrão
   (`cx-linha` / `cx-dot` / `cx-st`): verde "online" se o Mac mandou sinal nos últimos 3 min; vermelho
   "offline há X" caso contrário; clicar abre a página Alfred.
3. O Mac manda **sinal de vida** a cada ~60 s sempre que o Alfred está rodando, independente de
   `ALFRED_CICLO` e `ALFRED_AO_VIVO`.

## Não metas

- Não mudar o cérebro, a voz nem as ações do Alfred.
- Não mudar `jarvis.php` (perguntas de finanças pelo Alfred continuam iguais).
- Não criar login separado nem um segundo banco.

## Anti-metas (seria falha mesmo funcionando)

- Texto de mensagem do WhatsApp ficar legível no banco do Barão. A cifra para o Mac (X25519 +
  ChaCha20-Poly1305, formato `v1.`) continua: só conversa e hora ficam em claro.
- Falha do Alfred derrubar ou atrasar o webhook do WhatsApp do Barão.
- Outro usuário do Barão (cadastro por convite) ver os dados do Alfred.

## Restrições

- Barão: PHP 8 + PostgreSQL, JS vanilla, páginas em `views/pages/*.php` carregadas pela sidebar
  (`data-page`), migrações via `schemaOnce()` em `backend/utils/schema.php`, respostas via
  `jsonResponse()`, sessão via `requireAuthenticatedUserId()`.
- Deploy por `publicar.sh` (FTP, só o que está commitado; `backend/config/*.php` nunca sobe —
  `alfred.php` e `jarvis.php` já estão na lista de exceções e no `.gitignore`).
- Mac: Python stdlib + `cryptography`; segredos no Keychain ou `.env`.

## Abordagens consideradas

- **A. Migrar tudo para o Barão** (escolhida pelo Ryan): tabelas no banco do Barão, endpoints do
  Barão, página do Barão, um login. Mais trabalho, mas um site só e reaproveita o painel pronto.
- B. Manter `alfred.elinka.com.br` e embutir no Barão: exige subdomínio, segundo banco e segundo
  login, justamente o que travou até agora.
- C. Só status (online/offline + Ao vivo): rápido, mas abandona a triagem de mensagens já feita.

## Desenho

### Banco (Barão)
Migração `schemaOnce($pdo, 'alfred_v1', ...)` cria, a partir de `subir_para_kinghost/sql/schema.pgsql.sql`:
`alfred_entrada`, `alfred_itens`, `alfred_atividade`, `alfred_estado`, `alfred_ao_vivo`.
A tabela `tentativas` não vem (login é o do Barão). Mesmas colunas, índices e faxina (atividade 14 d,
ao vivo 24 h / 1000 linhas, entrada até `expira_em`).

### Backend (Barão)
- `backend/services/AlfredService.php`: o que hoje está em `lib/base.php` (cifrar_para_mac, faxina,
  config) e a lógica de `api/mac.php`, `api/painel.php` e `api/evolution.php`, sobre o PDO do Barão.
- `backend/api/alfred.php` — **lado do Mac**, autenticado por `X-Jarvis-Token` (mesmo token e mesma
  regra de `jarvis.php`: errado → 404). Ações iguais às de hoje: `buscar`, `confirmar`, `itens`,
  `decisoes`, `resultado`, `status`, `atividade`, `ao_vivo`.
- `backend/api/alfred_painel.php` — **lado do navegador**, sessão do Barão, só para o dono
  (e-mail = `user_email` de `config/jarvis.php`; outro usuário → 403). Ações: `resumo`, `ao_vivo`,
  `decidir`, e `saude` (leve, para o dashboard: online, visto_ha_s, versao, ciclo, ao_vivo).
  POST exige o mesmo esquema de proteção que as outras APIs do Barão usam.
- `whatsapp_webhook.php`: troca o `curl` para outro site por uma chamada direta
  `AlfredService::guardarDoWebhook($evt)`, dentro de `try/catch` silencioso.
  Sem `config/alfred.php` com `chave_publica_mac`, não guarda nada.
- Envio de resposta aprovada no painel usa a configuração de WhatsApp que o Barão já tem
  (Evolution em `config/whatsapp.php`), não uma cópia.
- `backend/config/alfred.php` passa a ser `return ['chave_publica_mac' => '...'];`.

### Front (Barão)
- `views/pages/alfred.php` + `js/alfred.js` (ou inline, seguindo o padrão das outras páginas):
  visual do Barão (`app.css`, variáveis de tema, claro/escuro), não o CSS do painel antigo.
  Atualiza o Ao vivo por polling (~2 s só com a aba visível), resumo a cada ~20 s.
- `views/home.php`: item "Alfred" na sidebar (ícone no padrão de `js/icones.js`).
- `views/pages/dashboard.php`: `<button class="cx-linha" id="cx-alfred">` + `fetch alfred_painel.php?acao=saude`.

### Mac (alfred)
- `alfred/mensagens/nuvem.py`: URL padrão `BARAO_URL + /backend/api/alfred.php`, token `BARAO_TOKEN`,
  cabeçalho `X-Jarvis-Token`. A chave privada continua no Keychain (`alfred-chave`).
- `main.py`: thread de sinal de vida a cada 60 s → `status` com versão, estado do assistente
  (aguardando/ouvindo/…), `ciclo` e `ao_vivo` ligados ou não. Falha de rede só gera log.
- `configurar_alfred.py`: passa a gerar só a chave do Mac e `Barao Finance/backend/config/alfred.php`
  (chave pública). Sai a geração do `config/config.php` do KingHost.
- `.env`/`.env.example`: `ALFRED_URL` sai.
- Apagar `subir_para_kinghost/` depois que a página nova estiver no ar e conferida.

## Decisões minhas (para o Ryan conferir)

- Limite "online" = sinal nos últimos 3 min (Mac manda a cada 60 s).
- Página restrita ao dono via `user_email` de `config/jarvis.php`.
- Mesmo token do `jarvis.php` para o Mac, em vez de um token novo.
- Item no menu mobile só se houver espaço; senão fica só na sidebar.

## Fica para quem constrói

- Ícone do menu, textos exatos e layout fino da página.
- Se `AlfredService` vira um arquivo ou dois (serviço + repositório).

## Como conferir

1. Local: `php -S localhost:8000` no Barão, abrir Alfred no menu, ver estado offline.
2. Rodar o Alfred no Mac apontando para o servidor local → linha do dashboard fica verde em até 60 s.
3. `ALFRED_AO_VIVO=ligado` → falas aparecem na aba Ao vivo.
4. Mensagem de teste no WhatsApp com `ALFRED_CICLO=ligado` → aparece triada nas pilhas; o banco só
   tem `cifrado` para ela.
5. Usuário não-dono recebe 403 em `alfred_painel.php`.
