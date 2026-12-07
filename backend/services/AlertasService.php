<?php
/**
 * SERVICE — AlertasService
 *
 * Alertas gerados depois de cada sincronização dos bancos:
 *  - limite do cartão em 80% e 95% (cartão, usado, limite e quanto resta);
 *  - falha de leitura de um banco (Pluggy sem resposta, login expirado…).
 *
 * Cada alerta tem uma "faixa" guardada em alertas_estado: só avisa quando a faixa sobe
 * (ex.: 0 → 80, 80 → 95, ok → falhou). Voltar para uma faixa menor só atualiza o estado, sem aviso.
 * Todo aviso fica em alertas (aparece na Auditoria e no Dashboard) e vai ao WhatsApp do dono.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/schema.php';

class AlertasService
{
    public const FAIXAS_LIMITE = [95, 80];
    public const TIPOS = ['limite', 'sync'];

    private PDO $pdo;
    private string $userId;

    public function __construct(string $userId, ?PDO $pdo = null)
    {
        $this->userId = $userId;
        $this->pdo = $pdo ?? getConnection();
        schemaOnce($this->pdo, 'alertas_v1', fn() => $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS alertas (
                id        BIGSERIAL PRIMARY KEY,
                user_id   UUID NOT NULL,
                tipo      VARCHAR(20) NOT NULL,
                chave     TEXT NOT NULL,
                titulo    TEXT NOT NULL,
                detalhe   TEXT,
                enviado   BOOLEAN DEFAULT FALSE,
                criado_em TIMESTAMPTZ DEFAULT NOW()
            );
            CREATE INDEX IF NOT EXISTS idx_alertas_user ON alertas (user_id, criado_em DESC);
            CREATE TABLE IF NOT EXISTS alertas_estado (
                user_id       UUID NOT NULL,
                chave         TEXT NOT NULL,
                faixa         TEXT NOT NULL,
                atualizado_em TIMESTAMPTZ DEFAULT NOW(),
                PRIMARY KEY (user_id, chave)
            );
            CREATE TABLE IF NOT EXISTS alertas_prefs (
                user_id UUID NOT NULL,
                tipo    VARCHAR(20) NOT NULL,
                ligado  BOOLEAN NOT NULL,
                PRIMARY KEY (user_id, tipo)
            )'
        ));
    }

    /** Faixa de uso do limite: 95, 80 ou 0. */
    public static function faixaLimite(float $usado, float $limite): int
    {
        if ($limite <= 0) return 0;
        $pct = $usado / $limite * 100;
        foreach (self::FAIXAS_LIMITE as $f) if ($pct >= $f) return $f;
        return 0;
    }

    /** "Inter GOLD", "Santander Elite Visa": banco + nome, sem repetir o banco nem espaços sobrando. */
    public static function nomeCartao(string $banco, string $nome): string
    {
        $banco = trim($banco);
        $nome = trim((string)preg_replace('/\s+/', ' ', $nome));
        if ($nome === '' || mb_stripos($nome, $banco) === 0) return $nome ?: ($banco ?: 'Cartão');
        return trim("$banco $nome");
    }

    /** Roda depois de cada sincronização. Nunca lança: alerta não pode derrubar o sync. */
    public function depoisDoSync(array $erros): void
    {
        try { $this->verificarLimites(); } catch (\Throwable $e) { error_log('[alertas] limites: ' . $e->getMessage()); }
        try { $this->verificarSync($erros); } catch (\Throwable $e) { error_log('[alertas] sync: ' . $e->getMessage()); }
    }

    private function verificarLimites(): void
    {
        $s = $this->pdo->prepare(
            "SELECT pierre_id, COALESCE(nome_marketing, nome, banco) AS nome, banco, ABS(saldo) AS usado, limite
             FROM pierre_contas WHERE user_id = :u AND ativo = TRUE AND tipo = 'CREDIT' AND limite > 0"
        );
        $s->execute([':u' => $this->userId]);
        foreach ($s->fetchAll() as $c) {
            $usado = (float)$c['usado'];
            $limite = (float)$c['limite'];
            $faixa = self::faixaLimite($usado, $limite);
            $chave = 'limite:' . $c['pierre_id'];
            $antes = (int)($this->faixa($chave) ?? 0);
            if ($faixa === $antes) continue;
            $this->salvarFaixa($chave, (string)$faixa);
            if ($faixa < $antes) continue;   // caiu de faixa: só atualiza

            $nome = self::nomeCartao((string)$c['banco'], (string)$c['nome']);
            $resta = max(0, $limite - $usado);
            $pct = (int)floor($usado / $limite * 100);
            $this->registrar('limite', $chave,
                "Cartão $nome passou de $faixa% do limite",
                sprintf('Usado %s de %s (%d%%). Resta %s.', self::brl($usado), self::brl($limite), $pct, self::brl($resta))
            );
        }
    }

    /** Bancos que falharam na leitura saem de "Sem resposta agora…: A, B" gravado pelo PierreService. */
    public static function bancosComFalha(array $erros): array
    {
        foreach ($erros as $e) {
            if (preg_match('/Sem resposta agora[^:]*:\s*(.+)$/u', (string)$e, $m)) {
                $b = array_filter(array_map('trim', explode(',', $m[1])));
                sort($b);
                return array_values($b);
            }
        }
        return [];
    }

    private function verificarSync(array $erros): void
    {
        $bancos = self::bancosComFalha($erros);
        // Erro geral (nenhum banco respondeu) também conta como falha.
        if (!$bancos && $erros) $bancos = ['todos os bancos'];
        $faixa = $bancos ? implode(', ', $bancos) : 'ok';
        $antes = $this->faixa('sync') ?? 'ok';
        if ($faixa === $antes) return;
        $this->salvarFaixa('sync', $faixa);
        if ($faixa === 'ok') return;
        $this->registrar('sync', 'sync',
            'Falha ao atualizar: ' . $faixa,
            mb_substr(implode('; ', $erros), 0, 400) . "\nAbra Contas e toque em Tentar de novo."
        );
    }

    private function faixa(string $chave): ?string
    {
        $s = $this->pdo->prepare('SELECT faixa FROM alertas_estado WHERE user_id = :u AND chave = :c');
        $s->execute([':u' => $this->userId, ':c' => $chave]);
        $f = $s->fetchColumn();
        return $f === false ? null : (string)$f;
    }

    private function salvarFaixa(string $chave, string $faixa): void
    {
        $this->pdo->prepare(
            'INSERT INTO alertas_estado (user_id, chave, faixa) VALUES (:u, :c, :f)
             ON CONFLICT (user_id, chave) DO UPDATE SET faixa = EXCLUDED.faixa, atualizado_em = NOW()'
        )->execute([':u' => $this->userId, ':c' => $chave, ':f' => $faixa]);
    }

    /** WhatsApp ligado por tipo de alerta (Configurações → Notificações). Padrão: ligado. */
    public function prefs(): array
    {
        $out = array_fill_keys(self::TIPOS, true);
        $s = $this->pdo->prepare('SELECT tipo, ligado FROM alertas_prefs WHERE user_id = :u');
        $s->execute([':u' => $this->userId]);
        foreach ($s->fetchAll() as $r) if (isset($out[$r['tipo']])) $out[$r['tipo']] = (bool)$r['ligado'];
        return $out;
    }

    public function salvarPref(string $tipo, bool $ligado): void
    {
        if (!in_array($tipo, self::TIPOS, true)) throw new InvalidArgumentException('Tipo de alerta desconhecido.');
        $this->pdo->prepare(
            'INSERT INTO alertas_prefs (user_id, tipo, ligado) VALUES (:u, :t, :l)
             ON CONFLICT (user_id, tipo) DO UPDATE SET ligado = EXCLUDED.ligado'
        )->execute([':u' => $this->userId, ':t' => $tipo, ':l' => $ligado ? 'true' : 'false']);
    }

    /** Fica registrado sempre (Auditoria/Dashboard); vai ao WhatsApp se o tipo estiver ligado. */
    private function registrar(string $tipo, string $chave, string $titulo, string $detalhe): void
    {
        $enviado = false;
        if ($this->prefs()[$tipo] ?? true) {
            try {
                require_once __DIR__ . '/WhatsappService.php';
                (new WhatsappService())->avisarDono("$titulo\n$detalhe");
                $enviado = true;
            } catch (\Throwable $e) {
                error_log('[alertas] WhatsApp: ' . $e->getMessage());
            }
        }
        $this->pdo->prepare(
            'INSERT INTO alertas (user_id, tipo, chave, titulo, detalhe, enviado) VALUES (:u, :t, :c, :ti, :d, :e)'
        )->execute([':u' => $this->userId, ':t' => $tipo, ':c' => $chave, ':ti' => $titulo, ':d' => $detalhe, ':e' => $enviado ? 'true' : 'false']);
    }

    /** Últimos alertas (Dashboard e Auditoria). */
    public function recentes(int $limite = 20): array
    {
        $s = $this->pdo->prepare(
            'SELECT tipo, titulo, detalhe, enviado, criado_em FROM alertas WHERE user_id = :u ORDER BY criado_em DESC LIMIT ' . max(1, $limite)
        );
        $s->execute([':u' => $this->userId]);
        return $s->fetchAll();
    }

    private static function brl(float $v): string
    {
        return 'R$ ' . number_format($v, 2, ',', '.');
    }
}
