<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Liste fermée des motifs de refus d'une proposition de réassort (RG-REA-08).
 */
enum MotifRefus: string
{
    case StockReserve = 'STOCK_RESERVE';
    case ProduitEnFinDeVie = 'PRODUIT_EN_FIN_DE_VIE';
    case QuantiteInadaptee = 'QUANTITE_INADAPTEE';
    case Autre = 'AUTRE';
}
