# Calendário de aniversários

Página em que qualquer pessoa cria o calendário do seu grupo, seja família, trabalho ou amigos, e todos recebem um aviso uma semana antes e no dia.

**Situação:** já dá para entrar, criar um calendário, cadastrar pessoas com foto, mandar o link e marcar favoritos. Também já há convite pessoal, lista de desejos e presente marcado sem estragar a surpresa. Faltam os avisos no celular, a troca de fotos pelo grupo e a entrada com o Google.

## Onde está cada coisa

| Quero ver | Arquivo |
| --- | --- |
| Para que serve e o que nunca muda | [Objetivo e princípios](specs/1-objetivo-e-principios.md) |
| O que o produto faz, regra por regra | [Regras de negócio](specs/2-regras-de-negocio.md) |
| O que fica no banco de dados | [Dados](specs/3-dados.md) |
| Como funciona por dentro | [Plano técnico](specs/4-plano-tecnico.md) |
| O que falta fazer | [Tarefas](specs/5-tarefas.md) |
| O que ainda precisa ser decidido | [Decisões em aberto](specs/6-decisoes-em-aberto.md) |
| O código da página | [src](src), [templates](templates) e [public](public) |
| Como publicar no servidor | [PUBLICAR.md](PUBLICAR.md) |
| O que já mudou e quando | [Mudanças](MUDANCAS.md) |

## Como mudar alguma coisa

A regra muda primeiro, o código depois.

1. Peça a mudança com as suas palavras, sem se preocupar com números.
2. O Claude dá um número à mudança, atualiza a regra e o critério de aceite em `specs/` e diz o que mais é afetado.
3. O responsável pelo projeto aprova.
4. O código muda, e cada critério de aceite é conferido.
5. A situação da regra, da tarefa e da mudança é atualizada.

## Dados pessoais

Este repositório não guarda nome, foto nem data de pessoas reais. Tudo isso fica no banco de dados. Exemplos e testes usam pessoas inventadas.

## Ver no computador

Com PHP 8.2 ou mais novo, Composer e Node.js instalados: `composer install`, um PostgreSQL em `DATABASE_URL` (no arquivo `.env.local`), `php bin/console doctrine:migrations:migrate`, depois `npm run ver` e abra `http://localhost:8000`. Para rodar os testes, `npm test`.
