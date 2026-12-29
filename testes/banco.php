<?php

// Confere o banco com um grupo inventado. Tudo é desfeito no fim.

use App\Entity\{Calendario, CodigoDeEntrada, Conta, Favorito, Festa, Foto, MensagemDoMes, Papel, Participante, Pessoa, Presente, TipoCalendario, TipoFesta};
use App\Kernel;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

require dirname(__DIR__).'/vendor/autoload.php';

$kernel = new Kernel('test', true);
$kernel->boot();
$em = $kernel->getContainer()->get('doctrine')->getManager();
$db = $em->getConnection();
$db->beginTransaction();

function confere(bool $ok, string $o_que): void
{
    if (!$ok) {
        throw new RuntimeException("Falhou: $o_que");
    }
    echo "ok: $o_que\n";
}
function recusa(callable $f, string $o_que): void
{
    try {
        $f();
    } catch (DomainException) {
        confere(true, $o_que);

        return;
    }
    confere(false, $o_que);
}
$email = static fn (string $nome) => $nome.'-teste-do-banco'.'@'.'exemplo.invalid';
$total = static fn (string $tabela) => (int) $db->fetchOne("SELECT count(*) FROM $tabela");
$tabelas = ['calendario', 'participante', 'pessoa', 'foto', 'festa', 'envolvido', 'mensagem_do_mes', 'presente', 'favorito'];
$antes = array_map($total, $tabelas);

try {
    $dona = new Conta($email(' Lia'));
    confere($dona->email === $email('lia'), 'R30: o e-mail é guardado sempre igual, para não criar duas contas');

    $grupo = new Calendario($dona, 'Turma Inventada', TipoCalendario::Amigos);
    $outro = new Calendario($dona, 'Outra Turma', TipoCalendario::Trabalho);
    [$ana, $beto, $caio] = [new Pessoa($grupo, 'Ana Inventada'), new Pessoa($grupo, 'Beto Inventado'), new Pessoa($outro, 'Caio Inventado')];
    $ana->foto = new Foto($grupo, 'imagem');
    $aniversario = new Festa($grupo, [$ana], 29, 2, ajudantes: [$beto]);
    $casamento = new Festa($grupo, [$ana, $beto], 10, 5, 2015, TipoFesta::Casamento);
    foreach ([
        $dona, $grupo, $outro, $ana->foto, $ana, $beto, $caio, $aniversario, $casamento,
        new Participante($grupo, $dona, Papel::Dono),
        new Festa($outro, [$caio], 1, 3, tipo: TipoFesta::Outra, titulo: 'Tempo de casa'),
        new MensagemDoMes($grupo, 5, 'Mês de festa!'),
        new Presente($dona, $ana),
        new Favorito($dona, $aniversario, new DateTimeImmutable('today')),
    ] as $x) {
        $em->persist($x);
    }
    $em->flush();
    confere($total('festa') === $antes[4] + 3, 'R09 e R11: grava aniversário sem ano, casamento e outra data');
    confere([$ana] === $aniversario->festejados() && [$beto] === $aniversario->ajudantes(), 'R41: separa quem é festejado de quem ajuda');
    confere('Casamento de Ana Inventada e Beto Inventado' === $casamento->nome() && 2015 === $casamento->desde(), 'R41 e R48: o título vem pronto, e a festa vale desde o ano dela');
    confere((int) date('Y') === $aniversario->desde(), 'R48: sem o ano, vale desde o ano do cadastro');

    $casamento->mudar([$beto], 11, 5, 2015, TipoFesta::Casamento, null, new DateTimeImmutable('2020-01-01'), [$ana]);
    $em->flush();
    confere([$beto] === $casamento->festejados() && [$ana] === $casamento->ajudantes(), 'R41: troca os envolvidos sem duplicar ninguém');

    recusa(fn () => new Festa($grupo, [$ana], 31, 4), 'R11: recusa um dia que não existe');
    recusa(fn () => new Festa($grupo, [$ana, $caio], 10, 5), 'R04: recusa festa com alguém de outro calendário');
    recusa(fn () => new Festa($grupo, [$ana], 10, 5, tipo: TipoFesta::Outra), 'R09: outra data precisa de um nome');
    recusa(fn () => new Festa($grupo, [$ana], 10, 5, 2015, fim: new DateTimeImmutable('2014-01-01')), 'R48: o fim não pode ser antes do início');

    $codigo = new CodigoDeEntrada($email('lia'));
    $certo = $codigo->sortear();
    for ($i = 0; $i < CodigoDeEntrada::TENTATIVAS; ++$i) {
        $codigo->confere('errado');
    }
    confere(!$codigo->confere($certo), 'R01: depois de cinco erros, nem o código certo entra');

    $antigo = $grupo->convite();
    $grupo->trocarConvite();
    $em->flush();
    confere($antigo !== $grupo->convite() && 43 === strlen($antigo), 'R05: trocar o link invalida o anterior');

    $db->executeStatement('DELETE FROM calendario WHERE id = ?', [$grupo->id->toRfc4122()]);
    $depois = array_map($total, $tabelas);
    confere($depois === [$antes[0] + 1, $antes[1], $antes[2] + 1, $antes[3], $antes[4] + 1, $antes[5] + 1, $antes[6], $antes[7], $antes[8]], 'R06: apagar o calendário apaga tudo o que é dele, com as fotos, e só dele');

    $em->clear();
    $em->persist(new Conta($email('LIA')));
    try {
        $em->flush();
        confere(false, 'R30: o mesmo e-mail não cria outra conta');
    } catch (UniqueConstraintViolationException) {
        confere(true, 'R30: o mesmo e-mail não cria outra conta');
    }
} finally {
    $db->rollBack();
}
