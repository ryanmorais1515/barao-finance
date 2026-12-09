<?php
/**
 * ENDPOINT — /backend/api/jarvis.php   (POST {"texto": "..."})
 *
 * Porta de entrada do JARVIS (assistente de voz no Mac do usuário). Conversa com o MESMO assistente financeiro
 * usado no app e no WhatsApp (AssistenteService), então saldo, gastos, metas, assinaturas e agenda funcionam
 * igual, sem duplicar regra nenhuma.
 *
 * Acesso: cabeçalho X-Jarvis-Token com o token de config/jarvis.php (sem cookie de login).
 * Token errado ou ausente responde 404, para não revelar que o endpoint existe.
 */

require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../repositories/AssistenteRepository.php';
require_once __DIR__ . '/../services/AssistenteService.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}

$cfg = @include __DIR__ . '/../config/jarvis.php';
$token = is_array($cfg) ? (string)($cfg['token'] ?? '') : '';
$recebido = (string)($_SERVER['HTTP_X_JARVIS_TOKEN'] ?? '');
if (strlen($token) < 32 || !hash_equals($token, $recebido)) {
    http_response_code(404);
    exit;
}

$p = json_decode((string)file_get_contents('php://input'), true) ?: [];

// JARVIS buscando avisos de WhatsApp (quem mandou mensagem). Entrega e apaga os que têm 45 s ou mais:
// nesse tempo, se o Ryan responder pelo celular, o aviso é cancelado (ele já viu a mensagem).
if (($p['acao'] ?? '') === 'avisos') {
    try {
        $pdo = getConnection();
        $pdo->exec('CREATE TABLE IF NOT EXISTS jarvis_avisos (id SERIAL PRIMARY KEY, quem TEXT NOT NULL, criado_em TIMESTAMPTZ DEFAULT NOW())');
        $linhas = $pdo->query("DELETE FROM jarvis_avisos WHERE criado_em <= NOW() - INTERVAL '45 seconds' RETURNING quem, EXTRACT(EPOCH FROM (NOW() - criado_em))::int AS ha_segundos")->fetchAll(PDO::FETCH_ASSOC);
        jsonResponse(true, 'ok', ['avisos' => $linhas]);
    } catch (\Throwable $e) {
        error_log('[jarvis] avisos: ' . $e->getMessage());
        jsonResponse(false, 'Erro ao buscar avisos.', [], 500);
    }
}

$texto = trim((string)($p['texto'] ?? ''));
if ($texto === '' || mb_strlen($texto) > 2000) {
    jsonResponse(false, 'Mande um texto de até 2000 caracteres.', [], 422);
}

try {
    $user = (new UserModel())->findByEmail((string)($cfg['user_email'] ?? ''));
    if ($user === null) {
        jsonResponse(false, 'Usuário do app não encontrado (confira user_email em config/jarvis.php).', [], 500);
    }
    $repo = new AssistenteRepository($user['id']);
    $servico = new AssistenteService($repo);
    if (!$servico->habilitado()) {
        jsonResponse(false, 'A IA do Barão ainda não foi ativada no servidor.', [], 503);
    }
    if ($repo->mensagensUltimas24h() >= $servico->limiteDiario()) {
        jsonResponse(false, 'Limite diário de mensagens do assistente do Barão atingido.', [], 429);
    }
    $r = $servico->responder($texto, 'jarvis');
    jsonResponse(true, 'ok', ['resposta' => $r['resposta'] ?? '', 'acoes' => $r['acoes'] ?? []]);
} catch (RuntimeException $e) {
    jsonResponse(false, $e->getMessage(), [], 502);   // já vem em linguagem amigável
} catch (\Throwable $e) {
    error_log('[jarvis] ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    jsonResponse(false, 'Erro ao processar: ' . mb_substr($e->getMessage(), 0, 160), [], 500);
}
