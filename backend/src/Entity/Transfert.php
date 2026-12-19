<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TransfertRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Couple de mouvements : sortie de l'origine et entrée à la destination,
 * enregistrés dans la même transaction (RG-REA-07). Immuable, comme les mouvements.
 */
#[ORM\Entity(repositoryClass: TransfertRepository::class)]
class Transfert
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $creeLe;

    /** @var Collection<int, Mouvement> */
    #[ORM\OneToMany(targetEntity: Mouvement::class, mappedBy: 'transfert')]
    private Collection $mouvements;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private PointDeVente $origine,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private PointDeVente $destination,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Utilisateur $auteur,
        ?\DateTimeImmutable $creeLe = null,
    ) {
        $this->creeLe = $creeLe ?? new \DateTimeImmutable();
        $this->mouvements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrigine(): PointDeVente
    {
        return $this->origine;
    }

    public function getDestination(): PointDeVente
    {
        return $this->destination;
    }

    public function getAuteur(): Utilisateur
    {
        return $this->auteur;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    /**
     * @return Collection<int, Mouvement>
     */
    public function getMouvements(): Collection
    {
        return $this->mouvements;
    }
}
