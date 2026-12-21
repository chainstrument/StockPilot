<?php

declare(strict_types=1);

namespace App\Security;

use App\Audit\JournalAudit;
use App\Enum\ActionAudit;
use App\Http\Probleme;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

/**
 * Connexion refusée (US-01, RG-SEC-03).
 *
 * La réponse est la même quelle que soit la cause (compte inconnu, mot de passe faux,
 * compte désactivé ou pas encore activé) : elle ne révèle pas si le compte existe.
 * Seul le blocage pour force brute a sa propre réponse (429), qui ne dépend pas non
 * plus de l'existence du compte.
 *
 * Chaque échec est journalisé avec l'adresse IP. Si l'e-mail correspond à un compte,
 * l'entrée y est rattachée (objet), pour repérer une attaque visant ce compte.
 */
final readonly class ConnexionEchoueeHandler implements AuthenticationFailureHandlerInterface
{
    public function __construct(
        private JournalAudit $journal,
        private UtilisateurRepository $utilisateurs,
        private EntityManagerInterface $em,
    ) {
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $bloque = $exception instanceof TooManyLoginAttemptsAuthenticationException;

        $this->journal->enregistrer(
            $bloque ? ActionAudit::BlocageForceBrute : ActionAudit::ConnexionEchouee,
            $this->compteVise($request),
        );
        $this->em->flush();

        if ($bloque) {
            $minutes = (int) ($exception->getMessageData()['%minutes%'] ?? 15);

            return Probleme::reponse(
                Response::HTTP_TOO_MANY_REQUESTS,
                'Trop de tentatives',
                \sprintf('Trop de tentatives de connexion. Réessayez dans %d minute%s.', $minutes, $minutes > 1 ? 's' : ''),
                ['Retry-After' => (string) ($minutes * 60)],
            );
        }

        return Probleme::reponse(Response::HTTP_UNAUTHORIZED, 'Identifiants invalides', 'E-mail ou mot de passe incorrect.');
    }

    private function compteVise(Request $request): ?object
    {
        $donnees = json_decode($request->getContent(), true);
        $email = \is_array($donnees) ? ($donnees['email'] ?? null) : null;

        return \is_string($email) && '' !== $email
            ? $this->utilisateurs->findOneByEmail($email)
            : null;
    }
}
