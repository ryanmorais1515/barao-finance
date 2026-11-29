<?php
/**
 * ENDPOINT — /backend/api/pierre/parcelas.php
 *
 * GET  → compras parceladas nos cartões (ativas e concluídas), com de quem é cada uma.
 * POST {chave, responsavel} → define de quem é a compra (vazio = minha).
 * POST {acao: 'recebida', chave, parcela, recebida} → a pessoa já pagou (ou não) essa parcela.
 * POST {acao: 'cancelar', chave, desde} → compra cancelada a partir da parcela `desde` (null desfaz).
 * POST {acao: 'adicionar', descricao, cartao?, valor_parcela, parcelas, primeiro_mes, responsavel?} → lançado à mão.
 * POST {acao: 'excluir', id} → apaga um parcelamento lançado à mão.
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
        $acao = (string)($p['acao'] ?? 'responsavel');

        if ($acao === 'adicionar') {
            // Parcelamento lançado à mão (ex.: cartão de outra pessoa). Fica nas despesas previstas,
            // que a agenda, o assistente e o iCloud já leem.
            $desc = trim((string)($p['descricao'] ?? ''));
            $valor = (float)($p['valor_parcela'] ?? 0);
            $n = (int)($p['parcelas'] ?? 0);
            $mes = (string)($p['primeiro_mes'] ?? '');
            if ($desc === '' || $valor <= 0 || $n < 1 || $n > 120 || !preg_match('/^\d{4}-\d{2}$/', $mes)) {
                jsonResponse(false, 'Preencha descrição, valor da parcela, nº de parcelas (1 a 120) e mês da 1ª parcela.', [], 422);
            }
            $id = $repo->criarDespesaPrevista(mb_substr($desc, 0, 200), $mes, $n, $valor, isset($p['cartao']) ? (string)$p['cartao'] : null);
            if (!$id) jsonResponse(false, 'Não foi possível salvar o parcelamento.', [], 422);
            if (trim((string)($p['responsavel'] ?? '')) !== '') {
                $repo->definirResponsavelParcela(str_replace('-', '', $id), (string)$p['responsavel']);
            }
            jsonResponse(true, 'Parcelamento adicionado.', ['id' => $id]);
        }
        if ($acao === 'excluir') {
            $id = (string)($p['id'] ?? '');
            if (!preg_match('/^[0-9a-f-]{36}$/', $id) || !$repo->excluirDespesaPrevista($id)) {
                jsonResponse(false, 'Parcelamento não encontrado.', [], 404);
            }
            jsonResponse(true, 'Parcelamento excluído.');
        }

        $chave = (string)($p['chave'] ?? '');
        if (!preg_match('/^[0-9a-f]{32}$/', $chave)) {
            jsonResponse(false, 'chave inválida.', [], 422);
        }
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
