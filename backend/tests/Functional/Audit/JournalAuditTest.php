<?php

declare(strict_types=1);

namespace App\Tests\Functional\Audit;

use App\Audit\JournalAudit;
use App\Entity\Utilisateur;
use App\Enum\ActionAudit;
use App\Enum\Role;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * Écriture du journal d'audit (RG-SEC-09 à 11). Les entrées sont relues en SQL,
 * telles qu'elles sont stockées, avec le rôle applicatif.
 */
final class JournalAuditTest extends KernelTestCase
{
    private const string IP = '203.0.113.7';

    private JournalAudit $journal;
    private EntityManagerInterface $em;
    private Connection $db;

    protected function setUp(): void
    {
        $container = static::getContainer();
        $this->journal = $container->get(JournalAudit::class);
        $this->em = $container->get(EntityManagerInterface::class);
        $this->db = $container->get(Connection::class);

        // Requête HTTP en cours, avec l'adresse IP du client
        $container->get(RequestStack::class)->push(Request::create('/api/login', 'POST', server: ['REMOTE_ADDR' => self::IP]));
    }

    public function testEntreeComplete(): void
    {
        $admin = $this->utilisateur('admin@test.local', Role::Admin);
        $cible = $this->utilisateur('cible@test.local', Role::Viewer);

        $this->journal->enregistrer(
            ActionAudit::RoleModifie,
            $cible,
            avant: ['role' => Role::Viewer],
            apres: ['role' => Role::Manager],
            auteur: $admin,
        );
        $this->em->flush();

        $entree = $this->derniereEntree();
        self::assertSame('ROLE_MODIFIE', $entree['action']);
        self::assertSame($admin->getId(), $entree['auteur_id']);
        self::assertSame('Utilisateur', $entree['type_objet']);
        self::assertSame($cible->getId(), $entree['id_objet']);
        self::assertSame(['role' => 'ROLE_VIEWER'], json_decode((string) $entree['avant'], true));
        self::assertSame(['role' => 'ROLE_MANAGER'], json_decode((string) $entree['apres'], true));
        self::assertNotNull($entree['cree_le']);
        self::assertNull($entree['adresse_ip']);
    }

    public function testAucunSecretEnregistre(): void
    {
        $utilisateur = $this->utilisateur('secret@test.local');
        $secrets = [
            'mot de passe en clair' => 'MotDePasse-Tres-Secret-1',
            'empreinte bcrypt' => '$2y$13$abcdefghijklmnopqrstuuJ5yq5zV1mXl1oV9C2p0vZ1QqX8yJb3e',
            'empreinte argon2id' => '$argon2id$v=19$m=65536,t=4,p=1$c2VsMTIzNDU2$aGFzaDEyMzQ1Njc4OTA',
            'jeton JWT' => 'eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxIn0.c2lnbmF0dXJl',
            "jeton d'activation" => 'f3a9c1d2e4b5a6978877665544332211',
        ];

        $this->journal->enregistrer(
            ActionAudit::MotDePasseChange,
            $utilisateur,
            avant: [
                'motDePasse' => $secrets['empreinte bcrypt'],
                'mot_de_passe' => $secrets['empreinte argon2id'],
                'nom' => 'Camille',
            ],
            apres: [
                'plainPassword' => $secrets['mot de passe en clair'],
                'jetonActivation' => $secrets["jeton d'activation"],
                'refresh_token' => $secrets['jeton JWT'],
                // Une empreinte ou un jeton sous une clé anodine est retiré aussi
                'note' => $secrets['empreinte bcrypt'],
                'details' => ['jeton' => $secrets["jeton d'activation"], 'valeur' => $secrets['jeton JWT']],
                'nom' => 'Camille Martin',
            ],
        );
        $this->em->flush();

        $ligne = (string) $this->db->fetchOne('SELECT row_to_json(j)::text FROM journal_audit j ORDER BY id DESC LIMIT 1');
        foreach ($secrets as $nature => $secret) {
            self::assertStringNotContainsString($secret, $ligne, \sprintf('Le journal contient un secret (%s).', $nature));
        }

        $entree = $this->derniereEntree();
        // jsonb ne conserve pas l'ordre des clés
        self::assertSame(['nom' => 'Camille'], json_decode((string) $entree['avant'], true));
        self::assertEquals(['details' => [], 'nom' => 'Camille Martin'], json_decode((string) $entree['apres'], true));
    }

    public function testAdresseIpEnregistreePourUneConnexion(): void
    {
        $this->journal->enregistrer(ActionAudit::ConnexionReussie, auteur: $this->utilisateur('connexion@test.local'));
        $this->em->flush();

        self::assertSame(self::IP, $this->derniereEntree()['adresse_ip']);
    }

    public function testConnexionEchoueeSansAuteur(): void
    {
        $this->journal->enregistrer(ActionAudit::ConnexionEchouee);
        $this->em->flush();

        $entree = $this->derniereEntree();
        self::assertNull($entree['auteur_id']);
        self::assertNull($entree['type_objet']);
        self::assertSame(self::IP, $entree['adresse_ip']);
    }

    public function testAdresseIpNonEnregistreeHorsConnexion(): void
    {
        $this->journal->enregistrer(ActionAudit::Perte, auteur: $this->utilisateur('perte@test.local'));
        $this->em->flush();

        self::assertNull($this->derniereEntree()['adresse_ip']); // RG-SEC-11
    }

    public function testAuteurParDefautUtilisateurConnecte(): void
    {
        $connecte = $this->utilisateur('connecte@test.local');
        static::getContainer()->get(TokenStorageInterface::class)
            ->setToken(new UsernamePasswordToken($connecte, 'main', $connecte->getRoles()));

        $this->journal->enregistrer(ActionAudit::Inventaire);
        $this->em->flush();

        self::assertSame($connecte->getId(), $this->derniereEntree()['auteur_id']);
    }

    public function testRienNEstEcritSansFlush(): void
    {
        $this->journal->enregistrer(ActionAudit::CalculReassortLance);

        self::assertSame(0, (int) $this->db->fetchOne('SELECT count(*) FROM journal_audit'));
    }

    public function testObjetNonEnregistreRefuse(): void
    {
        $this->expectException(\LogicException::class);

        $this->journal->enregistrer(ActionAudit::UtilisateurCree, new Utilisateur('nouveau@test.local', 'Nouveau', Role::Viewer));
    }

    public function testValeurNonJournalisableRefusee(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->journal->enregistrer(ActionAudit::UtilisateurModifie, apres: ['objet' => new \stdClass()]);
    }

    private function utilisateur(string $email, Role $role = Role::Manager): Utilisateur
    {
        $utilisateur = new Utilisateur($email, 'Utilisateur de test', $role);
        $this->em->persist($utilisateur);
        $this->em->flush();

        return $utilisateur;
    }

    /**
     * @return array<string, mixed>
     */
    private function derniereEntree(): array
    {
        $entree = $this->db->fetchAssociative('SELECT * FROM journal_audit ORDER BY id DESC LIMIT 1');
        self::assertIsArray($entree, "Aucune entrée dans le journal d'audit.");

        return $entree;
    }
}
