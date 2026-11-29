<?php
/**
 * ENDPOINT — /backend/api/pagamentos.php (semana de pagamento)
 *
 * GET  ?mes=AAAA-MM → tudo o que vence no mês, com pago/pendente e os totais
 * POST {acao: 'marcar', chave, mes, pago}            → marca/desmarca como pago (vale sobre a detecção)
 * POST {acao: 'salvar_fixa', id?, nome, valor, dia}   → conta fixa (luz, água…)
 * POST {acao: 'excluir_fixa', id}
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../repositories/PagamentosRepository.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

$userId = requireAuthenticatedUserId();
$repo = new PagamentosRepository($userId);
$mesValido = static fn($m) => is_string($m) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m);

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $p = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $acao = (string)($p['acao'] ?? '');
        if ($acao === 'marcar') {
            $chave = (string)($p['chave'] ?? '');
            if (!preg_match('/^(cartao|emp|parc|ass|fixa):[A-Za-z0-9_.:-]{1,70}$/', $chave) || !$mesValido($p['mes'] ?? '')) {
                jsonResponse(false, 'Dados inválidos.', [], 422);
            }
            $repo->marcar($chave, $p['mes'], filter_var($p['pago'] ?? false, FILTER_VALIDATE_BOOLEAN));
            jsonResponse(true, 'Atualizado.');
        }
        if ($acao === 'salvar_fixa') {
            $nome = trim((string)($p['nome'] ?? ''));
            $valor = (float)($p['valor'] ?? 0);
            $dia = (int)($p['dia'] ?? 0);
            $id = isset($p['id']) && preg_match('/^[a-f0-9-]{36}$/', (string)$p['id']) ? (string)$p['id'] : null;
            if ($nome === '' || $valor <= 0 || $dia < 1 || $dia > 31) jsonResponse(false, 'Preencha nome, valor e dia do vencimento (1 a 31).', [], 422);
            $repo->salvarFixa($id, mb_substr($nome, 0, 80), $valor, $dia);
            jsonResponse(true, 'Conta salva.');
        }
        if ($acao === 'excluir_fixa') {
            $id = (string)($p['id'] ?? '');
            if (!preg_match('/^[a-f0-9-]{36}$/', $id)) jsonResponse(false, 'Conta não encontrada.', [], 404);
            $repo->excluirFixa($id);
            jsonResponse(true, 'Conta removida.');
        }
        jsonResponse(false, 'Ação inválida.', [], 422);
    }

    $mes = $mesValido($_GET['mes'] ?? '') ? $_GET['mes'] : date('Y-m');
    $itens = $repo->doMes($mes);
    $aPagar = array_filter($itens, static fn($i) => $i['status'] !== 'folha');
    $soma = static fn($l) => round(array_sum(array_column($l, 'valor')), 2);
    $pagos = array_filter($aPagar, static fn($i) => $i['status'] === 'pago');
    jsonResponse(true, 'Pagamentos do mês.', [
        'mes'          => $mes,
        'itens'        => $itens,
        'total'        => $soma($aPagar),
        'pago'         => $soma($pagos),
        'pendente'     => round($soma($aPagar) - $soma($pagos), 2),
        'folha'        => $soma(array_filter($itens, static fn($i) => $i['status'] === 'folha')),
        'saldo_contas' => $repo->saldoContas(),
    ]);
} catch (\Throwable $e) {
    error_log('[pagamentos] ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    jsonResponse(false, 'Erro ao montar os pagamentos do mês.', [], 500);
}
