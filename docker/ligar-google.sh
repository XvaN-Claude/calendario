#!/usr/bin/env bash
# Guarda no Dokku a chave da entrada com o Google. O que você digita não aparece na tela nem fica no histórico.
# Uso, no servidor: bash ligar-google.sh
set -euo pipefail
app="${1:-calendario}"
read -rp "ID do cliente (termina em .apps.googleusercontent.com): " id
read -rsp "Chave secreta do cliente: " segredo; echo
[[ "$id" == *.apps.googleusercontent.com ]] || { echo "Esse ID não parece certo. Nada foi mudado."; exit 1; }
[ -n "$segredo" ] || { echo "A chave ficou vazia. Nada foi mudado."; exit 1; }
dokku config:set "$app" GOOGLE_ID="$id" GOOGLE_SEGREDO="$segredo" >/dev/null
echo "Pronto: o botão \"Entrar com o Google\" já aparece na página de entrada."
