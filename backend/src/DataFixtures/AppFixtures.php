<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Mouvement;
use App\Entity\PointDeVente;
use App\Entity\Produit;
use App\Entity\StockPdv;
use App\Entity\Transfert;
use App\Entity\Utilisateur;
use App\Enum\MotifPerte;
use App\Enum\Role;
use App\Enum\TypeMouvement;
use App\Enum\TypePointDeVente;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Faker\Generator;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Jeu de démonstration : une enseigne de bricolage fictive, un entrepôt et cinq magasins,
 * 60 jours d'activité simulée.
 *
 * Toutes les données sont générées : aucune donnée réelle (rgpd.md). Les EAN utilisent
 * le préfixe 200, réservé à l'usage interne, et ne correspondent à aucun produit du commerce.
 *
 * La simulation respecte les règles de gestion : le stock n'est jamais négatif et reste
 * égal à la somme des mouvements (RG-MVT-04, RG-MVT-06). Les deux derniers jours, aucun
 * magasin n'est réapprovisionné : des produits restent sous leur seuil, prêts pour le
 * calcul du réassort.
 */
final class AppFixtures extends Fixture
{
    /** Mot de passe des comptes de démonstration (développement et tests uniquement) */
    public const string MOT_DE_PASSE_DEMO = 'StockPilot-demo-2026';

    private const int GRAINE = 2026;
    private const int JOURS_HISTORIQUE = 60;
    private const int JOURS_SANS_REASSORT = 2;
    private const int TAILLE_LOT = 2000;

    /** Code => [libellé, prix d'achat min et max en euros, produits] */
    private const array CATALOGUE = [
        'OUT' => ['Outillage à main', 3, 25, ['Marteau de menuisier', 'Tournevis plat', 'Tournevis cruciforme', 'Pince universelle', 'Clé à molette', 'Scie à métaux', 'Niveau à bulle', 'Mètre ruban 5 m', 'Cutter', 'Maillet caoutchouc', 'Jeu de clés Allen', 'Serre-joint']],
        'ELP' => ['Outillage électroportatif', 35, 180, ['Perceuse-visseuse 18 V', 'Meuleuse 125 mm', 'Ponceuse orbitale', 'Scie sauteuse', 'Perforateur SDS', 'Batterie 18 V 4 Ah', 'Chargeur rapide', 'Décapeur thermique', 'Scie circulaire', 'Rabot électrique']],
        'QUI' => ['Quincaillerie', 2, 12, ['Vis à bois 4x40 (boîte de 200)', 'Chevilles nylon 6 mm (x100)', 'Clous tête plate (1 kg)', 'Boulons M8 (x50)', 'Charnière acier', "Équerre d'assemblage", 'Crochet mural', 'Cadenas laiton 40 mm', 'Rondelles M6 (x100)', 'Tire-fond 8x60 (x25)']],
        'PEI' => ['Peinture', 4, 60, ['Peinture murale blanche 10 L', 'Sous-couche 2,5 L', 'Lasure chêne 1 L', 'Rouleau 180 mm', 'Pinceau plat 50 mm', 'Ruban de masquage', 'Bâche de protection', 'Enduit de rebouchage', 'Bac à peinture', 'White-spirit 1 L']],
        'ELE' => ['Électricité', 2, 40, ['Ampoule LED E27', 'Rallonge 5 m', 'Multiprise 4 prises', 'Interrupteur va-et-vient', 'Prise murale 16 A', 'Câble 3G1,5 (10 m)', 'Gaine ICTA 20 mm (25 m)', 'Disjoncteur 16 A', "Boîte d'encastrement", 'Dominos de connexion (x10)']],
        'PLO' => ['Plomberie', 3, 70, ["Robinet d'arrêt 1/2", 'Flexible de douche 1,5 m', "Siphon d'évier", 'Ruban téflon', 'Joints fibre (x10)', 'Raccord laiton 15x21', 'Tube PER 16 mm (10 m)', 'Mitigeur lavabo', 'Pomme de douche', 'Colle PVC 250 ml']],
        'JAR' => ['Jardin', 4, 120, ["Tuyau d'arrosage 25 m", 'Sécateur', 'Râteau', 'Bêche', 'Gants de jardinage', 'Terreau 40 L', 'Arrosoir 10 L', 'Taille-haie électrique', 'Brouette 90 L', "Pistolet d'arrosage"]],
        'SEC' => ['Sécurité', 3, 50, ['Lunettes de protection', 'Casque antibruit', 'Masques FFP2 (x10)', 'Gants anti-coupure', 'Chaussures de sécurité', 'Gilet haute visibilité', 'Détecteur de fumée', 'Extincteur 2 kg', 'Trousse de secours', 'Genouillères']],
    ];

    /** Code => [nom, ville, coefficient de fréquentation] */
    private const array MAGASINS = [
        'LYO' => ['Magasin de Lyon', 'Lyon', 1.4],
        'GRE' => ['Magasin de Grenoble', 'Grenoble', 1.0],
        'ANN' => ["Magasin d'Annecy", 'Annecy', 1.1],
        'STE' => ['Magasin de Saint-Étienne', 'Saint-Étienne', 0.8],
        'VAL' => ['Magasin de Valence', 'Valence', 0.7],
    ];

    private ObjectManager $manager;
    private Generator $faker;
    private int $enAttente = 0;

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $this->manager = $manager;
        $this->faker = Factory::create('fr_FR');
        mt_srand(self::GRAINE);

        $aujourdhui = new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris'));

        $entrepot = new PointDeVente('ENT', 'Entrepôt central', 'Lyon', TypePointDeVente::Entrepot);
        $manager->persist($entrepot);

        $magasins = [];
        foreach (self::MAGASINS as $code => [$nom, $ville]) {
            $magasins[$code] = new PointDeVente($code, $nom, $ville, TypePointDeVente::Magasin);
            $manager->persist($magasins[$code]);
        }

        $gestionnaireEntrepot = $this->utilisateur('entrepot@stockpilot.local', Role::Manager, [$entrepot]);
        $gestionnaireMagasins = $this->utilisateur('magasins@stockpilot.local', Role::Manager, array_values($magasins));
        $this->utilisateur('admin@stockpilot.local', Role::Admin);
        $this->utilisateur('lecteur@stockpilot.local', Role::Viewer);

        $produits = $this->catalogue($aujourdhui->modify('-90 days'));

        $this->simuler($produits, $entrepot, $magasins, $gestionnaireEntrepot, $gestionnaireMagasins, $aujourdhui);

        $manager->flush();
    }

    /**
     * @param list<PointDeVente> $rattachements
     */
    private function utilisateur(string $email, Role $role, array $rattachements = []): Utilisateur
    {
        $utilisateur = new Utilisateur($email, $this->faker->name(), $role);
        $utilisateur->definirMotDePasse($this->hasher->hashPassword($utilisateur, self::MOT_DE_PASSE_DEMO));

        foreach ($rattachements as $pointDeVente) {
            $utilisateur->rattacher($pointDeVente);
        }

        $this->manager->persist($utilisateur);

        return $utilisateur;
    }

    /**
     * @return list<array{produit: Produit, demande: float}> produits actifs et leur demande
     *                                                       moyenne par jour et par magasin
     */
    private function catalogue(\DateTimeImmutable $creeLe): array
    {
        $produits = [];
        $numero = 0;

        foreach (self::CATALOGUE as $code => [$libelle, $prixMin, $prixMax, $noms]) {
            $categorie = new Categorie($libelle);
            $this->manager->persist($categorie);

            foreach ($noms as $i => $nom) {
                ++$numero;
                $prixAchat = (int) round($this->faker->randomFloat(2, $prixMin, $prixMax) * 100);
                // Prix de vente « psychologique », terminé par 9 centimes
                $prixVente = (int) (ceil($prixAchat * $this->faker->randomFloat(2, 1.35, 1.9) / 10) * 10 - 1);

                $produit = new Produit(\sprintf('%s-%04d', $code, $i + 1), $nom, $categorie, $prixAchat, $prixVente, $creeLe);
                $produit->setEan(self::ean($numero));
                $this->manager->persist($produit);

                // Quelques produits retirés de la vente, sans stock ni historique
                if (0 === $numero % 29) {
                    $produit->desactiver();
                    continue;
                }

                $produits[] = ['produit' => $produit, 'demande' => $this->demande()];
            }
        }

        return $produits;
    }

    /**
     * Demande moyenne par jour et par magasin : quelques produits phares, une majorité
     * de produits courants, une traîne de produits lents et 10 % de produits dormants.
     */
    private function demande(): float
    {
        $tirage = mt_rand(1, 100);

        return match (true) {
            $tirage <= 10 => 0.0,
            $tirage <= 25 => $this->faker->randomFloat(2, 1.5, 4),
            $tirage <= 70 => $this->faker->randomFloat(2, 0.4, 1.5),
            default => $this->faker->randomFloat(2, 0.05, 0.4),
        };
    }

    /**
     * @param list<array{produit: Produit, demande: float}> $produits
     * @param array<string, PointDeVente>                   $magasins
     */
    private function simuler(
        array $produits,
        PointDeVente $entrepot,
        array $magasins,
        Utilisateur $gestionnaireEntrepot,
        Utilisateur $gestionnaireMagasins,
        \DateTimeImmutable $aujourdhui,
    ): void {
        // Stocks et paramètres de réassort
        $stocksEntrepot = [];
        $stocksMagasins = [];
        $besoinTotal = [];

        foreach ($produits as $p => ['produit' => $produit, 'demande' => $demande]) {
            $stocksEntrepot[$p] = $this->stock($produit, $entrepot);
            $besoinTotal[$p] = 0;

            foreach ($magasins as $code => $magasin) {
                $demandeMagasin = $demande * self::MAGASINS[$code][2];
                $seuil = max(2, (int) ceil($demandeMagasin * 4));
                $cible = $seuil + max(4, (int) ceil($demandeMagasin * 8));

                $stock = $this->stock($produit, $magasin);
                $stock->parametrerReassort($seuil, $cible);
                $stocksMagasins[$p][$code] = $stock;
                $besoinTotal[$p] += $cible;
            }
        }

        for ($jour = -self::JOURS_HISTORIQUE; $jour < 0; ++$jour) {
            $date = $aujourdhui->modify("$jour days");
            $reassortPossible = $jour < -self::JOURS_SANS_REASSORT;

            foreach ($produits as $p => ['produit' => $produit, 'demande' => $demande]) {
                $stockEntrepot = $stocksEntrepot[$p];

                // 06:00 : réception à l'entrepôt, à l'ouverture puis chaque semaine si besoin
                if ($jour === -self::JOURS_HISTORIQUE || (0 === $jour % 7 && $stockEntrepot->getQuantite() < $besoinTotal[$p])) {
                    $this->mouvement(TypeMouvement::Reception, $stockEntrepot, 2 * $besoinTotal[$p], $gestionnaireEntrepot, $date->setTime(6, 0));
                }

                foreach ($magasins as $code => $magasin) {
                    $stock = $stocksMagasins[$p][$code];

                    // 07:00 : transfert depuis l'entrepôt quand le stock passe sous le seuil
                    if ($reassortPossible && $stock->getQuantite() < (int) $stock->getSeuil()) {
                        $quantite = min((int) $stock->getQuantiteCible() - $stock->getQuantite(), $stockEntrepot->getQuantite());
                        if ($quantite > 0) {
                            $this->transfert($stockEntrepot, $stock, $quantite, $gestionnaireEntrepot, $date->setTime(7, 0));
                        }
                    }

                    // 12:00 : perte occasionnelle
                    if ($stock->getQuantite() > 0 && mt_rand(1, 1000) <= 3) {
                        $this->mouvement(TypeMouvement::Perte, $stock, -1, $gestionnaireMagasins, $date->setTime(12, 0),
                            motif: $this->faker->randomElement(MotifPerte::cases()));
                    }

                    // 19:00 : ventes de la journée, dans la limite du stock
                    $ventes = min($this->poisson($demande * self::MAGASINS[$code][2]), $stock->getQuantite());
                    if ($ventes > 0) {
                        $this->mouvement(TypeMouvement::Vente, $stock, -$ventes, $gestionnaireMagasins, $date->setTime(19, 0),
                            prixUnitaire: $produit->getPrixVente());
                    }

                    // 20:00 : écart d'inventaire occasionnel
                    if (mt_rand(1, 1000) <= 2) {
                        $ecart = $stock->getQuantite() > 0 && mt_rand(0, 1) ? -1 : 1;
                        $this->mouvement(TypeMouvement::Ajustement, $stock, $ecart, $gestionnaireMagasins, $date->setTime(20, 0),
                            commentaire: 'Écart constaté lors de l\'inventaire tournant');
                        $stock->marquerInventaire($date->setTime(20, 0));
                    }
                }
            }
        }
    }

    private function stock(Produit $produit, PointDeVente $pointDeVente): StockPdv
    {
        $stock = new StockPdv($produit, $pointDeVente);
        $this->manager->persist($stock);

        return $stock;
    }

    private function transfert(StockPdv $origine, StockPdv $destination, int $quantite, Utilisateur $auteur, \DateTimeImmutable $date): void
    {
        $transfert = new Transfert($origine->getPointDeVente(), $destination->getPointDeVente(), $auteur, $date);
        $this->manager->persist($transfert);

        $this->mouvement(TypeMouvement::TransfertSortie, $origine, -$quantite, $auteur, $date, transfert: $transfert);
        $this->mouvement(TypeMouvement::TransfertEntree, $destination, $quantite, $auteur, $date, transfert: $transfert);
    }

    private function mouvement(
        TypeMouvement $type,
        StockPdv $stock,
        int $quantite,
        Utilisateur $auteur,
        \DateTimeImmutable $date,
        ?int $prixUnitaire = null,
        ?MotifPerte $motif = null,
        ?string $commentaire = null,
        ?Transfert $transfert = null,
    ): void {
        $this->manager->persist(new Mouvement(
            $type, $stock->getProduit(), $stock->getPointDeVente(), $quantite, $auteur,
            $prixUnitaire, $motif, $commentaire, $transfert, $date,
        ));
        $stock->ajouter($quantite);

        if (++$this->enAttente >= self::TAILLE_LOT) {
            $this->manager->flush();
            $this->enAttente = 0;
        }
    }

    /** Tirage selon une loi de Poisson (algorithme de Knuth) */
    private function poisson(float $moyenne): int
    {
        if ($moyenne <= 0) {
            return 0;
        }

        $limite = exp(-$moyenne);
        $k = 0;
        $produit = 1.0;

        do {
            ++$k;
            $produit *= mt_rand() / mt_getrandmax();
        } while ($produit > $limite);

        return $k - 1;
    }

    /** EAN-13 à usage interne (préfixe 200), avec sa clé de contrôle */
    private static function ean(int $numero): string
    {
        $base = '200'.str_pad((string) $numero, 9, '0', \STR_PAD_LEFT);

        $somme = 0;
        foreach (str_split($base) as $position => $chiffre) {
            $somme += (int) $chiffre * (0 === $position % 2 ? 1 : 3);
        }

        return $base.(10 - $somme % 10) % 10;
    }
}
