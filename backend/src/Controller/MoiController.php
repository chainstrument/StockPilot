<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Utilisateur;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Profil de l'utilisateur connecté.
 */
final class MoiController
{
    #[Route('/moi', name: 'api_moi', methods: ['GET'])]
    #[IsGranted('ROLE_VIEWER')]
    #[OA\Get(summary: "Profil de l'utilisateur connecté", tags: ['Authentification'])]
    #[OA\Response(
        response: 200,
        description: "L'utilisateur connecté",
        content: new OA\JsonContent(example: ['email' => 'admin@stockpilot.local', 'nom' => 'Camille Martin', 'role' => 'ROLE_ADMIN']),
    )]
    #[OA\Response(response: 401, description: 'Jeton absent, invalide ou expiré')]
    public function __invoke(#[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        return new JsonResponse([
            'email' => $utilisateur->getEmail(),
            'nom' => $utilisateur->getNom(),
            'role' => $utilisateur->getRole()->value,
        ]);
    }
}
