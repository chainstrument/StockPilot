<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\MotifRefus;
use App\Enum\StatutProposition;
use App\Repository\PropositionReassortRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Transfert suggéré par le calcul du réassort, en attente de décision.
 *
 * Une seule proposition en attente par couple produit / magasin (RG-REA-02) :
 * l'index unique partiel uniq_proposition_reassort_en_attente le garantit en base.
 */
#[ORM\Entity(repositoryClass: PropositionReassortRepository::class)]
#[ORM\UniqueConstraint(
    name: 'uniq_proposition_reassort_en_attente',
    columns: ['produit_id', 'magasin_id'],
    options: ['where' => "((statut)::text = 'EN_ATTENTE'::text)"],
)]
class PropositionReassort
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?int $quantiteRetenue = null;

    #[ORM\Column(length: 20, enumType: StatutProposition::class)]
    private StatutProposition $statut = StatutProposition::EnAttente;

    /** Quantité modifiée par un gestionnaire : elle n'est plus recalculée (RG-REA-05) */
    #[ORM\Column]
    private bool $modifiee = false;

    #[ORM\Column(length: 30, nullable: true, enumType: MotifRefus::class)]
    private ?MotifRefus $motifRefus = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaireRefus = null;

    #[ORM\ManyToOne]
    private ?Utilisateur $decideePar = null;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $decideeLe = null;

    #[ORM\OneToOne]
    private ?Transfert $transfert = null;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $creeLe;

    #[ORM\Column(name: 'mis_a_jour_le', type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $misAJourLe;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Produit $produit,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private PointDeVente $magasin,
        #[ORM\Column]
        private int $quantiteCalculee,
    ) {
        $this->creeLe = new \DateTimeImmutable();
        $this->misAJourLe = $this->creeLe;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduit(): Produit
    {
        return $this->produit;
    }

    public function getMagasin(): PointDeVente
    {
        return $this->magasin;
    }

    public function getQuantiteCalculee(): int
    {
        return $this->quantiteCalculee;
    }

    public function getQuantiteRetenue(): ?int
    {
        return $this->quantiteRetenue;
    }

    public function getStatut(): StatutProposition
    {
        return $this->statut;
    }

    public function isModifiee(): bool
    {
        return $this->modifiee;
    }

    public function getMotifRefus(): ?MotifRefus
    {
        return $this->motifRefus;
    }

    public function getCommentaireRefus(): ?string
    {
        return $this->commentaireRefus;
    }

    public function getDecideePar(): ?Utilisateur
    {
        return $this->decideePar;
    }

    public function getDecideeLe(): ?\DateTimeImmutable
    {
        return $this->decideeLe;
    }

    public function getTransfert(): ?Transfert
    {
        return $this->transfert;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function getMisAJourLe(): \DateTimeImmutable
    {
        return $this->misAJourLe;
    }
}
