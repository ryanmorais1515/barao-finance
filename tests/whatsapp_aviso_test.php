<?php
// Aviso de WhatsApp para o Alfred: some se o Ryan responder antes do Alfred avisar. SQLite na memória.
// Rodar: php tests/whatsapp_aviso_test.php
declare(strict_types=1);

require __DIR__ . '/../backend/services/WhatsappService.php';

$falhas = 0;
function ok(bool $cond, string $nome): void
{
    global $falhas;
    echo ($cond ? 'ok   ' : 'FALHA') . "  $nome\n";
    if (!$cond) $falhas++;
}

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
// tabelas já criadas (o CREATE do serviço usa sintaxe do Postgres)
$pdo->exec("CREATE TABLE app_schema_migrations (chave TEXT PRIMARY KEY, aplicado_em TEXT)");
$pdo->exec("INSERT INTO app_schema_migrations (chave) VALUES ('jarvis_avisos_v1')");
$pdo->exec("CREATE TABLE jarvis_avisos (id INTEGER PRIMARY KEY AUTOINCREMENT, quem TEXT NOT NULL, criado_em TEXT)");
$ref = new ReflectionClass(WhatsappService::class);
$s = $ref->newInstanceWithoutConstructor();
$ref->getProperty('pdo')->setValue($s, $pdo);
$ref->getProperty('cfg')->setValue($s, []);
$aviso = $ref->getMethod('avisoParaJarvis');
$lista = ['5511999990000' => 'Alice'];
$conta = fn() => (int)$pdo->query("SELECT COUNT(*) FROM jarvis_avisos WHERE quem = 'Alice'")->fetchColumn();

$aviso->invoke($s, ['remoteJid' => '5511999990000@s.whatsapp.net', 'fromMe' => false], [], $lista);
ok($conta() === 1, 'mensagem dela vira aviso');
$pdo->exec("DELETE FROM jarvis_avisos");
$pdo->exec("INSERT INTO jarvis_avisos (quem) VALUES ('Alice')");
$aviso->invoke($s, ['remoteJid' => '5511999990000@s.whatsapp.net', 'fromMe' => true], [], $lista);
ok($conta() === 0, 'resposta do Ryan cancela o aviso pendente');
$aviso->invoke($s, ['remoteJid' => '5511888880000@s.whatsapp.net', 'fromMe' => false], [], $lista);
ok((int)$pdo->query('SELECT COUNT(*) FROM jarvis_avisos')->fetchColumn() === 0, 'quem não está na lista não gera aviso');

echo $falhas ? "\n$falhas falha(s)\n" : "\ntodos ok\n";
exit($falhas ? 1 : 0);
