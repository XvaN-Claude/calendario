# Instruções para o Claude

- As regras ficam em `specs/`; leia as que o pedido afeta antes de mexer no código.
- Mude primeiro a regra, espere a aprovação e só então mude o código.
- Cuide da numeração: regras (R01), tarefas (T01) e mudanças (M001). Quem pede não precisa citar números; descubra qual regra é e confirme em palavras.
- Todo pedido vira uma linha em `MUDANCAS.md`, e a mensagem do commit começa com o número, como "M004: ...".
- Número nunca é reaproveitado: regra que sai fica marcada como "Retirada", com o número da mudança.
- Respeite os princípios de `specs/1-objetivo-e-principios.md`.
- Nunca grave nome, foto, data ou e-mail de pessoas reais em arquivo, exemplo, teste ou mensagem de commit. Use pessoas inventadas.
- Nunca grave senhas ou chaves no repositório, nem informação do servidor: IP, domínio, provedor ou usuário. Nos guias, use exemplos.
- O produto serve para qualquer grupo: não escreva textos que suponham uma família.
- Nunca use só a cor para passar informação.
- Todo acesso a um calendário passa por `src/Servico/Acesso.php`, e toda ação nova ganha um caso em `testes/fluxo.test.js` tentando mexer no calendário de outra pessoa.
- Ao terminar, confira os critérios de aceite e atualize a situação da regra, da tarefa e da mudança.
