# Abertura "Onda" — plano

Spec: `docs/superpowers/specs/2026-12-27-abertura-onda-design.md`

- [x] `js/abertura.js` (novo): injeta as ondas nas três telas, toca a abertura só com `html[data-abertura]` e expõe `Abertura.sair()`.
- [x] `css/style.css`: ondas ao fundo, topo de ondas no celular (`--topo`), estado inicial da abertura.
- [x] `index.html`: decide no `<head>` se toca a abertura, com trava de 4 s; carrega `abertura.js`; `theme-color` azul.
- [x] `views/register.html` e `views/senha.html`: topo curto (`auth-curta`), marca também na tela de senha.
- [x] `js/controllers/AuthController.js`: espera `Abertura.sair()` depois do login aceito.
- [x] `sw.js` (novo arquivo no cache, versão v12) e `manifest.webmanifest` (fundo azul na abertura do Android).
- [x] `index.html`: tirar o link "Criar conta" e o divisor "ou".
- [x] Conferir em 390, 320 e 1280 px, claro e escuro: abertura, pular, não repetir, movimento reduzido, erro de login, entrar, voltar.
