<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;

/**
 * @extends ServiceEntityRepository<Utilisateur>
 */
class UtilisateurRepository extends ServiceEntityRepository implements UserLoaderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Utilisateur::class);
    }

    /**
     * Les e-mails sont stockés en minuscules (chk_utilisateur_email_minuscules) :
     * « Camille@Exemple.fr » désigne le même compte que « camille@exemple.fr ».
     */
    public function findOneByEmail(string $email): ?Utilisateur
    {
        return $this->findOneBy(['email' => mb_strtolower(trim($email))]);
    }

    /**
     * Fournisseur d'utilisateurs de Symfony (connexion et jetons d'accès).
     */
    public function loadUserByIdentifier(string $identifier): ?Utilisateur
    {
        return $this->findOneByEmail($identifier);
    }
}
