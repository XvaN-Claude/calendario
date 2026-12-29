# Dados

Tudo o que identifica alguém fica no banco de dados, inclusive as fotos. O repositório guarda só o formato.

## O que o banco guarda

| Tabela | O que tem | Ligada a |
| --- | --- | --- |
| Contas | E-mail e nome de quem entra, e se usa o Google ou o código | |
| Liberados | E-mails que podem criar calendário na fase de teste | |
| Calendários | Nome, tipo, tema, fuso e link de convite | Conta de quem criou |
| Participantes | Quem tem conta e participa de cada calendário e com qual papel | Conta e calendário |
| Pessoas | Nome, foto, destaque na capa e código do convite pessoal | Calendário e, se houver, conta |
| Desejos | Nome, link, foto, preço com o dia em que foi visto, e quem escreveu | Festa e pessoa |
| Envolvidos | Quem faz parte da festa, e se é festejado ou ajuda | Festa e pessoa |
| Festas | Tipo, dia, mês, ano opcional, dia do cadastro, fim opcional, título e se está escondida | Calendário |
| Fotos da festa | Uma ou mais fotos daquela data | Festa |
| Histórico de fotos | Foto anterior, quem trocou e quando | Pessoa ou festa, e conta |
| Presentes | Ideia anotada só para si e se já foi comprado | Conta e pessoa |
| Compras | Desejo da lista já comprado, e por quem | Desejo e conta |
| Favoritos | Desde quando e até que data foi concluído | Festa e conta |
| Códigos de entrada | Código de uso único, embaralhado, com validade curta | E-mail |
| Mensagens do mês | Texto que o dono escreveu para cada mês | Calendário |
| Aparelhos | Endereço técnico para enviar o aviso | Calendário e, se houver, conta |
| Avisos enviados | O que já foi mandado, para não repetir | Festa e aparelho |

## Regras dos dados

- Um calendário pode ter vários donos. Quem é dono fica em Participantes, pelo papel.
- Toda consulta informa o calendário, e o servidor confere se a pessoa participa dele.
- As fotos não têm endereço público: passam sempre pelo servidor.
- O histórico guarda as fotos antigas até o dono apagar a foto, a pessoa ou o calendário.
- Foto de pessoa ou de desejo que deixou de ser usada é apagada na hora.
- O servidor nunca envia as compras a um envolvido na festa, nem a quem ele não sabe quem é.
- Festa escondida só é enviada pelo servidor a donos e envolvidos.
- Pessoa cadastrada não precisa ter conta. Em cada calendário, uma conta se liga a uma pessoa só.
- Apagar um calendário apaga tudo o que está ligado a ele.
- Ideias de presente só vão para o banco quando a pessoa está logada, e só ela lê. Sem login, ficam no aparelho.

## Exemplos e testes

Usam um grupo inventado, com nomes fictícios e desenhos no lugar de fotos.
