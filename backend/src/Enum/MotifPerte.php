<?php

declare(strict_types=1);

namespace App\Enum;

enum MotifPerte: string
{
    case Casse = 'CASSE';
    case Vol = 'VOL';
    case Peremption = 'PEREMPTION';
    case Autre = 'AUTRE';
}
