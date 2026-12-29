<?php

namespace App\Servico;

use App\Entity\Calendario;
use App\Entity\Foto;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Recebe a foto, reduz e regrava: sai sem localização nem dados do celular (R08). */
final class Fotos
{
    private const LADO = 640;

    public function receber(Calendario $calendario, UploadedFile $arquivo): Foto
    {
        $caminho = $arquivo->isValid() ? $arquivo->getPathname() : null;
        $medidas = $caminho ? @getimagesize($caminho) : false;
        if (!$medidas || !\in_array($medidas[2], [\IMAGETYPE_JPEG, \IMAGETYPE_PNG, \IMAGETYPE_WEBP], true)) {
            throw new \DomainException('Não deu para ler essa foto. Use uma imagem JPG, PNG ou WebP.');
        }
        [$l, $a] = $medidas;
        if ($l * $a > 25_000_000) {
            throw new \DomainException('Essa foto é grande demais. Escolha uma menor.');
        }
        $origem = @imagecreatefromstring(file_get_contents($caminho));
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

        return new Foto($calendario, ob_get_clean());
    }
}
