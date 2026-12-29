<?php

// Confere o banco com um grupo inventado. Tudo é desfeito no fim.

use App\Entity\{Aparelho, AvisoEnviado, Calendario, Conta, Festa, MensagemDoMes, Papel, Participante, Pessoa, TipoAviso, TipoCalendario, TipoFesta};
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
$email = static fn (string $nome) => $nome.'@'.'exemplo.invalid';
$total = static fn (string $tabela) => (int) $db->fetchOne("SELECT count(*) FROM $tabela");
$tabelas = ['calendario', 'participante', 'pessoa', 'festa', 'mensagem_do_mes', 'aparelho', 'aviso_enviado'];
$antes = array_map($total, $tabelas);

try {
    $dona = new Conta($email(' Lia'), 'Lia Inventada');
    confere($dona->email === $email('lia'), 'R30: o e-mail é guardado sempre igual, para não criar duas contas');

    $grupo = new Calendario($dona, 'Turma Inventada', TipoCalendario::Amigos);
    $outro = new Calendario($dona, 'Outra Turma', TipoCalendario::Trabalho);
    $ana = new Pessoa($grupo, 'Ana Inventada');
    $beto = new Pessoa($grupo, 'Beto Inventado');
    $caio = new Pessoa($outro, 'Caio Inventado');
    $aniversario = new Festa($ana, 29, 2);
    $aparelho = new Aparelho($grupo, 'https://aviso.invalid/1', 'chave', 'segredo');
    foreach ([
        $dona, $grupo, $outro, $ana, $beto, $caio, $aniversario, $aparelho,
        new Participante($grupo, $dona, Papel::Dono),
        new Festa($ana, 10, 5, 2015, TipoFesta::Casamento, $beto),
        new Festa($caio, 1, 3, tipo: TipoFesta::Outra, titulo: 'Tempo de casa'),
        new MensagemDoMes($grupo, 5, 'Mês de festa!'),
        new AvisoEnviado($aniversario, $aparelho, TipoAviso::NoDia, 2027),
    ] as $x) {
        $em->persist($x);
    }
    $em->flush();
    confere($total('festa') === $antes[3] + 3, 'R09 e R11: grava aniversário sem ano, casamento e outra data');

    recusa(fn () => new Festa($ana, 31, 4), 'R11: recusa um dia que não existe');
    recusa(fn () => new Festa($ana, 10, 5, tipo: TipoFesta::Casamento, par: $caio), 'R04: recusa festa com alguém de outro calendário');
    recusa(fn () => new Festa($ana, 10, 5, tipo: TipoFesta::Outra), 'R09: outra data precisa de um nome');

    $antigo = $grupo->convite();
    $grupo->trocarConvite();
    $em->flush();
    confere($antigo !== $grupo->convite() && 43 === strlen($antigo), 'R05: trocar o link invalida o anterior');
    confere(false === $db->fetchOne('SELECT id FROM calendario WHERE convite = ?', [$antigo]), 'R05: o link antigo não abre mais nada');

    $db->executeStatement('DELETE FROM calendario WHERE id = ?', [$grupo->id->toRfc4122()]);
    $depois = array_map($total, $tabelas);
    confere($depois === [$antes[0] + 1, $antes[1], $antes[2] + 1, $antes[3] + 1, $antes[4], $antes[5], $antes[6]], 'R06: apagar o calendário apaga tudo o que é dele, e só dele');

    $em->clear();
    $em->persist(new Conta($email('LIA'), 'Lia de novo'));
    try {
        $em->flush();
        confere(false, 'R30: o mesmo e-mail não cria outra conta');
    } catch (UniqueConstraintViolationException) {
        confere(true, 'R30: o mesmo e-mail não cria outra conta');
    }
} finally {
    $db->rollBack();
}
