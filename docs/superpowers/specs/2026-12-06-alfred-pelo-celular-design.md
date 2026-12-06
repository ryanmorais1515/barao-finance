# Falar com o Alfred pelo celular + microfone do Mac — design curto

Data: 2026-12-06 · Aprovado pelo Ryan na conversa.

## Intenção
1. Na página Alfred do Barão (que abre no celular), mandar pedidos ao Alfred por **texto ou voz** e ver a resposta.
2. O Ryan escuta música no AirPods; quando o Alfred usa o microfone do AirPods o Bluetooth cai para o perfil de
   chamada (som ruim). O Alfred passa a usar o **microfone do MacBook** por padrão, e deixa de abrir sozinho
   (sai dos Itens de Início; o Ryan abre o `Alfred.app` quando quiser).

## Abordagens
- Voz no celular: **transcrição do navegador** (Web Speech API, `pt-BR`) — escolhida pelo Ryan: rápida, grátis,
  áudio não passa pelo servidor. Alternativa descartada: gravar e transcrever no Mac com Whisper (mais lenta,
  áudio trafega).
- Entrega ao Mac: fila no banco do Barão + Mac consultando a cada ~2 s (mesmo padrão do resto do Alfred; o Mac
  não aceita conexões de fora).

## Desenho
- Tabela `alfred_pedidos` (id, texto, estado `novo|pegou|respondido|erro`, resposta, criado_em, respondido_em),
  migração `alfred_v2`. Pedido sem resposta em 120 s vira `erro` "O Alfred não respondeu a tempo".
- `alfred_painel.php`: `POST pedir {texto}` (1–2000 chars) e `GET conversa` (últimos 30 pedidos).
- `alfred.php` (Mac): `GET pedidos` (entrega os `novo`, marca `pegou`) e `POST resposta {id, texto, ok}`.
- Página: bloco "Falar com o Alfred" no topo — balões, campo de texto, botão de microfone (só aparece se o
  navegador suporta), opção "ler respostas em voz alta" (speechSynthesis, lembrada no aparelho). Alfred offline →
  aviso e botão desabilitado.
- Mac: thread que busca pedidos e responde com `Assistente.responder()` (mesmo cérebro e ações), **sem falar no
  Mac**; limpa marcadores `[fim]`/`[ignorar]`.
- Microfone: `JARVIS_MICROFONE` no `.env` (trecho do nome; padrão `MacBook`; `padrao` = o do sistema). Se não
  achar, usa o padrão do sistema e avisa no log. Vale para a escuta e o `cadastrar_voz.py`.
- Remover "Alfred" dos Itens de Início do macOS.

## Decisões minhas
- Timeout de 120 s; consulta a cada 2 s no Mac e na página só enquanto espera resposta.
- Pedido do celular não aparece no Ao vivo (a conversa já mostra).
