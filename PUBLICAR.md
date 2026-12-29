# Publicar no Dokku

O servidor busca o código neste repositório, que é público. Por isso não existe chave nem senha para guardar no GitHub.

## Uma vez só, no servidor

Troque `calendario.exemplo.com` pelo endereço escolhido, que já precisa apontar para o servidor.

```bash
dokku apps:create calendario
dokku domains:set calendario calendario.exemplo.com
dokku config:set --no-restart calendario APP_SECRET=$(openssl rand -hex 32)
dokku git:sync --build calendario https://github.com/XvaN-Claude/calendario.git main
```

Com a página abrindo, ligue o HTTPS. É preciso ter o plugin do Let's Encrypt e um e-mail configurado nele:

```bash
dokku letsencrypt:enable calendario
```

## Publicar sozinho a cada mudança

Este agendamento, criado como administrador do servidor, olha o repositório a cada 5 minutos e só publica quando algo mudou:

```bash
echo '*/5 * * * * root PATH=/usr/local/bin:/usr/bin:/bin dokku git:sync --build-if-changes calendario https://github.com/XvaN-Claude/calendario.git main >/dev/null 2>&1' > /etc/cron.d/calendario
```

Se a versão nova não responder, o Dokku mantém a anterior no ar.

## O que ainda não faz parte

O banco (PostgreSQL) entra na T02, com os comandos anotados aqui.
