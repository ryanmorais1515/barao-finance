<?php
/**
 * ENDPOINT — /backend/api/painel.php (Dashboard)
 *
 * GET               → limite semanal (gasto da semana com combustível diluído) e situação de cada banco
 * POST {limite}     → muda o limite semanal
 * A situação do WhatsApp vem de /whatsapp.php (só para o dono do robô).
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../repositories/MetasRepository.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

$userId = requireAuthenticatedUserId();
$metas = new MetasRepository($userId);

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $p = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $limite = (float)($p['limite'] ?? 0);
        if ($limite <= 0 || $limite > 100000) jsonResponse(false, 'Informe um limite entre R$ 1 e R$ 100.000.', [], 422);
        $metas->salvarLimiteSemanal($limite);
        jsonResponse(true, 'Limite salvo.', ['semana' => $metas->gastoDaSemana()]);
    }

    // Banco "ok" = o Meu Pluggy atualizou nos últimos 2 dias e a conexão não pede login de novo.
    $pdo = getConnection();
    $s = $pdo->prepare(
        "SELECT banco, MAX(dados_raw->>'itemLastUpdatedAt') AS atualizado, MAX(dados_raw->>'itemStatus') AS status
         FROM pierre_contas WHERE user_id = :u AND ativo = TRUE AND banco IS NOT NULL GROUP BY banco ORDER BY banco"
    );
    $s->execute([':u' => $userId]);
    $bancos = array_map(static function ($b) {
        $quando = $b['atualizado'] ? strtotime($b['atualizado']) : null;
        $ok = $quando !== null && (time() - $quando) < 2 * 86400 && !in_array($b['status'], ['LOGIN_ERROR', 'OUTDATED'], true);
        return ['banco' => $b['banco'], 'ok' => $ok, 'atualizado' => $quando ? date('c', $quando) : null];
    }, $s->fetchAll());

    jsonResponse(true, 'Painel.', ['semana' => $metas->gastoDaSemana(), 'bancos' => $bancos]);
} catch (\Throwable $e) {
    error_log('[painel] ' . $e->getMessage());
    jsonResponse(false, 'Erro ao montar o painel.', [], 500);
}
