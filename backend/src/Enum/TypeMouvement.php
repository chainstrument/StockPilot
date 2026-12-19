<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Types de mouvements de stock (RG-MVT-01).
 */
enum TypeMouvement: string
{
    /** Entrée à l'entrepôt */
    case Reception = 'RECEPTION';
    /** Sortie en magasin, avec le prix de vente */
    case Vente = 'VENTE';
    /** Sortie pour casse, vol ou péremption, avec un motif */
    case Perte = 'PERTE';
    case TransfertSortie = 'TRANSFERT_SORTIE';
    case TransfertEntree = 'TRANSFERT_ENTREE';
    /** Correction issue d'un inventaire, positive ou négative */
    case Ajustement = 'AJUSTEMENT';

    /**
     * Signe imposé à la quantité : 1, -1, ou null si elle peut être positive ou négative.
     */
    public function signe(): ?int
    {
        return match ($this) {
            self::Reception, self::TransfertEntree => 1,
            self::Vente, self::Perte, self::TransfertSortie => -1,
            self::Ajustement => null,
        };
    }
}
