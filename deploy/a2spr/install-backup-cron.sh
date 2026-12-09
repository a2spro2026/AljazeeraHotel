#!/usr/bin/env bash
# Installe le cron backup hôtel SANS toucher au cron / script avous.shop.
# Usage : sudo bash deploy/a2spr/install-backup-cron.sh
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
BACKUP_SH="${APP_DIR}/deploy/a2spr/backup.sh"
RESTORE_SH="${APP_DIR}/deploy/a2spr/restore-test.sh"
LOG=/var/log/aljazeera-backup.log
BACKUP_ROOT=/var/backups/aljazeera-hotel

[ "$(id -u)" -eq 0 ] || { echo "Lancez avec sudo." >&2; exit 1; }
[ -f "$BACKUP_SH" ] || { echo "Script manquant: $BACKUP_SH" >&2; exit 1; }

chmod 755 "$BACKUP_SH" "$RESTORE_SH" "$APP_DIR/deploy/a2spr/install-backup-cron.sh"
mkdir -p "$BACKUP_ROOT"
chown ubuntu:www-data "$BACKUP_ROOT"
chmod 750 "$BACKUP_ROOT"
touch "$LOG"
chown ubuntu:ubuntu "$LOG"
chmod 640 "$LOG"

# Ligne cron (utilisateur ubuntu) — n'utilise pas sudo, n'écrit que sous BACKUP_ROOT
CRON_CMD="${BACKUP_SH} >> ${LOG} 2>&1"
CRON_LINE="20 3 * * * ${CRON_CMD}"

EXISTING="$(crontab -u ubuntu -l 2>/dev/null || true)"
if echo "$EXISTING" | grep -qF "$BACKUP_SH"; then
  echo "[cron] déjà présent — aucune modification du crontab"
else
  printf '%s\n%s\n' "$EXISTING" "$CRON_LINE" | sed '/^$/d' | crontab -u ubuntu -
  echo "[cron] ajouté : tous les jours 03:20 (heure serveur)"
fi

echo "[cron] crontab ubuntu actuel :"
crontab -u ubuntu -l
echo "[cron] OK — backup.sh avous.shop et son cron 03:15 inchangés"
