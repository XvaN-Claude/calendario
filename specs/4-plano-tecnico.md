# Plano técnico

Um site instalável na Cloudflare, com banco de dados, fotos em armazenamento privado e uma rotina que envia os avisos. Este plano muda conforme as [decisões em aberto](6-decisoes-em-aberto.md).

## As partes

| Parte | O que faz | Como | Atende |
| --- | --- | --- | --- |
| Página | Capa, próximas festas, calendário e fichas | HTML, CSS e JavaScript simples | R13 a R22 |
| Área do dono | Cria o calendário, cadastra pessoas e convida | Mesma página, com permissão de dono | R01 a R12 |
| Servidor | Confere quem é a pessoa e o que ela pode ver | Cloudflare Workers | R03 a R06, R27 |
| Entrada | Login com o Google, opcional, ou código por e-mail | OpenID Connect do Google e um serviço de envio de e-mail, a escolher na T04 | R01, R30 |
| Banco | Guarda contas, calendários, pessoas e festas | Cloudflare D1 | R01 a R12 |
| Fotos | Guarda as imagens sem endereço público | Cloudflare R2 | R08, R27 |
| Instalação | Vira ícone e recebe notificação com a página fechada | Manifesto e service worker | R23 a R26 |
| Rotina de avisos | Procura as festas de hoje e de daqui a 7 dias | Agendador da Cloudflare e Web Push | R23, R24 |

## Escolhas já feitas

- **Fuso por calendário:** a rotina roda de hora em hora e envia quando são 9h no fuso de cada calendário.
- **iPhone:** o aviso exige iOS 16.4 ou mais novo e a página adicionada à tela inicial.
- **Sem senha própria:** quem não usa o Google recebe um código por e-mail, que vale por pouco tempo e uma vez só.
- **Senhas e chaves:** ficam no cofre da Cloudflare, nunca no repositório.

## Organização dos arquivos

```
specs/       regras, dados, plano, tarefas e decisões
site/        página e tela do dono (nasce na T01)
servidor/    acesso, cadastro e avisos (nasce na T03)
banco/       formato das tabelas, sem nenhum dado (nasce na T02)
exemplos/    grupo inventado para testes (nasce na T01)
testes/      um teste por critério de aceite (nasce na T01)
```

## Riscos

- **Vazamento entre calendários:** é a falha mais grave possível. Terá testes próprios, que tentam entrar no calendário errado.
- **Dados de terceiros e de crianças:** o dono cadastra outras pessoas. Antes de abrir ao público, é preciso ter aviso de privacidade, forma de remoção e revisão de alguém que entenda da LGPD.
- **Login do Google:** depende de um cadastro do produto no Google, com o endereço publicado e a página de privacidade.
- **Custo:** o plano grátis atende poucos grupos. Aberto ao público, precisa de limite de fotos e de calendários por conta.
- **Aviso que não chega:** a pessoa pode bloquear notificações ou trocar de celular. A tela de avisos terá um botão de teste.
