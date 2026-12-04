<?php
/**
 * ENDPOINT PÚBLICO — /backend/api/pluggy_webhook.php?s=<segredo>
 *
 * Aviso da Pluggy de que terminou de ler um banco (item/updated). O Meu Pluggy só lê cada banco uma vez
 * por dia e não aceita pedido de atualização; com este aviso, o app busca os dados novos na hora em que
 * eles existem, sem ninguém tocar em "Atualizar".
 * Sem cookie de login: o acesso é pelo segredo na URL, e só os itens de PLUGGY_ITEMS disparam algo.
 * Responde 200 na hora e sincroniza depois, para a Pluggy não repetir o aviso por timeout.
 */

require_once __DIR__ . '/../services/PierreService.php';
require_once __DIR__ . '/../utils/pierre_guard.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !PluggyClient::configurado()
    || !defined('PLUGGY_WEBHOOK_SECRET') || !hash_equals(PLUGGY_WEBHOOK_SECRET, (string)($_GET['s'] ?? ''))) {
    http_response_code(404);   // não revela que o endpoint existe
    exit;
}

$evt = json_decode((string)file_get_contents('php://input'), true);

ignore_user_abort(true);
set_time_limit(180);
header('Content-Type: application/json');
header('Connection: close');
header('Content-Length: 2');
echo '{}';
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
} else {
    @ob_end_flush();
    flush();
}

$item = (string)($evt['itemId'] ?? ($evt['item']['id'] ?? ''));
if (!is_array($evt) || !array_key_exists($item, PLUGGY_ITEMS)) exit;
if (!in_array((string)($evt['event'] ?? ''), ['item/updated', 'item/created'], true)) exit;

// O aviso chega todo dia: aproveita para conferir os créditos de IA (no máximo 1x por hora) mesmo sem abrir o app.
try {
    require_once __DIR__ . '/../services/CreditosIaService.php';
    (new CreditosIaService())->verificar();
} catch (\Throwable $e) {
    error_log('[pluggy_webhook] créditos: ' . $e->getMessage());
}

try {
    $pdo = getConnection();
    $dono = $pdo->query('SELECT owner_user_id FROM pierre_integracao_owner WHERE singleton_id = 1')->fetchColumn();
    if (!$dono) exit;
    $repo = new PierreRepository((string)$dono);
    // Vários bancos terminam juntos: uma sincronização completa nos últimos 2 minutos já trouxe tudo.
    $ultima = $repo->getUltimaSincronizacao(null, 'completo');
    if ($ultima && strtotime((string)$ultima['sincronizado_em']) > time() - 120) exit;
    (new PierreService())->syncAll($repo);
} catch (\Throwable $e) {
    error_log('[pluggy_webhook] ' . $e->getMessage());
}
