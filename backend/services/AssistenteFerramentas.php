<?php
/**
 * Ferramentas do assistente (WhatsApp e app) que cobrem as telas do Barão Finance:
 * consultas (fatura, transações, pagamentos do mês, parcelamentos, limite da semana, conexões, anotações,
 * auditoria) e ações (metas, empréstimos, pagamentos, contas fixas, parcelamentos, assinaturas, limite,
 * renda, ciclo de cartão, anotações). Senhas e o conversor VB ⇄ SQL ficam de fora de propósito.
 *
 * Cada ferramenta devolve [mensagem, erro]. As consultas devolvem os ids/chaves que as ações pedem,
 * para a IA nunca precisar inventar um id.
 */

require_once __DIR__ . '/../repositories/PierreRepository.php';
require_once __DIR__ . '/../repositories/MetasRepository.php';
require_once __DIR__ . '/../repositories/EmprestimosRepository.php';
require_once __DIR__ . '/../repositories/PagamentosRepository.php';
require_once __DIR__ . '/../repositories/SnippetsRepository.php';

class AssistenteFerramentas
{
    /** Ações que mudam ou apagam dados e por isso pedem confirmação explícita (regra no prompt). */
    public const DESTRUTIVAS = ['excluir_meta', 'excluir_emprestimo', 'excluir_conta_fixa', 'excluir_parcelamento', 'excluir_anotacao'];
    /** Só leitura: não entram no comprovante "✅ …" da resposta. */
    public const LEITURA = ['consultar_fatura', 'buscar_transacoes', 'consultar_pagamentos_mes', 'consultar_parcelamentos',
        'consultar_limite_semana', 'consultar_conexoes', 'consultar_anotacoes', 'ler_anotacao', 'consultar_auditoria',
        'consultar_metas', 'consultar_emprestimos', 'consultar_assinaturas', 'consultar_creditos_ia'];

    public static function definicoes(): array
    {
        $s = static fn(string $d) => ['type' => 'string', 'description' => $d];
        $n = static fn(string $d) => ['type' => 'number', 'description' => $d];
        $i = static fn(string $d) => ['type' => 'integer', 'description' => $d];
        $b = static fn(string $d) => ['type' => 'boolean', 'description' => $d];
        $f = static fn(string $nome, string $desc, array $props = [], array $req = []) => [
            'name' => $nome, 'description' => $desc,
            'input_schema' => ['type' => 'object', 'properties' => $props ?: new stdClass(), 'required' => $req],
        ];
        $mes = $s('Mês AAAA-MM (padrão: mês atual).');

        return [
            // ── Consultas ──
            $f('consultar_fatura', 'Itens e total de uma fatura de cartão (atual, próxima ou anterior), com vencimento e fechamento.',
                ['cartao' => $s('Banco ou nome do cartão (ex.: Nubank, Santander, Inter, Mercado Pago).'),
                 'periodo' => ['type' => 'string', 'enum' => ['atual', 'proxima', 'anterior'], 'description' => 'Padrão: atual.']], ['cartao']),
            $f('buscar_transacoes', 'Busca transações (conta corrente e cartões) por texto, banco, período, categoria e tipo. Devolve até 30, das mais recentes.',
                ['busca' => $s('Trecho da descrição (nome, loja, PIX).'), 'banco' => $s('Banco da conta ou cartão.'),
                 'de' => $s('Data inicial AAAA-MM-DD (padrão: 30 dias atrás).'), 'ate' => $s('Data final AAAA-MM-DD (padrão: hoje).'),
                 'categoria' => $s('Categoria (ex.: Supermercado).'), 'tipo' => ['type' => 'string', 'enum' => ['entrada', 'saida'], 'description' => 'Entradas ou saídas.']]),
            $f('consultar_pagamentos_mes', 'Tudo o que vence no mês (faturas, empréstimos, parcelamentos à mão, assinaturas fora do cartão, contas fixas) com status pago/pendente e a CHAVE de cada item.', ['mes' => $mes]),
            $f('consultar_parcelamentos', 'Compras parceladas (cartões e lançadas à mão) com CHAVE, parcela atual, quanto falta, de quem é e parcelas recebidas.',
                ['filtro' => ['type' => 'string', 'enum' => ['ativas', 'concluidas', 'todas'], 'description' => 'Padrão: ativas.']]),
            $f('consultar_limite_semana', 'Gasto da semana (segunda a domingo) contra o limite semanal, com o combustível diluído em 4 semanas e os itens que entraram.'),
            $f('consultar_conexoes', 'Situação da conexão do robô do WhatsApp e dos bancos (Meu Pluggy).'),
            $f('consultar_metas', 'Metas com id, valor guardado, alvo, prazo e renda mensal informada.'),
            $f('consultar_emprestimos', 'Contratos de empréstimo/financiamento com id, parcelas pagas, próxima parcela, quanto falta e forma (débito ou folha).'),
            $f('consultar_assinaturas', 'Assinaturas ativas e canceladas, com próxima cobrança.'),
            $f('consultar_anotacoes', 'Lista anotações (textos, links, códigos guardados) com id e um trecho. Busca por nome, tag ou conteúdo.', ['busca' => $s('Texto a procurar (opcional).')]),
            $f('ler_anotacao', 'Conteúdo completo de uma anotação.', ['id' => $s('id da anotação (de consultar_anotacoes).')], ['id']),
            $f('consultar_auditoria', 'Últimas atualizações dos bancos e últimas ações pedidas pelo WhatsApp.'),
            $f('consultar_creditos_ia', 'Créditos pré-pagos das APIs de IA (Anthropic/Claude e OpenAI): saldo informado na última recarga, gasto desde então e se acabou. Valores em dólar (US$).'),
            $f('registrar_recarga_ia', 'Registra o saldo de créditos de IA depois de uma recarga (o valor que aparece no painel de Billing, em US$).',
                ['provedor' => ['type' => 'string', 'enum' => ['anthropic', 'openai'], 'description' => 'anthropic = Claude; openai = ChatGPT/OpenAI.'],
                 'saldo' => $n('Saldo atual em dólares (US$).')], ['provedor', 'saldo']),

            // ── Metas e renda ──
            $f('criar_meta', 'Cria uma meta de economia.', ['nome' => $s('Nome da meta.'), 'valor_alvo' => $n('Valor total em R$.'),
                'data_alvo' => $s('Prazo AAAA-MM ou AAAA-MM-DD (opcional).'), 'valor_inicial' => $n('Já guardado em R$ (opcional).')], ['nome', 'valor_alvo']),
            $f('editar_meta', 'Altera nome, valor alvo ou prazo de uma meta (só os campos informados).', ['meta_id' => $s('id da meta.'),
                'nome' => $s('Novo nome.'), 'valor_alvo' => $n('Novo valor alvo.'), 'data_alvo' => $s('Novo prazo AAAA-MM ou AAAA-MM-DD; "" remove o prazo.')], ['meta_id']),
            $f('excluir_meta', 'Exclui uma meta. Só depois de o usuário confirmar.', ['meta_id' => $s('id da meta.')], ['meta_id']),
            $f('definir_renda', 'Define a renda mensal (salário antes dos consignados).', ['valor' => $n('Renda em R$.')], ['valor']),

            // ── Limite e cartões ──
            $f('definir_limite_semanal', 'Muda o limite de gasto da semana.', ['valor' => $n('Limite em R$.')], ['valor']),
            $f('definir_ciclo_cartao', 'Informa os dias de fechamento e vencimento de um cartão cujo banco não manda as faturas.',
                ['cartao' => $s('Banco ou nome do cartão.'), 'dia_fechamento' => $i('1 a 31.'), 'dia_vencimento' => $i('1 a 31.')], ['cartao', 'dia_fechamento', 'dia_vencimento']),

            // ── Pagamentos do mês e contas fixas ──
            $f('marcar_pagamento', 'Marca (ou desmarca) um item do mês como pago.', ['chave' => $s('CHAVE do item (de consultar_pagamentos_mes).'),
                'mes' => $mes, 'pago' => $b('true = pago, false = desmarcar.')], ['chave', 'pago']),
            $f('salvar_conta_fixa', 'Cria ou altera uma conta fixa mensal (luz, água, internet…).', ['id' => $s('id para alterar (vazio = nova).'),
                'nome' => $s('Nome.'), 'valor' => $n('Valor em R$.'), 'dia' => $i('Dia do vencimento, 1 a 31.')], ['nome', 'valor', 'dia']),
            $f('excluir_conta_fixa', 'Remove uma conta fixa. Só depois de o usuário confirmar.', ['id' => $s('id da conta fixa (fixa_id em consultar_pagamentos_mes).')], ['id']),

            // ── Parcelamentos ──
            $f('adicionar_parcelamento', 'Lança à mão uma compra parcelada (ex.: cartão de outra pessoa, carnê).', ['descricao' => $s('Descrição.'),
                'valor_parcela' => $n('Valor de cada parcela em R$.'), 'parcelas' => $i('Número de parcelas.'), 'primeiro_mes' => $s('Mês da 1ª parcela AAAA-MM.'),
                'cartao' => $s('Cartão ou loja (opcional).'), 'responsavel' => $s('De quem é (vazio = do usuário).')], ['descricao', 'valor_parcela', 'parcelas', 'primeiro_mes']),
            $f('excluir_parcelamento', 'Exclui um parcelamento lançado à mão. Só depois de o usuário confirmar.', ['id' => $s('id (de consultar_parcelamentos, só os manuais).')], ['id']),
            $f('definir_responsavel_parcela', 'Diz de quem é uma compra parcelada (vazio = do usuário).', ['chave' => $s('CHAVE do parcelamento.'), 'responsavel' => $s('Nome da pessoa ou "" para do usuário.')], ['chave', 'responsavel']),
            $f('marcar_parcela_recebida', 'Marca que a pessoa pagou (ou não) uma parcela de uma compra que é dela.', ['chave' => $s('CHAVE do parcelamento.'),
                'parcela' => $i('Número da parcela.'), 'recebida' => $b('true = recebida.')], ['chave', 'parcela', 'recebida']),
            $f('cancelar_parcelamento', 'Marca uma compra parcelada como cancelada a partir de uma parcela (null desfaz).', ['chave' => $s('CHAVE do parcelamento.'),
                'desde' => $i('Parcela a partir da qual o banco não cobra mais; 0 desfaz o cancelamento.')], ['chave', 'desde']),

            // ── Assinaturas ──
            $f('cancelar_assinatura', 'Marca uma assinatura como cancelada; se ainda vier uma última cobrança, informe a data.', ['descricao' => $s('Nome exato da assinatura (de consultar_assinaturas).'),
                'ultima_cobranca' => $s('Data AAAA-MM-DD da última cobrança que ainda vem, ou vazio se já parou.')], ['descricao']),
            $f('desfazer_cancelamento_assinatura', 'Desfaz o cancelamento de uma assinatura.', ['descricao' => $s('Nome da assinatura.')], ['descricao']),

            // ── Empréstimos ──
            $f('criar_emprestimo', 'Cadastra um contrato de empréstimo/financiamento.', ['nome' => $s('Nome.'), 'credor' => $s('Banco/credor.'),
                'valor_parcela' => $n('Parcela em R$.'), 'total_parcelas' => $i('Total de parcelas.'), 'primeira_parcela' => $s('Data da 1ª parcela AAAA-MM-DD.'),
                'forma' => ['type' => 'string', 'enum' => ['debito', 'folha'], 'description' => 'Débito em conta ou desconto em folha (consignado).']],
                ['nome', 'valor_parcela', 'total_parcelas', 'primeira_parcela', 'forma']),
            $f('editar_emprestimo', 'Altera campos de um contrato (só os informados).', ['emprestimo_id' => $s('id do contrato.'), 'nome' => $s('Nome.'),
                'credor' => $s('Credor.'), 'valor_parcela' => $n('Parcela.'), 'total_parcelas' => $i('Total de parcelas.'), 'primeira_parcela' => $s('AAAA-MM-DD.'),
                'forma' => ['type' => 'string', 'enum' => ['debito', 'folha']]], ['emprestimo_id']),
            $f('excluir_emprestimo', 'Exclui um contrato. Só depois de o usuário confirmar.', ['emprestimo_id' => $s('id do contrato.')], ['emprestimo_id']),

            // ── Anotações ──
            $f('criar_anotacao', 'Guarda uma anotação (texto, link, código…).', ['nome' => $s('Título.'), 'conteudo' => $s('Conteúdo.'),
                'tipo' => ['type' => 'string', 'enum' => ['texto', 'sql', 'vbnet', 'csharp', 'javascript', 'php', 'html', 'css', 'python', 'bash', 'json', 'xml', 'markdown'], 'description' => 'Padrão: texto.'],
                'tags' => $s('Tags separadas por vírgula (opcional).')], ['nome', 'conteudo']),
            $f('editar_anotacao', 'Altera uma anotação: troca o título/conteúdo ou acrescenta texto no fim.', ['id' => $s('id da anotação.'), 'nome' => $s('Novo título.'),
                'conteudo' => $s('Novo conteúdo (substitui tudo).'), 'acrescentar' => $s('Texto a acrescentar no fim (mantém o resto).')], ['id']),
            $f('excluir_anotacao', 'Exclui uma anotação. Só depois de o usuário confirmar.', ['id' => $s('id da anotação.')], ['id']),
        ];
    }

    /** null = ferramenta não é desta classe. */
    public static function executar(string $nome, array $in, string $uid): ?array
    {
        $brl = static fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $dm = static fn(?string $iso) => $iso ? substr($iso, 8, 2) . '/' . substr($iso, 5, 2) : '—';
        $mesOk = static fn($m) => is_string($m) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m);
        $dataOk = static fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d);
        $pierre = static fn() => new PierreRepository($uid);

        switch ($nome) {
            /* ── Consultas ── */
            case 'consultar_fatura':
                [$id, $erro] = self::acharCartao($uid, (string)($in['cartao'] ?? ''));
                if ($erro) return [$erro, true];
                $per = in_array($in['periodo'] ?? '', ['atual', 'proxima', 'anterior'], true) ? $in['periodo'] : 'atual';
                $f = $pierre()->getItensFatura($id, $per);
                if (!$f) return ['Fatura não encontrada.', true];
                $total = $f['total_fatura'] ?? $f['fatura_atual'] ?? $f['total_liquido'];
                $l = ["Fatura $per de {$f['cartao']}: total " . $brl($total) . ' · itens ' . $brl($f['total_liquido'])
                    . (isset($f['vencimento']) ? ' · vence ' . $dm($f['vencimento']) : '') . (isset($f['fechamento']) ? ' · ' . (!empty($f['fechada']) ? 'fechou ' : 'fecha ') . $dm($f['fechamento']) : '')];
                foreach (array_slice($f['itens'], 0, 40) as $it) {
                    $l[] = $dm($it['data']) . ' · ' . $it['descricao'] . ' · ' . ($it['tipo'] === 'CREDIT' ? '-' : '') . $brl($it['valor'])
                        . (!empty($it['parcela']) && (int)($it['total_parcelas'] ?? 0) > 1 ? " ({$it['parcela']}/{$it['total_parcelas']})" : '') . ' · ' . ($it['categoria'] ?: 'sem categoria');
                }
                if (count($f['itens']) > 40) $l[] = '… e mais ' . (count($f['itens']) - 40) . ' itens.';
                return [implode("\n", $l), false];

            case 'buscar_transacoes':
                $fil = ['startDate' => $dataOk($in['de'] ?? null) ? $in['de'] : date('Y-m-d', strtotime('-30 days')),
                        'endDate' => $dataOk($in['ate'] ?? null) ? $in['ate'] : date('Y-m-d'), 'limit' => 200];
                if (!empty($in['busca'])) $fil['busca'] = (string)$in['busca'];
                if (!empty($in['categoria'])) $fil['categoria'] = (string)$in['categoria'];
                $txs = $pierre()->getTransacoes($fil);
                $banco = mb_strtolower(trim((string)($in['banco'] ?? '')));
                $tipo = (string)($in['tipo'] ?? '');
                $txs = array_values(array_filter($txs, static function ($t) use ($banco, $tipo) {
                    if ($banco !== '' && !str_contains(mb_strtolower((string)($t['account_name'] ?? $t['conta_nome'] ?? '') . ' ' . ($t['connector_name'] ?? '')), $banco)) return false;
                    $cred = strtoupper((string)($t['type'] ?? '')) === 'CREDIT';
                    return $tipo === '' || ($tipo === 'entrada' ? $cred : !$cred);
                }));
                if (!$txs) return ['Nenhuma transação com esses filtros.', false];
                $l = [count($txs) . ' transação(ões)' . (count($txs) > 30 ? ' (mostrando 30)' : '') . ':'];
                foreach (array_slice($txs, 0, 30) as $t) {
                    $cred = strtoupper((string)($t['type'] ?? '')) === 'CREDIT';
                    $l[] = $dm(substr((string)($t['date'] ?? ''), 0, 10)) . ' · ' . str_replace('|', ' · ', (string)($t['description'] ?? '')) . ' · '
                        . ($cred ? '+' : '-') . $brl(abs((float)($t['amount'] ?? 0))) . ' · ' . ($t['category'] ?? 'sem categoria') . ' · ' . ($t['account_name'] ?? '')
                        . (strtoupper((string)($t['account_type'] ?? '')) === 'CREDIT' ? ' (cartão)' : '');
                }
                return [implode("\n", $l), false];

            case 'consultar_pagamentos_mes':
                $mes = $mesOk($in['mes'] ?? null) ? $in['mes'] : date('Y-m');
                $itens = (new PagamentosRepository($uid))->doMes($mes);
                $aPagar = array_filter($itens, static fn($i) => $i['status'] !== 'folha');
                $pago = array_sum(array_column(array_filter($aPagar, static fn($i) => $i['status'] === 'pago'), 'valor'));
                $tot = array_sum(array_column($aPagar, 'valor'));
                $l = ["Pagamentos de $mes: total " . $brl($tot) . ' · pago ' . $brl($pago) . ' · falta ' . $brl($tot - $pago)];
                foreach ($itens as $i) {
                    $l[] = '[' . $i['chave'] . '] ' . $dm($i['vencimento']) . ' · ' . $i['titulo'] . ' · ' . $brl($i['valor']) . ' · '
                        . ['pago' => 'PAGO' . ($i['pago_em'] ? ' em ' . $dm($i['pago_em']) : ''), 'pendente' => 'pendente', 'aberta' => 'fatura aberta', 'folha' => 'desconto em folha'][$i['status']]
                        . (isset($i['fixa_id']) ? ' · fixa_id ' . $i['fixa_id'] : '');
                }
                return [implode("\n", $l), false];

            case 'consultar_parcelamentos':
                $filtro = $in['filtro'] ?? 'ativas';
                $ps = array_filter($pierre()->getParcelamentos(), static fn($p) => $filtro === 'todas' || ($filtro === 'concluidas' ? !$p['ativa'] : $p['ativa']));
                if (!$ps) return ['Nenhum parcelamento nesse filtro.', false];
                $l = [];
                foreach ($ps as $p) {
                    $l[] = '[' . $p['chave'] . '] ' . $p['descricao'] . ' · ' . $p['cartao'] . ' · ' . $p['parcela_atual'] . '/' . $p['total_parcelas'] . ' de ' . $brl($p['valor_parcela'])
                        . ' · falta ' . $brl($p['restante']) . ' · de: ' . ($p['responsavel'] ?: 'você')
                        . ($p['recebidas'] ? ' · recebidas: ' . implode(',', $p['recebidas']) : '')
                        . (!empty($p['manual']) ? ' · manual id ' . $p['id'] : '') . ($p['cancelada_desde'] ? ' · cancelada na ' . $p['cancelada_desde'] : '');
                }
                return [implode("\n", $l), false];

            case 'consultar_limite_semana':
                $s = (new MetasRepository($uid))->gastoDaSemana();
                $l = ['Semana ' . $dm($s['inicio']) . ' a ' . $dm($s['fim']) . ': gastou ' . $brl($s['gasto']) . ' de ' . $brl($s['limite'])
                    . ($s['restante'] < 0 ? ' (passou ' . $brl(-$s['restante']) . ')' : ' (restam ' . $brl($s['restante']) . ', ' . $brl($s['por_dia']) . '/dia)')];
                foreach ($s['itens'] as $it) $l[] = $dm($it['data']) . ' · ' . $it['descricao'] . ' · ' . $brl($it['valor']);
                foreach ($s['diluidos'] as $it) $l[] = $dm($it['data']) . ' · ' . $it['descricao'] . ' · ' . $brl($it['nesta_semana']) . " (combustível {$it['parte']})";
                return [implode("\n", $l), false];

            case 'consultar_creditos_ia':
            case 'registrar_recarga_ia':
                require_once __DIR__ . '/CreditosIaService.php';
                $svc = new CreditosIaService();
                if ($nome === 'registrar_recarga_ia') {
                    try {
                        $svc->registrarRecarga((string)($in['provedor'] ?? ''), (float)($in['saldo'] ?? -1));
                    } catch (InvalidArgumentException $e) {
                        return [$e->getMessage(), true];
                    }
                }
                $usd = static fn($v) => 'US$ ' . number_format((float)$v, 2, ',', '.');
                $l = [];
                foreach ($svc->status($nome === 'consultar_creditos_ia') as $c) {
                    $l[] = $c['nome'] . ': ' . ($c['esgotado'] ? 'ACABOU' : ($c['restante'] === null ? 'saldo não informado'
                        : ($c['mede_gasto'] ? 'restam cerca de ' . $usd($c['restante']) . ' (gasto desde a recarga ' . $usd($c['gasto']) . ', dados com até 24h de atraso)'
                                            : $usd($c['saldo_informado']) . ' informados na recarga (gasto não medido: falta a chave de admin)')));
                }
                $l[] = 'Alerta no WhatsApp abaixo de ' . $usd($svc->limiteAlerta()) . '.';
                return [($nome === 'registrar_recarga_ia' ? "Saldo registrado.\n" : '') . implode("\n", $l), false];

            case 'consultar_conexoes':
                return [self::conexoes($uid), false];

            case 'consultar_metas':
                $v = (new MetasRepository($uid))->visaoGeral();
                $l = ['Renda mensal informada: ' . ($v['perfil']['renda_mensal'] !== null ? $brl($v['perfil']['renda_mensal']) : 'não informada')];
                foreach ($v['metas'] as $m) {
                    $l[] = '[' . $m['id'] . '] ' . $m['nome'] . ' · ' . $brl($m['valor_guardado']) . ' de ' . $brl($m['valor_alvo'])
                        . ($m['data_alvo'] ? ' · até ' . $dm($m['data_alvo']) . '/' . substr($m['data_alvo'], 0, 4) : '');
                }
                if (!$v['metas']) $l[] = 'Nenhuma meta cadastrada.';
                return [implode("\n", $l), false];

            case 'consultar_emprestimos':
                $l = [];
                foreach ((new EmprestimosRepository($uid))->listar() as $c) {
                    $l[] = '[' . $c['id'] . '] ' . $c['nome'] . ' · ' . ($c['credor'] ?? '') . ' · ' . $brl($c['valor_parcela']) . '/mês · '
                        . $c['parcelas_pagas'] . '/' . $c['total_efetivo'] . ' pagas · próxima ' . ($c['proxima_parcela'] ? $dm($c['proxima_parcela']) : '—')
                        . ' · falta ' . $brl($c['valor_restante']) . ' · ' . ($c['forma'] === 'folha' ? 'desconto em folha' : 'débito');
                }
                return [$l ? implode("\n", $l) : 'Nenhum contrato cadastrado.', false];

            case 'consultar_assinaturas':
                $l = [];
                foreach ($pierre()->getAssinaturas() as $a) {
                    $l[] = $a['descricao'] . ' · ' . $brl($a['valor']) . ' · ' . (!empty($a['cancelada']) ? 'CANCELADA, última em ' . ($a['proxima_cobranca'] ? $dm($a['proxima_cobranca']) : 'nenhuma')
                        : 'próxima ' . $dm($a['proxima_cobranca'])) . ' · ' . ($a['conta_nome'] ?? '');
                }
                return [$l ? implode("\n", $l) : 'Nenhuma assinatura ativa.', false];

            case 'consultar_anotacoes':
                $lista = (new SnippetsRepository($uid))->listar(trim((string)($in['busca'] ?? '')) ?: null);
                if (!$lista) return ['Nenhuma anotação encontrada.', false];
                $l = [];
                foreach (array_slice($lista, 0, 25) as $a) {
                    $l[] = '[' . $a['id'] . '] ' . $a['nome'] . ' (' . $a['linguagem'] . ') · ' . mb_substr(preg_replace('/\s+/', ' ', (string)($a['previa'] ?? '')), 0, 90);
                }
                return [implode("\n", $l), false];

            case 'ler_anotacao':
                $a = (new SnippetsRepository($uid))->obter(trim((string)($in['id'] ?? '')));
                return $a ? [$a['nome'] . ":\n" . mb_substr((string)$a['conteudo'], 0, 3500), false] : ['Anotação não encontrada.', true];

            case 'consultar_auditoria':
                return [self::auditoria($uid), false];

            /* ── Metas e renda ── */
            case 'criar_meta':
                $repo = new MetasRepository($uid);
                $m = $repo->normalizar($in);
                if (!$m) return ['Meta inválida (nome, valor alvo maior que zero e prazo AAAA-MM).', true];
                $repo->criar($m);
                return ["Meta '{$m['nome']}' criada: alvo " . $brl($m['valor_alvo']) . ($m['data_alvo'] ? ' até ' . $dm($m['data_alvo']) . '/' . substr($m['data_alvo'], 0, 4) : '') . '.', false];

            case 'editar_meta':
                $repo = new MetasRepository($uid);
                $id = trim((string)($in['meta_id'] ?? ''));
                $atual = null;
                foreach ($repo->visaoGeral()['metas'] as $m) if ($m['id'] === $id) $atual = $m;
                if (!$atual) return ['Meta não encontrada.', true];
                $novo = ['nome' => $in['nome'] ?? $atual['nome'], 'valor_alvo' => $in['valor_alvo'] ?? $atual['valor_alvo'],
                         'data_alvo' => array_key_exists('data_alvo', $in) ? $in['data_alvo'] : $atual['data_alvo'],
                         'valor_inicial' => $atual['valor_inicial'] ?? 0, 'componentes' => isset($in['valor_alvo']) ? [] : ($atual['componentes'] ?? [])];
                $m = $repo->normalizar($novo);
                if (!$m || !$repo->atualizar($id, $m)) return ['Não consegui alterar a meta (confira valor e prazo).', true];
                return ["Meta '{$m['nome']}' atualizada: alvo " . $brl($m['valor_alvo']) . '.', false];

            case 'excluir_meta':
                return (new MetasRepository($uid))->excluir(trim((string)($in['meta_id'] ?? ''))) ? ['Meta excluída.', false] : ['Meta não encontrada.', true];

            case 'definir_renda':
                $v = (float)($in['valor'] ?? 0);
                if ($v <= 0) return ['Renda inválida.', true];
                (new MetasRepository($uid))->salvarRendaMensal(round($v, 2));
                return ['Renda mensal definida em ' . $brl($v) . '.', false];

            /* ── Limite e cartões ── */
            case 'definir_limite_semanal':
                $v = (float)($in['valor'] ?? 0);
                if ($v <= 0 || $v > 100000) return ['Limite inválido.', true];
                (new MetasRepository($uid))->salvarLimiteSemanal($v);
                return ['Limite semanal agora é ' . $brl($v) . '.', false];

            case 'definir_ciclo_cartao':
                [$id, $erro] = self::acharCartao($uid, (string)($in['cartao'] ?? ''));
                if ($erro) return [$erro, true];
                $fe = (int)($in['dia_fechamento'] ?? 0); $ve = (int)($in['dia_vencimento'] ?? 0);
                if ($fe < 1 || $fe > 31 || $ve < 1 || $ve > 31) return ['Dias inválidos (1 a 31).', true];
                $pierre()->definirCicloManual($id, $fe, $ve);
                return ["Cartão agora fecha dia $fe e vence dia $ve.", false];

            /* ── Pagamentos e contas fixas ── */
            case 'marcar_pagamento':
                $chave = (string)($in['chave'] ?? '');
                if (!preg_match('/^(cartao|emp|parc|ass|fixa):[A-Za-z0-9_.:-]{1,70}$/', $chave)) return ['Chave inválida: consulte os pagamentos do mês primeiro.', true];
                $mes = $mesOk($in['mes'] ?? null) ? $in['mes'] : date('Y-m');
                $pago = filter_var($in['pago'] ?? false, FILTER_VALIDATE_BOOLEAN);
                (new PagamentosRepository($uid))->marcar($chave, $mes, $pago);
                return [($pago ? 'Marcado como pago' : 'Desmarcado') . " ($mes).", false];

            case 'salvar_conta_fixa':
                $nomeF = trim((string)($in['nome'] ?? '')); $v = (float)($in['valor'] ?? 0); $dia = (int)($in['dia'] ?? 0);
                if ($nomeF === '' || $v <= 0 || $dia < 1 || $dia > 31) return ['Informe nome, valor e dia (1 a 31).', true];
                $id = isset($in['id']) && preg_match('/^[a-f0-9-]{36}$/', (string)$in['id']) ? (string)$in['id'] : null;
                (new PagamentosRepository($uid))->salvarFixa($id, mb_substr($nomeF, 0, 80), $v, $dia);
                return ["Conta fixa '$nomeF' de " . $brl($v) . " todo dia $dia " . ($id ? 'atualizada.' : 'criada.'), false];

            case 'excluir_conta_fixa':
                $id = (string)($in['id'] ?? '');
                if (!preg_match('/^[a-f0-9-]{36}$/', $id)) return ['id inválido.', true];
                (new PagamentosRepository($uid))->excluirFixa($id);
                return ['Conta fixa removida.', false];

            /* ── Parcelamentos ── */
            case 'adicionar_parcelamento':
                $desc = trim((string)($in['descricao'] ?? '')); $v = (float)($in['valor_parcela'] ?? 0); $np = (int)($in['parcelas'] ?? 0);
                if ($desc === '' || $v <= 0 || $np < 1 || $np > 120 || !$mesOk($in['primeiro_mes'] ?? null)) return ['Informe descrição, valor da parcela, nº de parcelas (1 a 120) e mês da 1ª parcela AAAA-MM.', true];
                $id = $pierre()->criarDespesaPrevista(mb_substr($desc, 0, 200), $in['primeiro_mes'], $np, $v, $in['cartao'] ?? null);
                if (!$id) return ['Não consegui salvar o parcelamento.', true];
                if (trim((string)($in['responsavel'] ?? '')) !== '') $pierre()->definirResponsavelParcela(str_replace('-', '', $id), (string)$in['responsavel']);
                return ["Parcelamento '$desc' lançado: $np x " . $brl($v) . ' a partir de ' . $in['primeiro_mes'] . (trim((string)($in['responsavel'] ?? '')) !== '' ? ', de ' . $in['responsavel'] : '') . '.', false];

            case 'excluir_parcelamento':
                $id = (string)($in['id'] ?? '');
                return preg_match('/^[0-9a-f-]{36}$/', $id) && $pierre()->excluirDespesaPrevista($id) ? ['Parcelamento excluído.', false] : ['Parcelamento não encontrado (só os lançados à mão podem ser excluídos).', true];

            case 'definir_responsavel_parcela':
                $chave = (string)($in['chave'] ?? '');
                if (!preg_match('/^[0-9a-f]{32}$/', $chave)) return ['Chave inválida: consulte os parcelamentos primeiro.', true];
                $pierre()->definirResponsavelParcela($chave, (string)($in['responsavel'] ?? ''));
                return [trim((string)($in['responsavel'] ?? '')) !== '' ? 'Compra marcada como de ' . $in['responsavel'] . '.' : 'Compra marcada como sua.', false];

            case 'marcar_parcela_recebida':
                $chave = (string)($in['chave'] ?? ''); $np = (int)($in['parcela'] ?? 0);
                if (!preg_match('/^[0-9a-f]{32}$/', $chave) || $np < 1) return ['Chave ou parcela inválida.', true];
                $rec = filter_var($in['recebida'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $pierre()->marcarParcelaRecebida($chave, $np, $rec);
                return ["Parcela $np marcada como " . ($rec ? 'recebida.' : 'não recebida.'), false];

            case 'cancelar_parcelamento':
                $chave = (string)($in['chave'] ?? ''); $desde = (int)($in['desde'] ?? 0);
                if (!preg_match('/^[0-9a-f]{32}$/', $chave)) return ['Chave inválida.', true];
                $pierre()->cancelarParcelamento($chave, $desde > 0 ? $desde : null);
                return [$desde > 0 ? "Compra cancelada a partir da parcela $desde." : 'Cancelamento desfeito.', false];

            /* ── Assinaturas ── */
            case 'cancelar_assinatura':
                $desc = trim((string)($in['descricao'] ?? ''));
                $ult = $dataOk($in['ultima_cobranca'] ?? null) ? $in['ultima_cobranca'] : null;
                $existe = false;
                foreach ($pierre()->getAssinaturas() as $a) if (mb_strtolower($a['descricao']) === mb_strtolower($desc)) $existe = true;
                if (!$existe) return ["Assinatura '$desc' não encontrada: use o nome exato de consultar_assinaturas.", true];
                $pierre()->cancelarAssinatura($desc, $ult);
                return ["Assinatura '$desc' cancelada" . ($ult ? ', última cobrança em ' . $dm($ult) . '.' : '.'), false];

            case 'desfazer_cancelamento_assinatura':
                return $pierre()->desfazerCancelamentoAssinatura((string)($in['descricao'] ?? '')) ? ['Cancelamento desfeito.', false] : ['Essa assinatura não estava cancelada.', true];

            /* ── Empréstimos ── */
            case 'criar_emprestimo':
                $repo = new EmprestimosRepository($uid);
                $e = $repo->normalizar($in);
                if (!$e) return ['Contrato inválido (nome, parcela, total de parcelas e data AAAA-MM-DD).', true];
                $repo->criar($e);
                return ["Contrato '{$e['nome']}' cadastrado: {$e['total_parcelas']} x " . $brl($e['valor_parcela']) . ' a partir de ' . $dm($e['primeira_parcela']) . '.', false];

            case 'editar_emprestimo':
                $repo = new EmprestimosRepository($uid);
                $id = trim((string)($in['emprestimo_id'] ?? ''));
                $atual = null;
                foreach ($repo->listar() as $c) if ($c['id'] === $id) $atual = $c;
                if (!$atual) return ['Contrato não encontrado.', true];
                $base = array_intersect_key($atual, array_flip(['nome', 'credor', 'valor_parcela', 'total_parcelas', 'primeira_parcela', 'padrao_busca', 'forma']));
                $e = $repo->normalizar(array_merge($base, array_filter($in, static fn($v) => $v !== null && $v !== '')));
                if (!$e || !$repo->atualizar($id, $e)) return ['Não consegui alterar o contrato.', true];
                return ["Contrato '{$e['nome']}' atualizado: {$e['total_parcelas']} x " . $brl($e['valor_parcela']) . '.', false];

            case 'excluir_emprestimo':
                return (new EmprestimosRepository($uid))->excluir(trim((string)($in['emprestimo_id'] ?? ''))) ? ['Contrato excluído.', false] : ['Contrato não encontrado.', true];

            /* ── Anotações ── */
            case 'criar_anotacao':
                $repo = new SnippetsRepository($uid);
                $d = $repo->normalizar(['nome' => $in['nome'] ?? '', 'conteudo' => $in['conteudo'] ?? '', 'linguagem' => $in['tipo'] ?? 'texto', 'tags' => $in['tags'] ?? '']);
                if (!$d) return ['Anotação inválida (título e conteúdo).', true];
                return $repo->criar($d) ? ["Anotação '{$d['nome']}' guardada.", false] : ['Não consegui guardar a anotação.', true];

            case 'editar_anotacao':
                $repo = new SnippetsRepository($uid);
                $a = $repo->obter(trim((string)($in['id'] ?? '')));
                if (!$a) return ['Anotação não encontrada.', true];
                $conteudo = isset($in['conteudo']) && $in['conteudo'] !== '' ? (string)$in['conteudo'] : (string)$a['conteudo'];
                if (!empty($in['acrescentar'])) $conteudo = rtrim($conteudo) . "\n" . $in['acrescentar'];
                $d = $repo->normalizar(['nome' => $in['nome'] ?? $a['nome'], 'conteudo' => $conteudo, 'linguagem' => $a['linguagem'], 'tags' => $a['tags'], 'favorito' => $a['favorito']]);
                return $d && $repo->atualizar($a['id'], $d) ? ["Anotação '{$d['nome']}' atualizada.", false] : ['Não consegui alterar a anotação.', true];

            case 'excluir_anotacao':
                return (new SnippetsRepository($uid))->excluir(trim((string)($in['id'] ?? ''))) ? ['Anotação excluída.', false] : ['Anotação não encontrada.', true];
        }
        return null;
    }

    /** id do cartão pelo banco/nome; erro lista as opções quando não acha ou há mais de um. */
    private static function acharCartao(string $uid, string $texto): array
    {
        $t = mb_strtolower(trim($texto));
        $cartoes = (new PierreRepository($uid))->getContas('CREDIT');
        $nomes = [];
        $achados = [];
        foreach ($cartoes as $c) {
            $rot = trim(($c['providerCode'] ?? $c['connectorName'] ?? '') . ' ' . ($c['accountMarketingName'] ?? $c['accountName'] ?? ''));
            $nomes[] = $rot;
            if ($t !== '' && str_contains(mb_strtolower($rot), $t)) $achados[] = $c;
        }
        if (count($achados) === 1) return [(string)$achados[0]['id'], null];
        return [null, ($achados ? 'Mais de um cartão combina com "' . $texto . '". ' : 'Cartão "' . $texto . '" não encontrado. ') . 'Cartões: ' . implode('; ', $nomes) . '.'];
    }

    /** Data/hora no horário de Brasília (o servidor pode estar em UTC). */
    private static function br(int $ts, string $fmt = 'd/m H:i'): string
    {
        return (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format($fmt);
    }

    private static function conexoes(string $uid): string
    {
        $linhas = [];
        $cfg = @include __DIR__ . '/../config/whatsapp.php';
        if (is_array($cfg) && !empty($cfg['evolution_url'])) {
            $ch = curl_init(rtrim($cfg['evolution_url'], '/') . '/instance/connectionState/' . rawurlencode((string)$cfg['instancia']));
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_HTTPHEADER => ['apikey: ' . $cfg['evolution_apikey']]]);
            $r = json_decode((string)curl_exec($ch), true);
            $estado = $r['instance']['state'] ?? null;
            $linhas[] = 'WhatsApp: ' . ($estado === 'open' ? 'conectado' : ($estado ? 'desconectado (reconecte na tela WhatsApp do app)' : 'servidor da Evolution sem resposta'));
        }
        $pdo = getConnection();
        $s = $pdo->prepare("SELECT banco, MAX(dados_raw->>'itemLastUpdatedAt') AS atualizado FROM pierre_contas WHERE user_id = :u AND ativo = TRUE AND banco IS NOT NULL GROUP BY banco ORDER BY banco");
        $s->execute([':u' => $uid]);
        foreach ($s->fetchAll() as $b) {
            $q = $b['atualizado'] ? strtotime($b['atualizado']) : null;
            $linhas[] = $b['banco'] . ': ' . ($q && time() - $q < 2 * 86400 ? 'ok, atualizado em ' . self::br($q) : 'SEM ATUALIZAR' . ($q ? ' desde ' . self::br($q, 'd/m') : '') . ' (reconecte no Meu Pluggy)');
        }
        return implode("\n", $linhas);
    }

    private static function auditoria(string $uid): string
    {
        $pdo = getConnection();
        $l = ['Atualizações dos bancos:'];
        $s = $pdo->prepare('SELECT status, detalhes, sincronizado_em FROM pierre_sincronizacoes WHERE user_id = :u ORDER BY sincronizado_em DESC LIMIT 5');
        $s->execute([':u' => $uid]);
        foreach ($s->fetchAll() as $r) $l[] = self::br(strtotime($r['sincronizado_em'])) . ' · ' . $r['status'] . ($r['detalhes'] ? ' · ' . mb_substr($r['detalhes'], 0, 120) : '');
        $l[] = 'Ações pelo WhatsApp:';
        try {
            $s = $pdo->prepare("SELECT ferramenta, ok, resultado, criado_em FROM assistente_acoes WHERE user_id = :u AND canal = 'whatsapp' ORDER BY id DESC LIMIT 8");
            $s->execute([':u' => $uid]);
            foreach ($s->fetchAll() as $r) $l[] = self::br(strtotime($r['criado_em'])) . ' · ' . $r['ferramenta'] . ($r['ok'] ? '' : ' (falhou)') . ' · ' . mb_substr((string)$r['resultado'], 0, 100);
        } catch (\Throwable $e) {}
        return implode("\n", $l);
    }
}
