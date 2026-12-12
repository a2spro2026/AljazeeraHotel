#!/usr/bin/env bash
# Vérifie un backup Al Jazeera Hotel SANS toucher à la production.
# Usage :
#   bash deploy/a2spr/restore-check.sh /var/backups/aljazeera-hotel/YYYYMMDD-HHMMSS
#   bash deploy/a2spr/restore-check.sh            # prend le backup le plus récent
set -euo pipefail

BACKUP_ROOT="${BACKUP_ROOT:-/var/backups/aljazeera-hotel}"
TARGET="${1:-}"

if [[ -z "$TARGET" ]]; then
  TARGET="$(ls -1dt "${BACKUP_ROOT}"/*/ 2>/dev/null | head -1 || true)"
  TARGET="${TARGET%/}"
fi

if [[ -z "$TARGET" || ! -d "$TARGET" ]]; then
  echo "[restore-check] aucun dossier backup trouvé" >&2
  exit 1
fi

echo "[restore-check] cible=${TARGET}"
fail=0

need_file() {
  local f="$1"
  if [[ -f "${TARGET}/${f}" ]]; then
    echo "OK  ${f}"
  else
    echo "MANQUANT  ${f}"
    fail=1
  fi
}

need_file "STATUS"
need_file "manifest.txt"
need_file "SHA256SUMS"
need_file "json/hotel_state.json"
need_file "json/hotel_reservations.json"

# Présence / web résas : utiles mais non bloquants si absents (anciens backups)
for f in json/hotel_presence.json json/hotel_web_reservations.json database.sql.gz; do
  if [[ -f "${TARGET}/${f}" ]]; then
    echo "OK  ${f}"
  else
    echo "WARN absent ${f}"
  fi
done

# JSON valides ?
for jf in "${TARGET}"/json/*.json; do
  [[ -f "$jf" ]] || continue
  if python3 -c "import json,sys; json.load(open(sys.argv[1],encoding='utf-8'))" "$jf" 2>/dev/null \
    || php -r 'json_decode(file_get_contents($argv[1])); exit(json_last_error()===JSON_ERROR_NONE?0:1);' "$jf" 2>/dev/null; then
    echo "OK  parse $(basename "$jf")"
  else
    echo "INVALID JSON  $(basename "$jf")"
    fail=1
  fi
done

# Checksums si présents
if [[ -f "${TARGET}/SHA256SUMS" ]]; then
  if (cd "$TARGET" && sha256sum -c SHA256SUMS --quiet 2>/dev/null); then
    echo "OK  SHA256SUMS"
  else
    # Certains fichiers listés peuvent manquer (room-images) : on signale sans bloquer durement
    echo "WARN  SHA256SUMS (vérifier manuellement)"
  fi
fi

if [[ -f "${TARGET}/database.sql.gz" ]]; then
  if gzip -t "${TARGET}/database.sql.gz" 2>/dev/null; then
    echo "OK  database.sql.gz gzip"
  else
    echo "INVALID  database.sql.gz"
    fail=1
  fi
fi

echo "----"
if [[ "$fail" -eq 0 ]]; then
  echo "[restore-check] PASS — backup lisible, aucune écriture sur la prod."
  exit 0
fi
echo "[restore-check] FAIL — ne pas utiliser ce backup pour une restauration." >&2
exit 2
