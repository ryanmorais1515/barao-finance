#!/usr/bin/env bash
# Publica o Barão Finance no FTP da elinka (ftp.elinka.com.br/baraofinance) a partir deste Mac.
# Envia só o que mudou desde a última publicação (marcador .deploy-sha no servidor) e nunca apaga nada.
# Publica o que está COMMITADO: com alteração sem commit, nada é enviado.
# Os configs com credenciais (backend/config/*.php) nunca são enviados: o servidor mantém os dele.
# Uso: ./publicar.sh   (senha no Chaves do macOS: item "elinka-ftp", conta elinka)
# Também roda sozinho a cada push da main (gancho .githooks/pre-push; ativar com: git config core.hooksPath .githooks).
set -euo pipefail
cd "$(dirname "$0")"
REMOTO=baraofinance
EXTRA='^backend/config/(assistente|database|icloud|pierre|registro|whatsapp|jarvis|alfred|pluggy)\.php$|^database/|^\.env|^\.githooks/'

if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
  echo "Há alterações sem commit. Faça o commit antes de publicar."; exit 1
fi
FTP_USERNAME="${FTP_USERNAME:-elinka}"
FTP_PASSWORD="${FTP_PASSWORD:-$(security find-generic-password -s elinka-ftp -a "$FTP_USERNAME" -w 2>/dev/null || true)}"
if [ -z "$FTP_PASSWORD" ]; then
  [ -t 0 ] || { echo "Senha do FTP não encontrada no Chaves (item elinka-ftp)."; exit 1; }
  read -rsp "Senha do FTP ($FTP_USERNAME): " FTP_PASSWORD; echo
fi
export FTP_SERVER=ftp.elinka.com.br FTP_USERNAME FTP_PASSWORD
echo "== . → $REMOTO"
bash .github/deploy.sh "." "$REMOTO" "$EXTRA"
