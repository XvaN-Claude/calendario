<?php

namespace App\Entity;

enum TipoAviso: string
{
    case UmaSemanaAntes = 'semana';
    case NoDia = 'dia';
}
