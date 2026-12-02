<?php
/**
 * SERVICE — PluggyClient
 *
 * Lê as contas do próprio usuário pelo Meu Pluggy (gratuito, uso pessoal) e devolve os dados
 * no MESMO formato que a Pierre entregava, para o resto do sistema (repositório, telas) não mudar.
 *
 * Config em backend/config/pluggy.php (fora do git):
 *   PLUGGY_CLIENT_ID, PLUGGY_CLIENT_SECRET e PLUGGY_ITEMS = ['<itemId>' => '<nome do banco>', ...].
 *   O itemId de cada banco aparece no dashboard da Pluggy depois de conectar o Meu Pluggy na aplicação.
 *
 * O Meu Pluggy atualiza os bancos sozinho a cada 24 h; a conexão vista pela aplicação não aceita
 * atualização manual, então não há equivalente ao "manual-update" da Pierre.
 */

class PluggyClient
{
    private const BASE = 'https://api.pluggy.ai';
    /** Conector do Meu Pluggy: o item não diz o banco de origem, então a logo vem do nome do banco. */
    private const CONECTOR_MEU_PLUGGY = 200;
    /** Nome do banco (minúsculo) => id do conector na Pluggy, que dá a logo em connector-icons/{id}.svg. */
    /** Banco fora da lista fica sem logo (a tela mostra o ícone genérico). */
    private const LOGOS = ['santander' => 208, 'nubank' => 212, 'inter' => 215, 'mercado pago' => 206];

    private ?string $apiKey = null;
    /** @var array<string,string> itemId => nome do banco */
    private array $itens;
    private ?array $contasCache = null;
    /** Bancos que não responderam nesta leitura (os outros seguem normalmente). */
    public array $bancosComFalha = [];

    public static function configurado(): bool
    {
        $arq = __DIR__ . '/../config/pluggy.php';
        if (!is_file($arq)) return false;
        require_once $arq;
        return defined('PLUGGY_CLIENT_ID') && PLUGGY_CLIENT_ID !== ''
            && defined('PLUGGY_ITEMS') && !empty(PLUGGY_ITEMS);
    }

    public function __construct()
    {
        $this->itens = PLUGGY_ITEMS;
    }

    /* ── Equivalentes dos endpoints da Pierre ─────────────────────────── */

    /**
     * Atende os mesmos pedidos que PierreService::getMany: chave => [endpoint, params].
     * Contas vêm primeiro (faturas e transações dependem delas); o resto sai em paralelo.
     */
    public function getMany(array $pedidos): array
    {
        $out = [];
        try {
            $contas = $this->contas();
        } catch (\Throwable $e) {
            $erro = ['success' => false, 'message' => 'Pluggy: ' . $e->getMessage()];
            return array_map(static fn() => $erro, $pedidos);
        }

        foreach ($pedidos as $chave => [$endpoint]) {
            $params = $pedidos[$chave][1] ?? [];
            try {
                $out[$chave] = match ($endpoint) {
                    'get-accounts'     => ['success' => true, 'data' => $contas],
                    'get-bills'        => ['success' => true, 'data' => $this->faturas($contas)],
                    'get-transactions' => ['success' => true, 'data' => $this->transacoes($contas, $params['startDate'] ?? null, $params['endDate'] ?? null)],
                    default            => ['success' => false, 'message' => "Pluggy: '$endpoint' não disponível."],
                };
            } catch (\Throwable $e) {
                $out[$chave] = ['success' => false, 'message' => 'Pluggy: ' . $e->getMessage()];
            }
        }
        return $out;
    }

    /** Contas de todos os bancos, no formato da Pierre (get-accounts). */
    public function contas(): array
    {
        if ($this->contasCache !== null) return $this->contasCache;

        $ids = array_keys($this->itens);
        $reqs = [];
        foreach ($ids as $id) {
            $reqs["item:$id"] = '/items/' . rawurlencode($id);
            $reqs["contas:$id"] = '/accounts?itemId=' . rawurlencode($id);
        }
        $r = $this->paralelo($reqs, false, true);
        if (!$r) throw new RuntimeException('nenhum banco respondeu (' . implode('; ', $this->falhas) . ')');

        $contas = [];
        foreach ($ids as $id) {
            if (!isset($r["item:$id"], $r["contas:$id"])) { $this->falhou($id); continue; }
            $item = $r["item:$id"];
            $banco = $this->itens[$id] ?: ($item['connector']['name'] ?? null);
            $logo = $item['connector']['imageUrl'] ?? null;
            if ((int)($item['connector']['id'] ?? 0) === self::CONECTOR_MEU_PLUGGY) {
                $cod = self::LOGOS[mb_strtolower(trim((string)$banco))] ?? null;
                $logo = $cod ? "https://cdn.pluggy.ai/assets/connector-icons/$cod.svg" : null;
            }
            foreach ($r["contas:$id"]['results'] ?? [] as $a) {
                $contas[] = [
                    'id'                => $a['id'],
                    'name'              => $a['name'] ?? null,
                    'marketingName'     => $a['marketingName'] ?? null,
                    'type'              => $a['type'] ?? null,
                    'subtype'           => $a['subtype'] ?? null,
                    'number'            => $a['number'] ?? null,
                    'balance'           => $a['balance'] ?? 0,
                    'currencyCode'      => $a['currencyCode'] ?? 'BRL',
                    'itemId'            => $id,
                    'connectorName'     => $banco,
                    'connectorImageUrl' => $logo,
                    'itemLastUpdatedAt' => $item['lastUpdatedAt'] ?? null,
                    'itemNextSyncAt'    => $item['nextAutoSyncAt'] ?? null,   // Meu Pluggy: próxima leitura do banco
                    'itemStatus'        => $item['status'] ?? null,
                    'itemIsActive'      => ($item['status'] ?? '') !== 'LOGIN_ERROR',
                    'creditData'        => $a['creditData'] ?? null,
                    'bankData'          => $a['bankData'] ?? null,
                    '_fonte'            => 'pluggy',
                ];
            }
        }
        return $this->contasCache = $contas;
    }

    /**
     * Investimentos de cada banco (CDB, caixinhas/RDB, fundos…). O campo automaticallyInvestedBalance das contas
     * vem igual ao saldo da conta corrente no Pluggy, então o investido de verdade vem daqui.
     * Banco que não responder fica de fora (e em $bancosComFalha), sem apagar o que já estava salvo.
     */
    public function investimentos(): array
    {
        $reqs = [];
        foreach (array_keys($this->itens) as $id) $reqs[$id] = '/investments?pageSize=200&itemId=' . rawurlencode($id);
        $lidas = $this->paralelo($reqs, false, true);
        $out = [];
        foreach (array_diff_key($reqs, $lidas) as $id => $_) $this->falhou($id);
        foreach ($lidas as $itemId => $res) {
            $out[$this->itens[$itemId]] = array_map(static fn($i) => [
                'id'     => (string)$i['id'],
                'nome'   => (string)($i['name'] ?? 'Investimento'),
                'tipo'   => trim(($i['type'] ?? '') . ' ' . ($i['subtype'] ?? '')),
                'saldo'  => (float)($i['balance'] ?? 0),
                'status' => (string)($i['status'] ?? ''),
                'data'   => isset($i['date']) ? substr((string)$i['date'], 0, 10) : null,
            ], $res['results'] ?? []);
        }
        return $out;   // banco => lista
    }

    /** Faturas dos cartões (get-bills): mesmos campos, com o accountId que a Pierre incluía. */
    public function faturas(array $contas): array
    {
        $reqs = [];
        foreach ($contas as $c) {
            if (($c['type'] ?? '') === 'CREDIT') $reqs[$c['id']] = '/bills?accountId=' . rawurlencode($c['id']);
        }
        $out = [];
        $lidas = $this->paralelo($reqs, false, true);
        foreach (array_diff_key($reqs, $lidas) as $contaId => $_) $this->falhou($this->itemDaConta($contas, $contaId));
        foreach ($lidas as $contaId => $res) {
            foreach ($res['results'] ?? [] as $b) {
                $b['accountId'] = $contaId;
                $out[] = $b;
            }
        }
        return $out;
    }

    /** Transações (get-transactions) de todas as contas no período, no formato da Pierre. */
    public function transacoes(array $contas, ?string $inicio, ?string $fim): array
    {
        $porConta = [];
        foreach ($contas as $c) $porConta[$c['id']] = $c;

        $base = [];
        foreach ($porConta as $id => $_) {
            $q = ['accountId' => $id];
            if ($inicio) $q['dateFrom'] = $inicio;
            if ($fim)    $q['dateTo'] = $fim;
            $base[$id] = '/v2/transactions?' . http_build_query($q);
        }

        $brutas = [];
        $pendentes = $base;
        for ($pagina = 0; $pendentes && $pagina < 50; $pagina++) {
            $proximas = [];
            $lidas = $this->paralelo($pendentes, false, true);
            foreach (array_diff_key($pendentes, $lidas) as $id => $_) $this->falhou($porConta[$id]['itemId'] ?? null);
            foreach ($lidas as $id => $res) {
                foreach ($res['results'] ?? [] as $t) $brutas[] = $t;
                // 'next' (já com os filtros) vai anexado ao caminho do endpoint; null no fim.
                $next = (string)($res['next'] ?? '');
                if ($next !== '') {
                    $next = preg_replace('#^https?://[^/]+#', '', $next);
                    $proximas[$id] = $next[0] === '/' ? $next : '/v2/transactions' . ($next[0] === '?' ? '' : '?') . $next;
                }
            }
            $pendentes = $proximas;
        }

        $categorias = $this->categorias();
        return array_map(function (array $t) use ($porConta, $categorias) {
            $c = $porConta[$t['accountId']] ?? [];
            $cc = $t['creditCardMetadata'] ?? null;
            $cat = $categorias[$t['categoryId'] ?? ''] ?? ($t['category'] ?? null);
            return [
                'id'                   => $t['id'],
                'account_id'           => $t['accountId'],
                'description'          => $t['description'] ?? 'Sem descrição',
                'original_description' => $t['descriptionRaw'] ?? null,
                'amount'               => (float)($t['amount'] ?? 0),
                'amount_in_account_currency' => $t['amountInAccountCurrency'] ?? null,
                'currency_code'        => $t['currencyCode'] ?? 'BRL',
                'date'                 => $t['date'] ?? null,
                'installment_due_date' => $t['date'] ?? null,
                'type'                 => $t['type'] ?? null,
                'status'               => $t['status'] ?? null,
                'category'             => $cat,
                'original_category'    => $cat,
                'operation_type'       => $t['operationType'] ?? null,
                'operationType'        => $t['operationType'] ?? null,
                'payment_data'         => $t['paymentData'] ?? null,
                'merchant'             => $t['merchant'] ?? null,
                'provider_id'          => $t['providerId'] ?? ($t['providerCode'] ?? null),
                'account_name'         => $c['connectorName'] ?? null,
                'account_type'         => $c['type'] ?? null,
                'account_subtype'      => $c['subtype'] ?? null,
                'account_item_id'      => $c['itemId'] ?? null,
                'connector_name'       => $c['connectorName'] ?? null,
                'connector_image_url'  => $c['connectorImageUrl'] ?? null,
                // Mesmos nomes da Pierre (billId, billForecastDate, installmentNumber, totalInstallments…).
                'credit_card_data'     => $cc ?: null,
                '_fonte'               => 'pluggy',
            ];
        }, $brutas);
    }

    /** categoryId => nome em português (o que a Pierre gravava). Guardado por 1 dia. */
    private function categorias(): array
    {
        $arq = sys_get_temp_dir() . '/pluggy_categorias.json';
        if (is_file($arq) && filemtime($arq) > time() - 86400) {
            $c = json_decode((string)file_get_contents($arq), true);
            if (is_array($c)) return $c;
        }
        $mapa = [];
        try {
            foreach ($this->paralelo(['c' => '/categories'])['c']['results'] ?? [] as $c) {
                $mapa[$c['id']] = $c['descriptionTranslated'] ?? $c['description'];
            }
            if ($mapa) @file_put_contents($arq, json_encode($mapa, JSON_UNESCAPED_UNICODE), LOCK_EX);
        } catch (\Throwable $e) {
            // sem mapa: usa o texto que vier na transação
        }
        return $mapa;
    }

    /* ── HTTP ─────────────────────────────────────────────────────────── */

    /** API key vale 2 h; guardada em arquivo por 1h50 para não pedir uma por requisição. */
    /**
     * Endereço atual da api.pluggy.ai por DNS público (Cloudflare, depois Google), guardado por 50 s.
     * A Pluggy fica atrás de um balanceador da AWS cujos IPs mudam a cada minuto, e o DNS da KingHost
     * passou a devolver um IP antigo (de outro cliente da AWS): curl 51, certificado de outro domínio.
     * Fixar o IP certo mantém a validação do certificado (SNI e nome continuam api.pluggy.ai).
     * Sem resposta do DNS público, devolve [] e o curl usa o DNS do servidor.
     */
    private static function enderecos(): array
    {
        static $memoria = null;
        if ($memoria !== null) return $memoria;
        $host = parse_url(self::BASE, PHP_URL_HOST);
        $arq = sys_get_temp_dir() . '/pluggy_dns_' . md5($host) . '.json';
        if (is_file($arq) && time() - filemtime($arq) < 50) {
            $ips = json_decode((string)file_get_contents($arq), true);
            if (is_array($ips) && $ips) return $memoria = [$host . ':443:' . $ips[array_rand($ips)]];   // um IP só: curl antigo não aceita lista
        }
        foreach (['https://cloudflare-dns.com/dns-query?name=', 'https://dns.google/resolve?name='] as $doh) {
            $ch = curl_init($doh . rawurlencode($host) . '&type=A');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_HTTPHEADER => ['Accept: application/dns-json']]);
            $r = json_decode((string)curl_exec($ch), true);
            $ips = [];
            foreach ((array)($r['Answer'] ?? []) as $a) {
                if ((int)($a['type'] ?? 0) === 1 && filter_var($a['data'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) $ips[] = $a['data'];
            }
            if ($ips) {
                @file_put_contents($arq, json_encode($ips), LOCK_EX);
                return $memoria = [$host . ':443:' . $ips[array_rand($ips)]];   // um IP só: curl antigo não aceita lista
            }
        }
        return $memoria = [];
    }

    private function chave(bool $renovar = false): string
    {
        if ($this->apiKey && !$renovar) return $this->apiKey;
        $arq = sys_get_temp_dir() . '/pluggy_key_' . md5(PLUGGY_CLIENT_ID) . '.txt';
        if (!$renovar && is_file($arq) && filemtime($arq) > time() - 6600) {
            return $this->apiKey = trim((string)file_get_contents($arq));
        }
        $ch = curl_init(self::BASE . '/auth');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,   // hospedagem compartilhada costuma falhar por IPv6
            CURLOPT_RESOLVE => self::enderecos(),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['clientId' => PLUGGY_CLIENT_ID, 'clientSecret' => PLUGGY_CLIENT_SECRET]),
        ]);
        $res = json_decode((string)curl_exec($ch), true);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($http === 0) {
            // Nem chegou na Pluggy (rede, DNS, SSL): o motivo real fica na mensagem para dar para diagnosticar.
            throw new RuntimeException('sem conexão com a Pluggy (curl ' . curl_errno($ch) . ': ' . curl_error($ch) . ').');
        }
        if ($http !== 200 || empty($res['apiKey'])) {
            throw new RuntimeException('autenticação recusada (' . ($res['codeDescription'] ?? $res['message'] ?? "HTTP $http") . ').');
        }
        @file_put_contents($arq, $res['apiKey'], LOCK_EX);
        @chmod($arq, 0600);
        return $this->apiKey = $res['apiKey'];
    }

    /**
     * GETs em paralelo: chave => caminho. Devolve chave => JSON decodificado.
     * Chave expirada (401) renova uma vez e repete.
     */
    private function falhou(?string $itemId): void
    {
        $banco = $this->itens[$itemId ?? ''] ?? null;
        if ($banco && !in_array($banco, $this->bancosComFalha, true)) $this->bancosComFalha[] = $banco;
    }

    private function itemDaConta(array $contas, string $contaId): ?string
    {
        foreach ($contas as $c) if ($c['id'] === $contaId) return $c['itemId'];
        return null;
    }

    /** @var array<string,string> pedido => motivo da falha (modo tolerante) */
    private array $falhas = [];

    /** Tolerante: um pedido que falha fica fora do resultado (e em $falhas) em vez de derrubar todos. */
    private function paralelo(array $caminhos, bool $renovado = false, bool $tolerante = false): array
    {
        if (!$caminhos) return [];
        $multi = curl_multi_init();
        $hs = [];
        foreach ($caminhos as $k => $p) {
            $ch = curl_init(self::BASE . $p);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_RESOLVE => self::enderecos(),
                CURLOPT_HTTPHEADER => ['X-API-KEY: ' . $this->chave(), 'Accept: application/json'],
            ]);
            curl_multi_add_handle($multi, $ch);
            $hs[$k] = $ch;
        }
        do {
            $st = curl_multi_exec($multi, $ativos);
            if ($ativos) curl_multi_select($multi, 1.0);
        } while ($ativos && $st === CURLM_OK);

        $out = [];
        $expirou = false;
        foreach ($hs as $k => $ch) {
            $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $json = json_decode((string)curl_multi_getcontent($ch), true);
            $erro = curl_error($ch);
            curl_multi_remove_handle($multi, $ch);
            if ($http === 401) { $expirou = true; continue; }
            if ($http !== 200) {
                $msg = "$caminhos[$k] → " . ($json['message'] ?? ($erro ?: "HTTP $http"));
                if (!$tolerante) throw new RuntimeException($msg);
                $this->falhas[$k] = $msg;
                continue;
            }
            $out[$k] = $json;
        }
        curl_multi_close($multi);

        if ($expirou) {
            if ($renovado) throw new RuntimeException('chave da API recusada.');
            $this->chave(true);
            return $this->paralelo($caminhos, true, $tolerante);
        }
        return $out;
    }
}
