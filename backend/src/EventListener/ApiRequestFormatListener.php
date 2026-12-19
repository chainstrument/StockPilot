<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Force le format JSON pour toutes les requêtes de l'API, même quand aucune
 * route ne correspond : les erreurs sont alors rendues en application/problem+json
 * (ENF-06), quel que soit l'en-tête Accept du client.
 */
final class ApiRequestFormatListener
{
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 256)]
    public function __invoke(RequestEvent $event): void
    {
        $path = $event->getRequest()->getPathInfo();

        if (str_starts_with($path, '/api') && !str_starts_with($path, '/api/doc')) {
            $event->getRequest()->setRequestFormat('json');
        }
    }
}
