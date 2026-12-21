<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réponse d'erreur au format application/problem+json (RFC 9457, ENF-06),
 * pour les erreurs construites hors du rendu d'erreur de Symfony (authentification).
 */
final class Probleme
{
    /**
     * @param array<string, string> $entetes
     */
    public static function reponse(int $statut, string $titre, string $detail, array $entetes = []): JsonResponse
    {
        $reponse = new JsonResponse(
            ['type' => 'about:blank', 'title' => $titre, 'status' => $statut, 'detail' => $detail],
            $statut,
            ['Content-Type' => 'application/problem+json', 'Cache-Control' => 'no-store'] + $entetes,
        );

        return $reponse->setEncodingOptions($reponse->getEncodingOptions() | \JSON_UNESCAPED_UNICODE);
    }

    public static function authentificationRequise(): JsonResponse
    {
        return self::reponse(
            Response::HTTP_UNAUTHORIZED,
            'Authentification requise',
            'Connectez-vous pour accéder à cette ressource.',
            ['WWW-Authenticate' => 'Bearer'],
        );
    }
}
