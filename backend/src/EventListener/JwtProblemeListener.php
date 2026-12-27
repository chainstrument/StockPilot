<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Http\Probleme;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Jeton d'accès absent, invalide ou expiré : réponse 401 au format problem+json (ENF-06),
 * sans préciser la cause. Le front tente alors un renouvellement (US-02).
 */
final class JwtProblemeListener
{
    #[AsEventListener(event: Events::JWT_NOT_FOUND)]
    #[AsEventListener(event: Events::JWT_INVALID)]
    #[AsEventListener(event: Events::JWT_EXPIRED)]
    public function __invoke(AuthenticationFailureEvent $event): void
    {
        $event->setResponse(Probleme::authentificationRequise());
    }
}
