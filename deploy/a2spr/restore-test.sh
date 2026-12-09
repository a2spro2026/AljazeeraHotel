#!/usr/bin/env bash
# Test de restauration Al Jazeera Hotel — SANDBOX UNIQUEMENT.
# N'écrit JAMAIS dans /var/www/.../storage/app ni dans la base live.
# Usage :
#   sudo bash deploy/a2spr/restore-test.sh
#   sudo bash deploy/a2spr/restore-test.sh /var/backups/aljazeera-hotel/YYYYMMDD-HHMMSS
set -euo pipefail

BACKUP_ROOT="${BACKUP_ROOT:-/var/backups/aljazeera-hotel}"
SANDBOX_ROOT="${SANDBOX_ROOT:-/var/backups/aljazeera-hotel/restore-sandbox}"
SRC="${1:-}"

if [[ -z "$SRC" ]]; then
  SRC="$(ls -1dt "${BACKUP_ROOT}"/20* 2>/dev/null | head -1 || true)"
fi

if [[ -z "$SRC" || ! -d "$SRC" ]]; then
  echo "[restore-test] aucun backup trouvé sous ${BACKUP_ROOT}" >&2
  exit 1
fi

# Garde-fous anti-écrasement prod
case "$SRC" in
  /var/www/*|/home/*/public_html/*)
    echo "[restore-test] REFUS: source sous arbre web" >&2
    exit 2
    ;;
esac

STAMP="$(basename "$SRC")"
DEST="${SANDBOX_ROOT}/${STAMP}"

# Interdit toute destination dans l'app live
case "$DEST" in
  /var/www/*)
    echo "[restore-test] REFUS: destination sous /var/www" >&2
    exit 2
    ;;
esac

echo "[restore-test] source=${SRC}"
echo "[restore-test] sandbox=${DEST}"

rm -rf "$DEST"
mkdir -p "$DEST/json" "$DEST/checks"
chmod 750 "$SANDBOX_ROOT" "$DEST" 2>/dev/null || true

# Restaure JSON dans le sandbox uniquement
ok_json=0
for f in hotel_reservations.json hotel_state.json hotel_presence.json; do
  if [[ -f "${SRC}/json/${f}" ]]; then
    cp -a "${SRC}/json/${f}" "${DEST}/json/${f}"
    python3 - <<PY
import json,sys
p="${DEST}/json/${f}"
with open(p,"r",encoding="utf-8") as fh:
    json.load(fh)
print("json_ok", "${f}")
PY
    ok_json=$((ok_json + 1))
  else
    echo "[restore-test] missing ${f}"
  fi
done

# Vérifie dump SQL (gunzip -t uniquement, pas d'import MySQL)
if [[ -f "${SRC}/database.sql.gz" ]]; then
  gzip -t "${SRC}/database.sql.gz"
  echo "database_gz_ok" > "${DEST}/checks/database.txt"
  # Aperçu non destructif (entête seulement)
  gzip -dc "${SRC}/database.sql.gz" | head -n 20 > "${DEST}/checks/database_head.txt" || true
else
  echo "database_missing" > "${DEST}/checks/database.txt"
fi

# Vérifie archives images
if [[ -f "${SRC}/room-images.tar.gz" ]]; then
  tar -tzf "${SRC}/room-images.tar.gz" >/dev/null
  echo "images_tar_ok" > "${DEST}/checks/images.txt"
else
  echo "images_missing" > "${DEST}/checks/images.txt"
fi

{
  echo "source=${SRC}"
  echo "sandbox=${DEST}"
  echo "json_restored=${ok_json}"
  echo "status=ok"
  date -u +%Y-%m-%dT%H:%M:%SZ
} > "${DEST}/RESTORE_TEST_OK.txt"

echo "[restore-test] OK — rien n'a été écrit en production"
echo "[restore-test] rapport: ${DEST}/RESTORE_TEST_OK.txt"
cat "${DEST}/RESTORE_TEST_OK.txt"
ls -lah "${DEST}/json" "${DEST}/checks"
