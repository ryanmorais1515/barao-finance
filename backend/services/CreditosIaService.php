<?php
/**
 * Créditos pré-pagos das APIs de IA (Anthropic e OpenAI).
 *
 * Nenhuma das duas informa o saldo por API. O que dá para saber:
 *  - quanto foi gasto desde uma data (APIs de custo, só com chave de ADMIN, dados com 4–24h de atraso);
 *  - se o crédito acabou agora (uma chamada mínima da chave normal falha com "sem crédito").
 * Então o dono informa o saldo ao recarregar; o restante estimado = saldo informado − gasto desde então.
 * Abaixo do limite de alerta, ou quando acaba, avisa uma vez pelo WhatsApp.
 *
 * Chaves de admin em backend/config/creditos.php (fora do Git); as chaves normais vêm de assistente.php e whatsapp.php.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/schema.php';

class CreditosIaService
{
    public const PROVEDORES = ['anthropic' => 'Anthropic (Claude)', 'openai' => 'OpenAI'];
    private const CONFERIR_A_CADA = 3600;   // custos e teste de crédito no máximo 1x por hora

    private PDO $pdo;
    private array $cfg;

    public function __construct()
    {
        $c = @include __DIR__ . '/../config/creditos.php';
        $this->cfg = is_array($c) ? $c : [];
        $this->pdo = getConnection();
        schemaOnce($this->pdo, 'creditos_ia_v1', fn() => $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS creditos_ia (
                provedor      TEXT PRIMARY KEY,
                saldo_usd     NUMERIC(12,2),
                recarga_em    TIMESTAMPTZ,
                gasto_usd     NUMERIC(12,4) NOT NULL DEFAULT 0,
                conferido_ate TIMESTAMPTZ,
                consultado_em TIMESTAMPTZ,
                esgotado_em   TIMESTAMPTZ,
                alerta_em     TIMESTAMPTZ,
                erro          TEXT
            )'
        ));
    }

    public function limiteAlerta(): float
    {
        return (float)($this->cfg['alerta_usd'] ?? 5);
    }

    /** Situação dos dois provedores; com $conferir, busca custos/testa crédito se a última conferência passou de 1h. */
    public function status(bool $conferir = false): array
    {
        if ($conferir) $this->verificar();
        $linhas = [];
        foreach ($this->pdo->query('SELECT * FROM creditos_ia')->fetchAll(PDO::FETCH_ASSOC) as $l) $linhas[$l['provedor']] = $l;

        $out = [];
        foreach (self::PROVEDORES as $p => $nome) {
            $l = $linhas[$p] ?? [];
            $saldo = isset($l['saldo_usd']) ? (float)$l['saldo_usd'] : null;
            $gasto = (float)($l['gasto_usd'] ?? 0);
            $out[] = [
                'provedor'       => $p,
                'nome'           => $nome,
                'saldo_informado' => $saldo,
                'recarga_em'     => $l['recarga_em'] ?? null,
                'gasto'          => round($gasto, 2),
                'restante'       => $saldo !== null ? round(max(0, $saldo - $gasto), 2) : null,
                'conferido_ate'  => $l['conferido_ate'] ?? null,
                'consultado_em'  => $l['consultado_em'] ?? null,
                'esgotado'       => !empty($l['esgotado_em']),
                'mede_gasto'     => $this->chaveAdmin($p) !== '',
                'erro'           => $l['erro'] ?? null,
            ];
        }
        return $out;
    }

    /** O dono recarregou: o saldo informado passa a valer a partir de agora. */
    public function registrarRecarga(string $provedor, float $saldo): void
    {
        if (!isset(self::PROVEDORES[$provedor])) throw new InvalidArgumentException('Provedor inválido.');
        if ($saldo < 0 || $saldo > 100000) throw new InvalidArgumentException('Informe um saldo entre US$ 0 e US$ 100.000.');
        $this->pdo->prepare(
            'INSERT INTO creditos_ia (provedor, saldo_usd, recarga_em, gasto_usd, conferido_ate, esgotado_em, alerta_em, erro)
             VALUES (:p, :s, NOW(), 0, NULL, NULL, NULL, NULL)
             ON CONFLICT (provedor) DO UPDATE SET saldo_usd = EXCLUDED.saldo_usd, recarga_em = NOW(), gasto_usd = 0,
                conferido_ate = NULL, esgotado_em = NULL, alerta_em = NULL, erro = NULL'
        )->execute([':p' => $provedor, ':s' => $saldo]);
    }

    /** Uma chamada real falhou por falta de crédito: marca e avisa na hora. */
    public function marcarEsgotado(string $provedor): void
    {
        try {
            $this->pdo->prepare(
                'INSERT INTO creditos_ia (provedor, esgotado_em) VALUES (:p, NOW())
                 ON CONFLICT (provedor) DO UPDATE SET esgotado_em = COALESCE(creditos_ia.esgotado_em, NOW())'
            )->execute([':p' => $provedor]);
            $this->alertarSePreciso();
        } catch (\Throwable $e) {
            error_log('[creditos] ' . $e->getMessage());
        }
    }

    /** Atualiza gasto e situação de quem não foi conferido na última hora, e avisa se ficou baixo. */
    public function verificar(): void
    {
        $linhas = [];
        foreach ($this->pdo->query('SELECT * FROM creditos_ia')->fetchAll(PDO::FETCH_ASSOC) as $l) $linhas[$l['provedor']] = $l;

        foreach (array_keys(self::PROVEDORES) as $p) {
            $l = $linhas[$p] ?? [];
            if (!empty($l['consultado_em']) && time() - strtotime($l['consultado_em']) < self::CONFERIR_A_CADA) continue;

            $gasto = null; $ate = null; $erro = null;
            if (!empty($l['recarga_em']) && $this->chaveAdmin($p) !== '') {
                try {
                    [$gasto, $ate] = $p === 'anthropic' ? $this->gastoAnthropic($l['recarga_em']) : $this->gastoOpenai($l['recarga_em']);
                } catch (\Throwable $e) {
                    $erro = $e->getMessage();
                }
            }
            $temCredito = $this->testarCredito($p);   // null = não deu para saber

            $this->pdo->prepare(
                'INSERT INTO creditos_ia (provedor, consultado_em, gasto_usd, conferido_ate, erro, esgotado_em)
                 VALUES (:p, NOW(), COALESCE(CAST(:g AS NUMERIC), 0), CAST(:a AS TIMESTAMPTZ), CAST(:e AS TEXT),
                         CASE WHEN CAST(:t AS INT) = 0 THEN NOW() END)
                 ON CONFLICT (provedor) DO UPDATE SET consultado_em = NOW(),
                    gasto_usd = CASE WHEN CAST(:g2 AS NUMERIC) IS NULL THEN creditos_ia.gasto_usd ELSE EXCLUDED.gasto_usd END,
                    conferido_ate = COALESCE(EXCLUDED.conferido_ate, creditos_ia.conferido_ate),
                    erro = EXCLUDED.erro,
                    esgotado_em = CASE WHEN CAST(:t2 AS INT) = 1 THEN NULL
                                       WHEN CAST(:t3 AS INT) = 0 THEN COALESCE(creditos_ia.esgotado_em, NOW())
                                       ELSE creditos_ia.esgotado_em END'
            )->execute([':p' => $p, ':g' => $gasto, ':g2' => $gasto, ':a' => $ate, ':e' => $erro,
                        ':t' => $t = $temCredito === null ? -1 : ($temCredito ? 1 : 0), ':t2' => $t, ':t3' => $t]);
        }
        $this->alertarSePreciso();
    }

    /* ── Alerta pelo WhatsApp (uma vez por recarga) ── */

    private function alertarSePreciso(): void
    {
        $limite = $this->limiteAlerta();
        foreach ($this->status() as $s) {
            $baixo = $s['restante'] !== null && $s['restante'] < $limite;
            if (!$s['esgotado'] && !$baixo) continue;

            // Marca antes de enviar: duas requisições ao mesmo tempo não mandam o aviso duas vezes.
            $u = $this->pdo->prepare('UPDATE creditos_ia SET alerta_em = NOW() WHERE provedor = :p AND alerta_em IS NULL');
            $u->execute([':p' => $s['provedor']]);
            if ($u->rowCount() === 0) continue;

            $onde = $s['provedor'] === 'anthropic' ? 'console.anthropic.com > Settings > Billing' : 'platform.openai.com > Settings > Billing';
            $texto = $s['esgotado']
                ? "⚠️ Os créditos da {$s['nome']} acabaram. Recarregue em $onde e depois me diga o novo saldo."
                : "⚠️ Créditos da {$s['nome']} baixos: restam cerca de US$ " . number_format($s['restante'], 2, ',', '.')
                  . ' (alerta abaixo de US$ ' . number_format($limite, 2, ',', '.') . "). Recarregue em $onde.";
            try {
                require_once __DIR__ . '/WhatsappService.php';
                (new WhatsappService())->avisarDono($texto);
            } catch (\Throwable $e) {
                error_log('[creditos] aviso não enviado: ' . $e->getMessage());
            }
        }
    }

    /* ── Gasto desde a recarga (chaves de admin) ── */

    private function chaveAdmin(string $p): string
    {
        return trim((string)($this->cfg[$p . '_admin_key'] ?? ''));
    }

    /** [gasto em US$, até quando os dados estão completos]. A API aceita no máximo 31 dias por consulta. */
    private function gastoAnthropic(string $desde): array
    {
        $inicio = strtotime($desde);
        $total = 0.0; $ate = null;
        while ($inicio < time()) {
            $fim = min(time(), $inicio + 31 * 86400);
            $pagina = null;
            do {
                $q = 'starting_at=' . rawurlencode(gmdate('Y-m-d\TH:i:s\Z', $inicio))
                   . '&ending_at=' . rawurlencode(gmdate('Y-m-d\TH:i:s\Z', $fim)) . '&limit=1000'
                   . ($pagina ? '&page=' . rawurlencode($pagina) : '');
                $r = $this->get('https://api.anthropic.com/v1/organizations/analytics/cost?' . $q, [
                    'x-api-key: ' . $this->chaveAdmin('anthropic'),
                    'anthropic-version: 2023-06-01',
                    'anthropic-beta: analytics-usage-cost-2026-08-24',
                ]);
                foreach ($r['data'] ?? [] as $linha) $total += (float)($linha['cost']['amount'] ?? 0) / 100;   // vem em centavos
                if (!empty($r['data_refreshed_at'])) $ate = $r['data_refreshed_at'];
                $pagina = !empty($r['has_more']) ? ($r['next_page'] ?? null) : null;
            } while ($pagina);
            $inicio = $fim;
        }
        return [$total, $ate];
    }

    private function gastoOpenai(string $desde): array
    {
        $total = 0.0; $pagina = null;
        do {
            $q = 'start_time=' . strtotime($desde) . '&bucket_width=1d&limit=180' . ($pagina ? '&page=' . rawurlencode($pagina) : '');
            $r = $this->get('https://api.openai.com/v1/organization/costs?' . $q, ['Authorization: Bearer ' . $this->chaveAdmin('openai')]);
            foreach ($r['data'] ?? [] as $b) {
                foreach ($b['results'] ?? [] as $res) $total += (float)($res['amount']['value'] ?? 0);
            }
            $pagina = !empty($r['has_more']) ? ($r['next_page'] ?? null) : null;
        } while ($pagina);
        return [$total, null];
    }

    private function get(string $url, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $headers]);
        $raw = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $json = is_string($raw) ? json_decode($raw, true) : null;
        if ($http !== 200 || !is_array($json)) {
            $msg = is_array($json) ? (string)($json['error']['message'] ?? '') : '';
            throw new RuntimeException('custos indisponíveis (HTTP ' . $http . ($msg !== '' ? ': ' . mb_substr($msg, 0, 120) : '') . ')');
        }
        return $json;
    }

    /* ── Teste de crédito (chave normal, custo de frações de centavo) ── */

    /** true = tem crédito, false = acabou, null = não deu para saber (sem chave, rede, outro erro). */
    private function testarCredito(string $p): ?bool
    {
        if ($p === 'anthropic') {
            $c = @include __DIR__ . '/../config/assistente.php';
            $chave = is_array($c) ? trim((string)($c['api_key'] ?? '')) : '';
            if ($chave === '') return null;
            [$http, $j] = $this->post('https://api.anthropic.com/v1/messages', [
                'x-api-key: ' . $chave, 'anthropic-version: 2023-06-01', 'content-type: application/json',
            ], ['model' => 'claude-haiku-5-5', 'max_tokens' => 1, 'thinking' => ['type' => 'disabled'],
                'output_config' => ['effort' => 'low'], 'messages' => [['role' => 'user', 'content' => 'ok']]]);
            if ($http === 200) return true;
            return stripos((string)($j['error']['message'] ?? ''), 'credit balance') !== false ? false : null;
        }

        $c = @include __DIR__ . '/../config/whatsapp.php';
        $chave = is_array($c) ? trim((string)($c['openai_api_key'] ?? '')) : '';
        if ($chave === '') return null;
        [$http, $j] = $this->post('https://api.openai.com/v1/chat/completions', [
            'Authorization: Bearer ' . $chave, 'Content-Type: application/json',
        ], ['model' => 'gpt-4o-mini', 'max_tokens' => 1, 'messages' => [['role' => 'user', 'content' => 'ok']]]);
        if ($http === 200) return true;
        return ($j['error']['code'] ?? '') === 'insufficient_quota' ? false : null;
    }

    private function post(string $url, array $headers, array $corpo): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($corpo), CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $headers,
        ]);
        $raw = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        return [$http, is_string($raw) ? json_decode($raw, true) : null];
    }
}
