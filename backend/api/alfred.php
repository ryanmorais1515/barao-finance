<?php
/**
 * ENDPOINT — /backend/api/alfred.php?acao=...   (usado só pelo Mac do Alfred)
 *
 * GET  buscar          → mensagens do WhatsApp cifradas para o Mac
 * POST confirmar {ids} → apaga do servidor o que o Mac já leu
 * POST itens {itens}   → publica a triagem (pilhas do painel)
 * GET  decisoes        → o que o Ryan decidiu no painel
 * POST resultado       → resultado de um envio feito pelo Mac
 * POST status          → sinal de vida (a cada 60 s)
 * POST atividade, ao_vivo
 *
 * Acesso: cabeçalho X-Jarvis-Token (mesmo token de config/jarvis.php). Errado ou ausente → 404.
 * Respostas no formato {"ok": true, ...} que o alfred/mensagens/nuvem.py espera.
 */

require_once __DIR__ . '/../services/AlfredService.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

$cfg = @include __DIR__ . '/../config/jarvis.php';
$token = is_array($cfg) ? (string)($cfg['token'] ?? '') : '';
if (strlen($token) < 32 || !hash_equals($token, (string)($_SERVER['HTTP_X_JARVIS_TOKEN'] ?? ''))) {
    http_response_code(404);
    exit;
}

function sair(array $dados, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

$acao = (string)($_GET['acao'] ?? '');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$soGet = ['buscar', 'decisoes'];
$soPost = ['confirmar', 'itens', 'resultado', 'status', 'atividade', 'ao_vivo'];
if (!in_array($acao, [...$soGet, ...$soPost], true)) sair(['erro' => 'ação desconhecida'], 404);
if ($metodo !== (in_array($acao, $soGet, true) ? 'GET' : 'POST')) sair(['erro' => 'método não permitido'], 405);
$b = $metodo === 'POST' ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : [];

try {
    $alfred = AlfredService::doConfig();
    $alfred->faxina();
    switch ($acao) {
        case 'buscar':    sair(['ok' => true, 'mensagens' => $alfred->buscar((int)($_GET['limite'] ?? 200))]);
        case 'confirmar': sair(['ok' => true, 'apagadas' => $alfred->confirmar((array)($b['ids'] ?? []))]);
        case 'itens':     sair(['ok' => true, 'gravados' => $alfred->publicarItens((array)($b['itens'] ?? []))]);
        case 'decisoes':  sair(['ok' => true, 'decisoes' => $alfred->decisoes()]);
        case 'resultado':
            $alfred->resultado((string)($b['chave'] ?? ''), !empty($b['ok']), (string)($b['erro'] ?? ''));
            sair(['ok' => true]);
        case 'status':    $alfred->status($b); sair(['ok' => true]);
        case 'atividade': $alfred->atividade((array)($b['linhas'] ?? [])); sair(['ok' => true]);
        case 'ao_vivo':   $alfred->gravarAoVivo((array)($b['eventos'] ?? [])); sair(['ok' => true]);
    }
} catch (\Throwable $e) {
    error_log('[alfred] ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    sair(['erro' => 'erro no servidor'], 500);
}
