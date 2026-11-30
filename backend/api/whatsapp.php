<?php
/**
 * ENDPOINT — /backend/api/whatsapp.php
 *
 * Situação do robô do WhatsApp (instância da Evolution API) e ações para corrigir pelo app.
 * Só o dono do robô (user_email em config/whatsapp.php) usa; a chave da Evolution fica no servidor.
 *
 * GET  → estado da conexão, número e webhook (as ações pedidas pelo WhatsApp ficam na Auditoria)
 * POST {acao: 'conectar', numero?} → QR Code (e código de pareamento quando vem o número)
 * POST {acao: 'reiniciar'}         → reinicia a instância
 * POST {acao: 'corrigir_webhook'}  → aponta o webhook da instância para este servidor
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../models/UserModel.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

$userId = requireAuthenticatedUserId();
$cfg = @include __DIR__ . '/../config/whatsapp.php';
$cfg = is_array($cfg) ? $cfg : [];

$dono = (new UserModel())->findByEmail((string)($cfg['user_email'] ?? ''));
if ($dono === null || (string)$dono['id'] !== (string)$userId) {
    jsonResponse(false, 'O robô do WhatsApp não está configurado para esta conta.', [], 403);
}

$base = rtrim((string)($cfg['evolution_url'] ?? ''), '/');
$instancia = (string)($cfg['instancia'] ?? '');
if ($base === '' || $instancia === '' || empty($cfg['evolution_apikey'])) {
    jsonResponse(false, 'Configuração da Evolution incompleta (backend/config/whatsapp.php).', [], 503);
}

/** Chama a Evolution; devolve [http, json]. http 0 = servidor fora do ar. */
function evolution(string $metodo, string $caminho, ?array $corpo = null, int $timeout = 25): array
{
    global $base, $cfg;
    $ch = curl_init($base . $caminho);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => min(8, $timeout),
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_HTTPHEADER => ['apikey: ' . $cfg['evolution_apikey'], 'Content-Type: application/json'],
    ] + ($corpo !== null ? [CURLOPT_POSTFIELDS => json_encode($corpo)] : []));
    $txt = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    return [$http, json_decode((string)$txt, true)];
}

/** Endereço do webhook deste servidor (mesmo host e pasta de onde o app está rodando). */
function webhookEsperado(array $cfg): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $pasta = dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/backend/api/whatsapp.php'));
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $pasta
        . '/whatsapp_webhook.php?s=' . rawurlencode((string)($cfg['segredo_webhook'] ?? ''));
}

$inst = rawurlencode($instancia);
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($metodo === 'POST') {
    $p = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $acao = (string)($p['acao'] ?? '');

    if ($acao === 'conectar') {
        // Com o número, a Evolution também gera o código de 8 letras (WhatsApp → Aparelhos conectados →
        // Conectar com número de telefone), que dá para usar no próprio celular, sem ler QR Code.
        $numero = preg_replace('/\D+/', '', (string)($p['numero'] ?? ''));
        [$http, $r] = evolution('GET', "/instance/connect/$inst" . ($numero !== '' ? '?number=' . $numero : ''));
        if ($http !== 200 || !is_array($r)) {
            jsonResponse(false, 'A Evolution não gerou a conexão (HTTP ' . $http . ').', [], 502);
        }
        if (($r['instance']['state'] ?? '') === 'open') {
            jsonResponse(true, 'Já está conectado.', ['conectado' => true]);
        }
        $qr = (string)($r['base64'] ?? '');
        jsonResponse(true, 'Conexão iniciada.', [
            'qr'            => str_starts_with($qr, 'data:image/') ? $qr : null,
            'codigo'        => $r['pairingCode'] ?? null,
        ]);
    }

    if ($acao === 'reiniciar') {
        [$http] = evolution('PUT', "/instance/restart/$inst");
        if ($http !== 200) jsonResponse(false, 'A Evolution não reiniciou a instância (HTTP ' . $http . ').', [], 502);
        jsonResponse(true, 'Instância reiniciada.');
    }

    if ($acao === 'corrigir_webhook') {
        [$http] = evolution('POST', "/webhook/set/$inst", ['webhook' => [
            'enabled' => true, 'url' => webhookEsperado($cfg), 'webhookByEvents' => false,
            'webhookBase64' => true, 'events' => ['MESSAGES_UPSERT'],
        ]]);
        if ($http < 200 || $http >= 300) jsonResponse(false, 'A Evolution não aceitou o webhook (HTTP ' . $http . ').', [], 502);
        jsonResponse(true, 'Webhook corrigido.');
    }

    jsonResponse(false, 'Ação inválida.', [], 422);
}

if ($metodo !== 'GET') {
    jsonResponse(false, 'Método não permitido.', [], 405);
}

// Modo leve (Dashboard): só o estado, 1 chamada curta, guardado por 1 minuto. A Evolution lenta ou fora do ar
// não pode segurar a tela inicial.
if (($_GET['leve'] ?? '') === '1') {
    $arq = sys_get_temp_dir() . '/bf_wa_estado_' . md5($base . $instancia) . '.json';
    $guardado = is_file($arq) && time() - filemtime($arq) < 60 ? json_decode((string)file_get_contents($arq), true) : null;
    if (!is_array($guardado)) {
        [$hs, $st] = evolution('GET', "/instance/connectionState/$inst", null, 4);
        $guardado = ['servidor_ok' => $hs === 200, 'estado' => $st['instance']['state'] ?? 'unknown'];
        @file_put_contents($arq, json_encode($guardado));
    }
    jsonResponse(true, 'Situação do WhatsApp.', $guardado);
}

[$http, $lista] = evolution('GET', "/instance/fetchInstances?instanceName=$inst");
$servidorOk = $http === 200;
$i = $servidorOk && is_array($lista) ? ($lista[0] ?? null) : null;

$motivo = null;
if (is_array($i) && !empty($i['disconnectionObject'])) {
    $obj = json_decode((string)$i['disconnectionObject'], true);
    $tag = $obj['error']['data']['attrs']['type'] ?? ($obj['error']['data']['tag'] ?? null);
    $motivo = match ($tag) {
        'device_removed' => 'O aparelho foi removido no WhatsApp do celular (Aparelhos conectados).',
        'conflict'       => 'O WhatsApp abriu esta conta em outro lugar e derrubou esta conexão.',
        default          => ($i['disconnectionReasonCode'] ?? null) == 401 ? 'O WhatsApp encerrou a sessão.' : null,
    };
}

[$hw, $wh] = $servidorOk ? evolution('GET', "/webhook/find/$inst") : [0, null];
$urlWebhook = is_array($wh) ? (string)($wh['url'] ?? '') : '';
$segredo = (string)($cfg['segredo_webhook'] ?? '');
$webhookOk = is_array($wh) && !empty($wh['enabled'])
    && in_array('MESSAGES_UPSERT', (array)($wh['events'] ?? []), true)
    && str_contains($urlWebhook, '/whatsapp_webhook.php') && $segredo !== '' && str_contains($urlWebhook, 's=' . $segredo);

$autorizado = preg_replace('/\D+/', '', (string)($cfg['numero_autorizado'] ?? ''));

jsonResponse(true, 'Situação do WhatsApp.', [
    'servidor_ok'     => $servidorOk,
    'instancia'       => $instancia,
    'estado'          => is_array($i) ? ($i['connectionStatus'] ?? 'unknown') : 'unknown',   // open | close | connecting
    'numero'          => is_array($i) ? ($i['number'] ?? preg_replace('/\D+/', '', explode('@', (string)($i['ownerJid'] ?? ''))[0])) : null,
    'nome'            => is_array($i) ? ($i['profileName'] ?? null) : null,
    'foto'            => is_array($i) ? ($i['profilePicUrl'] ?? null) : null,
    'desconectado_em' => is_array($i) ? ($i['disconnectionAt'] ?? null) : null,
    'motivo'          => $motivo,
    'numero_autorizado' => $autorizado,
    'webhook_ok'      => $webhookOk,
]);
