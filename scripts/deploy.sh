#!/bin/bash
# Publica o site a partir do repositório. Roda no servidor da HostGator, pelo cron do cPanel.
# Puxa o que estiver na branch main e espelha public_html/ do repositório em ~/public_html.
# A pasta .well-known (validação do certificado SSL) nunca é tocada.
set -euo pipefail

REPO="$HOME/repositories/e4-site"
DESTINO="$HOME/public_html"
LOG="$HOME/deploy-e4.log"

cd "$REPO"
ANTES=$(git rev-parse HEAD)
git fetch -q origin main
git reset -q --hard origin/main
DEPOIS=$(git rev-parse HEAD)

if [ "$ANTES" != "$DEPOIS" ] || [ "${1:-}" = "--forcar" ]; then
  rsync -a --delete --exclude='.well-known' "$REPO/public_html/" "$DESTINO/"
  echo "$(date '+%d/%m/%Y %H:%M') publicado ${DEPOIS:0:7}" >> "$LOG"
fi
