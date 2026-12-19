<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\TypePointDeVente;
use App\Repository\PointDeVenteRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entrepôt ou magasin. Il ne peut exister qu'un entrepôt actif (RG-PDV-02) :
 * l'index unique partiel uniq_point_de_vente_entrepot_actif le garantit en base.
 */
#[ORM\Entity(repositoryClass: PointDeVenteRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_point_de_vente_code', columns: ['code'])]
#[ORM\UniqueConstraint(
    name: 'uniq_point_de_vente_entrepot_actif',
    columns: ['type'],
    options: ['where' => "(((type)::text = 'ENTREPOT'::text) AND actif)"],
)]
class PointDeVente
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private bool $actif = true;

    public function __construct(
        #[ORM\Column(length: 10)]
        private string $code,
        #[ORM\Column(length: 100)]
        private string $nom,
        #[ORM\Column(length: 100)]
        private string $ville,
        #[ORM\Column(length: 10, enumType: TypePointDeVente::class)]
        private TypePointDeVente $type,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getVille(): string
    {
        return $this->ville;
    }

    public function getType(): TypePointDeVente
    {
        return $this->type;
    }

    public function isEntrepot(): bool
    {
        return TypePointDeVente::Entrepot === $this->type;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function desactiver(): void
    {
        $this->actif = false;
    }
}
