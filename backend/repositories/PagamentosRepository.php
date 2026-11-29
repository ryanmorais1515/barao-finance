<?php
/**
 * REPOSITORY — PagamentosRepository
 *
 * Tudo o que vence num mês (para a semana de pagamento): faturas dos cartões, parcelas de empréstimo,
 * parcelamentos lançados à mão, assinaturas fora do cartão e contas fixas (luz, água…).
 * "Pago" é detectado sozinho quando dá (pagamento da fatura no cartão, débito do empréstimo no extrato);
 * o que não passa pelos bancos conectados você marca à mão. A marcação manual sempre vale.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/schema.php';
require_once __DIR__ . '/PierreRepository.php';
require_once __DIR__ . '/EmprestimosRepository.php';

class PagamentosRepository
{
    private PDO $pdo;
    private string $userId;

    public function __construct(string $userId)
    {
        $this->userId = trim($userId);
        if (!preg_match('/^[a-f0-9-]{36}$/i', $this->userId)) throw new InvalidArgumentException('userId inválido.');
        $this->pdo = getConnection();
        schemaOnce($this->pdo, 'pagamentos_v1', function () {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS contas_fixas (
                    id        UUID          DEFAULT gen_random_uuid() PRIMARY KEY,
                    user_id   UUID          NOT NULL,
                    nome      TEXT          NOT NULL,
                    valor     NUMERIC(15,2) NOT NULL,
                    dia       SMALLINT      NOT NULL CHECK (dia BETWEEN 1 AND 31),
                    ativo     BOOLEAN       NOT NULL DEFAULT TRUE,
                    criado_em TIMESTAMPTZ   DEFAULT NOW()
                )'
            );
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS pagamentos_marcados (
                    user_id UUID        NOT NULL,
                    chave   VARCHAR(80) NOT NULL,
                    mes     CHAR(7)     NOT NULL,
                    pago    BOOLEAN     NOT NULL,
                    pago_em DATE,
                    PRIMARY KEY (user_id, chave, mes)
                )'
            );
        });
    }

    /** Itens do mês (AAAA-MM) com status: pago | pendente | aberta | folha. */
    public function doMes(string $mes): array
    {
        $pierre = new PierreRepository($this->userId);
        $itens = [];

        // 1) Faturas dos cartões que vencem no mês.
        foreach ($pierre->getContas('CREDIT') as $c) {
            $id = (string)($c['id'] ?? '');
            if ($id === '') continue;
            $fatura = null;
            foreach (['anterior', 'atual', 'proxima'] as $p) {
                $f = $pierre->getItensFatura($id, $p);
                if ($f && ($f['modo'] ?? '') === 'ciclo' && substr((string)$f['vencimento'], 0, 7) === $mes) { $fatura = $f; break; }
            }
            if ($fatura === null) continue;
            $valor = (float)($fatura['total_fatura'] ?? $fatura['total_liquido'] ?? 0);
            if ($valor < 0.01) continue;
            $nome = $c['accountMarketingName'] ?? $c['accountName'] ?? 'Cartão';
            $banco = $c['providerCode'] ?? $c['connectorName'] ?? '';
            $pagoEm = $this->pagamentoDeFatura($id, (string)$fatura['fechamento'], (string)$fatura['vencimento'], $valor);
            $itens[] = [
                'chave' => 'cartao:' . $id, 'tipo' => 'fatura',
                'titulo' => 'Fatura ' . (stripos($nome, $banco) !== false || $banco === '' ? $nome : "$banco $nome"),
                'sub' => $fatura['fechada'] ? 'Fechou em ' . $this->br($fatura['fechamento']) : 'Ainda aberta: fecha em ' . $this->br($fatura['fechamento']),
                'vencimento' => $fatura['vencimento'], 'valor' => round($valor, 2),
                'status' => $pagoEm ? 'pago' : ($fatura['fechada'] ? 'pendente' : 'aberta'), 'pago_em' => $pagoEm, 'auto' => (bool)$pagoEm,
                'logo' => $c['connectorImageUrl'] ?? null,
            ];
        }

        // 2) Parcelas de empréstimo (consignado vem descontado do salário: só informativo).
        $emp = new EmprestimosRepository($this->userId);
        $contratos = [];
        foreach ($emp->listar() as $ct) $contratos[$ct['id']] = $ct;
        foreach ($emp->parcelasDoMes($mes) as $p) {
            $ct = $contratos[$p['id']] ?? [];
            $folha = ($ct['forma'] ?? '') === 'folha';
            $pagoEm = $folha ? null : $this->debitoNoExtrato((string)($ct['padrao_busca'] ?? ''), $p['data'], (float)$p['valor']);
            $itens[] = [
                'chave' => 'emp:' . $p['id'], 'tipo' => 'emprestimo',
                'titulo' => $p['nome'], 'sub' => 'Parcela ' . $p['parcela'] . '/' . $p['total'] . ($p['credor'] ? ' · ' . $p['credor'] : ''),
                'vencimento' => $p['data'], 'valor' => round((float)$p['valor'], 2),
                'status' => $folha ? 'folha' : ($pagoEm ? 'pago' : 'pendente'), 'pago_em' => $pagoEm, 'auto' => (bool)$pagoEm, 'logo' => null,
            ];
        }

        // 3) Parcelamentos lançados à mão (ex.: MacBook no cartão de outra pessoa).
        foreach ($pierre->getDespesasPrevistas(true, $mes) as $d) {
            $ini = new DateTimeImmutable(substr((string)$d['primeira_cobranca'], 0, 10));
            $n = (((int)substr($mes, 0, 4) - (int)$ini->format('Y')) * 12) + ((int)substr($mes, 5, 2) - (int)$ini->format('n')) + 1;
            $dia = min((int)$ini->format('j'), (int)(new DateTimeImmutable($mes . '-01'))->format('t'));
            $itens[] = [
                'chave' => 'parc:' . $d['id'], 'tipo' => 'parcelamento',
                'titulo' => $d['descricao'], 'sub' => 'Parcela ' . $n . '/' . $d['duracao_meses'] . ($d['banco'] ?? null ? ' · ' . $d['banco'] : ''),
                'vencimento' => $mes . '-' . sprintf('%02d', $dia), 'valor' => round((float)$d['valor_parcela'], 2),
                'status' => 'pendente', 'pago_em' => null, 'auto' => false, 'logo' => null,
            ];
        }

        // 4) Assinaturas cobradas fora do cartão (as do cartão já estão dentro da fatura).
        foreach ($pierre->getAssinaturasComoDespesasPrevistas($mes) as $a) {
            $itens[] = [
                'chave' => 'ass:' . ($a['assinatura_id'] ?? $a['id']), 'tipo' => 'assinatura',
                'titulo' => $a['descricao'], 'sub' => 'Assinatura' . (!empty($a['banco']) ? ' · ' . $a['banco'] : ''),
                'vencimento' => $a['primeira_cobranca'], 'valor' => round((float)$a['valor_parcela'], 2),
                'status' => 'pendente', 'pago_em' => null, 'auto' => false, 'logo' => $a['logo_url'] ?? null,
            ];
        }

        // 5) Contas fixas (luz, água, internet…).
        $fx = $this->pdo->prepare('SELECT id, nome, valor::float8 AS valor, dia FROM contas_fixas WHERE user_id = :u AND ativo = TRUE ORDER BY dia');
        $fx->execute([':u' => $this->userId]);
        $ultimoDia = (int)(new DateTimeImmutable($mes . '-01'))->format('t');
        foreach ($fx->fetchAll() as $f) {
            $itens[] = [
                'chave' => 'fixa:' . $f['id'], 'tipo' => 'fixa', 'fixa_id' => $f['id'], 'dia' => (int)$f['dia'],
                'titulo' => $f['nome'], 'sub' => 'Conta fixa · todo dia ' . (int)$f['dia'],
                'vencimento' => $mes . '-' . sprintf('%02d', min((int)$f['dia'], $ultimoDia)), 'valor' => round((float)$f['valor'], 2),
                'status' => 'pendente', 'pago_em' => null, 'auto' => false, 'logo' => null,
            ];
        }

        // Marcação manual vale sobre a detecção automática.
        $m = $this->pdo->prepare('SELECT chave, pago, pago_em::text AS pago_em FROM pagamentos_marcados WHERE user_id = :u AND mes = :m');
        $m->execute([':u' => $this->userId, ':m' => $mes]);
        $marcas = [];
        foreach ($m->fetchAll() as $r) $marcas[$r['chave']] = $r;
        foreach ($itens as &$i) {
            if ($i['status'] === 'folha' || !isset($marcas[$i['chave']])) continue;
            $mk = $marcas[$i['chave']];
            $i['status'] = $mk['pago'] ? 'pago' : ($i['status'] === 'aberta' ? 'aberta' : 'pendente');
            $i['pago_em'] = $mk['pago'] ? $mk['pago_em'] : null;
            $i['auto'] = false;
            $i['manual'] = true;
        }
        unset($i);

        usort($itens, static fn($a, $b) => [$a['vencimento'], $a['titulo']] <=> [$b['vencimento'], $b['titulo']]);
        return $itens;
    }

    public function marcar(string $chave, string $mes, bool $pago): void
    {
        $this->pdo->prepare(
            'INSERT INTO pagamentos_marcados (user_id, chave, mes, pago, pago_em) VALUES (:u, :c, :m, :p, CASE WHEN :p2 THEN CURRENT_DATE END)
             ON CONFLICT (user_id, chave, mes) DO UPDATE SET pago = EXCLUDED.pago, pago_em = EXCLUDED.pago_em'
        )->execute([':u' => $this->userId, ':c' => $chave, ':m' => $mes, ':p' => $pago ? 'true' : 'false', ':p2' => $pago ? 'true' : 'false']);
    }

    public function salvarFixa(?string $id, string $nome, float $valor, int $dia): void
    {
        if ($id) {
            $this->pdo->prepare('UPDATE contas_fixas SET nome = :n, valor = :v, dia = :d WHERE id = :id AND user_id = :u')
                ->execute([':n' => $nome, ':v' => round($valor, 2), ':d' => $dia, ':id' => $id, ':u' => $this->userId]);
            return;
        }
        $this->pdo->prepare('INSERT INTO contas_fixas (user_id, nome, valor, dia) VALUES (:u, :n, :v, :d)')
            ->execute([':u' => $this->userId, ':n' => $nome, ':v' => round($valor, 2), ':d' => $dia]);
    }

    public function excluirFixa(string $id): void
    {
        $this->pdo->prepare('UPDATE contas_fixas SET ativo = FALSE WHERE id = :id AND user_id = :u')->execute([':id' => $id, ':u' => $this->userId]);
    }

    /** Saldo somado das contas correntes (para comparar com o que falta pagar). */
    public function saldoContas(): float
    {
        $s = $this->pdo->prepare("SELECT COALESCE(SUM(saldo), 0)::float8 FROM pierre_contas WHERE user_id = :u AND tipo = 'BANK' AND ativo = TRUE");
        $s->execute([':u' => $this->userId]);
        return round((float)$s->fetchColumn(), 2);
    }

    /** Data do pagamento da fatura no próprio cartão (crédito "pagamento…" entre o fechamento e 10 dias após o vencimento). */
    private function pagamentoDeFatura(string $contaId, string $fechamento, string $vencimento, float $valor): ?string
    {
        $s = $this->pdo->prepare(
            "SELECT data::text AS data, ABS(valor)::float8 AS v FROM pierre_transacoes
             WHERE user_id = :u AND pierre_conta_id = :c AND tipo = 'CREDIT' AND LOWER(descricao) ~ 'pag'
               AND data BETWEEN :i AND :f ORDER BY data"
        );
        $s->execute([':u' => $this->userId, ':c' => $contaId, ':i' => $fechamento, ':f' => date('Y-m-d', strtotime($vencimento . ' +10 days'))]);
        $soma = 0.0;
        foreach ($s->fetchAll() as $p) {
            $soma += (float)$p['v'];
            if ($soma >= $valor - 1) return $p['data'];
        }
        return null;
    }

    /** Débito do empréstimo no extrato perto do vencimento (pagar alguns dias antes dá desconto). */
    private function debitoNoExtrato(string $padrao, string $data, float $valor): ?string
    {
        if ($padrao === '') return null;
        $s = $this->pdo->prepare(
            "SELECT data::text FROM pierre_transacoes
             WHERE user_id = :u AND tipo = 'DEBIT' AND (LOWER(descricao) LIKE :p OR LOWER(descricao) LIKE :p1)
               AND data BETWEEN :i AND :f AND ABS(valor) BETWEEN :min AND :max
             ORDER BY data LIMIT 1"
        );
        // O banco escreve o credor de vários jeitos ("SANTANDER SOC. CRED. FINA"): basta a 1ª palavra + o valor da parcela.
        $primeira = explode(' ', mb_strtolower(trim($padrao)))[0];
        $s->execute([
            ':u' => $this->userId, ':p' => '%' . str_replace(' ', '%', mb_strtolower($padrao)) . '%', ':p1' => '%' . $primeira . '%',
            ':i' => date('Y-m-d', strtotime($data . ' -12 days')), ':f' => date('Y-m-d', strtotime($data . ' +12 days')),
            ':min' => $valor * 0.9, ':max' => $valor * 1.05,
        ]);
        $d = $s->fetchColumn();
        return $d ?: null;
    }

    private function br(?string $iso): string
    {
        return $iso ? substr($iso, 8, 2) . '/' . substr($iso, 5, 2) : '—';
    }
}
