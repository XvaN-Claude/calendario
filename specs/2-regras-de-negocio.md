# Regras de negócio

Cada regra tem um número, o critério que diz quando está certa e a situação.

As situações são:

- **Testada no protótipo:** já funcionou em uma versão de teste, com um calendário só. Falta refazer para servir a qualquer grupo.
- **A fazer:** ainda não existe.
- **No ar:** funciona na versão publicada.
- **Retirada:** deixou de valer. O número não é usado de novo.

## Conta e calendários

### R01: Qualquer pessoa cria um calendário

- **Está certo quando:** alguém que nunca usou cria a conta, dá um nome ao calendário e cadastra o primeiro aniversário sem ajuda
- **Situação:** A fazer

### R02: O calendário tem um tipo

- **Está certo quando:** o dono escolhe família, trabalho, amigos ou outro, e a escolha muda só a capa, os textos e as sugestões
- **Situação:** A fazer

### R03: Uma conta pode ter vários calendários

- **Está certo quando:** a pessoa troca de um para outro, vendo quais são dela e de quais só participa
- **Situação:** A fazer

### R04: Cada calendário é separado dos outros

- **Está certo quando:** quem participa de um calendário não consegue ver nem alterar nada de outro, mesmo mudando o endereço da página
- **Situação:** A fazer

### R05: O dono convida por link

- **Está certo quando:** o link abre o calendário para qualquer pessoa que o tenha, sem conta, e trocar o link invalida o anterior
- **O link é secreto:** tem um código impossível de adivinhar e não aparece em buscadores
- **Situação:** A fazer

### R06: O dono apaga o calendário

- **Está certo quando:** depois de confirmar, pessoas, fotos, datas e avisos deixam de existir no banco
- **Situação:** A fazer

### R31: No começo, só cria calendário quem foi convidado

- **Está certo quando:** o responsável pelo produto libera um e-mail, e só quem foi liberado vê a opção de criar; os outros leem que o produto ainda está em teste
- **Para abrir a todos:** basta o responsável desligar esta regra, sem mexer em código
- **Situação:** A fazer

### R30: A pessoa pode entrar com o Google

- **Está certo quando:** a tela oferece "Entrar com o Google" e "Receber código por e-mail", as duas levam à mesma conta quando o e-mail é o mesmo, e ninguém é obrigado a ter conta do Google
- **Do Google, só usamos:** nome e e-mail
- **Situação:** A fazer

## Pessoas e festas

### R07: O dono cuida das pessoas pelo celular

- **Está certo quando:** ele inclui, corrige e remove alguém sem mexer em código, e a mudança aparece para todos
- **Situação:** A fazer

### R08: Cada pessoa pode ter foto

- **Está certo quando:** o dono envia a foto e ajusta o enquadramento; sem foto, aparecem as iniciais
- **Situação:** A fazer

### R09: A festa pode ser de vários tipos

- **Está certo quando:** o dono escolhe aniversário, casamento ou outra data com nome livre, como "tempo de casa"
- **Situação:** A fazer

### R10: A pessoa pode ficar sem data

- **Está certo quando:** ela aparece no grupo, fora do calendário, com o lembrete de que falta a data
- **Situação:** Testada no protótipo

### R11: O ano de nascimento é opcional

- **Está certo quando:** só o dia e o mês são obrigatórios, e a idade não aparece se o ano não foi informado
- **Situação:** A fazer

### R12: O calendário pode ter datas comemorativas

- **Está certo quando:** o dono liga ou desliga datas como Dia das Mães e Dia dos Pais, e elas caem no dia certo de cada ano
- **Situação:** A fazer

## Página do calendário

### R13: A capa apresenta o grupo

- **Está certo quando:** mostra o nome do calendário, o rosto das pessoas e, se o dono quiser, alguém em destaque
- **Situação:** Testada no protótipo

### R14: O topo diz qual é a próxima festa

- **Está certo quando:** traz o nome e quantos dias faltam
- **Situação:** Testada no protótipo

### R15: A página lista as próximas festas

- **Está certo quando:** aparecem as seis seguintes, da mais próxima para a mais distante
- **Situação:** Testada no protótipo

### R16: O que está perto ganha destaque

- **Está certo quando:** com 7 dias ou menos, o cartão muda e diz "Hora do presente"; no dia, "Mande os parabéns"
- **Situação:** Testada no protótipo

### R17: O calendário mostra os 12 meses do ano

- **Está certo quando:** a semana começa no domingo, os dias batem com o calendário oficial e, em 1º de janeiro, o ano novo aparece sozinho
- **Situação:** A fazer

### R18: A foto fica no dia da festa

- **Está certo quando:** aniversário é foto redonda, os outros tipos são foto quadrada, e a legenda explica isso
- **Situação:** Testada no protótipo

### R19: Festas no mesmo dia ficam juntas

- **Está certo quando:** o dia mostra "+1" ou "+2", e a ficha abre todas as pessoas
- **Situação:** Testada no protótipo

### R20: Cada mês traz os nomes e, se o dono quiser, uma mensagem

- **Está certo quando:** todo nome do mês está escrito abaixo dos dias, e a mensagem só aparece se foi preenchida
- **Situação:** A fazer

### R21: Tocar em alguém abre a ficha

- **Está certo quando:** mostra foto, nome, tipo de festa, dia da semana e quantos dias faltam
- **Situação:** Testada no protótipo

### R22: Cada participante anota ideias de presente

- **Está certo quando:** a anotação e a marca "Presente comprado" são de uma pessoa só e ficam no aparelho de quem anotou
- **Situação:** A fazer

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
- **Situação:** A fazer

### R28: O projeto não guarda dados reais

- **Está certo quando:** uma verificação automática não encontra foto nem dado pessoal nos arquivos, e todo exemplo usa pessoas inventadas
- **Situação:** A fazer

### R29: Quem foi cadastrado pode pedir para sair

- **Está certo quando:** a página diz como pedir, e o dono remove a pessoa e a foto de uma vez
- **Situação:** A fazer
