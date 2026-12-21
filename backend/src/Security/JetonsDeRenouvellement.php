<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\JetonRenouvellement;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Émet les jetons de renouvellement de session (RG-SEC-01).
 *
 * Le jeton (256 bits aléatoires) est remis au navigateur dans un cookie HttpOnly,
 * Secure, SameSite=Strict, envoyé uniquement à la route de renouvellement (US-02).
 * La base n'en garde que l'empreinte.
 */
final readonly class JetonsDeRenouvellement
{
    public const string COOKIE = 'jeton_renouvellement';
    public const string CHEMIN = '/api/token/refresh';
    private const string DUREE = '+7 days';

    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * Crée un jeton pour l'utilisateur et renvoie le cookie qui le porte.
     * Le jeton est enregistré au prochain flush.
     */
    public function emettre(Utilisateur $utilisateur): Cookie
    {
        $jeton = bin2hex(random_bytes(32));
        $expireLe = new \DateTimeImmutable(self::DUREE);

        $this->em->persist(new JetonRenouvellement($utilisateur, self::empreinte($jeton), $expireLe));

        return Cookie::create(self::COOKIE)
            ->withValue($jeton)
            ->withExpires($expireLe)
            ->withPath(self::CHEMIN)
            ->withSecure()
            ->withHttpOnly()
            ->withSameSite(Cookie::SAMESITE_STRICT);
    }

    public static function empreinte(string $jeton): string
    {
        return hash('sha256', $jeton);
    }
}
