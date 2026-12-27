<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use OpenApi\Attributes as OA;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Indique si l'API et sa base de données sont disponibles.
 */
final class HealthController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/health', name: 'api_health', methods: ['GET'])]
    #[OA\Get(summary: "État de l'API et de la base de données", tags: ['Supervision'], security: [])]
    #[OA\Response(
        response: 200,
        description: 'API et base de données disponibles',
        content: new OA\JsonContent(example: ['status' => 'ok', 'database' => 'ok']),
    )]
    #[OA\Response(
        response: 503,
        description: 'Base de données indisponible',
        content: new OA\JsonContent(example: ['status' => 'erreur', 'database' => 'erreur']),
    )]
    public function __invoke(): JsonResponse
    {
        try {
            $this->connection->executeQuery('SELECT 1');
        } catch (DbalException $exception) {
            // Le détail est journalisé, jamais renvoyé au client
            $this->logger->error('Base de données indisponible', ['exception' => $exception]);

            return new JsonResponse(['status' => 'erreur', 'database' => 'erreur'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse(['status' => 'ok', 'database' => 'ok']);
    }
}
