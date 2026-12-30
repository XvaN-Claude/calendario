#!/usr/bin/env bash
# Cria o aplicativo e o banco no Dokku, liga o HTTPS e agenda a publicação automática e a cópia de segurança.
# Uso, como administrador do servidor: bash instalar-no-dokku.sh ENDERECO
# Pode ser rodado de novo: o que já existe é mantido.
set -euo pipefail

endereco="${1:?Informe o endereço, por exemplo: calendario.exemplo.com}"
app=calendario
banco=calendario-banco
origem=https://github.com/XvaN-Claude/calendario.git
agenda="${AGENDA:-/etc/cron.d/calendario}"
registro=/var/log/calendario-publicar.log

[ "$(id -u)" = 0 ] || { echo "Rode como administrador (root)."; exit 1; }
command -v dokku >/dev/null || { echo "O Dokku não foi encontrado neste servidor."; exit 1; }
for plugin in postgres letsencrypt; do
  dokku plugin:installed "$plugin" >/dev/null 2>&1 || {
    echo "Falta o plugin $plugin. Instale com:"
    echo "  dokku plugin:install https://github.com/dokku/dokku-$plugin.git --name $plugin"
    exit 1
  }
done

dokku apps:exists "$app" >/dev/null 2>&1 || dokku apps:create "$app"
dokku domains:set "$app" "$endereco"
[ -n "$(dokku config:get "$app" APP_SECRET 2>/dev/null || true)" ] \
  || dokku config:set --no-restart "$app" APP_SECRET="$(openssl rand -hex 32)" >/dev/null
dokku postgres:exists "$banco" >/dev/null 2>&1 || dokku postgres:create "$banco"
[ -n "$(dokku config:get "$app" DATABASE_URL 2>/dev/null || true)" ] \
  || dokku postgres:link "$banco" "$app" --no-restart >/dev/null
# Fotos de celular passam do limite padrão do servidor
dokku nginx:set "$app" client-max-body-size 15m >/dev/null
dokku git:sync --build "$app" "$origem" main

echo "*/5 * * * * root PATH=/usr/local/bin:/usr/bin:/bin dokku git:sync --build-if-changes $app $origem main >$registro 2>&1" > "$agenda"
chmod 644 "$agenda"
echo "Publicação automática ligada: o servidor confere o GitHub a cada 5 minutos."

# Toda segunda, de madrugada, remonta o site com as correções da imagem do PHP e do sistema dela
semanal="${SEMANAL:-/etc/cron.d/calendario-semanal}"
dokku docker-options:report "$app" | grep -qE 'build:.*--pull' || dokku docker-options:add "$app" build "--pull"
echo "30 3 * * 1 root PATH=/usr/local/bin:/usr/bin:/bin dokku ps:rebuild $app >/var/log/calendario-semanal.log 2>&1" > "$semanal"
chmod 644 "$semanal"
echo "Remontagem semanal ligada: às segundas, às 3h30 do servidor."

# Cópia diária do banco, com as fotos, guardada por 14 dias. Só troca a do dia se a nova saiu inteira.
copias="${COPIAS:-/var/backups/calendario}"
tarefa="${TAREFA:-/etc/cron.daily/calendario-copia}"
mkdir -p "$copias" && chmod 700 "$copias"
cat > "$tarefa" <<COPIA
#!/bin/bash
set -euo pipefail
export PATH=/usr/local/bin:/usr/bin:/bin
umask 077
nova=\$(mktemp "$copias/.nova.XXXXXX")
trap 'rm -f "\$nova"' EXIT
dokku postgres:export $banco > "\$nova"
[ -s "\$nova" ]
mv "\$nova" "$copias/\$(date +%F).dump"
find "$copias" -name '*.dump' -mtime +14 -delete
COPIA
chmod 755 "$tarefa"
"$tarefa" && echo "Cópia de segurança diária ligada, em $copias." || echo "ATENÇÃO: a cópia de segurança não funcionou. Rode $tarefa e veja o erro."

if dokku letsencrypt:enable "$app"; then
  echo "Pronto: https://$endereco"
  echo "Agora libere o seu e-mail para criar calendário:"
  echo "  dokku run $app php bin/console app:liberar SEU_EMAIL"
  echo "E, para entrar, peça o código na página e veja qual é com:"
  echo "  dokku run $app php bin/console app:codigo SEU_EMAIL"
else
  echo "A página está no ar em http://$endereco, mas o HTTPS não foi ligado."
  echo "Confira se o endereço aponta para este servidor, sem proxy, e se o Let's Encrypt tem um e-mail configurado."
  exit 1
fi
