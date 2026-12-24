# Visual do Alfred no celular — plano

**Objetivo:** a conversa mandar na tela do celular, sem mudar o computador.
**Spec:** `docs/superpowers/specs/2026-12-24-alfred-celular-visual-design.md`
**Arquivo:** `views/alfred.php` (estilos em `@media (max-width: 1099px)`, pequenos acréscimos no HTML e no JS).

- [x] **Topo e conversa:** `.hud` vira grade de uma coluna; título e núcleo com `display: contents` dividem uma linha;
      conversa sem moldura. Confere: sem rolagem lateral em 320, 375 e 768 px.
- [x] **Campo:** classe `tem-texto` no formulário alterna microfone e enviar. Confere: vazio mostra microfone, com texto
      mostra enviar, sem reconhecimento de voz mostra sempre enviar, gravando mostra só o microfone.
- [x] **Offline:** botão `offline-mais` (`aria-expanded`) abre detalhes, WhatsApp e web. Confere: fechado por padrão e
      continua aberto depois da atualização de 1,5 s; WhatsApp só aparece quando há robô.
- [x] **Mapa e Memória:** alvos de 44 px; Memória abre na Lista no celular e no Cérebro no computador.
- [x] **Regressão:** a 1280 px, posições e tamanhos iguais aos de antes; sem erro no console;
      `tests/alfred_service_test.php` passa.
