<?php

declare(strict_types=1);

namespace App\Security;

use App\Audit\JournalAudit;
use App\Entity\Utilisateur;
use App\Enum\ActionAudit;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

/**
 * Connexion réussie (US-01) : renvoie le jeton d'accès, dépose le cookie de
 * renouvellement et journalise la connexion avec l'adresse IP (RG-SEC-01, RG-SEC-11).
 */
final readonly class ConnexionReussieHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private JWTTokenManagerInterface $jwt,
        private JetonsDeRenouvellement $jetons,
        private JournalAudit $journal,
        private EntityManagerInterface $em,
    ) {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): JsonResponse
    {
        $utilisateur = $token->getUser();
        \assert($utilisateur instanceof Utilisateur);

        $cookie = $this->jetons->emettre($utilisateur);
        $this->journal->enregistrer(ActionAudit::ConnexionReussie, $utilisateur, auteur: $utilisateur);
        $this->em->flush();

        $reponse = new JsonResponse(['token' => $this->jwt->create($utilisateur)]);
        $reponse->headers->setCookie($cookie);
        $reponse->headers->set('Cache-Control', 'no-store');

        return $reponse;
    }
}
