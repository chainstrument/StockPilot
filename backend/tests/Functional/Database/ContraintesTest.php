<?php

declare(strict_types=1);

namespace App\Tests\Functional\Database;

use App\Enum\ActionAudit;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * La base applique elle-même les règles de gestion et les droits du rôle applicatif :
 * même un bogue dans l'application ne peut pas y écrire de données incohérentes.
 *
 * Les requêtes passent par la connexion de l'application (rôle stockpilot_app).
 */
final class ContraintesTest extends KernelTestCase
{
    private const string CHECK = '23514';
    private const string UNICITE = '23505';
    private const string DROIT_INSUFFISANT = '42501';

    private Connection $db;

    protected function setUp(): void
    {
        $this->db = static::getContainer()->get(Connection::class);
    }

    public function testLesTestsUtilisentLeRoleApplicatif(): void
    {
        self::assertSame('stockpilot_app', $this->db->fetchOne('SELECT current_user'));
    }

    // Catalogue

    public function testReferenceInvalideRefusee(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->produit(['reference' => 'ref en minuscules']));
    }

    public function testEanInvalideRefuse(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->produit(['ean' => '12345']));
    }

    public function testPrixNegatifRefuse(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->produit(['prix_achat' => -1]));
    }

    public function testReferenceEnDoubleRefusee(): void
    {
        $this->produit(['reference' => 'TST-0001']);

        $this->assertRefuse(self::UNICITE, fn () => $this->produit(['reference' => 'TST-0001']));
    }

    // Points de vente

    public function testUnSeulEntrepotActif(): void
    {
        $this->pointDeVente('ENT1', 'ENTREPOT');

        $this->assertRefuse(self::UNICITE, fn () => $this->pointDeVente('ENT2', 'ENTREPOT'));
    }

    public function testUnEntrepotInactifPeutCoexister(): void
    {
        $this->pointDeVente('ENT1', 'ENTREPOT');
        $this->db->executeStatement("INSERT INTO point_de_vente (code, nom, ville, type, actif) VALUES ('ENT2', 'Ancien entrepôt', 'Lyon', 'ENTREPOT', false)");

        self::assertSame(2, (int) $this->db->fetchOne("SELECT count(*) FROM point_de_vente WHERE type = 'ENTREPOT'"));
    }

    // Stock

    public function testStockNegatifRefuse(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->stock(quantite: -1));
    }

    public function testQuantiteCibleInferieureAuSeuilRefusee(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->stock(seuil: 5, cible: 5));
    }

    // Mouvements

    public function testVenteAvecQuantitePositiveRefusee(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->mouvement('VENTE', 3, prixUnitaire: 999));
    }

    public function testVenteSansPrixRefusee(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->mouvement('VENTE', -1));
    }

    public function testPerteSansMotifRefusee(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->mouvement('PERTE', -1));
    }

    public function testMouvementDeTransfertSansTransfertRefuse(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->mouvement('TRANSFERT_ENTREE', 2));
    }

    public function testMouvementValideAccepte(): void
    {
        $this->mouvement('VENTE', -2, prixUnitaire: 1290);

        self::assertSame(1, (int) $this->db->fetchOne('SELECT count(*) FROM mouvement'));
    }

    // Réassort

    public function testUneSeulePropositionEnAttenteParCouple(): void
    {
        $produit = $this->produit();
        $magasin = $this->pointDeVente();
        $this->proposition($produit, $magasin);

        $this->assertRefuse(self::UNICITE, fn () => $this->proposition($produit, $magasin));
    }

    public function testRefusSansMotifRefuse(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->proposition($this->produit(), $this->pointDeVente(), 'REFUSEE'));
    }

    // Utilisateurs

    public function testEmailEnMajusculesRefuse(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->utilisateur('Camille@StockPilot.local'));
    }

    // Journal d'audit

    public function testChaqueActionEstAccepteeParLaBase(): void
    {
        foreach (ActionAudit::cases() as $action) {
            $this->entreeAudit($action->value, $action->estUnEvenementDeConnexion() ? '203.0.113.7' : null);
        }

        self::assertSame(\count(ActionAudit::cases()), (int) $this->db->fetchOne('SELECT count(*) FROM journal_audit'));
    }

    public function testActionInconnueRefusee(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->entreeAudit('ACTION_INCONNUE'));
    }

    public function testAdresseIpRefuseeHorsConnexion(): void
    {
        $this->assertRefuse(self::CHECK, fn () => $this->entreeAudit('PERTE', '203.0.113.7')); // RG-SEC-11
    }

    // Droits du rôle applicatif

    public function testMouvementNonModifiable(): void
    {
        $this->assertRefuse(self::DROIT_INSUFFISANT, fn () => $this->db->executeStatement('UPDATE mouvement SET quantite = 1'));
    }

    public function testMouvementNonSupprimable(): void
    {
        $this->assertRefuse(self::DROIT_INSUFFISANT, fn () => $this->db->executeStatement('DELETE FROM mouvement'));
    }

    public function testTransfertNonModifiable(): void
    {
        $this->assertRefuse(self::DROIT_INSUFFISANT, fn () => $this->db->executeStatement('UPDATE transfert SET cree_le = now()'));
    }

    public function testJournalAuditNonModifiable(): void
    {
        $this->assertRefuse(self::DROIT_INSUFFISANT, fn () => $this->db->executeStatement('UPDATE journal_audit SET avant = NULL'));
    }

    public function testJournalAuditNonSupprimable(): void
    {
        $this->assertRefuse(self::DROIT_INSUFFISANT, fn () => $this->db->executeStatement('DELETE FROM journal_audit'));
    }

    public function testJournalAuditNonVidable(): void
    {
        $this->assertRefuse(self::DROIT_INSUFFISANT, fn () => $this->db->executeStatement('TRUNCATE journal_audit'));
    }

    public function testCreationDeTableInterdite(): void
    {
        $this->assertRefuse(self::DROIT_INSUFFISANT, fn () => $this->db->executeStatement('CREATE TABLE intrusion (id INT)'));
    }

    public function testSuppressionDeTableInterdite(): void
    {
        $this->assertRefuse(self::DROIT_INSUFFISANT, fn () => $this->db->executeStatement('DROP TABLE produit'));
    }

    public function testTableDesMigrationsInaccessible(): void
    {
        $this->assertRefuse(self::DROIT_INSUFFISANT, fn () => $this->db->fetchOne('SELECT count(*) FROM doctrine_migration_versions'));
    }

    // Outils

    private function assertRefuse(string $sqlState, callable $operation): void
    {
        try {
            $operation();
        } catch (DriverException $exception) {
            self::assertSame($sqlState, $exception->getSQLState(), $exception->getMessage());

            return;
        }

        self::fail(\sprintf("L'opération aurait dû être refusée par la base (SQLSTATE %s).", $sqlState));
    }

    /**
     * @param array<string, mixed> $valeurs
     */
    private function produit(array $valeurs = []): int
    {
        $valeurs += ['reference' => 'TST-'.random_int(1000, 9999), 'ean' => null, 'prix_achat' => 100];
        $categorie = $this->db->fetchOne('INSERT INTO categorie (libelle) VALUES (?) RETURNING id', ['Catégorie '.uniqid()]);

        return (int) $this->db->fetchOne(
            'INSERT INTO produit (reference, ean, libelle, categorie_id, prix_achat, prix_vente, actif, cree_le)
             VALUES (?, ?, ?, ?, ?, 150, true, now()) RETURNING id',
            [$valeurs['reference'], $valeurs['ean'], 'Produit de test', $categorie, $valeurs['prix_achat']],
        );
    }

    private function pointDeVente(?string $code = null, string $type = 'MAGASIN'): int
    {
        return (int) $this->db->fetchOne(
            "INSERT INTO point_de_vente (code, nom, ville, type, actif) VALUES (?, 'Point de vente de test', 'Lyon', ?, true) RETURNING id",
            [$code ?? 'T'.random_int(100, 999), $type],
        );
    }

    private function utilisateur(?string $email = null): int
    {
        return (int) $this->db->fetchOne(
            "INSERT INTO utilisateur (email, nom, role, actif, cree_le) VALUES (?, 'Utilisateur de test', 'ROLE_MANAGER', true, now()) RETURNING id",
            [$email ?? uniqid().'@stockpilot.local'],
        );
    }

    private function stock(int $quantite = 0, ?int $seuil = null, ?int $cible = null): void
    {
        $this->db->executeStatement(
            'INSERT INTO stock_pdv (produit_id, point_de_vente_id, quantite, seuil, quantite_cible) VALUES (?, ?, ?, ?, ?)',
            [$this->produit(), $this->pointDeVente(), $quantite, $seuil, $cible],
        );
    }

    private function mouvement(string $type, int $quantite, ?int $prixUnitaire = null): void
    {
        $this->db->executeStatement(
            'INSERT INTO mouvement (type, produit_id, point_de_vente_id, quantite, prix_unitaire, auteur_id, cree_le)
             VALUES (?, ?, ?, ?, ?, ?, now())',
            [$type, $this->produit(), $this->pointDeVente(), $quantite, $prixUnitaire, $this->utilisateur()],
        );
    }

    private function proposition(int $produit, int $magasin, string $statut = 'EN_ATTENTE'): void
    {
        $this->db->executeStatement(
            'INSERT INTO proposition_reassort (produit_id, magasin_id, quantite_calculee, statut, modifiee, cree_le, mis_a_jour_le)
             VALUES (?, ?, 5, ?, false, now(), now())',
            [$produit, $magasin, $statut],
        );
    }

    private function entreeAudit(string $action, ?string $adresseIp = null): void
    {
        $this->db->executeStatement(
            'INSERT INTO journal_audit (action, adresse_ip, cree_le) VALUES (?, ?, now())',
            [$action, $adresseIp],
        );
    }
}
