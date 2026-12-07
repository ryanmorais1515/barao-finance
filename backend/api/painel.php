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
require_once __DIR__ . '/../utils/bancos_status.php';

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

    // Cartões a partir de 80% do limite (mesma conta dos alertas: |saldo| / limite).
    $s = getConnection()->prepare(
        "SELECT banco, COALESCE(nome_marketing, nome, '') AS nome, ABS(saldo) AS usado, limite FROM pierre_contas
         WHERE user_id = :u AND ativo = TRUE AND tipo = 'CREDIT' AND limite > 0 AND ABS(saldo) >= limite * 0.8
         ORDER BY ABS(saldo) / limite DESC"
    );
    $s->execute([':u' => $userId]);
    $limites = array_map(static fn($c) => [
        'nome' => AlertasService::nomeCartao((string)$c['banco'], (string)$c['nome']), 'usado' => (float)$c['usado'], 'limite' => (float)$c['limite'],
        'faixa' => AlertasService::faixaLimite((float)$c['usado'], (float)$c['limite']),
    ], $s->fetchAll());

    jsonResponse(true, 'Painel.', [
        'semana' => $metas->gastoDaSemana(),
        'bancos' => statusPorBanco($userId),
        'limites' => $limites,
    ]);
} catch (\Throwable $e) {
    error_log('[painel] ' . $e->getMessage());
    jsonResponse(false, 'Erro ao montar o painel.', [], 500);
}
