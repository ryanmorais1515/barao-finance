/**
 * pierre-sync.js
 *
 * Utilitário de sincronização com o Pierre Finance.
 * Incluído nas páginas que precisam do botão "Atualizar".
 *
 * Uso:
 *   PierreSync.atualizar(carregarDadosFn, btnElement)
 */

const PierreSync = (() => {

  function _apiBase() {
    const { origin, pathname } = window.location;
    const root = pathname
      .replace(/\/views(?:\/pages)?\/[^/]*\.(?:html|php)$/, '')
      .replace(/\/[^/]*\.(?:html|php)$/, '');
    return origin + root + '/backend/api';
  }

  /**
   * Sincroniza dados com o Pierre Finance e depois chama a função de reload.
   *
   * @param {Function} recarregarFn  - função que (re)carrega os dados da página
   * @param {HTMLElement} [btn]      - botão que disparou a ação (desabilitado durante sync)
   * @param {{escopo?: 'contas'}} [opcoes] - 'contas' atualiza só saldos e cartões (rápido, sem transações)
   */
  async function atualizar(recarregarFn, btn, opcoes = {}) {
    if (btn) {
      btn.disabled = true;
      btn.textContent = '⟳ Sincronizando...';
    }

    // Pede aos bancos para atualizarem (a Pierre leva ~12s e termina em segundo plano).
    // Não esperamos: o clique seguinte já traz os dados novos.
    try {
      fetch(_apiBase() + '/pierre/sincronizar.php?somente_bancos=1', {
        method: 'POST',
        keepalive: true,
        cache: 'no-store',
      }).catch(() => {});
    } catch (_) {
      // sem problema: a sincronização abaixo segue normalmente
    }

    try {
      // Traz o que a Pierre já tem (rápido)
      const res  = await fetch(_apiBase() + '/pierre/sincronizar.php' + (opcoes.escopo === 'contas' ? '?escopo=contas' : ''), {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        // cache: 'no-store' garante que o browser não reutilize resposta antiga
        cache:   'no-store',
      });
      await res.json(); // consome a resposta (erros de sync são silenciosos)
    } catch (_) {
      // Sync falhou (sem contas conectadas, etc.) — recarrega mesmo assim
    }

    // Recarrega dados da página com cache-busting
    if (typeof recarregarFn === 'function') {
      await recarregarFn();
    }

    if (btn) {
      btn.disabled = false;
      btn.textContent = '↻ Atualizar';
    }
  }

  /**
   * Atualiza sozinho, em segundo plano, se a última sincronização tiver mais de `minutos`.
   * Não trava a tela: a página já mostrou o que tinha e só recarrega quando os dados novos chegam.
   * Uma tentativa a cada 5 min por aba, para não repetir ao trocar de tela.
   */
  async function seVelho(recarregarFn, minutos = 60) {
    try {
      const ultimaTentativa = Number(sessionStorage.getItem('bf_auto_sync') || 0);
      if (Date.now() - ultimaTentativa < 5 * 60 * 1000) return;
      const st = await (await fetch(_apiBase() + '/pierre/status.php', { cache: 'no-store' })).json();
      const quando = st?.data?.ultima_sync ? Date.parse(String(st.data.ultima_sync).replace(' ', 'T').replace(/([+-]\d\d)$/, '$1:00')) : 0;
      if (quando && Date.now() - quando < minutos * 60 * 1000) return;
      sessionStorage.setItem('bf_auto_sync', String(Date.now()));
      const res = await fetch(_apiBase() + '/pierre/sincronizar.php', { method: 'POST', cache: 'no-store' });
      await res.json();
      if (typeof recarregarFn === 'function') await recarregarFn();
    } catch (_) {
      // sem rede ou sem conexão com os bancos: fica o que já está na tela
    }
  }

  const ROTULO = { ok: 'ok', atrasado: 'atrasado', falhou: 'falhou' };

  function _dataHora(iso) {
    if (!iso) return 'nunca';
    return new Date(iso).toLocaleString('pt-BR', { timeZone: 'America/Sao_Paulo', day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
  }

  /**
   * Bloco "Bancos": última leitura e status de cada banco, com Tentar de novo.
   * Lê /pierre/status.php; recarregarFn roda depois da nova tentativa.
   */
  async function statusBancos(box, recarregarFn, opcoes = {}) {
    if (!box) return;
    let bancos = [];
    try {
      const st = await (await fetch(_apiBase() + '/pierre/status.php', { cache: 'no-store' })).json();
      bancos = st?.data?.bancos || [];
    } catch (_) {
      box.hidden = true;
      return;
    }
    box.hidden = !bancos.length;
    box.textContent = '';
    const topo = document.createElement('div');
    topo.className = 'sb-topo';
    const tit = document.createElement('span');
    tit.className = 'sb-titulo';
    tit.textContent = 'Leitura dos bancos';
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn-sync secondary sb-retry';
    const ruim = bancos.some((b) => b.status !== 'ok');
    btn.textContent = ruim ? 'Tentar de novo' : '↻ Atualizar';
    btn.addEventListener('click', async () => {
      await atualizar(recarregarFn, btn);
      statusBancos(box, recarregarFn, opcoes);
    });
    topo.appendChild(tit);
    // A página já tem "Atualizar" no topo: aqui o botão só aparece quando algum banco precisa de nova tentativa.
    if (ruim || opcoes.botao) topo.appendChild(btn);
    box.appendChild(topo);
    bancos.forEach((b) => {
      const li = document.createElement('div');
      li.className = 'sb-linha';
      const nome = document.createElement('span');
      nome.className = 'sb-nome';
      nome.textContent = b.banco;
      const quando = document.createElement('span');
      quando.className = 'sb-quando';
      quando.textContent = 'lido ' + _dataHora(b.lido_em);
      const pill = document.createElement('span');
      pill.className = 'sb-pill ' + b.status;
      pill.textContent = ROTULO[b.status] || b.status;
      li.append(nome, quando, pill);
      if (b.motivo) {
        li.title = b.motivo;
        const m = document.createElement('span');
        m.className = 'sb-motivo';
        m.textContent = b.motivo;
        li.appendChild(m);
      }
      box.appendChild(li);
    });
  }

  return { atualizar, seVelho, statusBancos, dataHora: _dataHora };
})();
