<?php

namespace App\Enums;

enum LeadEstado: string
{
    case Nuevo = 'nuevo';
    case Contactado = 'contactado';
    case Interesado = 'interesado';
    case Descartado = 'descartado';
}
