<?php
// Testes do AlfredService em SQLite na memória (não toca o banco de produção).
// Rodar: php tests/alfred_service_test.php
declare(strict_types=1);

require __DIR__ . '/../backend/services/AlfredService.php';

$falhas = 0;
function ok(bool $cond, string $nome): void
{
    global $falhas;
    echo ($cond ? 'ok   ' : 'FALHA') . "  $nome\n";
    if (!$cond) $falhas++;
}

function banco(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("CREATE TABLE alfred_entrada (id INTEGER PRIMARY KEY AUTOINCREMENT, canal TEXT NOT NULL DEFAULT 'whatsapp',
        msg_id TEXT NOT NULL, conversa TEXT NOT NULL, de_mim INTEGER NOT NULL DEFAULT 0, grupo INTEGER NOT NULL DEFAULT 0,
        recebido_em INTEGER NOT NULL, cifrado TEXT NOT NULL, expira_em INTEGER NOT NULL, UNIQUE (canal, msg_id))");
    $pdo->exec("CREATE TABLE alfred_itens (id INTEGER PRIMARY KEY AUTOINCREMENT, chave TEXT NOT NULL UNIQUE, canal TEXT NOT NULL,
        conversa TEXT NOT NULL, remetente TEXT NOT NULL, assunto TEXT NOT NULL DEFAULT '', resumo TEXT NOT NULL, rascunho TEXT,
        pilha TEXT NOT NULL, prioridade INTEGER NOT NULL DEFAULT 0, estado TEXT NOT NULL DEFAULT 'aberto', texto_final TEXT,
        erro TEXT, recebido_em INTEGER NOT NULL, atualizado_em INTEGER NOT NULL, decidido_em INTEGER,
        entregue_mac INTEGER NOT NULL DEFAULT 1, texto TEXT)");
    $pdo->exec("CREATE TABLE alfred_atividade (id INTEGER PRIMARY KEY AUTOINCREMENT, quando INTEGER NOT NULL,
        origem TEXT NOT NULL, nivel TEXT NOT NULL DEFAULT 'info', texto TEXT NOT NULL)");
    $pdo->exec("CREATE TABLE alfred_estado (chave TEXT PRIMARY KEY, valor TEXT NOT NULL, quando INTEGER NOT NULL)");
    $pdo->exec("CREATE TABLE alfred_pedidos (id INTEGER PRIMARY KEY AUTOINCREMENT, texto TEXT NOT NULL,
        estado TEXT NOT NULL DEFAULT 'novo', resposta TEXT, criado_em INTEGER NOT NULL, respondido_em INTEGER, pegou_em INTEGER)");
    $pdo->exec("CREATE TABLE alfred_ao_vivo (id INTEGER PRIMARY KEY AUTOINCREMENT, quando REAL NOT NULL, tipo TEXT NOT NULL,
        texto TEXT NOT NULL DEFAULT '', valor REAL)");
    $pdo->exec("CREATE TABLE alfred_documentos (chave TEXT PRIMARY KEY, conteudo TEXT NOT NULL, versao INTEGER NOT NULL,
        atualizado_em INTEGER NOT NULL, origem TEXT NOT NULL, ops TEXT NOT NULL DEFAULT '[]')");
    $pdo->exec("CREATE TABLE alfred_cerebro (caminho TEXT PRIMARY KEY, conteudo TEXT NOT NULL, binario INTEGER NOT NULL,
        hash TEXT NOT NULL, tamanho INTEGER NOT NULL, atualizado_em INTEGER NOT NULL, apagado_em INTEGER)");
    return $pdo;
}

$par   = sodium_crypto_box_keypair();
$skMac = sodium_crypto_box_secretkey($par);
$pubMac = sodium_crypto_box_publickey($par);
$t = 1_800_000_000;
$relogio = function () use (&$t) { return $t; };

function abrir(string $cifrado, string $skMac, string $pubMac): ?array
{
    $bruto = base64_decode(substr($cifrado, 3));
    $pubEf = substr($bruto, 0, 32);
    $nonce = substr($bruto, 32, 12);
    $comum = sodium_crypto_scalarmult($skMac, $pubEf);
    $chave = hash('sha256', 'alfred-v1' . $comum . $pubEf . $pubMac, true);
    $txt = sodium_crypto_aead_chacha20poly1305_ietf_decrypt(substr($bruto, 44), $pubEf, $nonce, $chave);
    return $txt === false ? null : json_decode($txt, true);
}

function evento(string $jid, string $id, array $message): array
{
    return ['event' => 'messages.upsert', 'data' => [
        'key' => ['remoteJid' => $jid, 'id' => $id, 'fromMe' => false],
        'message' => $message, 'messageTimestamp' => 1_799_999_000, 'pushName' => 'Fulano',
    ]];
}

// ── Webhook → entrada cifrada ──
$pdo = banco();
$s = new AlfredService($pdo, base64_encode($pubMac), $relogio);
$evt = evento('5511999999999@s.whatsapp.net', 'M1', ['conversation' => 'mensagem secreta do teste']);
ok($s->guardarDoWebhook($evt) === 1, 'webhook grava mensagem de texto');
ok($s->guardarDoWebhook($evt) === 0, 'webhook repetido não duplica');
$msgs = $s->buscar(10);
ok(count($msgs) === 1 && str_starts_with($msgs[0]['cifrado'], 'v1.'), 'buscar devolve cifrado v1.');
ok(!str_contains($pdo->query('SELECT cifrado FROM alfred_entrada')->fetchColumn(), 'mensagem secreta'), 'texto não fica legível no banco');
$aberto = abrir($msgs[0]['cifrado'], $skMac, $pubMac);
ok(($aberto['texto'] ?? null) === 'mensagem secreta do teste' && ($aberto['nome'] ?? null) === 'Fulano', 'chave do Mac abre a mensagem');
ok($s->confirmar([$msgs[0]['id']]) === 1 && $s->buscar(10) === [], 'confirmar apaga do servidor');

ok($s->guardarDoWebhook(evento('status@broadcast', 'M2', ['conversation' => 'x'])) === 0, 'ignora status@broadcast');
ok($s->guardarDoWebhook(evento('123@newsletter', 'M3', ['conversation' => 'x'])) === 0, 'ignora newsletter');
ok($s->guardarDoWebhook(evento('5511@s.whatsapp.net', 'M4', ['reactionMessage' => ['text' => '👍']])) === 0, 'ignora reação');
ok($s->guardarDoWebhook(['event' => 'connection.update', 'data' => []]) === 0, 'ignora outros eventos');

$semChave = new AlfredService(banco(), null, $relogio);
$r = null;
try { $r = $semChave->guardarDoWebhook($evt); } catch (\Throwable $e) { $r = 'exceção'; }
ok($r === 0, 'sem chave do Mac: não grava e não quebra');
$semChave2 = new AlfredService(banco(), 'curta', $relogio);
try { $r = $semChave2->guardarDoWebhook($evt); } catch (\Throwable $e) { $r = 'exceção'; }
ok($r === 0, 'chave inválida: não grava e não quebra');

// ── Itens e decisões ──
$pdo = banco();
$s = new AlfredService($pdo, base64_encode($pubMac), $relogio);
ok($s->publicarItens([['chave' => 'k1', 'canal' => 'whatsapp', 'conversa' => 'c1', 'remetente' => 'Ana',
    'resumo' => 'resumo 1', 'rascunho' => 'olá', 'pilha' => 'voce']]) === 1, 'publica item novo');
$id = (int)$pdo->query("SELECT id FROM alfred_itens WHERE chave='k1'")->fetchColumn();
$d = $s->decidir($id, 'lido', []);
ok(($d['estado'] ?? null) === 'lido', 'decidir lido');
ok($s->publicarItens([['chave' => 'k1', 'remetente' => 'Ana', 'resumo' => 'resumo novo', 'pilha' => 'voce']]) === 0,
    'Mac não sobrescreve item já decidido');
ok($pdo->query("SELECT resumo FROM alfred_itens WHERE id=$id")->fetchColumn() === 'resumo 1', 'resumo antigo mantido');

function codigo(callable $f): int
{
    try { $f(); } catch (DomainException $e) { return $e->getCode(); }
    return 0;
}
ok(codigo(fn() => $s->decidir($id, 'enviar', ['texto' => 'x'])) === 409, 'enviar em item decidido → 409');
ok(codigo(fn() => $s->decidir(9999, 'lido', [])) === 404, 'item inexistente → 404');
$s->publicarItens([['chave' => 'k2', 'remetente' => 'Bia', 'resumo' => 'r', 'pilha' => 'rascunho']]);
$id2 = (int)$pdo->query("SELECT id FROM alfred_itens WHERE chave='k2'")->fetchColumn();
ok(codigo(fn() => $s->decidir($id2, 'enviar', ['texto' => '  '])) === 400, 'enviar texto vazio → 400');
ok(codigo(fn() => $s->decidir($id2, 'mover', ['pilha' => 'xx'])) === 400, 'pilha inválida → 400');
ok(codigo(fn() => $s->decidir($id2, 'inventada', [])) === 400, 'decisão inválida → 400');
ok(($s->decidir($id2, 'enviar', ['texto' => 'Pode sim'])['estado'] ?? null) === 'aprovado', 'enviar → aprovado (Mac envia)');
$dec = $s->decisoes();
ok(count($dec) === 2 && in_array('Pode sim', array_column($dec, 'texto_final'), true), 'decisões chegam ao Mac');
ok($s->decisoes() === [], 'decisões entregues uma vez só');
$s->resultado('k2', true, '');
ok($pdo->query("SELECT estado FROM alfred_itens WHERE id=$id2")->fetchColumn() === 'enviado', 'resultado ok → enviado');
$res = $s->resumo();
ok(count($res['itens']) === 2 && $res['mac']['online'] === false, 'resumo lista itens e Mac offline');

// ── Saúde (sinal de vida) ──
$t = 1_800_000_000;
$pdo = banco();
$s = new AlfredService($pdo, null, $relogio);
$sd = $s->saude();
ok($sd['online'] === false && $sd['visto_ha_s'] === null, 'saúde: nunca conectou');
$s->status(['versao' => 'alfred-mac 1.0', 'estado' => 'aguardando', 'ciclo_ligado' => false, 'ao_vivo_ligado' => true]);
$t += 100;
$sd = $s->saude();
ok($sd['online'] === true && $sd['visto_ha_s'] === 100 && $sd['versao'] === 'alfred-mac 1.0'
    && $sd['estado'] === 'aguardando' && $sd['ao_vivo'] === true && $sd['ciclo'] === false, 'saúde: online com detalhes');
$t += 100;
$sd = $s->saude();
ok($sd['online'] === false && $sd['visto_ha_s'] === 200, 'saúde: offline depois de 180 s');

// ── Ao vivo e faxina ──
$s->gravarAoVivo([['tipo' => 'voce', 'texto' => 'que horas são', 'quando' => $t], ['tipo' => 'hacker', 'texto' => 'x']]);
$av = $s->aoVivo(0);
ok(count($av['eventos']) === 1 && $av['eventos'][0]['texto'] === 'que horas são', 'ao vivo grava só tipos válidos');
$ins = $pdo->prepare('INSERT INTO alfred_ao_vivo (quando, tipo, texto) VALUES (?, ?, ?)');
for ($i = 0; $i < 1005; $i++) $ins->execute([$t, 'info', "e$i"]);
$s->faxina();
ok((int)$pdo->query('SELECT COUNT(*) FROM alfred_ao_vivo')->fetchColumn() === 1000, 'faxina deixa 1000 linhas de ao vivo');

// ── Revisão: status mesclado e corrida Mac × painel ──
$t = 1_800_000_000;
$s = new AlfredService(banco(), null, $relogio);
$s->status(['versao' => 'v', 'estado' => 'ouvindo', 'ciclo_ligado' => true, 'ao_vivo_ligado' => true]);
$s->status(['versao' => 'v', 'ciclo' => '3 triadas', 'whatsapp_ok' => true]);   // o ciclo manda outros campos
$sd = $s->saude();
ok($sd['estado'] === 'ouvindo' && $sd['ciclo'] === true && $sd['ao_vivo'] === true, 'status do ciclo não apaga o do sinal de vida');
ok(($s->resumo()['mac']['detalhes']['ciclo'] ?? null) === '3 triadas', 'status do sinal de vida não apaga o do ciclo');

// O Mac lê o item como aberto, o Ryan aprova no meio, e só então o Mac grava.
class StmtGancho extends PDOStatement
{
    public static ?Closure $depoisDoSelect = null;
    protected function __construct() {}
    public function execute(?array $params = null): bool
    {
        $r = parent::execute($params);
        if (self::$depoisDoSelect && str_starts_with($this->queryString, 'SELECT id, estado FROM alfred_itens')) {
            $f = self::$depoisDoSelect; self::$depoisDoSelect = null; $f();
        }
        return $r;
    }
}
foreach ([['resolvido' => true], ['resumo' => 'resumo novo do Mac']] as $extra) {
    $pdo = banco();
    $s = new AlfredService($pdo, null, $relogio);
    $s->publicarItens([['chave' => 'k9', 'remetente' => 'Ana', 'resumo' => 'r', 'pilha' => 'voce']]);
    $id9 = (int)$pdo->query("SELECT id FROM alfred_itens WHERE chave='k9'")->fetchColumn();
    $pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, [StmtGancho::class, []]);
    StmtGancho::$depoisDoSelect = fn() => $s->decidir($id9, 'enviar', ['texto' => 'Pode sim']);
    $n = $s->publicarItens([['chave' => 'k9', 'remetente' => 'Ana', 'pilha' => 'voce'] + $extra]);
    $row = $pdo->query("SELECT estado, resumo FROM alfred_itens WHERE id=$id9")->fetch();
    ok($row['estado'] === 'aprovado' && $row['resumo'] === 'r' && $n === 0,
        'Mac não sobrescreve aprovação feita no meio (' . array_key_first($extra) . ')');
}

// ── Pedidos pelo celular ──
$t = 1_800_000_000;
$s = new AlfredService(banco(), null, $relogio);
ok(codigo(fn() => $s->pedir('   ')) === 400, 'pedido vazio → 400');
ok(codigo(fn() => $s->pedir(str_repeat('a', 2001))) === 400, 'pedido longo demais → 400');
$p1 = $s->pedir(' que horas são ');
$novos = $s->pedidosNovos();
ok(count($novos) === 1 && $novos[0]['id'] === $p1 && $novos[0]['texto'] === 'que horas são', 'Mac recebe o pedido');
ok($s->pedidosNovos() === [], 'pedido entregue ao Mac uma vez só');
$s->responderPedido($p1, 'São 10h', true);
$c = $s->conversa();
ok($c[0]['estado'] === 'respondido' && $c[0]['resposta'] === 'São 10h', 'resposta aparece na conversa');
$s->responderPedido($p1, 'outra', true);
ok($s->conversa()[0]['resposta'] === 'São 10h', 'resposta repetida não sobrescreve');
$p2 = $s->pedir('oi');
$t += 121;
$s->faxina();
$c = $s->conversa(); $ult = end($c);
ok($ult['id'] === $p2 && $ult['estado'] === 'novo', 'Mac offline: pedido espera na fila (não expira em 120 s)');
ok($s->pedidosNovos()[0]['id'] === $p2, 'Mac volta e pega o pedido da fila');
$t += 60;
$s->faxina();
$c = $s->conversa(); $ult = end($c);
ok($ult['estado'] === 'pegou', 'prazo de resposta conta de quando o Mac pegou');
$t += 61;
$s->faxina();
$c = $s->conversa();
$ult = end($c);
ok($ult['id'] === $p2 && $ult['estado'] === 'erro' && $ult['resposta'] === 'O Alfred não respondeu a tempo.', 'pegou e não respondeu em 120 s → erro');
$s->responderPedido($p2, 'tarde demais', true);
$c = $s->conversa(); $ult = end($c);
ok($ult['estado'] === 'erro', 'resposta atrasada não ressuscita o pedido');
$pf = $s->pedir('fila velha');
$t += AlfredService::FILA_EXPIRA + 1;
$s->faxina();
$c = $s->conversa(); $ult = end($c);
ok($ult['id'] === $pf && $ult['estado'] === 'erro', 'pedido na fila por mais de 12 h não roda mais');
$s->pedir('a'); $s->pedir('b');
ok(count($s->pedidosNovos()) === 1, 'Mac pega um pedido por vez');
for ($i = 0; $i < 35; $i++) $s->pedir("p$i");
$c = $s->conversa();
ok(count($c) === 30 && $c[0]['id'] < $c[29]['id'], 'conversa: últimos 30 em ordem');

// ── Ligar o Alfred pelo celular (vigia do Mac) ──
$t = 1_800_000_000;
$s = new AlfredService(banco(), null, $relogio);
ok($s->vigia() === false, 'vigia sem pedido de ligar → não abre');
ok($s->saude()['vigia_ha_s'] === 0, 'saúde mostra o vigia visto agora (Mac acordado)');
$s->pedirAtivacao();
ok($s->vigia() === true, 'pedido de ligar → vigia abre o Alfred');
$s->status(['versao' => '1']);
ok($s->vigia() === false && $s->saude()['ativar_pedido_em'] === null, 'Alfred mandou sinal de vida → pedido de ligar some');
$s->pedirAtivacao();
$t += AlfredService::FILA_EXPIRA + 1;
ok($s->vigia() === false, 'pedido de ligar com mais de 12 h é ignorado');

// ── Documentos versionados (memória, regras, rotina…) ──
$t = 1_800_000_000;
$s = new AlfredService(banco(), null, $relogio);
$r = $s->gravarDocumento('memoria', 0, ['op' => 'substituir_tudo', 'conteudo' => [['fato' => 'a']]], 'mac');
ok($r['ok'] === true && $r['versao'] === 1, 'documento novo → versão 1');
$r = $s->gravarDocumento('memoria', 0, ['op' => 'substituir_tudo', 'conteudo' => [['fato' => 'z']]], 'mac');
ok(($r['conflito'] ?? false) === true && $r['versao'] === 1 && json_encode($r['conteudo']) === json_encode([['fato' => 'a']]), 'base velha → conflito com o atual');
$r = $s->gravarDocumento('memoria', 1, ['op' => 'acrescentar', 'item' => ['fato' => 'b']], 'mac');
ok($r['versao'] === 2 && count($r['conteudo']) === 2, 'acrescentar');
$r = $s->gravarDocumento('memoria', 2, ['op' => 'remover_contendo', 'campo' => 'fato', 'trecho' => 'A'], 'mac');
ok(json_encode($r['conteudo']) === json_encode([['fato' => 'b']]), 'remover_contendo sem diferenciar maiúsculas');
$r = $s->gravarDocumento('memoria', 3, ['op' => 'editar_indice', 'indice' => 0, 'campo' => 'fato', 'texto' => 'c'], 'painel');
ok(json_encode($r['conteudo']) === json_encode([['fato' => 'c']]), 'editar_indice');
ok(codigo(fn() => $s->gravarDocumento('memoria', 4, ['op' => 'remover_indice', 'indice' => 5], 'mac')) === 400, 'índice inválido → 400');
ok(codigo(fn() => $s->gravarDocumento('senhas', 0, ['op' => 'substituir_tudo', 'conteudo' => []], 'mac')) === 400, 'chave desconhecida → 400');
ok(codigo(fn() => $s->gravarDocumento('memoria', 4, ['op' => 'inventada'], 'mac')) === 400, 'operação desconhecida → 400');
$s->gravarDocumento('atalhos', 0, ['op' => 'substituir_tudo', 'conteudo' => [['nome' => 'cinema'], ['nome' => 'foco']]], 'mac');
$r = $s->gravarDocumento('atalhos', 1, ['op' => 'remover_chave', 'campo' => 'nome', 'valor' => 'cinema'], 'mac');
ok(json_encode($r['conteudo']) === json_encode([['nome' => 'foco']]), 'remover_chave');
ok(codigo(fn() => $s->editarMemoria(['chave' => 'identidade', 'versao_base' => 0, 'op' => ['op' => 'substituir_tudo', 'conteudo' => []]])) === 400, 'painel não edita identidade');
ok(codigo(fn() => $s->editarMemoria(['chave' => 'memoria', 'versao_base' => 4, 'op' => ['op' => 'acrescentar', 'item' => ['fato' => '  ']]])) === 400, 'painel não acrescenta fato vazio');
ok(codigo(fn() => $s->editarMemoria(['chave' => 'memoria', 'versao_base' => 1, 'op' => ['op' => 'remover_indice', 'indice' => 0]])) === 409, 'painel com base velha → 409');
ok(($s->editarMemoria(['chave' => 'memoria', 'versao_base' => 4, 'op' => ['op' => 'remover_indice', 'indice' => 0]])['versao'] ?? 0) === 5, 'painel apaga memória');
$docs = $s->documentos(0);
ok(count($docs) === 2 && is_array($docs[0]['conteudo']), 'documentos devolve as chaves com conteúdo');
ok($s->documentos($t) === [], 'documentos desde agora → vazio');
$s2 = new AlfredService(banco(), null, $relogio);
$s2->gravarDocumento('regras', 0, ['op' => 'acrescentar', 'item' => ['regra' => 'r'], 'id' => 'op1'], 'mac');
$r = $s2->gravarDocumento('regras', 0, ['op' => 'acrescentar', 'item' => ['regra' => 'r'], 'id' => 'op1'], 'mac');
ok($r['ok'] === true && $r['versao'] === 1 && count($r['conteudo']) === 1, 'reenvio do mesmo id não duplica');
$m = $s->memoria();
ok($m['memoria']['versao'] === 5 && $m['regras']['versao'] === 0 && $m['regras']['conteudo'] === [], 'memoria() para o painel');

// ── Cérebro da memória: painel acrescenta, troca região, apaga receita e correção ──
$s = new AlfredService(banco(), null, $relogio);
$r = $s->editarMemoria(['chave' => 'memoria', 'versao_base' => 0, 'op' => ['op' => 'acrescentar',
    'item' => ['fato' => '  Bruno é colega  ', 'regiao' => 'pessoas', 'extra' => 'x', 'quando' => 'ontem']]]);
$it = (array)$r['conteudo'][0];
ok($r['versao'] === 1 && $it['fato'] === 'Bruno é colega' && $it['regiao'] === 'pessoas' && !isset($it['extra'])
   && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $it['quando']), 'painel acrescenta memória (só fato, quando, região)');
$r = $s->editarMemoria(['chave' => 'memoria', 'versao_base' => 1, 'op' => ['op' => 'acrescentar', 'item' => ['fato' => 'sem região']]]);
ok(!isset(((array)$r['conteudo'][1])['regiao']), 'sem região: o Alfred escolhe');
ok(codigo(fn() => $s->editarMemoria(['chave' => 'memoria', 'versao_base' => 2, 'op' => ['op' => 'acrescentar', 'item' => ['fato' => 'x', 'regiao' => 'senhas']]])) === 400, 'região inválida → 400');
ok(codigo(fn() => $s->editarMemoria(['chave' => 'memoria', 'versao_base' => 2, 'op' => ['op' => 'acrescentar', 'item' => ['fato' => str_repeat('a', 2001)]]])) === 400, 'fato longo → 400');
$r = $s->editarMemoria(['chave' => 'memoria', 'versao_base' => 2, 'op' => ['op' => 'editar_indice', 'indice' => 1, 'campo' => 'regiao', 'texto' => 'preferencias']]);
ok(((array)$r['conteudo'][1])['regiao'] === 'preferencias' && ((array)$r['conteudo'][1])['fato'] === 'sem região', 'painel troca a região');
ok(codigo(fn() => $s->editarMemoria(['chave' => 'memoria', 'versao_base' => 3, 'op' => ['op' => 'editar_indice', 'indice' => 1, 'campo' => 'regiao', 'texto' => 'x']])) === 400, 'troca para região inválida → 400');
$r = $s->editarMemoria(['chave' => 'memoria', 'versao_base' => 3, 'op' => ['op' => 'editar_indice', 'indice' => 0, 'campo' => 'quando', 'texto' => 'Bruno é amigo']]);
ok(((array)$r['conteudo'][0])['fato'] === 'Bruno é amigo' && ((array)$r['conteudo'][0])['quando'] !== 'Bruno é amigo', 'outro campo vira edição do fato');
$s->gravarDocumento('receitas', 0, ['op' => 'substituir_tudo', 'conteudo' => [['nome' => 'PIX'], ['nome' => 'iFood']]], 'mac');
$r = $s->editarMemoria(['chave' => 'receitas', 'versao_base' => 1, 'op' => ['op' => 'remover_chave', 'valor' => 'PIX']]);
ok(json_encode($r['conteudo']) === json_encode([['nome' => 'iFood']]), 'painel apaga receita pelo nome');
ok(codigo(fn() => $s->editarMemoria(['chave' => 'receitas', 'versao_base' => 2, 'op' => ['op' => 'acrescentar', 'item' => ['nome' => 'x']]])) === 400, 'painel não cria receita');
$r = $s->editarMemoria(['chave' => 'correcoes', 'versao_base' => 0, 'op' => ['op' => 'acrescentar', 'item' => ['errado' => 'Data Force', 'certo' => 'Delta Force', 'x' => 1]]]);
ok(json_encode($r['conteudo']) === json_encode([['errado' => 'Data Force', 'certo' => 'Delta Force']]), 'painel acrescenta correção');
ok(codigo(fn() => $s->editarMemoria(['chave' => 'correcoes', 'versao_base' => 1, 'op' => ['op' => 'acrescentar', 'item' => ['errado' => 'ab', 'certo' => 'x']]])) === 400, 'correção curta → 400');
$r = $s->editarMemoria(['chave' => 'correcoes', 'versao_base' => 1, 'op' => ['op' => 'remover_chave', 'valor' => 'Data Force']]);
ok($r['conteudo'] === [], 'painel apaga correção');
$m = $s->memoria();
ok(isset($m['receitas'], $m['correcoes']), 'memoria() traz receitas e correções');
$g = ['op' => 'editar_indice', 'indice' => 0, 'campo' => 'regiao', 'texto' => 'geral', 'se_campo' => 'fato', 'se_valor' => 'outro'];
ok(json_encode(AlfredService::aplicarOperacao([['fato' => 'a']], $g)) === json_encode([['fato' => 'a']]), 'guarda: item trocado não é editado');
ok(json_encode(AlfredService::aplicarOperacao([['fato' => 'a']], ['indice' => 7] + $g)) === json_encode([['fato' => 'a']]), 'guarda: índice fora não dá erro');
$v = $s->memoria()['memoria']['versao'];
ok(codigo(fn() => $s->editarMemoria(['chave' => 'memoria', 'versao_base' => $v, 'op' => ['op' => 'editar_indice', 'indice' => 0, 'campo' => 'regiao', 'texto' => 'geral', 'se_valor' => 'não é este']])) === 409, 'painel: fato mudou de lugar → 409');
$s->gravarAoVivo([['tipo' => 'lembranca', 'texto' => '{"termos":["corte"],"memoria":[0]}']]);
ok(($s->tela(0)['eventos'][0]['tipo'] ?? '') === 'lembranca', 'ao vivo aceita lembranca');

// ── Backup do cofre do Obsidian ──
$t = 1_800_000_000;
$pdo = banco();
$s = new AlfredService($pdo, null, $relogio);
$arq = fn($c, $txt = 'x') => ['caminho' => $c, 'conteudo' => $txt, 'binario' => false, 'hash' => md5($txt)];
$s->cerebroGravar([$arq('a.md'), $arq('../x.md'), $arq('/etc/y.md'), $arq('')], []);
ok(array_keys($s->cerebroHashes()) === ['a.md'], 'caminho perigoso ignorado');
$s->cerebroGravar([], ['a.md']);
ok($s->cerebroHashes() === [] && $s->cerebroBaixar('')['arquivos'] === [], 'apagado some das listas');
ok((int)$pdo->query("SELECT COUNT(*) FROM alfred_cerebro")->fetchColumn() === 1, 'apagado continua guardado');
$s->cerebroGravar([$arq('a.md', 'novo')], []);
ok(($s->cerebroHashes()['a.md'] ?? '') === md5('novo'), 'regravar ressuscita');
$s->cerebroGravar([], ['a.md']);
$t += 86400 * 31;
$s->faxina();
ok((int)$pdo->query("SELECT COUNT(*) FROM alfred_cerebro")->fetchColumn() === 0, 'apagado há 31 dias sai de vez');
$s->cerebroGravar([$arq('b.md'), $arq('c.md'), $arq('d/e.md')], []);
$p0 = $s->cerebroBaixar('', 2); $p1 = $s->cerebroBaixar(end($p0['arquivos'])['caminho'], 2);
ok(count($p0['arquivos']) === 2 && $p0['mais'] === true && count($p1['arquivos']) === 1 && $p1['mais'] === false, 'baixar paginado por tamanho');
$s->cerebroGravar([$arq('z.bin', str_repeat('x', 10))], []);
$pz = $s->cerebroBaixar('d/e.md', 3);
ok(count($pz['arquivos']) === 1 && $pz['arquivos'][0]['caminho'] === 'z.bin', 'arquivo maior que a página vem sozinho');
ok($p0['arquivos'][0]['caminho'] === 'b.md' && $p0['arquivos'][0]['binario'] === false, 'baixar ordenado com binario');
$s->gravarAoVivo([['tipo' => 'memoria', 'texto' => 'salva — x'], ['tipo' => 'pedido', 'texto' => 'oi']]);
$ev = $s->aoVivo(0)['eventos'];
ok(count($ev) === 2 && $ev[0]['tipo'] === 'memoria', 'ao vivo aceita tipos novos');
$jt = '{"objetivo":"pizza","plano":["abrir","pagar"],"feitos":1,"agora":"carrinho","fim":null,"aguardando":null}';
$s->gravarAoVivo([['tipo' => 'tarefa', 'texto' => $jt]]);
$evt = array_values(array_filter($s->aoVivo(0)['eventos'], fn($e) => $e['tipo'] === 'tarefa'));
ok(count($evt) === 1 && $evt[0]['texto'] === $jt, 'ao vivo aceita tarefa com o JSON intacto');
$s->gravarAoVivo([['tipo' => 'convidado', 'texto' => 'Rosânia: Oi, Alfred']]);
$evt = array_values(array_filter($s->aoVivo(0)['eventos'], fn($e) => $e['tipo'] === 'convidado'));
ok(count($evt) === 1 && $evt[0]['texto'] === 'Rosânia: Oi, Alfred', 'ao vivo aceita fala de convidado');

// ── Objetos JSON preservados (chaves numéricas e {} não viram lista) ──
$t = 1_800_000_000;
$s = new AlfredService(banco(), null, $relogio);
$rotina = '{"expediente":{"0":["07:00","18:00"],"4":["07:00","17:06"]},"excecoes":{}}';
$corpo = json_decode('{"chave":"rotina","versao_base":0,"op":{"op":"substituir_tudo","conteudo":' . $rotina . '}}');
$s->gravarDocumento($corpo->chave, $corpo->versao_base, (array)$corpo->op, 'mac');
$doc = $s->documentos(0)[0];
ok(json_encode($doc['conteudo']) === $rotina, 'rotina volta do banco como objeto');
$atalho = '[{"nome":"foco","passos":[{"acao":"x","args":{}}]}]';
$corpo = json_decode('{"op":{"op":"substituir_tudo","conteudo":' . $atalho . '}}');
$s->gravarDocumento('atalhos', 0, (array)$corpo->op, 'mac');
$item = json_decode('{"op":{"op":"acrescentar","item":{"nome":"cinema","passos":[{"acao":"y","args":{}}]}}}');
$r = $s->gravarDocumento('atalhos', 1, (array)$item->op, 'mac');
ok(json_encode($r['conteudo']) === '[{"nome":"foco","passos":[{"acao":"x","args":{}}]},{"nome":"cinema","passos":[{"acao":"y","args":{}}]}]', 'args {} continua objeto');
$r = $s->gravarDocumento('atalhos', 2, ['op' => 'remover_chave', 'campo' => 'nome', 'valor' => 'foco'], 'mac');
ok(json_encode($r['conteudo']) === '[{"nome":"cinema","passos":[{"acao":"y","args":{}}]}]', 'remover_chave com objetos');
ok(json_encode($s->memoria()['rotina']['conteudo']) === $rotina, 'painel recebe a rotina como objeto');

// ── Tela (HUD): texto completo, telemetria, tela aberta ──
$t = 1_800_000_000;
$pdo = banco();
$s = new AlfredService($pdo, null, $relogio);
$s->publicarItens([['chave' => 'm1', 'remetente' => 'Mãe', 'resumo' => 'almoço', 'pilha' => 'voce', 'texto' => "12:00 Vem almoçar domingo?"],
                   ['chave' => 'm2', 'remetente' => 'Loja', 'resumo' => 'promo', 'pilha' => 'ignorar', 'texto' => 'x'],
                   ['chave' => 'm3', 'remetente' => 'Banco', 'resumo' => 'fatura', 'pilha' => 'rascunho', 'texto' => 'Sua fatura', 'recebido_em' => $t]]);
$id1 = (int)$pdo->query("SELECT id FROM alfred_itens WHERE chave='m1'")->fetchColumn();
$id3 = (int)$pdo->query("SELECT id FROM alfred_itens WHERE chave='m3'")->fetchColumn();
ok($s->mensagem($id1)['texto'] === "12:00 Vem almoçar domingo?", 'mensagem completa');
ok(codigo(fn() => $s->mensagem(99999)) === 404, 'mensagem inexistente → 404');
$tela = $s->tela(0);
ok(count($tela['mensagens']) === 2 && !array_key_exists('texto', $tela['mensagens'][0]), 'tela: só voce/rascunho abertos, sem texto');
$s->decidir($id1, 'lido', []);
ok($s->mensagem($id1)['texto'] === null, 'resolvida → texto apagado');
$t += 86400 * 8;
$s->faxina();
ok($s->mensagem($id3)['texto'] === null && $s->mensagem($id3)['estado'] === 'aberto', '7 dias → texto apagado, item continua');
$s->telemetria(['cpu' => 22.5, 'ram' => 61, 'bateria' => 84, 'na_tomada' => false, 'latencia_ms' => 120]);
ok(($s->tela(0)['mac']['telemetria']['cpu'] ?? null) === 22.5, 'telemetria aparece na tela');
$t += 31;
ok($s->tela(0)['mac']['telemetria'] === null, 'telemetria velha some');
ok($s->tela(0)['ias'] === null, 'IAs: nada medido ainda');
$s->ias(['em_uso' => 'plano', 'chatgpt' => null, 'claude' => ['conectado' => true, 'plano' => 'pro', 'email' => 'a@b.c', 'janelas' => [
    ['nome' => '5h', 'pct' => 142, 'renova_em' => $t + 60], ['nome' => '<b>', 'pct' => 1], ['nome' => 'semana', 'pct' => 'x'], 'lixo']]]);
$t += 90000;
$ias = $s->tela(0)['ias'];
ok($ias['claude'] === ['conectado' => true, 'plano' => 'pro', 'janelas' => [['nome' => '5h', 'pct' => 100, 'renova_em' => $t - 90000 + 60]]],
    'IAs: só campos conhecidos, dentro dos limites');
ok($ias['em_uso'] === 'plano' && $ias['chatgpt'] === null && $ias['quando'] === $t - 90000, 'IAs: último valor fica com a hora da medição');
$s->ias(['em_uso' => 'chatgpt']);
ok($s->tela(0)['ias']['em_uso'] === 'chatgpt', 'IAs: ChatGPT na reserva');
$s->ias(['em_uso' => ['x']]);
ok($s->tela(0)['ias']['em_uso'] === 'api', 'IAs: em_uso desconhecido vira api');
$t += 100;
ok($s->telaAberta() === false, 'tela fechada sem consulta');
$s->tela(0);
ok($s->telaAberta() === true, 'tela aberta logo depois de consultada');
$t += 16;
ok($s->telaAberta() === false, 'tela fechada depois de 15 s');
$s->gravarDocumento('regras', 0, ['op' => 'acrescentar', 'item' => ['regra' => 'r']], 'mac');
ok($s->tela(0)['memoria_versao']['regras'] === 1 && $s->tela(0)['memoria_versao']['memoria'] === 0, 'versões da memória na tela');
ok(isset($s->tela(0)['pedidos']) && isset($s->tela(0)['eventos']), 'tela traz pedidos e eventos');

// texto completo só para o que aparece na tela (voce/rascunho); mover para ignorar apaga
$t = 1_800_000_000;
$pdo = banco();
$s = new AlfredService($pdo, null, $relogio);
$s->publicarItens([['chave' => 'g1', 'remetente' => 'Grupo', 'resumo' => 'promo', 'pilha' => 'ignorar', 'texto' => 'oferta'],
                   ['chave' => 'g2', 'remetente' => 'Ana', 'resumo' => 'oi', 'pilha' => 'voce', 'texto' => 'oi tudo bem']]);
$g1 = (int)$pdo->query("SELECT id FROM alfred_itens WHERE chave='g1'")->fetchColumn();
$g2 = (int)$pdo->query("SELECT id FROM alfred_itens WHERE chave='g2'")->fetchColumn();
ok($s->mensagem($g1)['texto'] === null, 'ignorar não guarda texto completo');
$s->decidir($g2, 'mover', ['pilha' => 'ignorar']);
ok($s->mensagem($g2)['texto'] === null, 'mover para ignorar apaga o texto');
foreach (['enviar' => ['texto' => 'ok'], 'descartar' => []] as $dec => $extra) {
    $s->publicarItens([['chave' => "d-$dec", 'remetente' => 'X', 'resumo' => 'r', 'pilha' => 'voce', 'texto' => 'segredo']]);
    $id = (int)$pdo->query("SELECT id FROM alfred_itens WHERE chave='d-$dec'")->fetchColumn();
    $s->decidir($id, $dec, $extra);
    ok($s->mensagem($id)['texto'] === null, "$dec apaga o texto");
}
$s->publicarItens([['chave' => 'r1', 'remetente' => 'X', 'resumo' => 'r', 'pilha' => 'voce', 'texto' => 'segredo']]);
$s->resultado('r1', true, '');
ok($pdo->query("SELECT texto FROM alfred_itens WHERE chave='r1'")->fetchColumn() === null, 'resultado apaga o texto');
$s->publicarItens([['chave' => 'v1', 'remetente' => 'X', 'resumo' => 'r', 'pilha' => 'voce', 'texto' => 'segredo']]);
$s->publicarItens([['chave' => 'v1', 'resolvido' => true]]);
ok($pdo->query("SELECT texto FROM alfred_itens WHERE chave='v1'")->fetchColumn() === null, 'resolvido pelo Mac apaga o texto');

// ── Mapa do cofre ──
$pdo = banco();
$s = new AlfredService($pdo, null, $relogio);
$s->cerebroGravar([
    $arq('00 Início/Home.md', "---\nresumo: \"Começo de tudo\"\n---\n# Home\nVer [[Barao Finance]] e [[02 Projetos/Kyvra|Kyvra]] e [[Fantasma]]."),
    $arq('02 Projetos/Barao Finance.md', "# Barão\nApp de **finanças** com [[home]], [[PHP#versão]] e [[06 Stack/PHP|a linguagem]]."),
    $arq('02 Projetos/Kyvra.md', 'Sem links.'),
    $arq('06 Stack/PHP.md', 'Linguagem.'),
    $arq('90 Templates/Projeto.md', '[[Home]]'),
    $arq('.obsidian/app.json', '{}'),
], []);
$m = $s->mapa();
$nomes = array_column($m['notas'], 'nome', 'id');
ok(count($m['notas']) === 4 && !in_array('Projeto', $nomes, true), 'mapa: só notas, sem templates nem .obsidian');
$pares = array_map(function ($l) use ($nomes) { $p = [$nomes[$l[0]], $nomes[$l[1]]]; sort($p); return implode('-', $p); }, $m['ligacoes']);
sort($pares);
ok($pares === ['Barao Finance-Home', 'Barao Finance-PHP', 'Home-Kyvra'], 'mapa: ligações por nome, caminho e apelido, sem repetir nem fantasma');
$home = $m['notas'][array_search('Home', $nomes, true)];
ok($home['pasta'] === 'Início' && $home['resumo'] === 'Começo de tudo', 'mapa: pasta sem número e resumo do frontmatter');
$bf = $m['notas'][array_search('Barao Finance', $nomes, true)];
ok($bf['resumo'] === 'App de finanças com home, PHP e a linguagem.', 'mapa: resumo do texto sem markdown: ' . $bf['resumo']);

// texto de 7 dias some também quando só a tela é usada (Mac desligado, sem faxina)
$t = 1_800_000_000;
$pdo = banco();
$s = new AlfredService($pdo, null, $relogio);
$s->publicarItens([['chave' => 'k1', 'remetente' => 'X', 'resumo' => 'r', 'pilha' => 'voce', 'texto' => 'segredo', 'recebido_em' => $t]]);
$t += 86400 * 8;
$s->tela(0);
ok($pdo->query("SELECT texto FROM alfred_itens WHERE chave='k1'")->fetchColumn() === null, 'tela apaga texto com mais de 7 dias');

echo $falhas ? "\n$falhas falha(s)\n" : "\ntodos ok\n";
exit($falhas ? 1 : 0);
