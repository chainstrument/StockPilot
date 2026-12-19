<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Les erreurs rendues par Symfony suivent déjà la structure de la RFC 9457
 * (type, title, status, detail). Cet écouteur leur donne le type de contenu
 * correspondant, application/problem+json (ENF-06).
 */
final class ProblemJsonContentTypeListener
{
    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();

        // Seule la sous-requête du contrôleur d'erreur porte l'attribut « exception »
        if (!$request->attributes->get('exception') instanceof \Throwable || 'json' !== $request->getRequestFormat()) {
            return;
        }

        $event->getResponse()->headers->set('Content-Type', 'application/problem+json');
    }
}
