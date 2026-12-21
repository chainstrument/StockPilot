<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Un compte désactivé ou anonymisé ne peut ni se connecter, ni utiliser un jeton
 * d'accès encore valable (US-01, US-03).
 *
 * Le contrôle a lieu après la vérification du mot de passe : un compte désactivé
 * coûte autant de temps de calcul qu'un autre, et sa réponse est la même (RG-SEC-03).
 */
final class VerificateurCompte implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if ($user instanceof Utilisateur && !$user->isActif()) {
            throw new DisabledException();
        }
    }
}
