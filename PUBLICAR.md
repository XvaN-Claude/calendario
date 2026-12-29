# Publicar no Dokku

O servidor busca o código neste repositório, que é público. Por isso não existe chave nem senha para guardar no GitHub.

Este passo a passo serve para qualquer pessoa que queira ter o produto no próprio servidor. Os endereços e e-mails são exemplos: troque pelos seus e nunca os grave no repositório.

## 1. Um servidor com Dokku

Se você já usa o Dokku, pule para o passo 2.

É preciso um servidor novo com Ubuntu ou Debian e pelo menos 1 GB de memória. Pegue a versão atual na [página oficial de instalação](https://dokku.com/docs/getting-started/installation/) e rode, trocando `VERSAO`:

```bash
wget -NP . https://dokku.com/install/VERSAO/bootstrap.sh
sudo DOKKU_TAG=VERSAO bash bootstrap.sh
```

## 2. Banco e HTTPS

Como administrador, instale os dois plugins, uma vez por servidor. O e-mail serve para o Let's Encrypt avisar de problemas no certificado:

```bash
dokku plugin:install https://github.com/dokku/dokku-postgres.git --name postgres
dokku plugin:install https://github.com/dokku/dokku-letsencrypt.git --name letsencrypt
dokku letsencrypt:set --global email SEU_EMAIL
dokku letsencrypt:cron-job --add
```

## 3. O endereço

Onde você cuida do seu domínio, crie um registro do tipo A com o endereço escolhido e o IP do servidor. Na Cloudflare, deixe **sem proxy** (só DNS, com a nuvem cinza). Assim o Let's Encrypt fala direto com o servidor.

## 4. Instalar o calendário

Como administrador, troque `calendario.exemplo.com` pelo endereço escolhido:

```bash
curl -fsSLO https://raw.githubusercontent.com/XvaN-Claude/calendario/main/docker/instalar-no-dokku.sh
bash instalar-no-dokku.sh calendario.exemplo.com
```

O [script](docker/instalar-no-dokku.sh) cria o aplicativo `calendario` e o banco `calendario-banco`, publica a página, liga o HTTPS e agenda a publicação automática. Ele não mexe nos outros aplicativos e pode ser rodado de novo.

## 5. A primeira entrada

Só cria calendário quem foi liberado. Libere o seu e-mail:

```bash
dokku run calendario php bin/console app:liberar SEU_EMAIL
```

Enquanto o envio de e-mail não estiver configurado, o código de entrada sai por este comando. Peça a entrada na página, rode o comando e digite o código:

```bash
dokku run calendario php bin/console app:codigo SEU_EMAIL
```

Para o código chegar sozinho por e-mail, informe os dados de envio do seu provedor. Se a senha tiver símbolos, troque cada um pelo código de URL, como `%40` no lugar de `@`:

```bash
dokku config:set calendario EMAIL_REMETENTE=SEU_REMETENTE MAILER_DSN='smtps://USUARIO:SENHA@SERVIDOR:465'
```

### Entrar com o Google

1. No [Google Cloud](https://console.cloud.google.com/auth/clients), crie um projeto e preencha a apresentação do produto: nome, e-mail de suporte e público "Externo".
2. Crie um cliente do tipo "Aplicativo da Web". Em "URIs de redirecionamento autorizados", coloque `https://calendario.exemplo.com/entrar/google/volta`, com o seu endereço.
3. No servidor, rode o comando abaixo e digite o ID e a chave que o Google mostrou:

```bash
curl -fsSLO https://raw.githubusercontent.com/XvaN-Claude/calendario/main/docker/ligar-google.sh
bash ligar-google.sh
```

O produto pede só o e-mail, então o Google não exige análise. Para mostrar um contato na página de privacidade: `dokku config:set calendario EMAIL_CONTATO=SEU_EMAIL_PUBLICO`.

Quando quiser abrir a criação para todos: `dokku config:set calendario CRIACAO_ABERTA=1`.

## 6. Daí em diante

A cada 5 minutos, o servidor confere este repositório e só publica quando algo mudou. O resultado da última conferência fica em `/var/log/calendario-publicar.log`. Para publicar na hora, rode o script de novo. Para desligar, apague `/etc/cron.d/calendario`.

As mudanças no formato do banco são aplicadas antes de cada versão entrar no ar. Se a versão nova não responder, o Dokku mantém a anterior no ar.

## 7. Cópia de segurança

O script também liga uma cópia diária do banco, com as fotos, em `/var/backups/calendario`, guardada por 14 dias. Se você instalou antes de isso existir, rode o script de novo: ele mantém o que já há e liga a cópia.

Essas cópias ficam no mesmo servidor. Se ele se perder, elas se perdem junto. Leve uma para outro lugar de tempos em tempos.

Para voltar uma cópia, com o calendário parado:

```bash
dokku ps:stop calendario
dokku postgres:import calendario-banco < /var/backups/calendario/2027-01-31.dump
dokku ps:start calendario
```
