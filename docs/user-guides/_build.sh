#!/usr/bin/env bash
# _build.sh — genera la página única (guide-<idioma>.md) concatenando los bloques.
# Uso: ./_build.sh [es|en|fr]   (defecto: es)
# Salida: guide-<idioma>.md con el índice de contenidos generado en el marker <!-- TOC -->.
# Adaptado del toolkit de ticketplus (10-dic-2026). Diferencia clave: la guía de AI-Bridge
# se divide por AUDIENCIA (portadas 01-parte-1-admin.md / 02-parte-2-dev.md).
set -euo pipefail
cd "$(dirname "$0")"
LC=${1:-es}
OUT="guide-$LC.md"

ORDER=(
  $LC/00-intro.md
  $LC/01-parte-1-admin.md
  $LC/10-parte-1/01-por-que.md
  $LC/10-parte-1/02-instalar.md
  $LC/10-parte-1/03-primer-proveedor.md
  $LC/10-parte-1/04-proveedores-locales.md
  $LC/10-parte-1/05-importar-claves.md
  $LC/10-parte-1/06-gestionar-modelos.md
  $LC/10-parte-1/07-modelos-defecto.md
  $LC/10-parte-1/08-tester.md
  $LC/10-parte-1/09-telemetria.md
  $LC/10-parte-1/10-al-dia.md
  $LC/10-parte-1/11-faq.md
  $LC/02-parte-2-dev.md
  $LC/20-parte-2/01-por-que-dev.md
  $LC/20-parte-2/02-como-funciona.md
  $LC/20-parte-2/03-quick-start.md
  $LC/20-parte-2/04-estilos-integracion.md
  $LC/20-parte-2/05-que-mas-hay.md
  $LC/20-parte-2/06-dependencia.md
  $LC/20-parte-2/07-contrato.md
)

BODY=$(mktemp)
trap 'rm -f "$BODY"' EXIT
: > "$BODY"
for f in "${ORDER[@]}"; do
  if [ ! -f "$f" ]; then
    echo "FALTA: $f" >&2
    exit 1
  fi
  cat "$f" >> "$BODY"
  printf '\n' >> "$BODY"
done

# Índice generado: solo los H2 que van inmediatamente tras su ancla <a id="sec-...">
# Los H2 de la intro sin ancla propia NO entran. El índice se divide en dos listas con
# subtítulos que se EXTRAEN de las portadas de parte del idioma (nada duplicado aquí).
# Los títulos de parte admiten PARTE (es) / PART (en) / PARTIE (fr).
P1=$(sed -n -E 's/^# (PARTE|PART|PARTIE) 1 — //p' "$LC/01-parte-1-admin.md")
P2=$(sed -n -E 's/^# (PARTE|PART|PARTIE) 2 — //p' "$LC/02-parte-2-dev.md")
TOC=$(awk -v p1="$P1" -v p2="$P2" '
  /^<a id=/         { id=$0; sub(/^.*id="/, "", id); sub(/".*$/, "", id); pending=1; next }
  /^## /            {
                      if (pending) {
                        t=$0; sub(/^## +/, "", t); gsub(/`/, "", t)
                        if (id ~ /^sec-1-/ && !v1) { print ""; print "### " p1; print ""; v1=1 }
                        if (id ~ /^sec-2-/ && !v2) { print ""; print "### " p2; print ""; v2=1 }
                        print "- [" t "](#" id ")"
                      }
                      next
                    }
  /^[[:space:]]*$/  { next }
                    { pending=0 }
' "$BODY")

awk -v toc="$TOC" '
  /<!-- TOC -->/ { print toc; next }
  { print }
' "$BODY" > "$OUT"

echo "OK: $OUT ($(wc -w < "$OUT") palabras, $(grep -c '^## ' "$OUT") secciones)"
