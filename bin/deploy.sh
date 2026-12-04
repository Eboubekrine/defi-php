#!/usr/bin/env bash
# CHRONOS 2046 — envoi du code vers Alwaysdata (offre gratuite) par SSH + rsync.
#
# Par défaut : SIMULATION (rien n'est modifié). Ajouter --apply pour envoyer réellement.
#   ALWAYSDATA_ACCOUNT=moncompte bin/deploy.sh            # aperçu des fichiers transférés
#   ALWAYSDATA_ACCOUNT=moncompte bin/deploy.sh --apply    # envoi + migrations
#
# Variables : ALWAYSDATA_ACCOUNT (obligatoire), REMOTE_DIR (défaut : chronos, relatif au dossier personnel).
# Le fichier .env de production n'est JAMAIS envoyé ni supprimé : il se crée une fois sur le serveur.
set -euo pipefail

ACCOUNT="${ALWAYSDATA_ACCOUNT:?Définir ALWAYSDATA_ACCOUNT (nom du compte Alwaysdata).}"
REMOTE_DIR="${REMOTE_DIR:-chronos}"
HOST="${ACCOUNT}@ssh-${ACCOUNT}.alwaysdata.net"
APPLY=0
[[ "${1:-}" == "--apply" ]] && APPLY=1

if [[ ! "$ACCOUNT" =~ ^[a-z0-9_-]+$ || "$REMOTE_DIR" == /* || "$REMOTE_DIR" == *..* || -z "$REMOTE_DIR" ]]; then
  echo "Compte ou dossier distant invalide." >&2
  exit 1
fi

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# Contrôles locaux avant tout envoi.
for f in $(find app config public bin -name '*.php'); do php -l "$f" >/dev/null; done
if php -m | grep -qi '^mbstring$'; then
  php tests/unit.php
else
  echo "mbstring absent localement : lancer « docker compose exec app php tests/unit.php » avant l'envoi." >&2
fi

RSYNC_OPTS=(
  --archive --compress --delete --itemize-changes --human-readable
  --chmod=D750,F640
  # Seuls les fichiers nécessaires à l'exécution sont envoyés.
  --exclude='/.env' --exclude='/.env.*' --exclude='/docs/'
  --exclude='/.git/' --exclude='/.gitignore' --exclude='/.dockerignore'
  --exclude='/Dockerfile' --exclude='/docker/' --exclude='/docker-compose*.yml'
  --exclude='/tests/' --exclude='/tools/' --exclude='/artifacts/' --exclude='/.tmp-reference/'
  --exclude='/node_modules/' --exclude='/storage/' --exclude='*.log' --exclude='.DS_Store'
  --exclude='/bin/deploy.sh'
)
[[ $APPLY -eq 0 ]] && RSYNC_OPTS+=(--dry-run)

echo "→ ${HOST}:~/${REMOTE_DIR}/ $([[ $APPLY -eq 0 ]] && echo '(SIMULATION — ajouter --apply pour envoyer)')"
rsync "${RSYNC_OPTS[@]}" ./ "${HOST}:${REMOTE_DIR}/"

if [[ $APPLY -eq 1 ]]; then
  # Migrations idempotentes (verrou consultatif PostgreSQL) puis contrôle de la présence de .env.
  ssh "$HOST" "cd '${REMOTE_DIR}' && test -f .env && chmod 600 .env && php bin/migrate.php" \
    || { echo "Migrations non exécutées : créer ~/${REMOTE_DIR}/.env sur le serveur (voir docs/DEPLOIEMENT.md)." >&2; exit 1; }
  echo "Déploiement terminé. Vérifier : https://${ACCOUNT}.alwaysdata.net/sante"
fi
