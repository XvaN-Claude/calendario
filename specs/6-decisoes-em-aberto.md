# Decisões em aberto

Nenhuma impede começar o código.

- [x] **Quem pode criar calendário?** No começo, só quem for convidado; depois abre para todos (M005).
- [x] **Como o dono entra?** Com o Google, se quiser, ou com um código por e-mail (M004).
- [x] **O participante precisa de conta?** Para ver e receber avisos, não: basta o link (M006). Algumas ações vão pedir login; ver as ideias abaixo.
- [ ] Qual é o nome do produto?
- [x] **O dono pode ter ajuda para cuidar do calendário?** Sim, compartilhando a permissão de dono com quem tem conta (M016).
- [x] **Quem recebeu a permissão de dono pode apagar o calendário e tirar outros donos?** Não, só quem criou (M016).
- [x] **Quem não tem conta, como uma criança, pode ter lista de desejos?** Sim, outro envolvido na festa preenche (M021).
- [x] **Uma conta pode responder por duas pessoas, trocando de perfil?** Não, uma conta é uma pessoa só (M021).
- [x] **O grupo vê que alguém já comprou o presente?** Sim, menos os envolvidos na festa (M024).
- [x] **O que acontece com uma festa quando a vida muda, como em uma separação?** O dono informa o fim: o futuro some e o passado fica (M027 e M028).
- [ ] O aniversário de quem faleceu pode ficar como lembrança, com "Em memória", sem contagem nem aviso de presente?
- [ ] Como é a capa de cada tipo? Proposta na demonstração: árvore para família, prédio para trabalho e balões para amigos.
- [x] Onde o produto fica hospedado? Em servidor próprio, com Dokku (M009).
- [ ] Será sempre grátis?
- [x] **Onde ficam as cópias de fora do servidor?** No R2 da Cloudflare, pelo envio criptografado que o plugin de banco do Dokku já tem. Serve qualquer armazenamento compatível com S3 (M041).
- [x] **Como o responsável fica sabendo se a cópia parar?** Conferindo à mão uma vez por mês, até o envio de e-mail estar configurado (M041).
- [x] **O que fazer, ao voltar uma cópia, com o que foi apagado depois dela?** O responsável avisa os donos, que apagam de novo (M041).
- [x] O repositório será público ou privado? **Público**, porque não guarda dado pessoal.

## Ideias para depois

Ainda não são regras. Servem para o projeto não fechar portas.

- Quem entra com a sua conta ganha mais opções do que quem só abre o link.
- Quando a página der erro, o responsável recebe um e-mail, e uma rotina diária lê esses avisos e prepara a correção para ele aprovar.
