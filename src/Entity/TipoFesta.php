<?php

namespace App\Entity;

enum TipoFesta: string
{
    case Aniversario = 'aniversario';
    case Casamento = 'casamento';
    case Outra = 'outra';
}
