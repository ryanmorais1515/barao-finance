<?php
/**
 * ENDPOINT — /backend/api/pierre/parcelas.php
 *
 * GET  → compras parceladas nos cartões (ativas e concluídas), com de quem é cada uma.
 * POST {chave, responsavel} → define de quem é a compra (vazio = minha).
 * POST {acao: 'recebida', chave, parcela, recebida} → a pessoa já pagou (ou não) essa parcela.
 * POST {acao: 'cancelar', chave, desde} → compra cancelada a partir da parcela `desde` (null desfaz).
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../utils/response.php';
require_once __DIR__ . '/../../utils/auth.php';
require_once __DIR__ . '/../../utils/pierre_guard.php';
require_once __DIR__ . '/../../repositories/PierreRepository.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

$userId = requireAuthenticatedUserId();
$guard = pierreGuardAccess($userId);
if (!$guard['allowed']) {
    jsonResponse(false, 'Dados Pierre indisponíveis para este usuário.', ['status' => 'acesso_negado_owner'], 403);
}

$repo = new PierreRepository($userId);

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $p = json_decode(file_get_contents('php://input'), true) ?: [];
        $chave = (string)($p['chave'] ?? '');
        if (!preg_match('/^[0-9a-f]{32}$/', $chave)) {
            jsonResponse(false, 'chave inválida.', [], 422);
        }
        $acao = (string)($p['acao'] ?? 'responsavel');
        if ($acao === 'recebida') {
            $n = (int)($p['parcela'] ?? 0);
            if ($n < 1) jsonResponse(false, 'parcela inválida.', [], 422);
            $repo->marcarParcelaRecebida($chave, $n, filter_var($p['recebida'] ?? false, FILTER_VALIDATE_BOOLEAN));
            jsonResponse(true, 'Parcela atualizada.');
        }
        if ($acao === 'cancelar') {
            $repo->cancelarParcelamento($chave, isset($p['desde']) ? (int)$p['desde'] : null);
            jsonResponse(true, 'Compra atualizada.');
        }
        $repo->definirResponsavelParcela($chave, isset($p['responsavel']) ? (string)$p['responsavel'] : null);
        jsonResponse(true, 'Responsável atualizado.');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(false, 'Método não permitido.', [], 405);
    }
    jsonResponse(true, 'Parcelamentos retornados com sucesso.', ['parcelas' => $repo->getParcelamentos()]);
} catch (\Exception $e) {
    jsonResponse(false, 'Erro ao buscar os parcelamentos.', ['erro' => $e->getMessage()], 500);
}
