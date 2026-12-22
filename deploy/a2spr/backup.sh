#!/usr/bin/env bash
# Backup Al Jazeera Hotel — lecture seule sur la prod, écrit uniquement dans /var/backups/...
# N'écrase JAMAIS storage/app/hotel_*.json ni la base live.
# Usage : sudo bash /var/www/h-aljazeera.a2spr.com/app/deploy/a2spr/backup.sh
#    ou : bash deploy/a2spr/backup.sh  (depuis le serveur, avec droits d'écriture sur BACKUP_ROOT)
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/h-aljazeera.a2spr.com/app}"
BACKUP_ROOT="${BACKUP_ROOT:-/var/backups/aljazeera-hotel}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date -u +%Y%m%d-%H%M%S)"
DEST="${BACKUP_ROOT}/${STAMP}"

if [[ ! -d "$APP_DIR" ]]; then
  echo "[backup-hotel] APP_DIR introuvable: $APP_DIR" >&2
  exit 1
fi
if [[ ! -f "$APP_DIR/.env" ]]; then
  echo "[backup-hotel] .env manquant dans $APP_DIR" >&2
  exit 1
fi

mkdir -p "$DEST"
chmod 750 "$BACKUP_ROOT" 2>/dev/null || true
chmod 750 "$DEST" 2>/dev/null || true

read_env() {
  local key="$1"
  local line
  line="$(grep -E "^${key}=" "$APP_DIR/.env" | head -1 || true)"
  printf '%s' "$line" | cut -d= -f2- | tr -d '\r' | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"
}

DB_CONNECTION="$(read_env DB_CONNECTION)"
DB_HOST="$(read_env DB_HOST)"
DB_PORT="$(read_env DB_PORT)"
DB_DATABASE="$(read_env DB_DATABASE)"
DB_USERNAME="$(read_env DB_USERNAME)"
DB_PASSWORD="$(read_env DB_PASSWORD)"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"

echo "[backup-hotel] start ${STAMP}"
echo "app=${APP_DIR}"
echo "dest=${DEST}"

# 1) JSON métier — copie seule (pas de move / truncate)
mkdir -p "${DEST}/json"
copied=0
for f in hotel_reservations.json hotel_state.json hotel_presence.json hotel_web_reservations.json hotel_fiche_archive.json hotel_appreciations.json restau_intro.json; do
  src="${APP_DIR}/storage/app/${f}"
  if [[ -f "$src" ]]; then
    # cp puis checksum — ne touche pas au fichier source
    cp -a "$src" "${DEST}/json/${f}"
    copied=$((copied + 1))
  else
    echo "[backup-hotel] warn: absent ${f}"
  fi
done
# Habillage / médias privés (si présents)
if [[ -f "${APP_DIR}/storage/app/private/habillage.json" ]]; then
  mkdir -p "${DEST}/json/private"
  cp -a "${APP_DIR}/storage/app/private/habillage.json" "${DEST}/json/private/habillage.json"
  copied=$((copied + 1))
fi
echo "json_files=${copied}" > "${DEST}/manifest.txt"
echo "note=read_only_copy_never_mutates_live" >> "${DEST}/manifest.txt"

# 2) Snapshots récents du dossier backups applicatif (échantillon, pas tout l'historique)
if [[ -d "${APP_DIR}/storage/app/backups" ]]; then
  mkdir -p "${DEST}/app-snapshots"
  # Copie les 30 plus récents seulement (évite explosion disque)
  mapfile -t newest < <(ls -1t "${APP_DIR}/storage/app/backups"/*.json 2>/dev/null | head -30 || true)
  for s in "${newest[@]:-}"; do
    [[ -n "${s:-}" && -f "$s" ]] || continue
    cp -a "$s" "${DEST}/app-snapshots/"
  done
fi

# 3) Photos chambres (si présentes)
if [[ -d "${APP_DIR}/public/images/rooms" ]]; then
  tar -czf "${DEST}/room-images.tar.gz" -C "${APP_DIR}/public/images" rooms
fi

# 3b) Médias envoyés depuis l'admin (habillage, vidéos d'ouverture de l'app restau)
if [[ -d "${APP_DIR}/storage/app/public" ]]; then
  tar -czf "${DEST}/uploads.tar.gz" -C "${APP_DIR}/storage/app" public
fi

# 4) MySQL — dump lecture seule
if [[ "${DB_CONNECTION:-mysql}" == "mysql" || "${DB_CONNECTION:-}" == "mariadb" ]]; then
  if [[ -n "${DB_DATABASE:-}" && -n "${DB_USERNAME:-}" ]]; then
    mysqldump \
      --single-transaction \
      --routines \
      --triggers \
      -h"${DB_HOST}" \
      -P"${DB_PORT}" \
      -u"${DB_USERNAME}" \
      -p"${DB_PASSWORD}" \
      "${DB_DATABASE}" \
      | gzip -9 > "${DEST}/database.sql.gz"
    echo "database=ok" >> "${DEST}/manifest.txt"
  else
    echo "database=skipped_no_credentials" >> "${DEST}/manifest.txt"
  fi
else
  echo "database=skipped_connection_${DB_CONNECTION:-none}" >> "${DEST}/manifest.txt"
fi

unset DB_PASSWORD

# 5) Integrité basique
(
  cd "$DEST"
  sha256sum json/* database.sql.gz room-images.tar.gz uploads.tar.gz 2>/dev/null || true
) > "${DEST}/SHA256SUMS" || true

du -sh "${DEST}"/* > "${DEST}/sizes.txt" 2>/dev/null || true
echo "ok ${STAMP}" > "${DEST}/STATUS"
date -u +%Y-%m-%dT%H:%M:%SZ > "${DEST}/completed_at.txt"

# 6) Rétention (uniquement sous BACKUP_ROOT, jamais sous APP_DIR)
find "${BACKUP_ROOT}" -mindepth 1 -maxdepth 1 -type d -mtime +"${KEEP_DAYS}" -exec rm -rf {} +

if [[ -z "${BACKUP_OFFSITE:-}" && -f /etc/aljazeera-backup.env ]]; then
  # shellcheck disable=SC1091
  . /etc/aljazeera-backup.env
fi
if [[ -z "${BACKUP_OFFSITE:-}" ]]; then
  BACKUP_OFFSITE="$(read_env BACKUP_OFFSITE)"
fi
if [[ -n "${BACKUP_OFFSITE:-}" ]]; then
  if command -v rsync >/dev/null 2>&1; then
    if [[ "${BACKUP_OFFSITE}" != *:* ]]; then
      mkdir -p "${BACKUP_OFFSITE}"
    fi
    rsync -a "${DEST}/" "${BACKUP_OFFSITE%/}/$(basename "${DEST}")/"
    echo "offsite=ok" >> "${DEST}/manifest.txt"
  else
    echo "[backup-hotel] rsync absent : copie hors serveur impossible" >&2
    exit 1
  fi
else
  echo "[backup-hotel] warn: BACKUP_OFFSITE vide — copie hors serveur non faite" >&2
fi

if [[ -f "${APP_DIR}/deploy/a2spr/restore-check.sh" ]]; then
  bash "${APP_DIR}/deploy/a2spr/restore-check.sh" "${DEST}"
fi

echo "[backup-hotel] done ${DEST}"
ls -lah "${DEST}"
