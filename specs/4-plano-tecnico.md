# Plano técnico

Um site instalável em servidor próprio, publicado com o Dokku, com banco de dados e uma rotina que envia os avisos.

## As partes

| Parte | O que faz | Como | Atende |
| --- | --- | --- | --- |
| Propaganda | Apresenta o produto e abre os exemplos | Symfony (Twig), CSS e JavaScript simples | R32 |
| Página | Capa, próximas festas, calendário e fichas | HTML, CSS e JavaScript simples | R13 a R22 |
| Área do dono | Cria o calendário, cadastra pessoas e convida | Mesma página, com permissão de dono | R01 a R12 |
| Servidor | Confere quem é a pessoa e o que ela pode ver | Symfony 7.4, a versão de suporte longo, em um aplicativo do Dokku | R03 a R06, R27 |
| Entrada | Login com o Google, opcional, ou código por e-mail | OpenID Connect do Google e um serviço de envio de e-mail, a escolher na T04 | R01, R30 |
| Banco | Guarda contas, calendários, pessoas e festas | PostgreSQL, pelo plugin do Dokku | R01 a R12 |
| Fotos | Guarda as imagens sem endereço público | No próprio PostgreSQL, já reduzidas e sem a localização que o celular grava | R08, R27 |
| HTTPS | Protege o acesso; sem ele os avisos não funcionam | Let's Encrypt, pelo plugin do Dokku | R23 a R27 |
| Instalação | Vira ícone e recebe notificação com a página fechada | Manifesto e service worker | R23 a R26 |
| Rotina de avisos | Procura as festas de hoje e de daqui a 7 dias | Tarefa agendada do Dokku e Web Push | R23, R24 |

## Escolhas já feitas

- **Tecnologia:** Symfony no servidor, porque é o que o responsável conhece e consegue manter. A página segue com JavaScript simples; React só entra se uma tela pedir.
- **Publicação:** o servidor busca cada versão nova neste repositório e publica sozinho. Os passos estão em [PUBLICAR.md](../PUBLICAR.md).
- **Fuso por calendário:** a rotina roda de hora em hora e envia quando são 9h no fuso de cada calendário.
- **iPhone:** o aviso exige iOS 16.4 ou mais novo e a página adicionada à tela inicial.
- **Sem senha própria:** quem não usa o Google recebe um código por e-mail, que vale por pouco tempo e uma vez só.
- **Senhas e chaves:** ficam na configuração do Dokku, nunca no repositório. O endereço do servidor também não é escrito aqui.

## Organização dos arquivos

```
specs/          regras, dados, plano, tarefas e decisões
src/              acesso, cadastro e avisos, em Symfony
templates/        páginas montadas pelo servidor
public/           aparência e comportamento da página
public/exemplos/  grupos inventados
config/           configuração do Symfony, sem nenhum segredo
migrations/       formato das tabelas, sem nenhum dado (nasce na T02)
testes/           testes das regras
```
- **Fotos no banco:** uma cópia de segurança leva tudo junto, e apagar uma pessoa apaga a foto de verdade. Se um dia o volume pesar, muda-se para uma pasta.
- **Primeira entrada:** sem o envio de e-mail configurado, o responsável tira o código de entrada por um comando no servidor.

## Riscos

- **Link da loja:** algumas lojas bloqueiam a leitura automática. Nesse caso, a pessoa preenche à mão, e o produto não tenta contornar o bloqueio. O servidor só abre endereços públicos da internet, com limite de tempo e de tamanho, para um link não servir de porta para a rede interna.
- **Vazamento entre calendários:** é a falha mais grave possível. Terá testes próprios, que tentam entrar no calendário errado.
- **Dados de terceiros e de crianças:** o dono cadastra outras pessoas. Antes de abrir ao público, é preciso ter aviso de privacidade, forma de remoção e revisão de alguém que entenda da LGPD.
- **Servidor próprio:** atualização, cópia de segurança e espaço em disco são por nossa conta. A cópia precisa ficar fora do servidor.
- **Login do Google:** depende de um cadastro do produto no Google, com o endereço publicado e a página de privacidade.
- **Aviso que não chega:** a pessoa pode bloquear notificações ou trocar de celular. A tela de avisos terá um botão de teste.
