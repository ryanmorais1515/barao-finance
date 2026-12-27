# Abertura "Onda" no login — design curto

Data: 2026-12-27 · Aprovado pelo Ryan na conversa, depois de comparar três testes (Onda, Brilho e Gota).

## Intenção
Dar ao Barão uma abertura com a cara da marca: o cachorro se desenha linha por linha, o nome aparece e o azul vira
ondas que abrem o login.

## Abordagens
1. **Onda** — escolhida: mais leve e a que melhor aproveita o desenho do cachorro.
2. Brilho: luz desenha um gráfico sobre a marca; login desfoca com "Entrando".
3. Gota: metal líquido em WebGL; a mais pesada no celular.

## Desenho
- **Quando:** uma vez a cada abertura do app (marca na sessão do navegador). Voltar ao login não repete.
- **Duração:** cerca de 2 segundos. Toque ou tecla pula.
- **Celular (até 760 px):** topo de ondas com a marca e o título; campos logo abaixo, sem cartão.
- **Computador:** mesma abertura, com ondas ao fundo e o login no cartão central de hoje.
- **Entrar:** com o login aceito, a onda sobe e cobre a tela antes do painel.
- **Cadastro e Esqueci a senha:** mesmo topo de ondas, mais baixo, sem a abertura.
- **Criar conta:** o link sai do login (pedido do Ryan em 27/12). A página continua no endereço direto e o servidor só aceita
  cadastro com código de convite.

## Limites
- "Reduzir movimento" ligado: direto ao login, ondas paradas.
- Se a animação falhar, o login aparece mesmo assim (em até 4 segundos) e entrar nunca depende dela.
- Áreas de toque de 44 px, campos com 16 px, conferido em 390 e 320 px, temas claro e escuro.
- Sem biblioteca nova e sem mudança no servidor. Publicar só com o ok do Ryan.
