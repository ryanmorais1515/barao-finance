<?php
/**
 * ENDPOINT — /backend/api/auditoria.php
 *
 * GET ?tipo=todos|whatsapp|bancos → o que aconteceu no sistema, do mais recente ao mais antigo:
 *   whatsapp = ações pedidas pelo WhatsApp (assistente_acoes, canal whatsapp)
 *   bancos   = atualizações dos bancos (pierre_sincronizacoes)
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    jsonResponse(false, 'Método não permitido.', [], 405);
}

$userId = requireAuthenticatedUserId();
$tipo = in_array($_GET['tipo'] ?? '', ['whatsapp', 'bancos'], true) ? $_GET['tipo'] : 'todos';
$limite = 80;
$pdo = getConnection();
$itens = [];

// Tabelas são criadas no primeiro uso de cada recurso: se ainda não existem, o tipo só vem vazio.
if ($tipo !== 'bancos') {
    try {
        $s = $pdo->prepare(
            "SELECT ferramenta, ok, resultado, criado_em FROM assistente_acoes
             WHERE user_id = :u AND canal = 'whatsapp' ORDER BY id DESC LIMIT $limite"
        );
        $s->execute([':u' => $userId]);
        foreach ($s->fetchAll() as $a) {
            $itens[] = [
                'tipo'    => 'whatsapp',
                'quando'  => date('c', strtotime($a['criado_em'])),
                'ok'      => (bool)$a['ok'],
                'titulo'  => ucfirst(str_replace('_', ' ', (string)$a['ferramenta'])),
                'detalhe' => mb_substr(trim((string)$a['resultado']), 0, 400),
            ];
        }
    } catch (\Throwable $e) {}
}

if ($tipo !== 'whatsapp') {
    try {
        $s = $pdo->prepare(
            "SELECT status, total_contas, total_transacoes, detalhes, sincronizado_em FROM pierre_sincronizacoes
             WHERE user_id = :u ORDER BY sincronizado_em DESC LIMIT $limite"
        );
        $s->execute([':u' => $userId]);
        foreach ($s->fetchAll() as $r) {
            $partes = [(int)$r['total_contas'] . ' conta(s)', (int)$r['total_transacoes'] . ' transação(ões) lidas'];
            $itens[] = [
                'tipo'    => 'bancos',
                'quando'  => date('c', strtotime($r['sincronizado_em'])),
                'ok'      => $r['status'] === 'sucesso',
                'titulo'  => ['sucesso' => 'Bancos atualizados', 'parcial' => 'Atualização parcial'][$r['status']] ?? 'Falha ao atualizar os bancos',
                'detalhe' => implode(' · ', $partes) . ($r['detalhes'] ? "\n" . mb_substr((string)$r['detalhes'], 0, 300) : ''),
            ];
        }
    } catch (\Throwable $e) {}
}

usort($itens, static fn($a, $b) => strcmp($b['quando'], $a['quando']));
jsonResponse(true, 'Auditoria.', ['itens' => array_slice($itens, 0, $limite), 'tipo' => $tipo]);
