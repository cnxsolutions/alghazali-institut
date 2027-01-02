#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────────────────────
# Change l'adresse du site : alghazali-institut.fr -> institut-imam-malik.com
#
# À lancer en root sur le VPS, nginx-alghazali-site.conf posé À CÔTÉ du script
# (docs/deploiement.md, « Changer de nom de domaine ») :
#
#   bash changer-domaine.sh essai      vérifie tout, ne modifie rien
#   bash changer-domaine.sh changer    change l'adresse ; au moindre échec,
#                                      remet l'ancienne
#   bash changer-domaine.sh retour     remet l'ancienne adresse
#
# L'ancien nom renvoie ensuite chaque page vers le nouveau : sa zone DNS, son
# certificat et son renouvellement restent nécessaires.
#
# Ne sert qu'une fois : à retirer avec l'ancien site (lot L4).
# ─────────────────────────────────────────────────────────────────────────────
set -Eeuo pipefail

ANCIEN=alghazali-institut.fr
NOUVEAU=institut-imam-malik.com

APP=alghazali-site
FPM=$APP-fpm
DB=alghazali_site
ENV_FILE=/var/www/$APP/.env
VHOST=/etc/nginx/sites-available/$APP
VHOST_SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/nginx-alghazali-site.conf"
# Hors de /var/backups/alghazali-site, que lit l'uid du site et que chaque
# déploiement purge : on y garde une copie du .env.
SAUVEGARDE=/var/backups/$APP-domaine

die() { echo "ERREUR : $*" >&2; exit 1; }

wp() { docker exec "$FPM" wp "$@"; }

adresses_ip() { getent ahosts "$1" | awk '{ print $1 }' | sort -u | paste -sd' ' || true; }

# ─── Préalables ──────────────────────────────────────────────────────────────
# Tout est relevé avant de s'arrêter, pour n'avoir à corriger qu'une fois.
verifier() {
  local points=() serveur nom vues autre

  for commande in certbot curl docker mysqldump nginx; do
    command -v "$commande" >/dev/null || points+=("la commande « $commande » manque sur ce serveur")
  done
  [[ -f "$VHOST_SRC" ]] || points+=("nginx-alghazali-site.conf doit être posé à côté de ce script")
  [[ -f "$VHOST" && -f "$ENV_FILE" ]] || points+=("$VHOST ou $ENV_FILE manque")
  [[ -e "/etc/letsencrypt/live/$ANCIEN/fullchain.pem" ]] || points+=("pas de certificat pour $ANCIEN")

  # Un deploy.sh qui a encore l'ancien nom écrit en dur annulerait chaque mise
  # en ligne suivante : il attend 200 d'une adresse qui répondra 301.
  grep -q '^DOMAIN=.*as_app' "/opt/apps/$APP/deploy.sh" 2>/dev/null \
    || points+=("le deploy.sh du serveur ne lit pas encore l'adresse dans le .env : fusionner d'abord la PR du changement de domaine")

  # Le nouveau nom doit mener ici, sans proxy : Cloudflare en nuage orange
  # répondrait avec ses propres adresses.
  serveur="$(adresses_ip "$ANCIEN")"
  for nom in "$NOUVEAU" "www.$NOUVEAU"; do
    vues="$(adresses_ip "$nom")"
    [[ -n "$vues" && "$vues" == "$serveur" ]] \
      || points+=("DNS : $nom -> ${vues:-rien} (attendu ${serveur:-?}, en « DNS only »)")
  done

  autre="$(grep -lE "^[^#]*server_name[^;]*[[:space:]](www\.)?${NOUVEAU//./\\.}[[:space:];]" \
    /etc/nginx/sites-enabled/* 2>/dev/null | grep -v "/$APP\$" || true)"
  [[ -z "$autre" ]] || points+=("un autre site sert déjà $NOUVEAU : $autre")

  nginx -t 2>/dev/null || points+=("la configuration nginx actuelle est déjà invalide (nginx -t)")

  if (( ${#points[@]} )); then
    printf '  - %s\n' "${points[@]}" >&2
    die "${#points[@]} point(s) à régler. Rien n'a été modifié."
  fi
  echo "Tout est prêt pour passer de $ANCIEN à $NOUVEAU."
}

# ─── Étapes ──────────────────────────────────────────────────────────────────
# Le .env est monté comme FICHIER dans les conteneurs : il se réécrit sur place.
# `sed -i` le remplacerait par un autre, et les conteneurs garderaient l'ancien.
ecrire_adresse() {
  local contenu
  contenu="$(sed -E "s#^(WP_HOME|WP_SITEURL)=.*#\1=https://$1#" "$ENV_FILE")"
  printf '%s\n' "$contenu" > "$ENV_FILE"
  [[ "$(wp option get home)" == "https://$1" ]] || { echo "WordPress ne voit pas https://$1" >&2; return 1; }
  echo "  adresse du site : https://$1"
}

# Liens et images des contenus, réglages compris. Les guid n'en font pas
# partie : WordPress demande qu'ils ne changent jamais.
remplacer_en_base() {
  wp search-replace "https://$1" "https://$2" --all-tables-with-prefix --skip-columns=guid --format=count \
    | sed 's/^/  adresses remplacées en base : /'
}

installer_certificat() {
  certbot install --nginx --non-interactive --redirect --cert-name "$1" -d "$1" -d "www.$1" >/dev/null 2>&1 \
    || { echo "certbot n'a pas posé le certificat de $1 (/var/log/letsencrypt/letsencrypt.log)" >&2; return 1; }
  echo "  HTTPS posé pour $1"
}

# Comme un visiteur, mais sans dépendre du DNS de ce serveur.
attendu() {
  local nom reponse
  nom="$(sed -E 's#^https?://([^/]+).*#\1#' <<< "$1")"
  reponse="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' --max-time 20 \
    --resolve "$nom:443:127.0.0.1" --resolve "$nom:80:127.0.0.1" "$1" || true)"
  [[ "${reponse% }" == "$2" ]] || { echo "$1 -> $reponse (attendu $2)" >&2; return 1; }
  echo "  $1 -> ${reponse% }"
}

remettre() {
  echo "Retour à $ANCIEN"
  ecrire_adresse "$ANCIEN"
  cat "$SAUVEGARDE/vhost" > "$VHOST"
  nginx -t 2>/dev/null
  systemctl reload nginx
  remplacer_en_base "$NOUVEAU" "$ANCIEN"
  attendu "https://$ANCIEN/" 200
}

# ─── Commandes ───────────────────────────────────────────────────────────────
changer() {
  verifier
  [[ "$(wp option get home)" == "https://$ANCIEN" ]] || die "le site n'est pas à l'adresse https://$ANCIEN : déjà changé ?"

  # Avant toute modification : si Let's Encrypt refuse, le site n'a pas bougé.
  echo "Certificat de $NOUVEAU"
  certbot certonly --nginx --non-interactive --agree-tos --keep-until-expiring \
    --cert-name "$NOUVEAU" -d "$NOUVEAU" -d "www.$NOUVEAU" \
    || die "certificat refusé. Rien n'a été modifié."

  echo "Sauvegarde dans $SAUVEGARDE"
  install -d -m 700 "$SAUVEGARDE"
  cat "$VHOST" > "$SAUVEGARDE/vhost"
  (umask 077 && cat "$ENV_FILE" > "$SAUVEGARDE/env" && mysqldump --single-transaction "$DB" | gzip > "$SAUVEGARDE/base.sql.gz")

  trap 'trap - ERR; echo "ÉCHEC, raison ci-dessus." >&2; remettre; exit 1' ERR

  # L'adresse d'abord : pendant les secondes qui suivent, l'ancien nom renvoie
  # déjà vers le nouveau. Dans l'autre ordre, le nouveau renverrait vers
  # l'ancien, et les navigateurs retiennent une redirection 301.
  echo "Changement"
  ecrire_adresse "$NOUVEAU"
  remplacer_en_base "$ANCIEN" "$NOUVEAU"
  cat "$VHOST_SRC" > "$VHOST"
  installer_certificat "$NOUVEAU"
  installer_certificat "$ANCIEN"

  echo "Vérification"
  attendu "https://$NOUVEAU/up" 200
  attendu "https://$NOUVEAU/" 200
  attendu "https://www.$NOUVEAU/contact/" "301 https://$NOUVEAU/contact/"
  attendu "https://$ANCIEN/contact/" "301 https://$NOUVEAU/contact/"
  attendu "https://www.$ANCIEN/contact/" "301 https://$NOUVEAU/contact/"
  trap - ERR

  echo ""
  echo "Le site est à l'adresse https://$NOUVEAU, et $ANCIEN y renvoie."
}

[[ $EUID -eq 0 ]] || die "à lancer en root."
case "${1:-}" in
  essai) verifier ;;
  changer) changer ;;
  retour)
    [[ -f "$SAUVEGARDE/vhost" ]] || die "aucun changement à défaire."
    remettre
    ;;
  *) die "usage : bash changer-domaine.sh essai|changer|retour" ;;
esac
