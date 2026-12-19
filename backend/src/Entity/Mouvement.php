<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\MotifPerte;
use App\Enum\TypeMouvement;
use App\Repository\MouvementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Variation de stock. Un mouvement n'est jamais modifié ni supprimé (RG-MVT-03) :
 * l'entité n'a pas de mutateur, et le rôle PostgreSQL applicatif n'a que les droits
 * SELECT et INSERT sur la table.
 *
 * La quantité est signée ; son signe dépend du type (RG-MVT-02, contrainte chk_mouvement_signe).
 */
#[ORM\Entity(repositoryClass: MouvementRepository::class, readOnly: true)]
#[ORM\Index(name: 'idx_mouvement_produit_point_de_vente_date', columns: ['produit_id', 'point_de_vente_id', 'cree_le'])]
class Mouvement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $creeLe;

    public function __construct(
        #[ORM\Column(length: 20, enumType: TypeMouvement::class)]
        private TypeMouvement $type,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Produit $produit,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private PointDeVente $pointDeVente,
        #[ORM\Column]
        private int $quantite,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Utilisateur $auteur,
        /** Prix unitaire de vente en centimes, pour les ventes uniquement */
        #[ORM\Column(nullable: true)]
        private ?int $prixUnitaire = null,
        #[ORM\Column(length: 20, nullable: true, enumType: MotifPerte::class)]
        private ?MotifPerte $motif = null,
        #[ORM\Column(type: Types::TEXT, nullable: true)]
        private ?string $commentaire = null,
        #[ORM\ManyToOne(inversedBy: 'mouvements')]
        private ?Transfert $transfert = null,
        ?\DateTimeImmutable $creeLe = null,
    ) {
        $this->creeLe = $creeLe ?? new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): TypeMouvement
    {
        return $this->type;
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

    public function getAuteur(): Utilisateur
    {
        return $this->auteur;
    }

    public function getPrixUnitaire(): ?int
    {
        return $this->prixUnitaire;
    }

    public function getMotif(): ?MotifPerte
    {
        return $this->motif;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function getTransfert(): ?Transfert
    {
        return $this->transfert;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }
}
