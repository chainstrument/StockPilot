<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Cycle de vie d'une proposition de réassort (RG-REA-02 à RG-REA-08).
 */
enum StatutProposition: string
{
    case EnAttente = 'EN_ATTENTE';
    case Validee = 'VALIDEE';
    case Refusee = 'REFUSEE';
    case Annulee = 'ANNULEE';
}
