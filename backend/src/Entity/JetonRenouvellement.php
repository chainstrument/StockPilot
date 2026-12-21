<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\JetonRenouvellementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Jeton de renouvellement de session (RG-SEC-01), valable 7 jours.
 *
 * Seule l'empreinte SHA-256 du jeton est stockée : une fuite de la base ne permet pas
 * d'ouvrir une session. Le jeton lui-même n'existe que dans le cookie HttpOnly du navigateur.
 */
#[ORM\Entity(repositoryClass: JetonRenouvellementRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_jeton_renouvellement_empreinte', columns: ['empreinte'])]
class JetonRenouvellement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $creeLe;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $revoqueLe = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Utilisateur $utilisateur,
        /** SHA-256 du jeton, en hexadécimal */
        #[ORM\Column(length: 64, options: ['fixed' => true])]
        private string $empreinte,
        #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
        private \DateTimeImmutable $expireLe,
        ?\DateTimeImmutable $creeLe = null,
    ) {
        $this->creeLe = $creeLe ?? new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getEmpreinte(): string
    {
        return $this->empreinte;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function getExpireLe(): \DateTimeImmutable
    {
        return $this->expireLe;
    }

    public function getRevoqueLe(): ?\DateTimeImmutable
    {
        return $this->revoqueLe;
    }

    public function estValide(\DateTimeImmutable $maintenant = new \DateTimeImmutable()): bool
    {
        return null === $this->revoqueLe && $maintenant < $this->expireLe;
    }

    public function revoquer(\DateTimeImmutable $maintenant = new \DateTimeImmutable()): void
    {
        $this->revoqueLe ??= $maintenant;
    }
}
