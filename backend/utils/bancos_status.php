<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AlertasService.php';

/**
 * Um item por banco: última leitura do banco (Pluggy), última vez que o app buscou, status e motivo.
 * ok = leu nas últimas 36 h (o Meu Pluggy lê 1x por dia); atrasado = mais antigo; falhou = não respondeu
 * na última sincronização ou a conexão pede login de novo.
 */
function statusPorBanco(string $userId): array
{
    $pdo = getConnection();
    $u = $pdo->prepare(
        "SELECT status, detalhes FROM pierre_sincronizacoes WHERE user_id = :u ORDER BY sincronizado_em DESC LIMIT 1"
    );
    $u->execute([':u' => $userId]);
    $ultima = $u->fetch() ?: ['status' => 'sucesso', 'detalhes' => null];
    $s = $pdo->prepare(
        "SELECT banco,
                MAX(sincronizado_em) AS buscado_em,
                MAX(dados_raw->>'itemLastUpdatedAt') AS lido_em,
                MAX(dados_raw->>'itemStatus') AS item_status
         FROM pierre_contas WHERE user_id = :u AND ativo = TRUE AND banco IS NOT NULL
         GROUP BY banco ORDER BY banco"
    );
    $s->execute([':u' => $userId]);
    $falhas = $ultima['status'] === 'sucesso' ? [] : AlertasService::bancosComFalha(explode('; ', (string)$ultima['detalhes']));
    $geral = $ultima['status'] === 'erro' && !$falhas;
    $out = [];
    foreach ($s->fetchAll() as $b) {
        $lido = $b['lido_em'] ?: $b['buscado_em'];
        $ts = $lido ? strtotime((string)$lido) : 0;
        $item = strtoupper((string)$b['item_status']);
        $status = 'ok';
        $motivo = null;
        if (in_array($b['banco'], $falhas, true) || $geral) {
            $status = 'falhou';
            $motivo = 'Não respondeu na última atualização (' . (string)$ultima['detalhes'] . ')';
        } elseif (in_array($item, ['LOGIN_ERROR', 'OUTDATED', 'WAITING_USER_INPUT'], true)) {
            $status = 'falhou';
            $motivo = $item === 'LOGIN_ERROR' ? 'Conexão com o banco pede login de novo no Meu Pluggy.' : 'Banco desatualizado na Pluggy (' . $item . ').';
        } elseif (!$ts || $ts < time() - 36 * 3600) {
            $status = 'atrasado';
            $motivo = 'Sem leitura nova do banco há mais de 36 h.';
        }
        $out[] = [
            'banco'      => $b['banco'],
            'lido_em'    => $ts ? date('c', $ts) : null,
            'buscado_em' => $b['buscado_em'] ? date('c', strtotime((string)$b['buscado_em'])) : null,
            'status'     => $status,
            'motivo'     => $motivo,
        ];
    }
    return $out;
}
