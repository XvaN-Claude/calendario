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

Toda segunda-feira, dois cuidados mantêm tudo atualizado:

- **Bibliotecas e PHP:** o GitHub abre um pull request com as versões novas e roda todos os testes. Aceite só quando a verificação "conferir" estiver aprovada.
- **Sistema da imagem:** o servidor remonta o site com as correções mais recentes. O resultado fica em `/var/log/calendario-semanal.log`, e para desligar basta apagar `/etc/cron.d/calendario-semanal`.

O PostgreSQL fica fora dessa rotina. Para receber as correções dele, faça uma cópia e troque só o último número, como em `dokku postgres:upgrade calendario-banco --image-version 17.12`. Nunca troque o primeiro número assim: de 17 para 18, os dados mudam de formato.

As mudanças no formato do banco são aplicadas antes de cada versão entrar no ar. Se a versão nova não responder, o Dokku mantém a anterior no ar.

## 7. Cópia de segurança

O script também liga uma cópia diária do banco, com as fotos, em `/var/backups/calendario`, guardada por 14 dias. Se você instalou antes de isso existir, rode o script de novo: ele mantém o que já há e liga a cópia.

Essas cópias ficam no mesmo servidor. Se ele se perder, elas se perdem junto. Por isso, ligue também a cópia de fora.

### Cópia fora do servidor

Serve qualquer armazenamento compatível com S3, como o R2 da Cloudflare. Crie um bucket fechado ao público, com uma regra que apague os arquivos depois de 14 dias, e uma chave que só leia e grave nesse bucket. Crie também uma senha de 20 ou mais letras e números e guarde-a fora do servidor: sem ela, a cópia não abre.

```bash
dokku postgres:backup-auth calendario-banco ID_DA_CHAVE CHAVE_SECRETA auto s3v4 https://ENDERECO_DO_ARMAZENAMENTO
dokku postgres:backup-set-encryption calendario-banco SENHA_DAS_COPIAS
dokku postgres:backup calendario-banco NOME_DO_BUCKET
dokku postgres:backup-schedule calendario-banco "30 6 * * *" NOME_DO_BUCKET
```

O terceiro comando faz uma cópia na hora, e o último agenda uma por dia, no horário do servidor. Ninguém é avisado se ela parar: uma vez por mês, veja se há uma cópia do dia no bucket.

Para abrir uma cópia, baixe o arquivo e rode os comandos abaixo. O banco fica no arquivo `export`, dentro da pasta `backup`:

```bash
gpg -o copia.tgz -d ARQUIVO_BAIXADO.tgz.gpg
tar xzf copia.tgz
```

### Voltar uma cópia

Com o calendário parado, troque o caminho pelo da cópia escolhida:

```bash
dokku ps:stop calendario
dokku postgres:import calendario-banco < /var/backups/calendario/2027-01-31.dump
dokku ps:start calendario
```
