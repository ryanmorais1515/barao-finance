<?php
/**
 * ENDPOINT — /backend/api/senha.php  (senha de acesso ao app; o cofre tem senha mestra própria)
 *
 * POST {acao: 'esqueci', email}          → manda por e-mail um link de redefinição (vale 1 h, uso único).
 *                                          A resposta é sempre a mesma: não revela se o e-mail existe.
 * POST {acao: 'redefinir', token, senha} → troca a senha com o link recebido
 * POST {acao: 'trocar', atual, nova}     → troca a senha estando logado (Configurações)
 *
 * O token só existe no e-mail: o banco guarda o SHA-256 dele.
 * Remetente: backend/config/email.php (fora do git) pode definir ['remetente' => 'conta@dominio'];
 * na KingHost a conta precisa existir na hospedagem para o mail() entregar.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/schema.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(false, 'Método não permitido.', [], 405);
}

const SENHA_MIN = 6;               // mesma regra do cadastro
const LINK_VALIDADE_MIN = 60;
const URL_PADRAO = 'https://baraofinance.elinka.com.br';

$p = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($p)) jsonResponse(false, 'Requisição inválida.', [], 400);

$pdo = getConnection();
schemaOnce($pdo, 'senha_redefinicoes_v1', fn() => $pdo->exec(
    'CREATE TABLE IF NOT EXISTS senha_redefinicoes (
        token_hash CHAR(64) PRIMARY KEY,
        user_id    UUID NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
        expira_em  TIMESTAMPTZ NOT NULL,
        usado_em   TIMESTAMPTZ,
        criado_em  TIMESTAMPTZ DEFAULT NOW()
    )'
));

$acao = (string)($p['acao'] ?? '');

if ($acao === 'esqueci') {
    $email = strtolower(trim((string)($p['email'] ?? '')));
    $resposta = 'Se esse e-mail tiver conta, o link para redefinir a senha chega em alguns minutos. Confira também o spam.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(false, 'Informe um e-mail válido.', [], 422);

    $s = $pdo->prepare('SELECT id, nome FROM usuarios WHERE email = :e LIMIT 1');
    $s->execute([':e' => $email]);
    $user = $s->fetch();
    if (!$user) jsonResponse(true, $resposta);

    // No máximo 3 links por hora por conta (evita usar o formulário para lotar a caixa de alguém).
    $c = $pdo->prepare("SELECT COUNT(*) FROM senha_redefinicoes WHERE user_id = :u AND criado_em > NOW() - INTERVAL '1 hour'");
    $c->execute([':u' => $user['id']]);
    if ((int)$c->fetchColumn() >= 3) jsonResponse(true, $resposta);

    $token = bin2hex(random_bytes(32));
    $pdo->prepare("INSERT INTO senha_redefinicoes (token_hash, user_id, expira_em) VALUES (:h, :u, NOW() + INTERVAL '" . LINK_VALIDADE_MIN . " minutes')")
        ->execute([':h' => hash('sha256', $token), ':u' => $user['id']]);

    $link = urlDoApp() . '/views/senha.html?t=' . $token;
    $nome = explode(' ', trim((string)$user['nome']))[0] ?: 'Olá';
    $corpo = "$nome,\r\n\r\nPara criar uma nova senha do Barão Finance, abra o link abaixo (vale por 1 hora e funciona uma vez):\r\n\r\n$link\r\n\r\n"
        . "Se não foi você que pediu, ignore este e-mail: sua senha continua a mesma.\r\n";
    $cfg = @include __DIR__ . '/../config/email.php';
    $remetente = is_array($cfg) && !empty($cfg['remetente']) ? (string)$cfg['remetente'] : 'naoresponda@elinka.com.br';
    $ok = @mail(
        $email,
        '=?UTF-8?B?' . base64_encode('Barão Finance: redefinir senha') . '?=',
        $corpo,
        "From: Barão Finance <$remetente>\r\nContent-Type: text/plain; charset=UTF-8\r\n",
        '-f' . $remetente
    );
    if (!$ok) error_log('[senha] mail() falhou para ' . $user['id']);
    jsonResponse(true, $resposta);
}

if ($acao === 'redefinir') {
    $token = (string)($p['token'] ?? '');
    $senha = (string)($p['senha'] ?? '');
    if (strlen($senha) < SENHA_MIN) jsonResponse(false, 'A senha deve ter ao menos ' . SENHA_MIN . ' caracteres.', [], 422);
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) jsonResponse(false, 'Link inválido ou expirado. Peça um novo.', [], 400);

    $pdo->beginTransaction();
    $s = $pdo->prepare('SELECT user_id FROM senha_redefinicoes WHERE token_hash = :h AND usado_em IS NULL AND expira_em > NOW() FOR UPDATE');
    $s->execute([':h' => hash('sha256', $token)]);
    $userId = $s->fetchColumn();
    if (!$userId) { $pdo->rollBack(); jsonResponse(false, 'Link inválido ou expirado. Peça um novo.', [], 400); }

    $pdo->prepare('UPDATE usuarios SET senha_hash = :s WHERE id = :u')
        ->execute([':s' => password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]), ':u' => $userId]);
    // Usa este link e invalida os outros pendentes da mesma conta.
    $pdo->prepare('UPDATE senha_redefinicoes SET usado_em = NOW() WHERE user_id = :u AND usado_em IS NULL')->execute([':u' => $userId]);
    $pdo->commit();
    jsonResponse(true, 'Senha redefinida. Já pode entrar com a nova senha.');
}

if ($acao === 'trocar') {
    $userId = requireAuthenticatedUserId();
    $nova = (string)($p['nova'] ?? '');
    if (strlen($nova) < SENHA_MIN) jsonResponse(false, 'A nova senha deve ter ao menos ' . SENHA_MIN . ' caracteres.', [], 422);
    $s = $pdo->prepare('SELECT senha_hash FROM usuarios WHERE id = :u');
    $s->execute([':u' => $userId]);
    if (!password_verify((string)($p['atual'] ?? ''), (string)$s->fetchColumn())) jsonResponse(false, 'Senha atual incorreta.', [], 422);
    $pdo->prepare('UPDATE usuarios SET senha_hash = :s WHERE id = :u')
        ->execute([':s' => password_hash($nova, PASSWORD_BCRYPT, ['cost' => 12]), ':u' => $userId]);
    jsonResponse(true, 'Senha alterada.');
}

jsonResponse(false, 'Ação desconhecida.', [], 400);

/** Endereço do app para o link. O Host da requisição só vale se for conhecido (evita link para outro site). */
function urlDoApp(): string
{
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    if (!preg_match('/^(baraofinance\.elinka\.com\.br|localhost(:\d+)?|127\.0\.0\.1(:\d+)?)$/', $host)) return URL_PADRAO;
    $local = str_starts_with($host, 'localhost') || str_starts_with($host, '127.');   // só local roda sem HTTPS
    // O app pode estar numa subpasta: /pasta/backend/api/senha.php → /pasta
    $base = preg_replace('#/backend/api/[^/]*$#', '', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    return ($local ? 'http' : 'https') . '://' . $host . $base;
}
