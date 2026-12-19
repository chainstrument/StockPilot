<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\StockPdvRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Stock courant d'un produit dans un point de vente, et ses paramètres de réassort.
 *
 * La quantité est toujours égale à la somme des mouvements (RG-MVT-06) ; elle est mise
 * à jour dans la même transaction que chaque mouvement (RG-MVT-05) et ne peut pas
 * devenir négative (RG-MVT-04, contrainte chk_stock_pdv_quantite).
 */
#[ORM\Entity(repositoryClass: StockPdvRepository::class)]
#[ORM\Table(name: 'stock_pdv')]
#[ORM\UniqueConstraint(name: 'uniq_stock_pdv_produit_point_de_vente', columns: ['produit_id', 'point_de_vente_id'])]
class StockPdv
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $quantite = 0;

    #[ORM\Column(nullable: true)]
    private ?int $seuil = null;

    #[ORM\Column(nullable: true)]
    private ?int $quantiteCible = null;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateDernierInventaire = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Produit $produit,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private PointDeVente $pointDeVente,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduit(): Produit
    {
        return $this->produit;
    }

    public function getPointDeVente(): PointDeVente
    {
        return $this->pointDeVente;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function ajouter(int $quantite): void
    {
        $this->quantite += $quantite;
    }

    public function getSeuil(): ?int
    {
        return $this->seuil;
    }

    public function getQuantiteCible(): ?int
    {
        return $this->quantiteCible;
    }

    /**
     * RG-REA-01 : seuil ≥ 0 et quantité cible > seuil (contrainte chk_stock_pdv_parametres).
     */
    public function parametrerReassort(int $seuil, int $quantiteCible): void
    {
        $this->seuil = $seuil;
        $this->quantiteCible = $quantiteCible;
    }

    public function getDateDernierInventaire(): ?\DateTimeImmutable
    {
        return $this->dateDernierInventaire;
    }

    public function marquerInventaire(\DateTimeImmutable $date): void
    {
        $this->dateDernierInventaire = $date;
    }
}
