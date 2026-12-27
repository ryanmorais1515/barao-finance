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
 * POST ias             → uso dos planos de IA (Claude e ChatGPT), a cada 5 min com a tela aberta
 * GET  pedidos         → pedidos feitos pelo celular (cada um entregue uma vez)
 * GET  vigia           → vigia do Mac (launchd, 1x/min): sinal de que o Mac está acordado; ativar=true abre o Alfred
 * POST resposta {id, texto, ok}
 * GET  documentos      → memória, regras, rotina… (versão + conteúdo)
 * GET  cerebro_hashes  → {caminho: hash} do backup do Obsidian · GET cerebro_baixar&depois=CAMINHO (restaurar, ~4 MB por vez)
 * POST cerebro {arquivos:[{caminho, conteudo, binario, hash}], apagados:[caminho]}
 * POST documento {chave, versao_base, op} → grava; conflito volta em 200 com conflito:true e o atual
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
$soGet = ['buscar', 'decisoes', 'pedidos', 'documentos', 'cerebro_hashes', 'cerebro_baixar', 'vigia'];
$soPost = ['confirmar', 'itens', 'resultado', 'status', 'atividade', 'ao_vivo', 'resposta', 'documento', 'cerebro', 'telemetria', 'ias'];
if (!in_array($acao, [...$soGet, ...$soPost], true)) sair(['erro' => 'ação desconhecida'], 404);
if ($metodo !== (in_array($acao, $soGet, true) ? 'GET' : 'POST')) sair(['erro' => 'método não permitido'], 405);
$cru = $metodo === 'POST' ? (string)file_get_contents('php://input') : '';
$b = json_decode($cru, true) ?: [];

try {
    $alfred = AlfredService::doConfig();
    if (!in_array($acao, ['pedidos', 'telemetria'], true)) $alfred->faxina();   // pedidos (2 s) e telemetria (5 s) são frequentes; a faxina vem nas outras chamadas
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
        case 'telemetria': $alfred->telemetria($b); sair(['ok' => true]);
        case 'ias':       $alfred->ias($b); sair(['ok' => true]);
        case 'vigia':     sair(['ok' => true, 'ativar' => $alfred->vigia()]);
        case 'pedidos':   sair(['ok' => true, 'pedidos' => $alfred->pedidosNovos(), 'tela_aberta' => $alfred->telaAberta()]);
        case 'documentos': sair(['ok' => true, 'documentos' => $alfred->documentos((int)($_GET['desde'] ?? 0))]);
        case 'cerebro_hashes': sair(['ok' => true, 'hashes' => (object)$alfred->cerebroHashes()]);
        case 'cerebro_baixar': sair(['ok' => true] + $alfred->cerebroBaixar((string)($_GET['depois'] ?? '')));
        case 'cerebro':
            sair(['ok' => true, 'gravados' => $alfred->cerebroGravar((array)($b['arquivos'] ?? []), (array)($b['apagados'] ?? []))]);
        case 'documento':
            try {
                // op lida sem `true`: o conteúdo mantém objetos JSON como objetos (rotina, args {} dos atalhos)
                $op = json_decode($cru)->op ?? null;
                sair($alfred->gravarDocumento((string)($b['chave'] ?? ''), (int)($b['versao_base'] ?? -1),
                    is_object($op) ? (array)$op : [], 'mac'));   // conflito vem em 200 com conflito:true
            } catch (DomainException $e) { sair(['erro' => $e->getMessage()], 400); }
        case 'resposta':
            $alfred->responderPedido((int)($b['id'] ?? 0), (string)($b['texto'] ?? ''), !empty($b['ok']));
            sair(['ok' => true]);
    }
} catch (\Throwable $e) {
    error_log('[alfred] ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    sair(['erro' => 'erro no servidor'], 500);
}
