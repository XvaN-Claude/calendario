# Regras de negócio

Cada regra tem um número, o critério que diz quando está certa e a situação.

As situações são:

- **Pronta:** funciona e passou nos testes automáticos. Falta entrar no ar.
- **A fazer:** ainda não existe.
- **Concluída:** é uma regra do projeto, e já está valendo.
- **No ar:** funciona na versão publicada.
- **Retirada:** deixou de valer. O número não é usado de novo.

## Página inicial

### R32: A entrada do produto é uma propaganda

- **Está certo quando:** quem chega entende em poucos segundos o que é, por que usar isto e não uma agenda comum, e abre um exemplo com um toque
- **É curta:** mostra só o mais interessante, em poucas frases, e não a lista de regras
- **É honesta:** o que ainda não funciona aparece marcado como "Em breve"
- **Acompanha as regras:** quando uma regra muda o que o produto oferece, a propaganda muda junto
- **Situação:** No ar

## Conta e calendários

### R01: Qualquer pessoa cria um calendário

- **Está certo quando:** alguém que nunca usou cria a conta, dá um nome ao calendário e cadastra o primeiro aniversário sem ajuda
- **Situação:** No ar

### R33: O dono é quem cria o calendário

- **Está certo quando:** quem cria vira dono na hora, sem precisar pedir nem configurar nada, e só os donos veem as opções de cuidar daquele calendário
- **Vale por calendário:** a mesma pessoa pode ser dona de um e só participar de outro
- **Situação:** No ar

### R34: O dono pode compartilhar a permissão de dono

- **Está certo quando:** o dono manda o convite pessoal (R39) com a opção "para cuidar junto", a pessoa entra com a própria conta e passa a cuidar do calendário também
- **Exige login:** sem entrar na conta, ninguém é dono, mesmo tendo o link do calendário
- **Quem recebeu pode:** cadastrar pessoas, fotos e datas, e convidar o grupo
- **Só quem criou pode:** apagar o calendário e tirar outros donos
- **Situação:** Pronta

### R02: O calendário tem um tipo

- **Está certo quando:** o dono escolhe família, trabalho, amigos ou outro, e a escolha muda só a capa, os textos e as sugestões
- **Situação:** No ar

### R03: Uma conta pode ter vários calendários

- **Está certo quando:** a pessoa troca de um para outro, vendo quais são dela e de quais só participa
- **Situação:** No ar

### R04: Cada calendário é separado dos outros

- **Está certo quando:** quem participa de um calendário não consegue ver nem alterar nada de outro, mesmo mudando o endereço da página
- **Situação:** No ar

### R05: O dono convida por link

- **Está certo quando:** o link abre o calendário para qualquer pessoa que o tenha, sem conta, e trocar o link invalida o anterior
- **O link é secreto:** tem um código impossível de adivinhar e não aparece em buscadores
- **Quem abre o link já logado** passa a ver o calendário em "Meus calendários". Se o dono trocar o link, precisa receber o novo, a não ser que tenha entrado pelo convite pessoal (R39)
- **Situação:** No ar

### R06: O dono apaga o calendário

- **Está certo quando:** depois de confirmar, pessoas, fotos, datas e avisos deixam de existir no banco
- **Situação:** No ar

### R31: No começo, só cria calendário quem foi convidado

- **Está certo quando:** o responsável pelo produto libera um e-mail, e só quem foi liberado vê a opção de criar; os outros leem que o produto ainda está em teste
- **Para abrir a todos:** basta o responsável desligar esta regra, sem mexer em código
- **Situação:** No ar

### R30: A pessoa pode entrar com o Google

- **Está certo quando:** a tela oferece "Entrar com o Google" e "Receber código por e-mail", as duas levam à mesma conta quando o e-mail é o mesmo, e ninguém é obrigado a ter conta do Google
- **Do Google, só usamos:** nome e e-mail
- **Situação:** No ar

## Pessoas e festas

### R07: O dono cuida das pessoas pelo celular

- **Está certo quando:** ele inclui, corrige e remove alguém sem mexer em código, e a mudança aparece para todos
- **Situação:** No ar

### R08: Cada pessoa pode ter foto

- **Está certo quando:** o dono envia a foto e ajusta o enquadramento; sem foto, aparecem as iniciais
- **Situação:** No ar

### R09: A festa pode ser de vários tipos

- **Está certo quando:** o dono escolhe aniversário, casamento ou outra data com nome livre, como "tempo de casa"
- **Situação:** No ar

### R35: Cada festa pode ter uma ou mais fotos

- **Está certo quando:** o dono junta fotos que representem aquela data, como as do casamento, e elas aparecem ao abrir o dia
- **Sem foto da festa:** aparece a foto da pessoa
- **Situação:** A fazer

### R36: Quem está logado pode trocar as fotos

- **Está certo quando:** o dono cadastra as primeiras fotos, e depois qualquer participante com login troca a foto de uma pessoa ou de uma festa
- **Quem só tem o link:** vê as fotos, mas não troca
- **Só fotos:** nomes e datas continuam sendo cuidados pelo dono
- **Situação:** A fazer

### R37: Toda troca de foto pode ser desfeita

- **Está certo quando:** o dono vê o histórico, com quem trocou, quando e qual era a foto, e volta para qualquer uma delas com um toque
- **Só os donos veem o histórico**
- **Apagar é de verdade:** o dono pode apagar uma foto do histórico, e apagar a pessoa ou o calendário leva o histórico junto
- **Situação:** A fazer

### R38: O dono pode proibir a troca de fotos

- **Está certo quando:** o dono liga a proibição em uma festa ou no calendário inteiro, e a partir daí só os donos trocam fotos ali
- **É reversível:** o dono libera de novo quando quiser, e nada do histórico se perde
- **Situação:** A fazer

### R39: O convite pessoal liga a conta ao nome

- **Está certo quando:** o dono toca em "Convidar" no nome de alguém e manda o link; a pessoa abre, entra na conta e já está ligada ao próprio nome, sem escolher nada nem esperar aprovação
- **O próprio dono não precisa de convite:** toca em "Sou eu" no seu nome
- **Vale uma vez só:** depois de usado, o link não liga mais ninguém, e o dono pode cancelar ou desfazer a ligação
- **É diferente do link do calendário (R05):** aquele é para o grupo todo ver; este é de uma pessoa
- **Situação:** Pronta

### R40: Os envolvidos montam a lista de desejos da festa

- **Está certo quando:** cada festa tem a sua lista; só os envolvidos (R41), com login, escrevem, mudam e apagam desejos; e quem vê o calendário vê a lista ao abrir a festa
- **Quem não tem conta:** a lista é preenchida por outro envolvido, como o pai ou a mãe de uma criança
- **Situação:** Pronta

### R46: O desejo vem do link da loja ou é preenchido à mão

- **Está certo quando:** a pessoa cola o link de um produto, e a página traz sozinha o nome, a foto e o preço; ela confere e salva
- **Se a loja não informar algo, ou a pessoa preferir:** ela preenche o nome, a foto e o preço à mão. Só o nome é obrigatório
- **O preço traz o dia:** aparece como "R$ 120,00 em 29/12/2026", porque a loja pode mudar o valor depois
- **O link fica no desejo:** quem vai comprar toca e abre a loja
- **Situação:** Pronta, falta conferir com lojas reais

### R45: O grupo vê o que já foi comprado, e os envolvidos não

- **Está certo quando:** alguém marca um desejo da lista como comprado; quem não é envolvido na festa vê "Já comprado" naquele desejo, e nenhum envolvido vê, nem percebe diferença na lista
- **Para a surpresa não vazar:** só vê a marca quem está logado e ligado ao próprio nome (R39). Sem login, ou com uma conta que o calendário ainda não sabe de quem é, a marca não aparece
- **Quem comprou:** a marca não diz o nome, e só quem marcou pode desmarcar
- **As anotações pessoais (R22) continuam só de quem anotou**
- **Situação:** Pronta

### R41: Cada festa tem título, quem faz a festa e os envolvidos

- **Está certo quando:** ao criar a festa, o dono marca quem é festejado e, se quiser, mais alguém envolvido, inclusive ele mesmo
- **Festejado:** de quem é a festa. É uma pessoa no aniversário, e duas ou mais em um casamento. O rosto dele aparece no calendário
- **Envolvido:** todo festejado é envolvido. O dono pode juntar outros que ajudam, como o pai no aniversário do filho; eles cuidam da lista, mas a festa e os avisos continuam em nome do festejado
- **O título vem pronto:** como "Aniversário de Joãozinho", e o dono muda se quiser
- **Situação:** No ar

### R42: Pessoa e conta são coisas separadas

- **Está certo quando:** o dono cadastra todo mundo como pessoa, mesmo quem nunca vai entrar, e o convite pessoal (R39) liga uma conta a uma pessoa
- **Uma conta, uma pessoa:** em cada calendário, a conta representa só uma pessoa, e não existe troca de perfil. Quem cuida da festa de um filho entra como envolvido, sendo ele mesmo
- **Situação:** Pronta

### R44: O envolvido tira fotos do ar, mas não exclui

- **Está certo quando:** o envolvido com login tira uma foto da festa, e ela some da página na hora, para todos
- **Não é exclusão:** a foto vai para o histórico (R37), e o dono pode colocar de volta. Excluir de vez é só com o dono
- **Vale mesmo com a troca proibida (R38):** a proibição impede colocar foto nova, e não impede o envolvido de tirar
- **Situação:** A fazer

### R43: O envolvido pode esconder a festa

- **Está certo quando:** um envolvido com login esconde a festa, sem precisar explicar o motivo, e ela some para todos: do calendário, das próximas festas, da mensagem do mês e dos avisos
- **Continuam vendo:** os donos e os envolvidos com login, com a indicação escrita "Escondida"
- **Esconder não apaga:** um envolvido ou um dono pode mostrar de novo, com fotos e desejos como estavam. Apagar é só com o dono
- **Situação:** Pronta

### R10: A pessoa pode ficar sem data

- **Está certo quando:** ela aparece no grupo, fora do calendário, com o lembrete de que falta a data
- **Situação:** No ar

### R11: Com o ano, a página conta os anos

- **Está certo quando:** só o dia e o mês são obrigatórios; com o ano, a festa mostra a conta, como "faz 40 anos" ou "10 anos de casados"; sem o ano, diz só que é o aniversário, e nenhuma idade aparece
- **Situação:** No ar

### R12: O calendário pode ter datas comemorativas

- **Está certo quando:** o dono liga ou desliga datas como Dia das Mães e Dia dos Pais, e elas caem no dia certo de cada ano
- **Situação:** No ar

## Página do calendário

### R13: A capa apresenta o grupo

- **Está certo quando:** mostra o nome do calendário, o rosto das pessoas e, se o dono quiser, alguém em destaque
- **Situação:** No ar

### R14: O topo diz qual é a próxima festa

- **Está certo quando:** traz o nome e quantos dias faltam
- **Situação:** No ar

### R15: A página lista as próximas festas

- **Está certo quando:** aparecem as seis seguintes, da mais próxima para a mais distante
- **Situação:** No ar

### R16: O que está perto ganha destaque

- **Está certo quando:** com 7 dias ou menos, o cartão muda e diz "Hora do presente"; no dia, "Mande os parabéns"
- **Situação:** No ar

### R49: O favorito só sai da lista quando a pessoa conclui

- **Está certo quando:** cada festa tem um coração; quem toca nele marca como favorita, e ela entra em "Para não esquecer" uma semana antes, continua lá depois que o dia passa ("foi ontem", "foi há 3 dias") e só sai quando a pessoa toca em "Concluído"
- **Volta sozinha:** no ano seguinte, a festa favorita aparece de novo
- **Não cobra o que já passou:** uma festa marcada hoje só vale das próximas datas em diante
- **É de cada um:** ninguém vê os favoritos dos outros. Sem login, ficam no aparelho; com login, na conta, como na R22
- **O coração cheio ou vazio vem com texto para quem usa leitor de tela**
- **Situação:** No ar

### R17: O calendário abre no mês atual e anda por todos os anos

- **Está certo quando:** a página abre nas próximas festas e no mês em que estamos; setas levam ao mês anterior e ao seguinte, passando de um ano para o outro sem limite; e um toque volta para hoje
- **O ano inteiro também aparece:** um botão mostra os 12 meses de uma vez, e as setas passam a andar de ano em ano
- **Datas certas:** a semana começa no domingo, e os dias batem com o calendário oficial
- **Situação:** Pronta

### R47: O calendário é um só e se repete todo ano

- **Está certo quando:** o dono cadastra cada data uma vez, e ela aparece em todos os anos, no dia da semana certo, sem criar nem copiar calendário na virada
- **O nome não leva ano:** o calendário se chama, por exemplo, "Turma da Praça", e o ano é só o que está na tela
- **Situação:** No ar

### R48: A festa pode ter início e fim

- **Está certo quando:** com um fim informado, a festa aparece até essa data e depois para de aparecer e de avisar; os anos anteriores ficam como estavam, com as fotos
- **O início é a própria data da festa:** com o ano informado (R11), ela vale desde aquele ano. Sem o ano, vale desde o ano em que foi cadastrada, de janeiro a dezembro. Não existe outro campo para preencher
- **O fim é opcional:** sem fim, a festa se repete todo ano. Para ela voltar, basta o dono tirar o fim
- **Apagar é outra coisa:** serve para cadastro errado, e tira a festa de todos os anos
- **As pessoas ficam:** pôr fim em um casamento não mexe no aniversário de ninguém
- **Situação:** No ar

### R18: A foto fica no dia da festa

- **Está certo quando:** aniversário é foto redonda, os outros tipos são foto quadrada, e a legenda explica isso
- **Situação:** No ar

### R19: Festas no mesmo dia ficam juntas

- **Está certo quando:** o dia mostra "+1" ou "+2", e a ficha abre todas as pessoas
- **Situação:** No ar

### R20: Cada mês traz os nomes e, se o dono quiser, uma mensagem

- **Está certo quando:** todo nome do mês está escrito abaixo dos dias, e a mensagem só aparece se foi preenchida
- **Situação:** Os nomes, no ar. Falta a tela para o dono escrever a mensagem

### R21: Tocar em alguém abre a ficha

- **Está certo quando:** mostra foto, nome, tipo de festa, dia da semana e quantos dias faltam
- **Situação:** No ar

### R22: Cada participante anota ideias de presente

- **Está certo quando:** a anotação e a marca "Presente comprado" são de quem anotou, e ninguém mais vê
- **Sem login:** ficam só no aparelho, e somem se a pessoa trocar de celular ou limpar o navegador
- **Com login:** ficam no banco e aparecem em qualquer aparelho em que ela entrar
- **Ao entrar na conta:** o que estava no aparelho vai junto, sem apagar o que já havia na conta
- **Situação:** No ar

## Avisos

### R23: O aviso chega uma semana antes

- **Está certo quando:** a notificação chega 7 dias antes, às 9h do fuso do calendário, com a página fechada
- **Situação:** A fazer

### R24: Outro aviso chega no dia

- **Está certo quando:** chega às 9h, com todas as festas daquele dia em um aviso só por calendário
- **Situação:** A fazer

### R25: Cada um liga e desliga os seus avisos

- **Está certo quando:** a escolha vale por calendário e só para aquele aparelho
- **Situação:** A fazer

### R26: A página ensina a instalar

- **Está certo quando:** na primeira visita, mostra o passo a passo do Android ou do iPhone, conforme o aparelho
- **Situação:** A fazer

## Privacidade

### R27: Sem convite, nada aparece

- **Está certo quando:** quem não é do grupo, um buscador ou alguém com o endereço direto de uma foto não vê nenhum dado
- **Situação:** No ar

### R28: O projeto não guarda dados reais

- **Está certo quando:** uma verificação automática não encontra foto, dado pessoal nem endereço de servidor nos arquivos, e todo exemplo usa pessoas inventadas
- **Situação:** Concluída, com verificação automática a cada teste

### R29: Quem foi cadastrado pode pedir para sair

- **Está certo quando:** a página diz como pedir, e o dono remove a pessoa e a foto de uma vez
- **Situação:** Pronta

### R51: Uma cópia de segurança fica fora do servidor

- **Está certo quando:** todo dia, uma cópia do banco inteiro, com as fotos, vai para um lugar fora do servidor, e o responsável consegue recuperar tudo só com ela, mesmo que o servidor se perca
- **Ninguém mais lê:** a cópia sai do servidor já criptografada, para um lugar fechado ao público. A senha fica também com o responsável, fora do servidor, porque sem ela a cópia não serve para nada
- **Fica 14 dias:** o mesmo prazo das cópias do servidor, já dito na página de privacidade. Depois disso, some sozinha
- **É testada:** a recuperação é feita de verdade, em um banco separado, antes do primeiro calendário real
- **Situação:** No ar. A primeira cópia foi recuperada em um banco separado, com os mesmos registros
