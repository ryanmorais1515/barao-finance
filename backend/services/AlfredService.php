<?php
/**
 * Alfred (assistente de voz no Mac do Ryan) dentro do Barão.
 *
 * - Webhook do WhatsApp → alfred_entrada, cifrado para a chave pública do Mac (só conversa e hora em claro).
 * - API do Mac (/backend/api/alfred.php): busca mensagens, publica a triagem, recebe decisões, sinal de vida, ao vivo.
 * - API do painel (/backend/api/alfred_painel.php): resumo, ao vivo, decisões e saúde para o dashboard.
 *
 * Todo SQL aqui roda em PostgreSQL e em SQLite (testes): datas em segundos Unix passadas por parâmetro.
 */

class AlfredService
{
    public const ONLINE_SEGUNDOS = 180;   // o Mac manda sinal a cada 60 s
    public const PEDIDO_EXPIRA = 120;     // pedido do celular sem resposta vira erro (conta de quando o Mac pegou)
    public const FILA_EXPIRA = 12 * 3600; // pedido feito com o Mac offline espera até 12 h; depois não roda mais
    public const VIGIA_SEGUNDOS = 180;    // o vigia do Mac (launchd) chama a cada 60 s enquanto o Mac está acordado
    private const SEM_MAC = 'O Mac não voltou em 12 h: o pedido não foi executado.';
    private const SEM_RESPOSTA = 'O Alfred não respondeu a tempo.';
    private const TTL_ENTRADA = 72 * 3600;
    private const PILHAS = ['voce', 'rascunho', 'ignorar'];
    public const DOCUMENTOS = ['memoria', 'regras', 'identidade', 'rotina', 'atalhos', 'sugestoes', 'receitas', 'correcoes'];
    public const REGIOES_MEMORIA = ['pessoas', 'preferencias', 'geral'];
    private const TIPOS_AO_VIVO = ['estado', 'voz', 'chamado', 'voce', 'alfred', 'acao', 'ignorado', 'info', 'erro',
                                   'memoria', 'regra', 'cerebro', 'pedido', 'tarefa', 'convidado', 'lembranca'];
    private const CEREBRO_GUARDA_APAGADO = 86400 * 30;

    private PDO $pdo;
    private ?string $pubMac;
    private Closure $relogio;

    public function __construct(PDO $pdo, ?string $chavePublicaMac = null, ?Closure $agora = null)
    {
        $this->pdo = $pdo;
        $bin = $chavePublicaMac !== null ? base64_decode($chavePublicaMac, true) : false;
        $this->pubMac = ($bin !== false && strlen($bin) === 32) ? $bin : null;
        $this->relogio = $agora ?? fn() => time();
    }

    public static function doConfig(): self
    {
        require_once __DIR__ . '/../config/database.php';
        require_once __DIR__ . '/../utils/schema.php';
        $cfg = @include __DIR__ . '/../config/alfred.php';
        $pdo = getConnection();
        self::migrar($pdo);
        return new self($pdo, is_array($cfg) ? (string)($cfg['chave_publica_mac'] ?? '') : null);
    }

    public static function migrar(PDO $pdo): void
    {
        schemaOnce($pdo, 'alfred_v1', fn() => $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS alfred_entrada (
              id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
              canal VARCHAR(16) NOT NULL DEFAULT 'whatsapp',
              msg_id VARCHAR(128) NOT NULL,
              conversa VARCHAR(128) NOT NULL,
              de_mim SMALLINT NOT NULL DEFAULT 0,
              grupo SMALLINT NOT NULL DEFAULT 0,
              recebido_em BIGINT NOT NULL,
              cifrado TEXT NOT NULL,
              expira_em BIGINT NOT NULL,
              CONSTRAINT uq_alfred_entrada_msg UNIQUE (canal, msg_id)
            );
            CREATE INDEX IF NOT EXISTS ix_alfred_entrada_expira ON alfred_entrada (expira_em);
            CREATE TABLE IF NOT EXISTS alfred_itens (
              id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
              chave VARCHAR(160) NOT NULL UNIQUE,
              canal VARCHAR(16) NOT NULL,
              conversa VARCHAR(255) NOT NULL,
              remetente VARCHAR(255) NOT NULL,
              assunto VARCHAR(255) NOT NULL DEFAULT '',
              resumo TEXT NOT NULL,
              rascunho TEXT,
              pilha VARCHAR(16) NOT NULL CHECK (pilha IN ('voce', 'rascunho', 'ignorar')),
              prioridade SMALLINT NOT NULL DEFAULT 0,
              estado VARCHAR(16) NOT NULL DEFAULT 'aberto'
                CHECK (estado IN ('aberto', 'aprovado', 'enviado', 'descartado', 'lido', 'erro')),
              texto_final TEXT,
              erro VARCHAR(255),
              recebido_em BIGINT NOT NULL,
              atualizado_em BIGINT NOT NULL,
              decidido_em BIGINT,
              entregue_mac SMALLINT NOT NULL DEFAULT 1
            );
            CREATE INDEX IF NOT EXISTS ix_alfred_itens_pilha ON alfred_itens (estado, pilha);
            CREATE INDEX IF NOT EXISTS ix_alfred_itens_pendentes ON alfred_itens (decidido_em) WHERE entregue_mac = 0;
            CREATE TABLE IF NOT EXISTS alfred_atividade (
              id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
              quando BIGINT NOT NULL,
              origem VARCHAR(16) NOT NULL,
              nivel VARCHAR(8) NOT NULL DEFAULT 'info',
              texto VARCHAR(500) NOT NULL
            );
            CREATE INDEX IF NOT EXISTS ix_alfred_atividade_quando ON alfred_atividade (quando);
            CREATE TABLE IF NOT EXISTS alfred_estado (
              chave VARCHAR(64) PRIMARY KEY,
              valor TEXT NOT NULL,
              quando BIGINT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS alfred_ao_vivo (
              id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
              quando DOUBLE PRECISION NOT NULL,
              tipo VARCHAR(16) NOT NULL,
              texto VARCHAR(600) NOT NULL DEFAULT '',
              valor DOUBLE PRECISION
            );
            CREATE INDEX IF NOT EXISTS ix_alfred_ao_vivo_quando ON alfred_ao_vivo (quando);
            SQL));
        // Pedidos feitos pelo celular (página Alfred) que o Mac busca e responde.
        schemaOnce($pdo, 'alfred_v2', fn() => $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS alfred_pedidos (
              id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
              texto VARCHAR(2000) NOT NULL,
              estado VARCHAR(16) NOT NULL DEFAULT 'novo' CHECK (estado IN ('novo', 'pegou', 'respondido', 'erro')),
              resposta TEXT,
              criado_em BIGINT NOT NULL,
              respondido_em BIGINT
            );
            CREATE INDEX IF NOT EXISTS ix_alfred_pedidos_estado ON alfred_pedidos (estado);
            SQL));
        // Memória, regras, rotina… do Alfred: o banco é a fonte principal, o Mac guarda cópia local.
        schemaOnce($pdo, 'alfred_v3', fn() => $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS alfred_documentos (
              chave VARCHAR(32) PRIMARY KEY,
              conteudo TEXT NOT NULL,
              versao INT NOT NULL,
              atualizado_em BIGINT NOT NULL,
              origem VARCHAR(16) NOT NULL,
              ops TEXT NOT NULL DEFAULT '[]'   -- ids das últimas operações (reenvio do Mac não duplica)
            );
            SQL));
        // Backup do cofre do Obsidian (o Mac envia o que mudou; apagados ficam 30 dias).
        schemaOnce($pdo, 'alfred_v4', fn() => $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS alfred_cerebro (
              caminho VARCHAR(512) PRIMARY KEY,
              conteudo TEXT NOT NULL,
              binario SMALLINT NOT NULL DEFAULT 0,
              hash VARCHAR(64) NOT NULL,
              tamanho INT NOT NULL,
              atualizado_em BIGINT NOT NULL,
              apagado_em BIGINT
            );
            SQL));
        // Texto completo da mensagem (só enquanto está aberta; some ao resolver ou em 7 dias).
        schemaOnce($pdo, 'alfred_v5', fn() => $pdo->exec('ALTER TABLE alfred_itens ADD COLUMN texto TEXT'));
        // Pedido feito com o Mac offline espera na fila: o prazo de resposta conta de quando o Mac pegou.
        schemaOnce($pdo, 'alfred_v6', fn() => $pdo->exec('ALTER TABLE alfred_pedidos ADD COLUMN pegou_em BIGINT'));
    }

    private function agora(): int
    {
        return (int)($this->relogio)();
    }

    // ───────────── Cifra ─────────────
    // "v1." + base64( pub_efêmera(32) | nonce(12) | cifra+tag ); chave = sha256("alfred-v1" | comum | pub_ef | pub_mac)
    // ChaCha20-Poly1305 IETF com a pub_ef como dado associado. Só a chave privada do Mac (Keychain) abre.
    public function cifrarParaMac(string $texto): string
    {
        if ($this->pubMac === null) {
            throw new RuntimeException('chave_publica_mac ausente ou inválida em config/alfred.php');
        }
        $par   = sodium_crypto_box_keypair();
        $skEf  = sodium_crypto_box_secretkey($par);
        $pubEf = sodium_crypto_box_publickey($par);
        $comum = sodium_crypto_scalarmult($skEf, $this->pubMac);
        $chave = hash('sha256', 'alfred-v1' . $comum . $pubEf . $this->pubMac, true);
        $nonce = random_bytes(12);
        $cifra = sodium_crypto_aead_chacha20poly1305_ietf_encrypt($texto, $pubEf, $nonce, $chave);
        sodium_memzero($skEf);
        sodium_memzero($comum);
        sodium_memzero($chave);
        return 'v1.' . base64_encode($pubEf . $nonce . $cifra);
    }

    // ───────────── Webhook do WhatsApp ─────────────
    public function guardarDoWebhook(array $evt): int
    {
        if ($this->pubMac === null) {
            return 0;
        }
        if (strtolower(str_replace('_', '.', (string)($evt['event'] ?? ''))) !== 'messages.upsert') {
            return 0;
        }
        $dados = $evt['data'] ?? [];
        $lista = (isset($dados['key']) || isset($dados['message'])) ? [$dados] : (array)$dados;
        if (isset($dados['messages']) && is_array($dados['messages'])) {
            $lista = $dados['messages'];
        }
        $ins = $this->pdo->prepare(
            "INSERT INTO alfred_entrada (canal, msg_id, conversa, de_mim, grupo, recebido_em, cifrado, expira_em)
             VALUES ('whatsapp', ?, ?, ?, ?, ?, ?, ?) ON CONFLICT (canal, msg_id) DO NOTHING"
        );
        $t = $this->agora();
        $gravadas = 0;
        foreach ($lista as $m) {
            if (!is_array($m)) continue;
            $key = $m['key'] ?? [];
            $conversa = (string)($key['remoteJid'] ?? '');
            $msgId = (string)($key['id'] ?? '');
            if ($conversa === '' || $msgId === '' || $conversa === 'status@broadcast' || str_ends_with($conversa, '@newsletter')) {
                continue;
            }
            [$tipo, $texto] = self::extrairTexto($m);
            if ($tipo === 'sistema' || $tipo === 'reação') continue;
            $ts = (int)($m['messageTimestamp'] ?? $t);
            $carga = [
                'texto'        => $texto,
                'tipo'         => $tipo,
                'nome'         => (string)($m['pushName'] ?? ''),
                'participante' => (string)($key['participant'] ?? ''),
                'respondendo'  => (string)($m['message']['extendedTextMessage']['contextInfo']['quotedMessage']['conversation'] ?? ''),
            ];
            $ins->execute([
                mb_substr($msgId, 0, 128),
                mb_substr($conversa, 0, 128),
                !empty($key['fromMe']) ? 1 : 0,
                str_ends_with($conversa, '@g.us') ? 1 : 0,
                $ts > 0 ? $ts : $t,
                $this->cifrarParaMac(json_encode($carga, JSON_UNESCAPED_UNICODE)),
                $t + self::TTL_ENTRADA,
            ]);
            $gravadas += $ins->rowCount();   // 0 quando o Evolution reenvia a mesma mensagem
        }
        $this->faxina();
        return $gravadas;
    }

    private static function extrairTexto(array $m): array
    {
        $msg = $m['message'] ?? [];
        if (isset($msg['ephemeralMessage']['message'])) $msg = $msg['ephemeralMessage']['message'];
        if (isset($msg['viewOnceMessageV2']['message'])) $msg = $msg['viewOnceMessageV2']['message'];
        $tipos = [
            'conversation'        => ['texto', null],
            'extendedTextMessage' => ['texto', 'text'],
            'imageMessage'        => ['imagem', 'caption'],
            'videoMessage'        => ['vídeo', 'caption'],
            'documentMessage'     => ['documento', 'fileName'],
            'audioMessage'        => ['áudio', null],
            'stickerMessage'      => ['figurinha', null],
            'locationMessage'     => ['localização', 'name'],
            'contactMessage'      => ['contato', 'displayName'],
            'reactionMessage'     => ['reação', 'text'],
            'pollCreationMessage' => ['enquete', 'name'],
        ];
        foreach ($tipos as $chave => [$tipo, $campo]) {
            if (!array_key_exists($chave, $msg)) continue;
            if ($chave === 'conversation') return [$tipo, (string)$msg['conversation']];
            $v = $campo ? (string)($msg[$chave][$campo] ?? '') : '';
            if ($tipo === 'áudio' && !empty($msg[$chave]['seconds'])) $v = $msg[$chave]['seconds'] . ' s';
            return [$tipo, $v];
        }
        if (isset($msg['protocolMessage'])) return ['sistema', ''];
        return ['outro', (string)($m['messageType'] ?? '')];
    }

    // ───────────── API do Mac ─────────────
    public function buscar(int $limite): array
    {
        $lim = max(1, min(500, $limite));
        $rows = $this->pdo->query("SELECT id, canal, msg_id, conversa, de_mim, grupo, recebido_em, cifrado
                                   FROM alfred_entrada ORDER BY recebido_em, id LIMIT $lim")->fetchAll();
        return array_map(static fn($r) => [
            'id' => (int)$r['id'], 'canal' => $r['canal'], 'msg_id' => $r['msg_id'], 'conversa' => $r['conversa'],
            'de_mim' => (bool)$r['de_mim'], 'grupo' => (bool)$r['grupo'], 'recebido_em' => (int)$r['recebido_em'],
            'cifrado' => $r['cifrado'],
        ], $rows);
    }

    public function confirmar(array $ids): int
    {
        $ids = array_slice(array_values(array_filter(array_map('intval', $ids))), 0, 1000);
        if (!$ids) return 0;
        $st = $this->pdo->prepare('DELETE FROM alfred_entrada WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $st->execute($ids);
        return $st->rowCount();
    }

    public function publicarItens(array $itens): int
    {
        $t = $this->agora();
        $sel = $this->pdo->prepare('SELECT id, estado FROM alfred_itens WHERE chave = ?');
        $upd = $this->pdo->prepare('UPDATE alfred_itens SET remetente=?, assunto=?, resumo=?, rascunho=?, pilha=?, prioridade=?,
                                    recebido_em=?, atualizado_em=?, texto=? WHERE id=? AND estado = \'aberto\'');
        $ins = $this->pdo->prepare("INSERT INTO alfred_itens (chave, canal, conversa, remetente, assunto, resumo, rascunho, pilha,
                                    prioridade, estado, recebido_em, atualizado_em, texto, entregue_mac)
                                    VALUES (?,?,?,?,?,?,?,?,?,'aberto',?,?,?,1)");
        $n = 0;
        foreach (array_slice($itens, 0, 500) as $i) {
            if (!is_array($i)) continue;
            $chave = self::limpar($i['chave'] ?? '', 160);
            if ($chave === '') continue;
            $vals = [
                self::limpar($i['remetente'] ?? '', 255) ?: 'Desconhecido',
                self::limpar($i['assunto'] ?? '', 255),
                self::limpar($i['resumo'] ?? '', 2000),
                isset($i['rascunho']) && $i['rascunho'] !== '' ? self::limpar($i['rascunho'], 4000) : null,
                in_array($i['pilha'] ?? '', self::PILHAS, true) ? $i['pilha'] : 'voce',
                !empty($i['prioridade']) ? 1 : 0,
                (int)($i['recebido_em'] ?? $t),
                $t,
                // texto completo só para o que a tela mostra (voce/rascunho): o resto não precisa ficar guardado
                isset($i['texto']) && $i['texto'] !== '' && in_array($i['pilha'] ?? '', ['voce', 'rascunho'], true)
                    ? self::limpar($i['texto'], 4000) : null,
            ];
            $sel->execute([$chave]);
            $ex = $sel->fetch();
            // O Mac avisa que o assunto se resolveu fora do painel (ex.: o Ryan respondeu pelo celular).
            if (!empty($i['resolvido'])) {
                if ($ex && $ex['estado'] === 'aberto') {
                    // AND estado = 'aberto': o Ryan pode ter decidido entre a leitura acima e esta gravação
                    $res = $this->pdo->prepare("UPDATE alfred_itens SET estado = 'lido', decidido_em = ?, atualizado_em = ?, texto = NULL
                                                WHERE id = ? AND estado = 'aberto'");
                    $res->execute([$t, $t, $ex['id']]);
                    $n += $res->rowCount();
                }
                continue;
            }
            if ($ex) {
                if ($ex['estado'] === 'aberto') {   // não mexe no que o Ryan já decidiu
                    $upd->execute([...$vals, $ex['id']]);
                    $n += $upd->rowCount();
                }
            } else {
                $canal = ($i['canal'] ?? '') === 'email' ? 'email' : 'whatsapp';
                $ins->execute([$chave, $canal, self::limpar($i['conversa'] ?? '', 255), ...$vals]);
                $n++;
            }
        }
        return $n;
    }

    public function decisoes(): array
    {
        $rows = $this->pdo->query("SELECT id, chave, canal, conversa, remetente, assunto, estado, texto_final, decidido_em
                                   FROM alfred_itens WHERE entregue_mac = 0 ORDER BY decidido_em, id LIMIT 200")->fetchAll();
        if ($rows) {
            $ids = array_map('intval', array_column($rows, 'id'));
            $this->pdo->prepare('UPDATE alfred_itens SET entregue_mac = 1 WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')')
                ->execute($ids);
        }
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['decidido_em'] = (int)$r['decidido_em'];
        }
        return $rows;
    }

    public function resultado(string $chave, bool $ok, string $erro): void
    {
        $this->pdo->prepare('UPDATE alfred_itens SET estado = ?, erro = ?, atualizado_em = ?, texto = NULL WHERE chave = ?')
            ->execute([$ok ? 'enviado' : 'erro', $ok ? null : (self::limpar($erro, 255) ?: 'falhou'), $this->agora(), self::limpar($chave, 160)]);
    }

    /** Sinal de vida do Mac (a cada 60 s) e resumo do ciclo, quando ligado. */
    public function status(array $b): void
    {
        // O sinal de vida e o ciclo mandam campos diferentes: mescla, sem apagar o que o outro mandou.
        $campos = [
            'versao'         => self::limpar($b['versao'] ?? '', 40),
            'estado'         => self::limpar($b['estado'] ?? '', 20),
            'ciclo_ligado'   => (bool)($b['ciclo_ligado'] ?? false),
            'ao_vivo_ligado' => (bool)($b['ao_vivo_ligado'] ?? false),
            'ciclo'          => self::limpar($b['ciclo'] ?? '', 200),
            'modo'           => self::limpar($b['modo'] ?? '', 40),
            'email_ok'       => (bool)($b['email_ok'] ?? false),
            'whatsapp_ok'    => (bool)($b['whatsapp_ok'] ?? false),
            'claude_ok'      => (bool)($b['claude_ok'] ?? false),
        ];
        $novo = array_intersect_key($campos, $b);
        $this->estadoSalvar('mac', $novo + (array)($this->estadoLer('mac')['valor'] ?? []));
        $this->limparAtivacao();   // o Alfred está vivo: pedido de ligar cumprido
    }

    public function gravarAoVivo(array $eventos): void
    {
        $ins = $this->pdo->prepare('INSERT INTO alfred_ao_vivo (quando, tipo, texto, valor) VALUES (?, ?, ?, ?)');
        $ultimoEstado = null;
        foreach (array_slice($eventos, 0, 300) as $e) {
            if (!is_array($e) || !in_array($e['tipo'] ?? '', self::TIPOS_AO_VIVO, true)) continue;
            $q = (float)($e['quando'] ?? $this->agora());
            $v = isset($e['valor']) && is_numeric($e['valor']) ? (float)$e['valor'] : null;
            $ins->execute([$q, $e['tipo'], self::limpar($e['texto'] ?? '', 600), $v]);
            if ($e['tipo'] === 'estado') $ultimoEstado = ['estado' => self::limpar($e['texto'] ?? '', 20), 'desde' => $q];
        }
        if ($ultimoEstado) $this->estadoSalvar('voz_estado', $ultimoEstado);
        $this->estadoSalvar('voz_visto', ['quando' => $this->agora()]);
    }

    public function atividade(array $linhas, string $origem = 'mac'): void
    {
        $ins = $this->pdo->prepare('INSERT INTO alfred_atividade (quando, origem, nivel, texto) VALUES (?,?,?,?)');
        foreach (array_slice($linhas, 0, 100) as $l) {
            $txt = self::limpar(is_array($l) ? ($l['texto'] ?? '') : $l, 500);
            $niv = is_array($l) && in_array($l['nivel'] ?? '', ['info', 'aviso', 'erro'], true) ? $l['nivel'] : 'info';
            if ($txt !== '') $ins->execute([$this->agora(), $origem, $niv, $txt]);
        }
    }

    // ───────────── API do painel ─────────────
    /** Há quantos segundos o Mac deu sinal (status ou ao vivo); null se nunca. */
    private function vistoHa(): ?int
    {
        $ts = array_filter([$this->estadoLer('mac')['quando'] ?? null, $this->estadoLer('voz_visto')['quando'] ?? null]);
        return $ts ? $this->agora() - max($ts) : null;
    }

    public function saude(): array
    {
        $visto = $this->vistoHa();
        $mac = $this->estadoLer('mac')['valor'] ?? [];
        return [
            'online'     => $visto !== null && $visto < self::ONLINE_SEGUNDOS,
            'visto_ha_s' => $visto,
            'versao'     => (string)($mac['versao'] ?? ''),
            'estado'     => (string)($mac['estado'] ?? ''),
            'ciclo'      => (bool)($mac['ciclo_ligado'] ?? false),
            'ao_vivo'    => (bool)($mac['ao_vivo_ligado'] ?? false),
            // Vigia (launchd no Mac): visto há pouco = Mac acordado com o Alfred fechado; sem sinal = Mac dormindo/desligado.
            'vigia_ha_s' => ($v = $this->estadoLer('vigia')['quando'] ?? null) !== null ? $this->agora() - $v : null,
            'ativar_pedido_em' => (int)($this->estadoLer('ativar')['valor']['pedido_em'] ?? 0) ?: null,
            'fila'       => (int)$this->pdo->query("SELECT COUNT(*) FROM alfred_pedidos WHERE estado = 'novo'")->fetchColumn(),
        ];
    }

    public function resumo(): array
    {
        $st = $this->pdo->prepare("SELECT id, canal, conversa, remetente, assunto, resumo, rascunho, pilha, prioridade,
                                          estado, texto_final, erro, recebido_em, decidido_em
                                   FROM alfred_itens WHERE estado = 'aberto' OR decidido_em > ?
                                   ORDER BY prioridade DESC, recebido_em DESC LIMIT 400");
        $st->execute([$this->agora() - 86400]);
        $itens = array_map(static function ($i) {
            $i['id'] = (int)$i['id'];
            $i['prioridade'] = (int)$i['prioridade'];
            $i['recebido_em'] = (int)$i['recebido_em'];
            $i['decidido_em'] = $i['decidido_em'] !== null ? (int)$i['decidido_em'] : null;
            return $i;
        }, $st->fetchAll());
        $ativ = array_map(static function ($a) {
            $a['quando'] = (int)$a['quando'];
            return $a;
        }, $this->pdo->query('SELECT quando, origem, nivel, texto FROM alfred_atividade ORDER BY quando DESC, id DESC LIMIT 40')->fetchAll());
        $saude = $this->saude();
        return [
            'agora'     => $this->agora(),
            'mac'       => ['online' => $saude['online'], 'visto_ha' => $saude['visto_ha_s'], 'detalhes' => $this->estadoLer('mac')['valor'] ?? null],
            'fila_mac'  => (int)$this->pdo->query('SELECT COUNT(*) FROM alfred_entrada')->fetchColumn(),
            'itens'     => $itens,
            'atividade' => $ativ,
        ];
    }

    public function aoVivo(int $desde): array
    {
        if ($desde > 0) {
            $st = $this->pdo->prepare('SELECT id, quando, tipo, texto, valor FROM alfred_ao_vivo WHERE id > ? ORDER BY id LIMIT 300');
            $st->execute([$desde]);
            $ev = $st->fetchAll();
        } else {
            $ev = array_reverse($this->pdo->query('SELECT id, quando, tipo, texto, valor FROM alfred_ao_vivo ORDER BY id DESC LIMIT 150')->fetchAll());
        }
        $ev = array_map(static fn($e) => [
            'id' => (int)$e['id'], 'quando' => (float)$e['quando'], 'tipo' => $e['tipo'], 'texto' => $e['texto'],
            'valor' => $e['valor'] !== null ? (float)$e['valor'] : null,
        ], $ev);
        $saude = $this->saude();
        return [
            'agora'   => $this->agora(),
            'online'  => $saude['online'],
            'estado'  => $this->estadoLer('voz_estado')['valor'] ?? null,
            'eventos' => $ev,
        ];
    }

    // ───────────── Tela (HUD) ─────────────
    /** Item com o texto completo. @throws DomainException 404 */
    public function mensagem(int $id): array
    {
        $st = $this->pdo->prepare('SELECT id, canal, remetente, assunto, resumo, rascunho, pilha, prioridade, estado, recebido_em, texto
                                   FROM alfred_itens WHERE id = ?');
        $st->execute([$id]);
        $i = $st->fetch();
        if (!$i) throw new DomainException('Mensagem não encontrada.', 404);
        $i['id'] = (int)$i['id'];
        $i['prioridade'] = (int)$i['prioridade'];
        $i['recebido_em'] = (int)$i['recebido_em'];
        return $i;
    }

    /** Medidores do Mac (só enquanto a tela está aberta). */
    public function telemetria(array $b): void
    {
        $num = static fn($v, float $max) => is_numeric($v) ? max(0.0, min($max, (float)$v)) : null;
        $this->estadoSalvar('telemetria', [
            'cpu' => $num($b['cpu'] ?? null, 100), 'ram' => $num($b['ram'] ?? null, 100),
            'bateria' => $num($b['bateria'] ?? null, 100),
            'na_tomada' => isset($b['na_tomada']) ? (bool)$b['na_tomada'] : null,
            'latencia_ms' => $num($b['latencia_ms'] ?? null, 600000),
        ]);
    }

    /** Uso dos planos de IA medido no Mac. Fica guardado: com o Mac desligado, a tela mostra o último valor e a hora. */
    public function ias(array $b): void
    {
        $plano = static function ($p): ?array {
            if (!is_array($p)) return null;   // o Mac não conseguiu conferir
            $janelas = [];
            foreach (array_slice((array)($p['janelas'] ?? []), 0, 4) as $j) {
                if (!is_array($j) || !in_array($j['nome'] ?? '', ['5h', 'semana'], true) || !is_numeric($j['pct'] ?? null)) continue;
                $janelas[] = ['nome' => $j['nome'], 'pct' => (int)max(0, min(100, $j['pct'])),
                              'renova_em' => is_numeric($j['renova_em'] ?? null) ? (int)$j['renova_em'] : null];
            }
            return ['conectado' => !empty($p['conectado']), 'plano' => self::limpar($p['plano'] ?? '', 20), 'janelas' => $janelas];
        };
        $this->estadoSalvar('ias', [
            'em_uso'  => in_array($b['em_uso'] ?? '', ['plano', 'chatgpt'], true) ? $b['em_uso'] : 'api',   // plano = Claude; chatgpt = reserva
            'claude'  => $plano($b['claude'] ?? null),
            'chatgpt' => $plano($b['chatgpt'] ?? null),
        ]);
    }

    public function telaAberta(): bool
    {
        $q = $this->estadoLer('tela')['quando'] ?? null;
        return $q !== null && $this->agora() - $q <= 15;
    }

    /** Texto completo some em 7 dias (chamado pela faxina e pela tela: o Mac pode ficar desligado). */
    private function apagarTextosVelhos(): void
    {
        $this->pdo->prepare('UPDATE alfred_itens SET texto = NULL WHERE texto IS NOT NULL AND recebido_em < ?')
            ->execute([$this->agora() - 86400 * 7]);
    }

    /** Tudo o que a tela precisa numa chamada; anota que a tela está aberta. */
    public function tela(int $desde): array
    {
        $this->estadoSalvar('tela', []);
        $this->apagarTextosVelhos();
        $tel = $this->estadoLer('telemetria');
        $telemetria = $tel && $this->agora() - $tel['quando'] <= 30 ? $tel['valor'] + ['quando' => $tel['quando']] : null;
        $msgs = array_map(static function ($i) {
            $i['id'] = (int)$i['id'];
            $i['prioridade'] = (int)$i['prioridade'];
            $i['recebido_em'] = (int)$i['recebido_em'];
            return $i;
        }, $this->pdo->query("SELECT id, canal, remetente, assunto, resumo, rascunho, pilha, prioridade, recebido_em
                               FROM alfred_itens WHERE estado = 'aberto' AND pilha IN ('voce','rascunho')
                               ORDER BY prioridade DESC, recebido_em DESC LIMIT 50")->fetchAll());
        $versoes = array_fill_keys(self::DOCUMENTOS, 0);   // só a versão: não lê o conteúdo a cada 1,5 s
        foreach ($this->pdo->query('SELECT chave, versao FROM alfred_documentos') as $r)
            if (isset($versoes[$r['chave']])) $versoes[$r['chave']] = (int)$r['versao'];
        $vivo = $this->aoVivo($desde);
        $ias = $this->estadoLer('ias');
        return [
            'agora'          => $this->agora(),
            'mac'            => $this->saude() + ['telemetria' => $telemetria],
            'estado'         => $vivo['estado'],
            'eventos'        => $vivo['eventos'],
            'pedidos'        => $this->conversa(),
            'mensagens'      => $msgs,
            'memoria_versao' => $versoes,
            'ias'            => $ias ? $ias['valor'] + ['quando' => $ias['quando']] : null,
        ];
    }

    /** @throws DomainException código = status HTTP (400, 404, 409) */
    public function decidir(int $id, string $decisao, array $b): array
    {
        $st = $this->pdo->prepare('SELECT * FROM alfred_itens WHERE id = ?');
        $st->execute([$id]);
        $item = $st->fetch();
        if (!$item) throw new DomainException('Item não encontrado.', 404);
        $t = $this->agora();

        if ($decisao === 'mover') {
            $pilha = (string)($b['pilha'] ?? '');
            if (!in_array($pilha, self::PILHAS, true)) throw new DomainException('Pilha inválida.', 400);
            $this->pdo->prepare('UPDATE alfred_itens SET pilha = ?, atualizado_em = ?' . ($pilha === 'ignorar' || $pilha === 'feitos' ? ', texto = NULL' : '') . ' WHERE id = ?')
                ->execute([$pilha, $t, $id]);
            return ['estado' => $item['estado'], 'pilha' => $pilha];
        }
        if ($decisao === 'reabrir') {
            $this->pdo->prepare("UPDATE alfred_itens SET estado = 'aberto', decidido_em = NULL, texto_final = NULL, erro = NULL,
                                 atualizado_em = ?, entregue_mac = 1 WHERE id = ? AND estado IN ('lido','descartado','erro')")
                ->execute([$t, $id]);
            return ['estado' => 'aberto'];
        }
        if (!in_array($decisao, ['descartar', 'lido', 'enviar'], true)) throw new DomainException('Decisão inválida.', 400);
        if ($item['estado'] !== 'aberto' && $item['estado'] !== 'erro') throw new DomainException('Este item já foi decidido.', 409);

        if ($decisao === 'enviar') {
            $texto = self::limpar($b['texto'] ?? '', 4000);
            if ($texto === '') throw new DomainException('Escreva a resposta antes de enviar.', 400);
            // Quem envia é o Mac, no próximo ciclo (o robô do Barão sempre põe o prefixo dele).
            $this->pdo->prepare("UPDATE alfred_itens SET estado = 'aprovado', texto_final = ?, erro = NULL, decidido_em = ?,
                                 atualizado_em = ?, entregue_mac = 0, texto = NULL WHERE id = ?")->execute([$texto, $t, $t, $id]);
            $this->atividade(['Resposta aprovada para ' . $item['remetente'] . ' (o Mac envia)'], 'painel');
            return ['estado' => 'aprovado'];
        }
        $novo = $decisao === 'lido' ? 'lido' : 'descartado';
        $this->pdo->prepare('UPDATE alfred_itens SET estado = ?, decidido_em = ?, atualizado_em = ?, entregue_mac = 0, texto = NULL WHERE id = ?')
            ->execute([$novo, $t, $t, $id]);
        return ['estado' => $novo];
    }

    // ───────────── Pedidos pelo celular ─────────────
    /** @throws DomainException 400 se vazio ou com mais de 2000 caracteres */
    public function pedir(string $texto): int
    {
        $texto = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $texto) ?? '');
        if ($texto === '') throw new DomainException('Escreva ou fale o pedido.', 400);
        if (mb_strlen($texto) > 2000) throw new DomainException('Pedido longo demais (máximo 2000 caracteres).', 400);
        $this->pdo->prepare("INSERT INTO alfred_pedidos (texto, estado, criado_em) VALUES (?, 'novo', ?)")
            ->execute([$texto, $this->agora()]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Entrega ao Mac os pedidos novos (cada um uma vez só). */
    public function pedidosNovos(): array
    {
        $this->expirarPedidos();
        $rows = $this->pdo->query("SELECT id, texto FROM alfred_pedidos WHERE estado = 'novo' ORDER BY id LIMIT 1")->fetchAll();
        $entregues = [];
        $marcar = $this->pdo->prepare("UPDATE alfred_pedidos SET estado = 'pegou', pegou_em = ? WHERE id = ? AND estado = 'novo'");
        foreach ($rows as $r) {
            $marcar->execute([$this->agora(), $r['id']]);
            if ($marcar->rowCount()) $entregues[] = ['id' => (int)$r['id'], 'texto' => $r['texto']];
        }
        return $entregues;
    }

    public function responderPedido(int $id, string $texto, bool $ok): void
    {
        $this->pdo->prepare("UPDATE alfred_pedidos SET estado = ?, resposta = ?, respondido_em = ?
                             WHERE id = ? AND estado IN ('novo', 'pegou')")
            ->execute([$ok ? 'respondido' : 'erro', self::limpar($texto, 4000), $this->agora(), $id]);
    }

    /** Últimos 30 pedidos, do mais antigo para o mais novo. */
    public function conversa(): array
    {
        $this->expirarPedidos();
        $rows = $this->pdo->query('SELECT id, texto, estado, resposta, criado_em, respondido_em
                                   FROM alfred_pedidos ORDER BY id DESC LIMIT 30')->fetchAll();
        return array_reverse(array_map(static fn($r) => [
            'id' => (int)$r['id'], 'texto' => $r['texto'], 'estado' => $r['estado'], 'resposta' => $r['resposta'],
            'criado_em' => (int)$r['criado_em'], 'respondido_em' => $r['respondido_em'] !== null ? (int)$r['respondido_em'] : null,
        ], $rows));
    }

    private function expirarPedidos(): void
    {
        $t = $this->agora();
        $this->pdo->prepare("UPDATE alfred_pedidos SET estado = 'erro', resposta = ?, respondido_em = ?
                             WHERE estado = 'pegou' AND (pegou_em < ? OR (pegou_em IS NULL AND criado_em < ?))")
            ->execute([self::SEM_RESPOSTA, $t, $t - self::PEDIDO_EXPIRA, $t - self::PEDIDO_EXPIRA]);
        $this->pdo->prepare("UPDATE alfred_pedidos SET estado = 'erro', resposta = ?, respondido_em = ?
                             WHERE estado = 'novo' AND criado_em < ?")
            ->execute([self::SEM_MAC, $t, $t - self::FILA_EXPIRA]);
    }

    // ───────────── Ligar o Alfred pelo celular ─────────────
    /** O celular pede para ligar o Alfred; o vigia do Mac vê o pedido e abre o app (vale por 12 h). */
    public function pedirAtivacao(): void
    {
        $this->estadoSalvar('ativar', ['pedido_em' => $this->agora()]);
    }

    /** Chamado pelo vigia do Mac a cada minuto: registra que o Mac está acordado e diz se é para abrir o Alfred. */
    public function vigia(): bool
    {
        $this->estadoSalvar('vigia', ['visto' => $this->agora()]);
        $pedido = (int)($this->estadoLer('ativar')['valor']['pedido_em'] ?? 0);
        if (!$pedido || $pedido < $this->agora() - self::FILA_EXPIRA) return false;
        if ($this->saude()['online']) { $this->limparAtivacao(); return false; }   // já ligou
        return true;
    }

    private function limparAtivacao(): void
    {
        $this->pdo->prepare('DELETE FROM alfred_estado WHERE chave = ?')->execute(['ativar']);
    }

    // ───────────── Apoio ─────────────
    /** Barata (índices); roda no webhook e em cada chamada do Mac, dispensa cron. */
    // ───────────── Documentos do Alfred (versão por documento) ─────────────
    // O Mac e o painel mandam a versão em que se basearam e uma operação; só grava se a versão ainda é a atual.
    // Em conflito devolve o atual: o Mac reaplica a mesma operação por cima (nenhuma edição apaga a outra).

    public function documentos(int $desde = 0): array
    {
        $st = $this->pdo->prepare('SELECT chave, versao, conteudo, atualizado_em FROM alfred_documentos WHERE atualizado_em > ? ORDER BY chave');
        $st->execute([$desde]);
        return array_map(fn($r) => ['chave' => $r['chave'], 'versao' => (int)$r['versao'],
            'conteudo' => json_decode($r['conteudo']) ?? [], 'atualizado_em' => (int)$r['atualizado_em']], $st->fetchAll());
    }

    private function documento(string $chave): array
    {
        $st = $this->pdo->prepare('SELECT versao, conteudo, ops FROM alfred_documentos WHERE chave = ?');
        $st->execute([$chave]);
        $r = $st->fetch();
        // sem `true`: objetos JSON viram stdClass e voltam como objeto ({"0": ...} e {} não viram lista)
        return $r ? ['versao' => (int)$r['versao'], 'conteudo' => json_decode($r['conteudo']) ?? [],
                     'ops' => json_decode((string)$r['ops'], true) ?: []]
                  : ['versao' => 0, 'conteudo' => [], 'ops' => []];
    }

    private static function campo($item, string $campo): string
    {
        $v = is_object($item) ? ($item->$campo ?? '') : (is_array($item) ? ($item[$campo] ?? '') : '');
        return is_scalar($v) ? (string)$v : '';
    }

    /** Itens podem ser stdClass (vindos do banco/da API) ou arrays (testes); conteúdo e itens passam intactos. */
    public static function aplicarOperacao($conteudo, array $op)
    {
        $lista = is_array($conteudo) ? array_values($conteudo) : [];
        $indice = fn() => (is_int($op['indice'] ?? null) && array_key_exists($op['indice'], $lista))
            ? $op['indice'] : throw new DomainException('Item não encontrado.', 400);
        switch ($op['op'] ?? '') {
            case 'substituir_tudo':
                if (!array_key_exists('conteudo', $op)) throw new DomainException('Falta o conteúdo.', 400);
                return $op['conteudo'];
            case 'acrescentar':
                if (!is_array($op['item'] ?? null) && !is_object($op['item'] ?? null)) throw new DomainException('Falta o item.', 400);
                $lista[] = $op['item'];
                return $lista;
            case 'remover_contendo':
                $campo = (string)($op['campo'] ?? ''); $trecho = mb_strtolower((string)($op['trecho'] ?? ''));
                if ($trecho === '') throw new DomainException('Falta o trecho.', 400);
                return array_values(array_filter($lista, fn($i) => !str_contains(mb_strtolower(self::campo($i, $campo)), $trecho)));
            case 'remover_chave':
                $campo = (string)($op['campo'] ?? ''); $valor = (string)($op['valor'] ?? '');
                return array_values(array_filter($lista, fn($i) => self::campo($i, $campo) !== $valor));
            case 'remover_indice':
                array_splice($lista, $indice(), 1);
                return $lista;
            case 'editar_indice':
                if (array_key_exists('se_valor', $op)) {   // com guarda: só edita se o item ainda é o esperado
                    $j = $op['indice'] ?? null;
                    if (!is_int($j) || !array_key_exists($j, $lista)
                        || self::campo($lista[$j], (string)($op['se_campo'] ?? '')) !== (string)$op['se_valor']) return $lista;
                }
                $i = $indice(); $texto = trim((string)($op['texto'] ?? ''));
                if ($texto === '' || !is_string($op['campo'] ?? null)) throw new DomainException('Texto vazio.', 400);
                if (is_object($lista[$i])) { $lista[$i] = clone $lista[$i]; $lista[$i]->{$op['campo']} = $texto; }
                else $lista[$i][$op['campo']] = $texto;
                return $lista;
        }
        throw new DomainException('Operação desconhecida.', 400);
    }

    public function gravarDocumento(string $chave, int $versaoBase, array $op, string $origem): array
    {
        if (!in_array($chave, self::DOCUMENTOS, true)) throw new DomainException('Documento desconhecido.', 400);
        $atual = $this->documento($chave);
        $id = is_string($op['id'] ?? null) ? substr($op['id'], 0, 64) : '';
        $ops = $atual['ops']; unset($atual['ops']);
        if ($id !== '' && in_array($id, $ops, true)) return ['ok' => true] + $atual;   // reenvio: já aplicada
        if ($atual['versao'] !== $versaoBase) return ['ok' => false, 'conflito' => true] + $atual;
        $novo = self::aplicarOperacao($atual['conteudo'], $op);
        $json = json_encode($novo, JSON_UNESCAPED_UNICODE);
        if ($id !== '') $ops = array_slice([...$ops, $id], -50);
        $opsJson = json_encode($ops);
        $versao = $versaoBase + 1;
        try {
            if ($versaoBase === 0) {
                $this->pdo->prepare('INSERT INTO alfred_documentos (chave, conteudo, versao, atualizado_em, origem, ops) VALUES (?, ?, 1, ?, ?, ?)')
                    ->execute([$chave, $json, $this->agora(), $origem, $opsJson]);
                $gravou = true;
            } else {
                $st = $this->pdo->prepare('UPDATE alfred_documentos SET conteudo = ?, versao = ?, atualizado_em = ?, origem = ?, ops = ?
                                           WHERE chave = ? AND versao = ?');
                $st->execute([$json, $versao, $this->agora(), $origem, $opsJson, $chave, $versaoBase]);
                $gravou = $st->rowCount() === 1;
            }
        } catch (PDOException $e) {
            $gravou = false;   // outro gravou a versão 1 ao mesmo tempo
        }
        if (!$gravou) { $d = $this->documento($chave); unset($d['ops']); return ['ok' => false, 'conflito' => true] + $d; }
        return ['ok' => true, 'versao' => $versao, 'conteudo' => $novo];
    }

    /** Para o painel: o que o Alfred sabe, com as versões (para editar). */
    public function memoria(): array
    {
        $r = [];
        foreach (self::DOCUMENTOS as $c) { $r[$c] = $this->documento($c); unset($r[$c]['ops']); }
        return $r;
    }

    /** Painel: edita/apaga/acrescenta memórias (e troca a região), edita/apaga regras, apaga atalhos e receitas,
     *  acrescenta/apaga correções. Os itens novos são montados aqui: nada além dos campos conhecidos entra. */
    public function editarMemoria(array $b): array
    {
        $chave = (string)($b['chave'] ?? '');
        $op = is_array($b['op'] ?? null) ? $b['op'] : [];
        $tipo = $op['op'] ?? '';
        $permitidas = ['memoria' => ['remover_indice', 'editar_indice', 'acrescentar'], 'regras' => ['remover_indice', 'editar_indice'],
                       'atalhos' => ['remover_chave'], 'receitas' => ['remover_chave'], 'correcoes' => ['remover_chave', 'acrescentar']];
        if (!in_array($tipo, $permitidas[$chave] ?? [], true)) throw new DomainException('Edição não permitida.', 400);
        $item = is_array($op['item'] ?? null) ? $op['item'] : [];
        $txt = fn($v) => is_string($v) ? trim($v) : '';
        if ($tipo === 'acrescentar' && $chave === 'memoria') {
            $fato = $txt($item['fato'] ?? null);
            if ($fato === '' || mb_strlen($fato) > 2000) throw new DomainException('Escreva a memória (até 2000 letras).', 400);
            $novo = ['fato' => $fato, 'quando' => date('Y-m-d\TH:i', (int)$this->agora())];
            $regiao = $txt($item['regiao'] ?? null);
            if ($regiao !== '') {
                if (!in_array($regiao, self::REGIOES_MEMORIA, true)) throw new DomainException('Região desconhecida.', 400);
                $novo['regiao'] = $regiao;
            }
            $op = ['op' => 'acrescentar', 'item' => $novo];
        } elseif ($tipo === 'acrescentar') {   // correções
            $errado = $txt($item['errado'] ?? null); $certo = $txt($item['certo'] ?? null);
            if (mb_strlen(preg_replace('/\W/u', '', $errado)) < 3 || mb_strlen($errado) > 60 || $certo === '' || mb_strlen($certo) > 60)
                throw new DomainException('A palavra errada precisa de 3 a 60 letras e a certa até 60.', 400);
            $op = ['op' => 'acrescentar', 'item' => ['errado' => $errado, 'certo' => $certo]];
        } elseif ($tipo === 'editar_indice' && $chave === 'memoria' && ($op['campo'] ?? '') === 'regiao') {
            if (!in_array($txt($op['texto'] ?? null), self::REGIOES_MEMORIA, true)) throw new DomainException('Região desconhecida.', 400);
        } else {
            $op['campo'] = ['memoria' => 'fato', 'regras' => 'regra', 'atalhos' => 'nome', 'receitas' => 'nome', 'correcoes' => 'errado'][$chave];
        }
        if ($tipo === 'editar_indice' && array_key_exists('se_valor', $op)) {   // painel: o item mudou de lugar? avisa em vez de editar outro
            $op['se_campo'] = $chave === 'memoria' ? 'fato' : 'regra';
            $lista = $this->documento($chave)['conteudo']; $j = $op['indice'] ?? null;
            if (!is_array($lista) || !is_int($j) || !array_key_exists($j, $lista) || self::campo($lista[$j], $op['se_campo']) !== (string)$op['se_valor'])
                throw new DomainException('Mudou enquanto você editava. Atualize e tente de novo.', 409);
        }
        $r = $this->gravarDocumento($chave, (int)($b['versao_base'] ?? -1), $op, 'painel');
        if (!$r['ok']) throw new DomainException('Mudou enquanto você editava. Atualize e tente de novo.', 409);
        return $r;
    }

    // ───────────── Backup do cofre do Obsidian ─────────────

    private static function caminhoSeguro(string $c): bool
    {
        return $c !== '' && strlen($c) <= 512 && $c[0] !== '/' && !preg_match('#(^|/)\.\.(/|$)#', $c) && !str_contains($c, "\0");
    }

    public function cerebroHashes(): array
    {
        $r = [];
        foreach ($this->pdo->query('SELECT caminho, hash FROM alfred_cerebro WHERE apagado_em IS NULL') as $l) $r[$l['caminho']] = $l['hash'];
        return $r;
    }

    public function cerebroGravar(array $arquivos, array $apagados): int
    {
        $ins = $this->pdo->prepare('INSERT INTO alfred_cerebro (caminho, conteudo, binario, hash, tamanho, atualizado_em, apagado_em)
            VALUES (?, ?, ?, ?, ?, ?, NULL)
            ON CONFLICT (caminho) DO UPDATE SET conteudo = EXCLUDED.conteudo, binario = EXCLUDED.binario, hash = EXCLUDED.hash,
              tamanho = EXCLUDED.tamanho, atualizado_em = EXCLUDED.atualizado_em, apagado_em = NULL');
        $n = 0;
        foreach ($arquivos as $a) {
            $c = (string)($a['caminho'] ?? '');
            if (!is_array($a) || !self::caminhoSeguro($c) || !is_string($a['conteudo'] ?? null)) continue;
            $ins->execute([$c, $a['conteudo'], !empty($a['binario']) ? 1 : 0, substr((string)($a['hash'] ?? ''), 0, 64),
                           strlen($a['conteudo']), $this->agora()]);
            $n++;
        }
        $del = $this->pdo->prepare('UPDATE alfred_cerebro SET apagado_em = ? WHERE caminho = ? AND apagado_em IS NULL');
        foreach ($apagados as $c) if (is_string($c)) $del->execute([$this->agora(), $c]);
        return $n;
    }

    /**
     * Mapa do cofre (como o gráfico do Obsidian): notas .md e ligações [[nota]] / [[pasta/nota|apelido]].
     * O link vale pelo nome da nota (sem pasta, sem maiúsculas) ou pelo caminho; link para nota que não existe fica de fora.
     * Pastas internas (.obsidian, 90 Templates, 99 Sistema) não entram.
     */
    public function mapa(): array
    {
        $st = $this->pdo->query("SELECT caminho, conteudo FROM alfred_cerebro WHERE apagado_em IS NULL AND binario = 0
                                 AND caminho LIKE '%.md' ORDER BY caminho");
        $notas = []; $porNome = [];
        foreach ($st as $r) {
            $c = (string)$r['caminho'];
            if (preg_match('#(^|/)\.|^9\d #', $c)) continue;
            $sem = mb_strtolower(substr($c, 0, -3));
            $notas[] = ['c' => $c, 'txt' => (string)$r['conteudo']];
            $porNome[$sem] ??= count($notas) - 1;
            $porNome[basename($sem)] ??= count($notas) - 1;
        }
        $nos = []; $lig = [];
        foreach ($notas as $i => $n) {
            $txt = $n['txt'];
            $resumo = preg_match('/^resumo:\s*"?(.+?)"?\s*$/mu', $txt, $m) ? $m[1] : '';
            $corpo = preg_replace('/\A---\R.*?\R---\R/s', '', $txt);
            if ($resumo === '') {
                $corpo = preg_replace('/^#.*$|^>\s*\[!.*$/mu', '', $corpo);
                $corpo = preg_replace_callback('/\[\[([^\]|#]*)[^\]|]*(?:\|([^\]]*))?\]\]/u',
                    fn($m) => ($m[2] ?? '') !== '' ? $m[2] : basename($m[1]), $corpo);   // [[pasta/nota#x|apelido]] → apelido; sem apelido → nota
                $resumo = trim(preg_replace(['/[*_`>#]+/u', '/\s+/u'], ['', ' '], $corpo));
            }
            $partes = explode('/', $n['c']);
            $nos[] = [
                'id'    => $i,
                'nome'  => basename($n['c'], '.md'),
                'pasta' => count($partes) > 1 ? trim(preg_replace('/^\d+\s*/', '', $partes[0])) : 'Raiz',
                'caminho' => $n['c'],
                'resumo'  => mb_substr($resumo, 0, 280),
            ];
            preg_match_all('/\[\[([^\]|#^]+)/u', $txt, $m);
            foreach ($m[1] as $alvo) {
                $alvo = mb_strtolower(trim(preg_replace('/\.md$/i', '', $alvo)));
                $j = $porNome[$alvo] ?? $porNome[basename($alvo)] ?? null;
                if ($j === null || $j === $i) continue;
                $lig[min($i, $j) . '-' . max($i, $j)] = [min($i, $j), max($i, $j)];
            }
        }
        return ['notas' => $nos, 'ligacoes' => array_values($lig)];
    }

    /** Restaurar: arquivos depois de `$depois` (ordem de caminho), em páginas de até ~4 MB (sempre ao menos um). */
    public function cerebroBaixar(string $depois = '', int $limiteBytes = 4_000_000): array
    {
        $st = $this->pdo->prepare('SELECT caminho, tamanho FROM alfred_cerebro WHERE apagado_em IS NULL AND caminho > ?
                                   ORDER BY caminho LIMIT 500');
        $st->execute([$depois]);
        $todos = $st->fetchAll();
        $escolhidos = []; $total = 0;
        foreach ($todos as $l) {
            if ($escolhidos && $total + (int)$l['tamanho'] > $limiteBytes) break;
            $escolhidos[] = $l['caminho']; $total += (int)$l['tamanho'];
        }
        $arquivos = [];
        if ($escolhidos) {
            $q = $this->pdo->prepare('SELECT caminho, conteudo, binario FROM alfred_cerebro WHERE caminho IN ('
                . implode(',', array_fill(0, count($escolhidos), '?')) . ') ORDER BY caminho');
            $q->execute($escolhidos);
            $arquivos = array_map(fn($r) => ['caminho' => $r['caminho'], 'conteudo' => $r['conteudo'],
                'binario' => (bool)(int)$r['binario']], $q->fetchAll());
        }
        return ['arquivos' => $arquivos, 'mais' => count($escolhidos) < count($todos)];
    }

    public function faxina(): void
    {
        $t = $this->agora();
        $this->pdo->prepare('DELETE FROM alfred_entrada WHERE expira_em < ?')->execute([$t]);
        $this->pdo->prepare("DELETE FROM alfred_itens WHERE estado <> 'aberto' AND entregue_mac = 1 AND atualizado_em < ?")->execute([$t - 86400 * 7]);
        $this->pdo->prepare("DELETE FROM alfred_itens WHERE estado = 'aberto' AND atualizado_em < ?")->execute([$t - 86400 * 30]);
        $this->apagarTextosVelhos();
        $this->pdo->prepare('DELETE FROM alfred_atividade WHERE quando < ?')->execute([$t - 86400 * 14]);
        $this->pdo->prepare('DELETE FROM alfred_ao_vivo WHERE quando < ?')->execute([$t - 86400]);
        $this->expirarPedidos();
        $this->pdo->prepare('DELETE FROM alfred_pedidos WHERE criado_em < ?')->execute([$t - 86400 * 7]);
        $this->pdo->prepare('DELETE FROM alfred_cerebro WHERE apagado_em IS NOT NULL AND apagado_em < ?')
            ->execute([$t - self::CEREBRO_GUARDA_APAGADO]);
        $this->pdo->exec('DELETE FROM alfred_ao_vivo WHERE id <= (SELECT id FROM alfred_ao_vivo ORDER BY id DESC LIMIT 1 OFFSET 1000)');
    }

    private function estadoSalvar(string $chave, array $valor): void
    {
        $this->pdo->prepare('INSERT INTO alfred_estado (chave, valor, quando) VALUES (?, ?, ?)
                             ON CONFLICT (chave) DO UPDATE SET valor = EXCLUDED.valor, quando = EXCLUDED.quando')
            ->execute([$chave, json_encode($valor, JSON_UNESCAPED_UNICODE), $this->agora()]);
    }

    private function estadoLer(string $chave): ?array
    {
        $st = $this->pdo->prepare('SELECT valor, quando FROM alfred_estado WHERE chave = ?');
        $st->execute([$chave]);
        $r = $st->fetch();
        return $r ? ['valor' => json_decode($r['valor'], true), 'quando' => (int)$r['quando']] : null;
    }

    private static function limpar($v, int $max): string
    {
        $s = trim(is_scalar($v) ? (string)$v : '');
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
        return mb_substr($s, 0, $max);
    }
}
