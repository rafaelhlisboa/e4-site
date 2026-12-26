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

# Amostra grátis (volume 1): guarda o PDF fora de public_html, de onde só amostra-baixar.php o entrega.
# O arquivo sai do histórico local do git; feita a cópia, este trecho não faz mais nada.
PRIVADO="$HOME/e4-privado"
PDF="$PRIVADO/como-auditar-uma-conta-medica-apendicectomia-amostra-e4.pdf"
if [ ! -s "$PDF" ]; then
  mkdir -p "$PRIVADO" && chmod 700 "$PRIVADO"
  if git cat-file blob de6141ff271efd5aae2d008b998a97fabbf60176 > "$PDF.tmp" 2>/dev/null; then
    mv "$PDF.tmp" "$PDF" && chmod 600 "$PDF"
    echo "$(date '+%d/%m/%Y %H:%M') PDF da amostra guardado em e4-privado" >> "$LOG"
  else
    rm -f "$PDF.tmp"
    echo "$(date '+%d/%m/%Y %H:%M') ERRO: PDF da amostra ausente em e4-privado" >> "$LOG"
  fi
fi

if [ "$ANTES" != "$DEPOIS" ] || [ "${1:-}" = "--forcar" ]; then
  rsync -a --delete --exclude='.well-known' "$REPO/public_html/" "$DESTINO/"
  echo "$(date '+%d/%m/%Y %H:%M') publicado ${DEPOIS:0:7}" >> "$LOG"
fi
