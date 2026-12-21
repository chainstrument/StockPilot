<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ActionAudit;
use App\Repository\EntreeAuditRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entrée du journal d'audit, créée par le service App\Audit\JournalAudit.
 *
 * Le journal est en ajout seul (RG-SEC-09) : l'entité n'a pas de mutateur, et le rôle
 * PostgreSQL applicatif n'a que les droits SELECT et INSERT sur la table.
 */
#[ORM\Entity(repositoryClass: EntreeAuditRepository::class, readOnly: true)]
#[ORM\Table(name: 'journal_audit')]
#[ORM\Index(name: 'idx_journal_audit_date', columns: ['cree_le'])]
#[ORM\Index(name: 'idx_journal_audit_action', columns: ['action'])]
class EntreeAudit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $creeLe;

    /**
     * @param array<string, mixed>|null $avant
     * @param array<string, mixed>|null $apres
     */
    public function __construct(
        #[ORM\Column(length: 40, enumType: ActionAudit::class)]
        private ActionAudit $action,
        /** Nul pour une connexion échouée ou une action du système (calcul planifié) */
        #[ORM\ManyToOne]
        private ?Utilisateur $auteur = null,
        /** Nom court de l'entité concernée, par exemple « Utilisateur » */
        #[ORM\Column(length: 50, nullable: true)]
        private ?string $typeObjet = null,
        #[ORM\Column(nullable: true)]
        private ?int $idObjet = null,
        #[ORM\Column(type: Types::JSON, nullable: true, options: ['jsonb' => true])]
        private ?array $avant = null,
        #[ORM\Column(type: Types::JSON, nullable: true, options: ['jsonb' => true])]
        private ?array $apres = null,
        /** Événements de connexion uniquement (RG-SEC-11), supprimée après 6 mois (T-07) */
        #[ORM\Column(length: 45, nullable: true)]
        private ?string $adresseIp = null,
        ?\DateTimeImmutable $creeLe = null,
    ) {
        $this->creeLe = $creeLe ?? new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function getAction(): ActionAudit
    {
        return $this->action;
    }

    public function getAuteur(): ?Utilisateur
    {
        return $this->auteur;
    }

    public function getTypeObjet(): ?string
    {
        return $this->typeObjet;
    }

    public function getIdObjet(): ?int
    {
        return $this->idObjet;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getAvant(): ?array
    {
        return $this->avant;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getApres(): ?array
    {
        return $this->apres;
    }

    public function getAdresseIp(): ?string
    {
        return $this->adresseIp;
    }
}
