#!/bin/sh
# Crée .env à partir de .env.dist, ou y ajoute les variables apparues depuis sa création.
# Les mots de passe (*_PASSWORD) et les clés (*_SECRET) vides sont générés au hasard. Les valeurs existantes
# ne sont jamais modifiées.
set -eu

[ -f .env ] || touch .env

while IFS= read -r line; do
    case "$line" in '' | '#'*) continue ;; esac

    key=${line%%=*}
    grep -q "^$key=" .env && continue

    value=${line#*=}
    case "$key" in
        HOST_UID) value=$(id -u) ;;
        HOST_GID) value=$(id -g) ;;
        *_PASSWORD) [ -n "$value" ] || value=$(head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n') ;;
        *_SECRET) [ -n "$value" ] || value=$(head -c 32 /dev/urandom | od -An -tx1 | tr -d ' \n') ;;
    esac

    echo "$key=$value" >> .env
    echo ".env : $key ajouté"
done < .env.dist
