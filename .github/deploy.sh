#!/usr/bin/env bash
# Envia para o FTP só os arquivos que mudaram desde o último deploy.
# Uso: deploy.sh <pasta-local> <pasta-remota> [regex-extra-de-exclusao]
# Pasta remota é relativa ao www ("." = raiz). Nunca apaga nada no servidor.
# DEPLOY_TUDO=1 envia a pasta inteira (para builds, como o dist do sede).
set -euo pipefail
export LOCAL="${1%/}" REMOTE="${2%/}"
EXCL='(^|/)(\.git[^/]*|\.github|docs|tests|node_modules)(/|$)|\.md$|\.sql$|(^|/)LEIA-ME\.txt$|^publicar\.sh$'
[ -n "${3:-}" ] && EXCL="$EXCL|$3"
export EXCL
: "${FTP_SERVER:?Cadastre o secret FTP_SERVER no repositório}"
: "${FTP_USERNAME:?Cadastre o secret FTP_USERNAME no repositório}"
: "${FTP_PASSWORD:?Cadastre o secret FTP_PASSWORD no repositório}"
SERVER=$(printf %s "$FTP_SERVER" | tr -d "[:space:]"); SERVER="${SERVER#ftp://}"; SERVER="${SERVER%/}"
BASE="ftp://$SERVER/"; [ "$REMOTE" != "." ] && BASE="$BASE$REMOTE/"
export BASE

# Pasta temporária só desta execução: com nome fixo em /tmp, duas publicações ao mesmo tempo (de sistemas
# diferentes) liam a lista uma da outra. Some no fim, junto com as credenciais.
TMP=$(mktemp -d); export TMP; trap 'rm -rf "$TMP"' EXIT

# credenciais num arquivo de config do curl (não aparecem no log)
python3 - > "$TMP/curl-auth.cfg" <<'PY'
import os
q=lambda s:'"'+s.replace('\\','\\\\').replace('"','\\"')+'"'
print("user = "+q(os.environ["FTP_USERNAME"].strip()+":"+os.environ["FTP_PASSWORD"].strip()))
PY
chmod 600 "$TMP/curl-auth.cfg"
CURL=(curl -sS --disable-epsv --ftp-create-dirs --retry 2 --connect-timeout 20)
# FTPS (FTP com TLS): a KingHost só libera as pastas para conexões de fora do Brasil (GitHub) por FTPS.
if [ "${FTP_TLS:-}" = "1" ]; then
  CURL+=(--ssl-reqd)
  # O servidor da KingHost não envia o certificado intermediário (GlobalSign GCC R46 AlphaSSL CA 2025):
  # soma-se o intermediário (versionado em .github/) às autoridades do sistema. A verificação continua ligada.
  if [ -n "${FTP_CA_EXTRA:-}" ] && [ -f "$FTP_CA_EXTRA" ]; then
    cat /etc/ssl/certs/ca-certificates.crt "$FTP_CA_EXTRA" > "$TMP/ftp-ca.pem"
    CURL+=(--cacert "$TMP/ftp-ca.pem")
  fi
fi

if [ "${DEPLOY_TUDO:-}" = "1" ]; then
  echo "Enviando a pasta $LOCAL inteira para $REMOTE"
  (cd "$LOCAL" && find . -type f | sed 's|^\./||') > "$TMP/lista"
else
  PREV=$("${CURL[@]}" -K "$TMP/curl-auth.cfg" "${BASE}.deploy-sha" 2>/dev/null | tr -d '[:space:]' || true)
  if [ -n "$PREV" ] && git cat-file -e "$PREV^{commit}" 2>/dev/null; then
    echo "Último deploy: $PREV — enviando só o que mudou"
    git diff --name-only --diff-filter=ACMRT "$PREV" HEAD -- "$LOCAL" > "$TMP/lista"
  else
    echo "Primeiro deploy nesta pasta — enviando todos os arquivos do repositório"
    git ls-files -- "$LOCAL" > "$TMP/lista"
  fi
fi

N=$(python3 - <<'PY'
import os, re, sys, urllib.parse
local=os.environ["LOCAL"]; base=os.environ["BASE"]; tudo=os.environ.get("DEPLOY_TUDO")=="1"
excl=re.compile(os.environ["EXCL"])
q=lambda s:'"'+s.replace('\\','\\\\').replace('"','\\"')+'"'
out=open(os.environ["TMP"]+"/uploads.tsv","w"); n=0
for f in open(os.environ["TMP"]+"/lista", encoding="utf-8").read().splitlines():
    if not f: continue
    if tudo: src=os.path.join(local,f); rel=f
    else:
        src=f; rel=f if local=="." else f[len(local)+1:]
        if excl.search(rel): continue
    if not os.path.isfile(src): continue
    out.write(src+"\t"+base+urllib.parse.quote(rel)+"\n")
    print("  enviar: "+rel, file=sys.stderr); n+=1
out.close(); print(n)
PY
)
echo "Total: $N arquivo(s) para $REMOTE"
# uma conexão por arquivo: o servidor não deixa voltar para a raiz ao reaproveitar a conexão
FALHAS=0
while IFS=$'\t' read -r SRC URL; do
  if ! "${CURL[@]}" -K "$TMP/curl-auth.cfg" -T "$SRC" "$URL"; then
    echo "  FALHOU: $SRC"; FALHAS=$((FALHAS+1))
  fi
done < "$TMP/uploads.tsv"
if [ "$FALHAS" -gt 0 ]; then echo "$FALHAS arquivo(s) falharam"; exit 1; fi
if [ "${DEPLOY_TUDO:-}" != "1" ]; then
  git rev-parse HEAD > "$TMP/deploy-sha"
  "${CURL[@]}" -K "$TMP/curl-auth.cfg" -T "$TMP/deploy-sha" "${BASE}.deploy-sha"
fi
echo "Deploy concluído."
