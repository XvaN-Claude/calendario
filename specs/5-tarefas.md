# Tarefas

Cada tarefa cita as regras que atende e só é marcada quando os critérios de aceite passam. O código começa depois que as regras forem aprovadas.

## 1. Base genérica

- [x] T01: página do calendário para qualquer grupo, com um grupo inventado de exemplo (R10, R13 a R22)
- [x] T02: formato do banco de dados (R01 a R12)
- [x] T03: verificação automática contra dados pessoais no repositório (R28)

- [x] T20: página inicial de propaganda (R32)
- [x] T23: base em Symfony, entregando a propaganda e os exemplos (R32)

## 2. Cada um cria o seu

- [x] T27: tabelas para envolvidos, presentes, favoritos e fotos. As de desejos, compras e histórico nascem com cada parte (R22, R41, R49)
- [x] T04: conta e entrada, com código por e-mail (R01, R30)
- [x] T17: entrar com o Google (R30)
- [x] T18, responsável: cadastrar o produto no Google e guardar a chave na configuração do Dokku (R30)
- [x] T19: liberar quem pode criar calendário (R31)
- [x] T05: criar, trocar e apagar calendário (R01 a R03, R06, R33)
- [x] T30: compartilhar a permissão de dono (R34)
- [x] T06: cadastro de pessoas, festas e fotos (R07 a R12, R41, R47, R48)
- [ ] T31: várias fotos por festa (R35)
- [x] T33: esconder a festa (R43)
- [x] T34: andar por mês e por ano (R17)
- [x] T24: ideias de presente e "comprado" na conta de quem está logado (R22)
- [x] T32: a marca de comprado que o grupo vê, menos os envolvidos (R45)
- [ ] T25: troca de fotos por quem está logado, com histórico e proibição (R36 a R38, R44)
- [x] T29: favoritos e "Para não esquecer" (R49)
- [x] T07: convite e participação (R05)
- [x] T26: convite pessoal e lista de desejos (R39 a R42)
- [x] T28: desejo a partir do link da loja (R46)
- [ ] T35: conferir o link com lojas reais (R46)
- [x] T08: testes de separação entre calendários (R04, R27)
- [x] T09: pedido de remoção e aviso de privacidade (R29)

## 3. Avisos

- [ ] T10: página instalável, com o passo a passo de cada aparelho (R26)
- [ ] T11: ligar, desligar e testar o aviso (R25)
- [ ] T12: rotina de avisos, uma semana antes e no dia (R23, R24)

## 4. Publicar

- [x] T21, responsável: escolher o endereço e rodar no servidor os comandos de PUBLICAR.md
- [x] T13: publicar no Dokku, com HTTPS, em um endereço de teste
- [x] T22: cópia de segurança diária do banco e das fotos, no servidor
- [x] T36: levar a cópia de segurança para fora do servidor, criptografada, e testar a recuperação (R51)
- [x] T38: ambiente Docker com PHP 8.5 para abrir o site e rodar todos os testes no computador (plano técnico)
- [ ] T39: PHP 8.5 no ar, com os pacotes na última correção (plano técnico)
- [ ] T40: rotina semanal que atualiza as bibliotecas, confere com os testes e remonta o site (plano técnico)
- [ ] T14: criar o primeiro calendário real pela tela do dono, sem passar pelo repositório
- [ ] T15: testar em um Android e em um iPhone reais (R23 a R26)
- [ ] T16: abrir para todos, desligando a R31
