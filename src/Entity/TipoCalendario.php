<?php

namespace App\Entity;

enum TipoCalendario: string
{
    case Familia = 'familia';
    case Trabalho = 'trabalho';
    case Amigos = 'amigos';
    case Outro = 'outro';
}
