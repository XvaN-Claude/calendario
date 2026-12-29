<?php

namespace App\Servico;

use App\Entity\Calendario;
use App\Entity\Foto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Recebe a foto, reduz e regrava: sai sem localização nem dados do celular (R08). */
final class Fotos
{
    private const LADO = 640;

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function receber(Calendario $calendario, UploadedFile $arquivo): Foto
    {
        return $this->nova($calendario, $arquivo->isValid() ? file_get_contents($arquivo->getPathname()) : '');
    }

    public function nova(Calendario $calendario, string $dados): Foto
    {
        return new Foto($calendario, $this->reduzir($dados));
    }

    /** Apaga as fotos que ninguém usa mais: apagar é apagar de verdade. */
    public function limpar(Calendario $calendario): void
    {
        $this->em->getConnection()->executeStatement('DELETE FROM foto WHERE calendario_id = :c
            AND id NOT IN (SELECT foto_id FROM pessoa WHERE foto_id IS NOT NULL)
            AND id NOT IN (SELECT foto_id FROM desejo WHERE foto_id IS NOT NULL)', ['c' => $calendario->id->toRfc4122()]);
    }

    public function reduzir(string $dados): string
    {
        $medidas = $dados ? @getimagesizefromstring($dados) : false;
        if (!$medidas || !\in_array($medidas[2], [\IMAGETYPE_JPEG, \IMAGETYPE_PNG, \IMAGETYPE_WEBP], true)) {
            throw new \DomainException('Não deu para ler essa foto. Use uma imagem JPG, PNG ou WebP.');
        }
        [$l, $a] = $medidas;
        if ($l * $a > 25_000_000) {
            throw new \DomainException('Essa foto é grande demais. Escolha uma menor.');
        }
        $origem = @imagecreatefromstring($dados);
        if (!$origem) {
            throw new \DomainException('Não deu para ler essa foto. Escolha outra.');
        }
        $corte = min($l, $a);
        $lado = min(self::LADO, $corte);
        $final = imagecreatetruecolor($lado, $lado);
        imagefill($final, 0, 0, imagecolorallocate($final, 255, 255, 255));
        imagecopyresampled($final, $origem, 0, 0, intdiv($l - $corte, 2), intdiv($a - $corte, 2), $lado, $lado, $corte, $corte);
        ob_start();
        imagejpeg($final, null, 84);

        return ob_get_clean();
    }
}
