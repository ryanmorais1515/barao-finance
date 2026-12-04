<?php
/**
 * ENDPOINT — /backend/api/creditos_ia.php
 *
 * GET                        → créditos da Anthropic e da OpenAI (confere no máximo 1x por hora)
 * POST {provedor, saldo}     → registra o saldo depois de uma recarga (US$)
 * Só o dono do robô do WhatsApp (as chaves de IA são dele).
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../services/CreditosIaService.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

$userId = requireAuthenticatedUserId();
$cfg = @include __DIR__ . '/../config/whatsapp.php';
$dono = (new UserModel())->findByEmail((string)(is_array($cfg) ? ($cfg['user_email'] ?? '') : ''));
if ($dono === null || (string)$dono['id'] !== (string)$userId) {
    jsonResponse(false, 'Disponível só para o dono das chaves de IA.', [], 403);
}

try {
    $svc = new CreditosIaService();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $p = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $svc->registrarRecarga((string)($p['provedor'] ?? ''), (float)str_replace(',', '.', (string)($p['saldo'] ?? '')));
        jsonResponse(true, 'Saldo registrado.', ['provedores' => $svc->status(), 'alerta_usd' => $svc->limiteAlerta()]);
    }
    jsonResponse(true, 'Créditos de IA.', ['provedores' => $svc->status(true), 'alerta_usd' => $svc->limiteAlerta()]);
} catch (InvalidArgumentException $e) {
    jsonResponse(false, $e->getMessage(), [], 422);
} catch (\Throwable $e) {
    error_log('[creditos_ia] ' . $e->getMessage());
    jsonResponse(false, 'Não consegui ler os créditos agora.', [], 500);
}
