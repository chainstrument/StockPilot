<?php

declare(strict_types=1);

namespace App\Tests\Functional\Security;

use App\Entity\Utilisateur;
use App\Enum\Role;
use App\Security\JetonsDeRenouvellement;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * US-01 : connexion par e-mail et mot de passe (RG-SEC-01, RG-SEC-03, RG-SEC-11),
 * et refus par défaut des routes de l'API sans jeton d'accès.
 */
final class ConnexionTest extends WebTestCase
{
    private const string MOT_DE_PASSE = 'Un-mot-de-passe-de-test';
    private const string IP = '127.0.0.1';

    private KernelBrowser $client;
    private Connection $db;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // Même noyau pour toutes les requêtes d'un test : les compteurs de tentatives sont conservés
        $this->client->disableReboot();
        $this->db = static::getContainer()->get(Connection::class);

        // Les compteurs de tentatives sont stockés en cache : chaque test repart de zéro
        static::getContainer()->get('cache.rate_limiter')->clear();
    }

    public function testConnexionReussie(): void
    {
        $this->utilisateur('camille@test.local', Role::Manager);

        $this->connecter('Camille@Test.local', self::MOT_DE_PASSE);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Cache-Control', 'no-store, private');

        // Jeton d'accès valable 15 minutes, avec l'e-mail et le rôle (RG-SEC-01)
        $contenu = $this->json();
        self::assertIsString($contenu['token']);
        $jeton = static::getContainer()->get(JWTEncoderInterface::class)->decode($contenu['token']);
        self::assertSame('camille@test.local', $jeton['username']);
        self::assertSame(['ROLE_MANAGER'], $jeton['roles']);
        self::assertSame(900, $jeton['exp'] - $jeton['iat']);
    }

    public function testCookieDeRenouvellement(): void
    {
        $utilisateur = $this->utilisateur('cookie@test.local');

        $this->connecter('cookie@test.local', self::MOT_DE_PASSE);

        $cookie = $this->cookieDeRenouvellement();
        self::assertTrue($cookie->isHttpOnly());
        self::assertTrue($cookie->isSecure());
        self::assertSame(Cookie::SAMESITE_STRICT, $cookie->getSameSite());
        self::assertSame('/api/token/refresh', $cookie->getPath());
        self::assertEqualsWithDelta(time() + 7 * 86400, $cookie->getExpiresTime(), 60);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string) $cookie->getValue());

        // Seule l'empreinte du jeton est stockée
        $stocke = $this->db->fetchAssociative('SELECT * FROM jeton_renouvellement WHERE utilisateur_id = ?', [$utilisateur->getId()]);
        self::assertIsArray($stocke);
        self::assertSame(JetonsDeRenouvellement::empreinte((string) $cookie->getValue()), $stocke['empreinte']);
        self::assertStringNotContainsString((string) $cookie->getValue(), (string) json_encode($stocke));
    }

    public function testConnexionReussieJournaliseeAvecAdresseIp(): void
    {
        $utilisateur = $this->utilisateur('journal@test.local');

        $this->connecter('journal@test.local', self::MOT_DE_PASSE);

        $entree = $this->derniereEntreeAudit();
        self::assertSame('CONNEXION_REUSSIE', $entree['action']);
        self::assertSame($utilisateur->getId(), $entree['auteur_id']);
        self::assertSame(self::IP, $entree['adresse_ip']);
    }

    public function testMemeReponseQueLeCompteExisteOuNon(): void
    {
        $this->utilisateur('existant@test.local');
        $this->utilisateur('desactive@test.local', actif: false);
        $this->utilisateur('non-active@test.local', motDePasse: null);

        $reponses = [];
        foreach ([
            'mauvais mot de passe' => ['existant@test.local', 'Mauvais-mot-de-passe'],
            'compte inconnu' => ['inconnu@test.local', self::MOT_DE_PASSE],
            'compte désactivé' => ['desactive@test.local', self::MOT_DE_PASSE],
            'compte pas encore activé' => ['non-active@test.local', self::MOT_DE_PASSE],
        ] as $cas => [$email, $motDePasse]) {
            $this->connecter($email, $motDePasse);
            self::assertResponseStatusCodeSame(401, $cas);
            self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
            self::assertNull($this->chercherCookieDeRenouvellement(), $cas);
            $reponses[$cas] = $this->client->getResponse()->getContent();
        }

        self::assertCount(1, array_unique($reponses), 'Les réponses diffèrent selon le compte (RG-SEC-03).');
        self::assertSame(0, (int) $this->db->fetchOne('SELECT count(*) FROM jeton_renouvellement'));
    }

    public function testEchecJournaliseSansLeMotDePasseSaisi(): void
    {
        $utilisateur = $this->utilisateur('cible@test.local');

        $this->connecter('cible@test.local', 'Mot-de-passe-essaye-42');

        $entree = $this->derniereEntreeAudit();
        self::assertSame('CONNEXION_ECHOUEE', $entree['action']);
        self::assertNull($entree['auteur_id']);
        self::assertSame('Utilisateur', $entree['type_objet']);
        self::assertSame($utilisateur->getId(), $entree['id_objet']);
        self::assertSame(self::IP, $entree['adresse_ip']);
        self::assertStringNotContainsString('Mot-de-passe-essaye-42', (string) json_encode($entree));
    }

    public function testBlocageApresCinqEchecs(): void
    {
        $this->utilisateur('attaque@test.local');
        $this->utilisateur('voisin@test.local');

        for ($i = 1; $i <= 5; ++$i) {
            $this->connecter('attaque@test.local', 'Essai-'.$i);
            self::assertResponseStatusCodeSame(401);
        }

        // Le bon mot de passe est refusé lui aussi pendant le blocage
        $this->connecter('attaque@test.local', self::MOT_DE_PASSE);
        self::assertResponseStatusCodeSame(429);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertResponseHasHeader('Retry-After');
        self::assertSame('BLOCAGE_FORCE_BRUTE', $this->derniereEntreeAudit()['action']);

        // Le blocage vise le couple e-mail / IP : un autre compte reste accessible
        $this->connecter('voisin@test.local', self::MOT_DE_PASSE);
        self::assertResponseIsSuccessful();
    }

    public function testRequeteMalformeeRefusee(): void
    {
        $this->client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json'], content: '{"email":');

        self::assertResponseStatusCodeSame(400);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
    }

    // Accès aux routes protégées

    public function testRouteProtegeeSansJeton(): void
    {
        $this->client->request('GET', '/api/moi');

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertResponseHeaderSame('WWW-Authenticate', 'Bearer');
    }

    public function testRouteProtegeeAvecJeton(): void
    {
        $this->utilisateur('profil@test.local', Role::Admin);
        $this->connecter('profil@test.local', self::MOT_DE_PASSE);

        $this->appeler('/api/moi', (string) $this->json()['token']);

        self::assertResponseIsSuccessful();
        self::assertSame(
            ['email' => 'profil@test.local', 'nom' => 'Utilisateur de test', 'role' => 'ROLE_ADMIN'],
            $this->json(),
        );
    }

    public function testJetonExpireRefuse(): void
    {
        $this->utilisateur('expire@test.local');
        $jeton = static::getContainer()->get(JWTEncoderInterface::class)
            ->encode(['username' => 'expire@test.local', 'roles' => ['ROLE_MANAGER'], 'exp' => time() - 60]);

        $this->appeler('/api/moi', $jeton);

        self::assertResponseStatusCodeSame(401);
    }

    public function testJetonFalsifieRefuse(): void
    {
        $this->utilisateur('falsifie@test.local', Role::Viewer);
        $this->connecter('falsifie@test.local', self::MOT_DE_PASSE);
        [$entete, , $signature] = explode('.', (string) $this->json()['token']);

        // Contenu modifié pour s'attribuer le rôle administrateur, signature d'origine
        $contenu = rtrim(strtr(base64_encode((string) json_encode(['username' => 'falsifie@test.local', 'roles' => ['ROLE_ADMIN'], 'exp' => time() + 900])), '+/', '-_'), '=');
        $this->appeler('/api/moi', "$entete.$contenu.$signature");

        self::assertResponseStatusCodeSame(401);
    }

    public function testJetonDUnCompteDesactiveRefuse(): void
    {
        $utilisateur = $this->utilisateur('parti@test.local');
        $this->connecter('parti@test.local', self::MOT_DE_PASSE);
        $jeton = (string) $this->json()['token'];

        $this->db->executeStatement('UPDATE utilisateur SET actif = false WHERE id = ?', [$utilisateur->getId()]);
        static::getContainer()->get(EntityManagerInterface::class)->clear();
        $this->appeler('/api/moi', $jeton);

        self::assertResponseStatusCodeSame(401);
    }

    // Outils

    private function utilisateur(string $email, Role $role = Role::Manager, bool $actif = true, ?string $motDePasse = self::MOT_DE_PASSE): Utilisateur
    {
        $container = static::getContainer();
        $utilisateur = new Utilisateur($email, 'Utilisateur de test', $role);
        if (null !== $motDePasse) {
            $utilisateur->definirMotDePasse($container->get(UserPasswordHasherInterface::class)->hashPassword($utilisateur, $motDePasse));
        }

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($utilisateur);
        $em->flush();

        if (!$actif) {
            $this->db->executeStatement('UPDATE utilisateur SET actif = false WHERE id = ?', [$utilisateur->getId()]);
            $em->clear();
        }

        return $utilisateur;
    }

    private function connecter(string $email, string $motDePasse): void
    {
        $this->client->request(
            'POST',
            '/api/login',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: (string) json_encode(['email' => $email, 'motDePasse' => $motDePasse]),
        );
    }

    private function appeler(string $url, string $jeton): void
    {
        $this->client->request('GET', $url, server: ['HTTP_AUTHORIZATION' => 'Bearer '.$jeton]);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        $contenu = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($contenu);

        return $contenu;
    }

    private function cookieDeRenouvellement(): Cookie
    {
        return $this->chercherCookieDeRenouvellement() ?? self::fail('Aucun cookie de renouvellement dans la réponse.');
    }

    private function chercherCookieDeRenouvellement(): ?Cookie
    {
        foreach ($this->client->getResponse()->headers->getCookies() as $cookie) {
            if (JetonsDeRenouvellement::COOKIE === $cookie->getName()) {
                return $cookie;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function derniereEntreeAudit(): array
    {
        $entree = $this->db->fetchAssociative('SELECT * FROM journal_audit ORDER BY id DESC LIMIT 1');
        self::assertIsArray($entree, "Aucune entrée dans le journal d'audit.");

        return $entree;
    }
}
