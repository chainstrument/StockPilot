<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Role;
use App\Repository\UtilisateurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Seules les données nécessaires sont stockées : e-mail, nom, rôle, rattachements
 * (minimisation, voir docs/specs/rgpd.md).
 *
 * Le mot de passe est nul tant que le compte n'est pas activé, et après anonymisation.
 */
#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_utilisateur_email', columns: ['email'])]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(nullable: true)]
    private ?string $motDePasse = null;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $creeLe;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $anonymiseLe = null;

    /** @var Collection<int, PointDeVente> */
    #[ORM\ManyToMany(targetEntity: PointDeVente::class)]
    #[ORM\JoinTable(name: 'utilisateur_point_de_vente')]
    private Collection $pointsDeVente;

    public function __construct(
        string $email,
        #[ORM\Column(length: 100)]
        private string $nom,
        #[ORM\Column(length: 20, enumType: Role::class)]
        private Role $role,
    ) {
        $this->email = mb_strtolower($email);
        $this->creeLe = new \DateTimeImmutable();
        $this->pointsDeVente = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getRole(): Role
    {
        return $this->role;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function getAnonymiseLe(): ?\DateTimeImmutable
    {
        return $this->anonymiseLe;
    }

    /**
     * @return Collection<int, PointDeVente>
     */
    public function getPointsDeVente(): Collection
    {
        return $this->pointsDeVente;
    }

    public function rattacher(PointDeVente $pointDeVente): void
    {
        if (!$this->pointsDeVente->contains($pointDeVente)) {
            $this->pointsDeVente->add($pointDeVente);
        }
    }

    public function definirMotDePasse(string $empreinte): void
    {
        $this->motDePasse = $empreinte;
    }

    public function getUserIdentifier(): string
    {
        \assert('' !== $this->email);

        return $this->email;
    }

    public function getRoles(): array
    {
        return [$this->role->value];
    }

    public function getPassword(): ?string
    {
        return $this->motDePasse;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // Aucune donnée sensible temporaire n'est conservée sur l'entité
    }
}
