<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProduitRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Les prix sont stockés en centimes (RG-CAT-03). Un produit qui a des mouvements
 * n'est jamais supprimé, il est désactivé (RG-CAT-04).
 */
#[ORM\Entity(repositoryClass: ProduitRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_produit_reference', columns: ['reference'])]
#[ORM\UniqueConstraint(name: 'uniq_produit_ean', columns: ['ean'])]
class Produit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 13, nullable: true)]
    private ?string $ean = null;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $creeLe;

    public function __construct(
        #[ORM\Column(length: 20)]
        private string $reference,
        #[ORM\Column(length: 255)]
        private string $libelle,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Categorie $categorie,
        #[ORM\Column]
        private int $prixAchat,
        #[ORM\Column]
        private int $prixVente,
        ?\DateTimeImmutable $creeLe = null,
    ) {
        $this->creeLe = $creeLe ?? new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getEan(): ?string
    {
        return $this->ean;
    }

    public function setEan(?string $ean): void
    {
        $this->ean = $ean;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function getCategorie(): Categorie
    {
        return $this->categorie;
    }

    public function getPrixAchat(): int
    {
        return $this->prixAchat;
    }

    public function getPrixVente(): int
    {
        return $this->prixVente;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function desactiver(): void
    {
        $this->actif = false;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }
}
