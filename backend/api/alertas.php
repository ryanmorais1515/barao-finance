<?php
/**
 * ENDPOINT — /backend/api/alertas.php  (Configurações → Notificações)
 *
 * GET                       → preferências (WhatsApp ligado por tipo) e últimos alertas
 * POST {tipo, ligado}       → liga/desliga o WhatsApp de um tipo: limite (cartão 80%/95%) ou sync (falha dos bancos)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../services/AlertasService.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$userId = requireAuthenticatedUserId();

try {
    $svc = new AlertasService($userId);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $p = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $svc->salvarPref((string)($p['tipo'] ?? ''), !empty($p['ligado']));
    }
    jsonResponse(true, 'Alertas.', ['prefs' => $svc->prefs(), 'recentes' => $svc->recentes(10)]);
} catch (\InvalidArgumentException $e) {
    jsonResponse(false, $e->getMessage(), [], 422);
} catch (\Throwable $e) {
    error_log('[alertas] ' . $e->getMessage());
    jsonResponse(false, 'Erro ao carregar os alertas.', [], 500);
}
