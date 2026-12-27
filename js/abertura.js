/**
 * ABERTURA — ondas do topo (login, cadastro e senha) e animação de abertura do app.
 *
 * A abertura só toca quando o <head> da index marcou html[data-abertura]: uma vez por abertura do app e nunca com
 * "Reduzir movimento". O <head> também tira essa marca sozinho depois de 4 s, então o login aparece mesmo se algo
 * aqui falhar. Tempos em segundos; alturas das ondas em % do desenho, que ocupa a tela toda no login.
 */
window.Abertura = (() => {
  const FIM = 2.2;
  const html = document.documentElement;
  const calmo = matchMedia('(prefers-reduced-motion: reduce)').matches;

  const mix = (a, b, k) => a + (b - a) * k;
  const linear = (x) => x;
  const suave = (x) => (x < .5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
  const desacelera = (x) => 1 - Math.pow(1 - x, 4);
  const trecho = (t, ini, fim, curva = suave) => curva(Math.min(1, Math.max(0, (t - ini) / (fim - ini))));

  /* ── Ondas: cada camada pinta tudo o que está abaixo da sua curva ── */
  // [cor à esquerda, cor à direita, altura à esquerda, 1ª alça, 2ª alça, altura à direita]
  const CAMADAS = [
    ['#35598F', '#2C4F86', 13, 7, 3, -4],
    ['#4C78BE', '#3D65A6', 18, 14, 4, 2],
    ['#8FB3E8', '#5D87C9', 22, 21, 9, 9],
    ['#3D65A6', '#1F3A68', 23, 26, 14, 15],
    ['#13264A', '#0E1D3A', 25, 31, 17, 21],
    ['#8FB3E8', '#4C78BE', 41, 36.5, 44.5, 38.5],
    [null, null, 42, 38, 46, 40], // a folha onde ficam os campos (a cor vem do CSS e muda com o tema)
  ];

  // Em canvas: as ondas são redesenhadas a cada quadro, na abertura e no balanço leve do login.
  const tela = document.createElement('canvas');
  tela.className = 'auth-ondas';
  tela.setAttribute('aria-hidden', 'true');
  document.querySelector('.auth-wrapper').prepend(tela);
  const c = tela.getContext('2d');

  function ajustaTela() {
    const d = Math.min(devicePixelRatio || 1, 2);
    tela.width = Math.round(tela.clientWidth * d);
    tela.height = Math.round(tela.clientHeight * d);
  }

  // t: tempo da abertura · saida: 0 (login) a 1 (a folha cobriu a tela) · parado: segundos desde o fim da abertura
  function pintaOndas(t, saida = 0, parado = 0) {
    const { width: L, height: A } = tela;
    c.globalCompositeOperation = 'source-over';
    c.fillStyle = '#1F3A68';
    c.fillRect(0, 0, L, A);
    CAMADAS.forEach(([cor1, cor2, e, a1, a2, d], i) => {
      const ini = 1 + i * .035;
      const esq = trecho(t, ini, ini + .57), dir = trecho(t, ini + .09, ini + .66);
      const balanco = Math.sin(Math.PI * trecho(t, ini, ini + .66, linear));
      const deriva = i < 5 ? Math.sin(parado * .55 + i * .9) * 1.5 * Math.min(1, parado / 1.5) : 0;
      const s = i === 6 ? trecho(saida, .1, 1) : i === 5 ? trecho(saida, 0, .9) : 0;
      const arco = Math.sin(Math.PI * s) * 11;
      const y = (alvo, k, extra) => mix(mix(106, alvo, k) + extra, -14, s) * A / 100;
      const yEsq = y(e, esq, 0), yDir = y(d, dir, 0);
      c.beginPath();
      c.moveTo(0, yEsq);
      c.bezierCurveTo(L * .33, y(a1, esq, deriva - balanco * 13) - arco * A / 100, L * .66, y(a2, dir, balanco * 11 - deriva) + arco * A / 100, L, yDir);
      c.lineTo(L, A);
      c.lineTo(0, A);
      if (cor1) {
        const topo = Math.min(yEsq, yDir), cor = c.createLinearGradient(0, topo, L, topo + (A - topo) * .6);
        cor.addColorStop(0, cor1);
        cor.addColorStop(1, cor2);
        c.fillStyle = cor;
      } else {
        c.globalCompositeOperation = 'destination-out'; // a folha é um recorte: aparece a cor de fundo do CSS
      }
      c.fill();
    });
  }

  /* ── Marca: a própria logo da tela sai do centro e pousa no lugar dela ── */
  const logo = document.querySelector('.auth-logo');
  const nome = logo.querySelector('.auth-logo-name');
  const tracos = [...logo.querySelectorAll('path')];
  const RITMO = [[0, .8], [.35, .85], [.55, .92], [.75, .96], [.85, 1]]; // início e fim de cada traço do cachorro
  const partes = document.querySelectorAll('.auth-form-header, .form-group, .btn-primary, .auth-divider, .auth-redirect, .auth-footer');
  let base;

  function medeMarca() {
    const l = logo.getBoundingClientRect(), i = logo.querySelector('svg').getBoundingClientRect(), n = nome.getBoundingClientRect();
    const largura = n.right - i.left;
    base = { esq: l.left, topo: l.top, dx: i.left - l.left, dy: i.top + i.height / 2 - l.top, icone: i.width, largura,
      escala: Math.min(104 / i.width, (innerWidth - 56) / largura) };
  }

  function pintaMarca(t) {
    const risco = trecho(t, .05, .75, linear), revela = trecho(t, .68, 1, desacelera), pousa = trecho(t, 1.1, 1.65);
    tracos.forEach((p, i) => {
      const k = trecho(risco, ...RITMO[i], linear);
      p.setAttribute('pathLength', 1);
      p.style.strokeDasharray = '1 2';
      p.style.strokeDashoffset = 1 - k;
      p.style.opacity = k ? 1 : 0;
    });
    nome.style.clipPath = `inset(-10% ${(1 - revela) * 100}% -10% 0)`;
    const { esq, topo, dx, dy, icone, largura, escala } = base;
    const x = (innerWidth - mix(icone, largura, revela) * escala) / 2 - esq - dx * escala;
    const y = innerHeight * .48 - topo - dy * escala;
    logo.style.opacity = 1;
    logo.style.transform = `translate(${mix(x, 0, pousa)}px, ${mix(y, 0, pousa)}px) scale(${mix(escala, 1, pousa)})`;
  }

  function pintaCampos(t) {
    partes.forEach((el, i) => {
      const ini = i ? 1.56 + i * .04 : 1.45; // título primeiro; os campos esperam a folha subir
      const k = trecho(t, ini, ini + .34, desacelera);
      el.style.opacity = k;
      el.style.transform = `translateY(${(1 - k) * 22}px)`;
    });
  }

  // Ao achar um campo de login, mesmo transparente, o navegador dá o foco e oferece a senha salva por cima da abertura.
  // Desligados, os campos só entram nisso com a tela pronta.
  const campos = [...document.querySelectorAll('.form-input')];
  function libera() {
    if (!campos[0].disabled) return;
    campos.forEach((el) => { el.disabled = false; });
    campos[0].focus({ preventScroll: true });
  }

  function termina() {
    delete html.dataset.abertura;
    tracos.forEach((p) => { p.removeAttribute('pathLength'); p.removeAttribute('style'); });
    [logo, nome, ...partes].forEach((el) => el.removeAttribute('style'));
    libera();
  }

  /* ── Relógio ── */
  let abrindo = 'abertura' in html.dataset, inicio = null, fim = null, saindo = null;

  function quadro(agora) {
    inicio ??= agora;
    if (abrindo) {
      const t = (agora - inicio) / 1000;
      if (t >= FIM || !('abertura' in html.dataset)) { abrindo = false; termina(); }
      else {
        if (t > 1.15) html.dataset.abertura = 'pousando'; // no computador, o cartão começa a aparecer
        pintaOndas(t); pintaMarca(t); pintaCampos(t);
      }
    }
    if (!abrindo) {
      fim ??= agora;
      if (saindo) saindo.inicio ??= agora;
      const s = saindo ? Math.min(1, (agora - saindo.inicio) / 550) : 0;
      pintaOndas(FIM, s, (agora - fim) / 1000);
      if (s === 1) return saindo.pronto();
    }
    requestAnimationFrame(quadro);
  }

  const pula = () => { delete html.dataset.abertura; };
  if (abrindo) {
    medeMarca();
    campos.forEach((el) => { el.disabled = true; });
    setTimeout(termina, 4000); // se a animação parar no meio, o login aparece assim mesmo
    ['pointerdown', 'keydown', 'resize'].forEach((ev) => addEventListener(ev, pula, { once: true }));
  }
  ajustaTela();
  pintaOndas(abrindo ? 0 : FIM);
  addEventListener('resize', () => { ajustaTela(); if (!saindo) pintaOndas(FIM); });
  if (!calmo) requestAnimationFrame(quadro);

  // Voltar do painel pelo botão do navegador traria a tela já coberta: recarrega e segue o fluxo normal.
  addEventListener('pageshow', (e) => { if (e.persisted && saindo) location.reload(); });

  /** Depois do login aceito: a onda sobe e cobre a tela. Sempre termina, mesmo se o navegador pausar a animação. */
  function sair() {
    if (calmo) return Promise.resolve();
    pula();
    html.dataset.saindo = '';
    return new Promise((pronto) => { saindo = { pronto }; setTimeout(pronto, 800); });
  }

  return { sair };
})();
