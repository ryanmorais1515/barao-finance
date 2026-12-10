<?php
/**
 * ENDPOINT — /backend/api/alfred_painel.php?acao=...   (página Alfred e dashboard)
 *
 * GET  saude              → online, visto_ha_s, versao, estado, ciclo, ao_vivo (linha do dashboard)
 * GET  resumo             → estado do Mac, itens das pilhas e atividade
 * GET  ao_vivo&desde=ID   → o que o Alfred ouve, entende e fala
 * POST decidir {id, decisao: enviar|mover|lido|descartar|reabrir, texto?, pilha?}
 * POST pedir {texto}    → pedido ao Alfred (o Mac responde; com o Mac offline fica na fila até 12 h)
 * POST ativar           → pede ao vigia do Mac para abrir o Alfred
 * GET  conversa         → últimos 30 pedidos e se o Mac está online
 * GET  memoria          → memória, regras, atalhos, identidade, rotina, sugestões (com versão)
 * POST memoria_editar {chave, versao_base, op} → memória: edita/apaga/acrescenta/troca região; regra: edita/apaga;
 *      atalho e receita: apaga; correção: acrescenta/apaga
 * GET  mapa             → notas do cofre do Obsidian e ligações [[...]] (mapa do cérebro)
 *
 * Só o dono (user_email de config/jarvis.php) usa; outra conta recebe 403.
 */

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../services/AlfredService.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

$userId = requireAuthenticatedUserId();
$cfg = @include __DIR__ . '/../config/jarvis.php';
$dono = (new UserModel())->findByEmail(is_array($cfg) ? (string)($cfg['user_email'] ?? '') : '');
if ($dono === null || (string)$dono['id'] !== (string)$userId) {
    jsonResponse(false, 'O Alfred não está configurado para esta conta.', [], 403);
}

$acao = (string)($_GET['acao'] ?? '');
try {
    $alfred = AlfredService::doConfig();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (!in_array($acao, ['decidir', 'pedir', 'memoria_editar', 'ativar'], true)) jsonResponse(false, 'Ação desconhecida.', [], 404);
        if (stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) {
            jsonResponse(false, 'Envie JSON.', [], 415);
        }
        $b = json_decode((string)file_get_contents('php://input'), true) ?: [];
        try {
            if ($acao === 'pedir') jsonResponse(true, 'ok', ['id' => $alfred->pedir((string)($b['texto'] ?? '')), 'na_fila' => !$alfred->saude()['online']]);
            if ($acao === 'ativar') { $alfred->pedirAtivacao(); jsonResponse(true, 'ok', $alfred->saude()); }
            if ($acao === 'memoria_editar') jsonResponse(true, 'ok', $alfred->editarMemoria($b));
            jsonResponse(true, 'ok', $alfred->decidir((int)($b['id'] ?? 0), (string)($b['decisao'] ?? ''), $b));
        } catch (DomainException $e) {
            jsonResponse(false, $e->getMessage(), [], $e->getCode() ?: 400);
        }
    }
    switch ($acao) {
        case 'saude':   jsonResponse(true, 'ok', $alfred->saude());
        case 'memoria': jsonResponse(true, 'ok', $alfred->memoria());
        case 'mapa':    jsonResponse(true, 'ok', $alfred->mapa());
        case 'resumo':  jsonResponse(true, 'ok', $alfred->resumo());
        case 'ao_vivo': jsonResponse(true, 'ok', $alfred->aoVivo((int)($_GET['desde'] ?? 0)));
        case 'conversa': jsonResponse(true, 'ok', ['online' => $alfred->saude()['online'], 'pedidos' => $alfred->conversa()]);
        case 'tela':    jsonResponse(true, 'ok', $alfred->tela((int)($_GET['desde'] ?? 0)));
        case 'mensagem':
            try { jsonResponse(true, 'ok', $alfred->mensagem((int)($_GET['id'] ?? 0))); }
            catch (DomainException $e) { jsonResponse(false, $e->getMessage(), [], $e->getCode() ?: 400); }
    }
    jsonResponse(false, 'Ação desconhecida.', [], 404);
} catch (\Throwable $e) {
    error_log('[alfred_painel] ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    jsonResponse(false, 'Erro ao falar com o Alfred.', [], 500);
}
