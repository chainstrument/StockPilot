<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\DataFixtures\AppFixtures;
use App\Repository\UtilisateurRepository;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Le jeu de démonstration respecte les règles de gestion. Il est chargé avec le rôle
 * applicatif, qui ne peut qu'insérer des mouvements : aucune donnée n'y est corrigée après coup.
 *
 * Un seul test, car le chargement prend une dizaine de secondes.
 */
final class FixturesTest extends KernelTestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        $container = static::getContainer();
        $this->db = $container->get(Connection::class);

        $fixtures = $container->get('doctrine.fixtures.loader')->getFixtures();
        (new ORMExecutor($container->get(EntityManagerInterface::class)))->execute($fixtures, append: true);
    }

    public function testJeuDeDemonstrationCoherent(): void
    {
        // Comptes de démonstration
        self::assertSame(
            ['admin@stockpilot.local', 'entrepot@stockpilot.local', 'lecteur@stockpilot.local', 'magasins@stockpilot.local'],
            $this->db->fetchFirstColumn('SELECT email FROM utilisateur ORDER BY email'),
        );

        // RG-MVT-06 : le stock courant est égal à la somme des mouvements
        self::assertSame(0, $this->compter(
            'SELECT count(*) FROM stock_pdv s
             LEFT JOIN (SELECT produit_id, point_de_vente_id, sum(quantite) AS total FROM mouvement GROUP BY 1, 2) m
               USING (produit_id, point_de_vente_id)
             WHERE s.quantite <> coalesce(m.total, 0)',
        ));

        // RG-MVT-04 : le stock n'est négatif à aucun moment de l'historique
        self::assertSame(0, $this->compter(
            'SELECT count(*) FROM (
                SELECT sum(quantite) OVER (PARTITION BY produit_id, point_de_vente_id ORDER BY cree_le, id) AS solde
                FROM mouvement
             ) historique WHERE solde < 0',
        ));

        // Un transfert = une sortie et une entrée de même quantité
        self::assertSame(0, $this->compter(
            'SELECT count(*) FROM (
                SELECT transfert_id FROM mouvement WHERE transfert_id IS NOT NULL
                GROUP BY transfert_id HAVING count(*) <> 2 OR sum(quantite) <> 0
             ) incoherents',
        ));

        // Des produits restent sous le seuil, pour démontrer le réassort
        self::assertGreaterThan(0, $this->compter('SELECT count(*) FROM stock_pdv WHERE quantite < seuil'));

        $this->verifierEan();
        $this->verifierMotDePasse();
    }

    private function verifierEan(): void
    {
        foreach ($this->db->fetchFirstColumn('SELECT ean FROM produit') as $ean) {
            self::assertIsString($ean);
            self::assertStringStartsWith('200', $ean, 'Préfixe à usage interne');
            self::assertTrue(self::cleEanValide($ean), "Clé de contrôle invalide : $ean");
        }
    }

    private function verifierMotDePasse(): void
    {
        $admin = static::getContainer()->get(UtilisateurRepository::class)->findOneBy(['email' => 'admin@stockpilot.local']);
        self::assertNotNull($admin);

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($admin, AppFixtures::MOT_DE_PASSE_DEMO));
        self::assertNotSame(AppFixtures::MOT_DE_PASSE_DEMO, $admin->getPassword(), 'Le mot de passe est stocké haché');
    }

    private function compter(string $sql): int
    {
        return (int) $this->db->fetchOne($sql);
    }

    private static function cleEanValide(string $ean): bool
    {
        $somme = 0;
        foreach (str_split($ean) as $position => $chiffre) {
            $somme += (int) $chiffre * (0 === $position % 2 ? 1 : 3);
        }

        return 0 === $somme % 10;
    }
}
