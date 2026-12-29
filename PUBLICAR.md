# Publicar no Dokku

O servidor busca o código neste repositório, que é público. Por isso não existe chave nem senha para guardar no GitHub.

## 1. O endereço

Na Cloudflare, crie um registro do tipo A com o endereço escolhido e o IP do servidor, **sem proxy** (só DNS, com a nuvem cinza). Assim o Let's Encrypt fala direto com o servidor.

## 2. Uma vez só, no servidor

Como administrador, troque `calendario.exemplo.com` pelo endereço escolhido:

```bash
curl -fsSLO https://raw.githubusercontent.com/XvaN-Claude/calendario/main/docker/instalar-no-dokku.sh
bash instalar-no-dokku.sh calendario.exemplo.com
```

O [script](docker/instalar-no-dokku.sh) cria o aplicativo `calendario`, publica a página, liga o HTTPS e agenda a publicação automática. Ele não mexe nos outros aplicativos e pode ser rodado de novo. É preciso ter o plugin do Let's Encrypt, com um e-mail configurado.

## 3. Daí em diante

A cada 5 minutos, o servidor confere este repositório e só publica quando algo mudou. Para desligar, apague `/etc/cron.d/calendario`.

Se a versão nova não responder, o Dokku mantém a anterior no ar.

## O que ainda não faz parte

O banco (PostgreSQL) entra na T02, com os comandos anotados aqui.
