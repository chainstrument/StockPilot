# Indicateurs (module Python)

[← Sommaire](README.md)

Le module `analytics/` calcule des indicateurs de pilotage à partir des mouvements de stock. Les agrégations lourdes sont faites en SQL (CTE, fonctions de fenêtrage). Les calculs statistiques et les classements sont faits avec pandas.

---

## 1. Conventions

- Seuls les magasins actifs et les produits actifs sont pris en compte, sauf mention contraire.
- Une « journée » va de 00:00 à 23:59, heure de Paris.
- **Les ventes sont uniquement les mouvements `VENTE`.** Pertes et transferts sont exclus ([RG-MVT-01](regles-de-gestion.md#3-stock-et-mouvements-mvt)).
- Quand un indicateur est **non calculable** (division par zéro, historique insuffisant), sa valeur est `NULL` et la raison est notée dans `details`. Elle n'est jamais remplacée par 0.

## 2. Définitions

### KPI-01 — Taux de rupture

> Nombre de couples produit / magasin paramétrés en rupture ÷ nombre de couples produit / magasin paramétrés

- « Paramétré » : le couple a un seuil de réassort ([RG-REA-01](regles-de-gestion.md#4-réassort-rea)).
- Mesure à l'instant du calcul. Calculé par magasin et pour l'ensemble des magasins.

### KPI-02 — Rotation des stocks

> Quantité vendue sur 90 jours ÷ stock moyen sur 90 jours

- Stock moyen : moyenne des stocks de fin de journée sur la période, reconstitués à partir des mouvements (somme cumulée avec `SUM() OVER (ORDER BY jour)`).
- Calculé par produit et magasin, puis agrégé par magasin.
- Stock moyen nul : non calculable.

### KPI-03 — Couverture en jours

> Stock courant ÷ (quantité vendue sur 30 jours ÷ 30)

- Calculé par produit et magasin.
- Aucune vente sur 30 jours : non calculable, motif `pas de ventes`.

### KPI-04 — Produits dormants

Produits dont le stock total est supérieur à 0 et qui n'ont aucune vente depuis 60 jours. Un produit jamais vendu est dormant s'il existe depuis plus de 60 jours.

- Le résultat donne le nombre de produits dormants et la valeur immobilisée (stock × prix d'achat).

### KPI-05 — Classification ABC

Classement des produits selon leur chiffre d'affaires sur 90 jours (somme des quantités × prix unitaire enregistré sur chaque vente) :

| Classe | Règle |
|---|---|
| A | Produits qui cumulent les 80 premiers % du chiffre d'affaires |
| B | Produits qui cumulent les 15 % suivants |
| C | Tous les autres, y compris les produits sans vente |

Ce classement sert à prioriser l'attention : une rupture sur un produit A est plus grave que sur un produit C.

### KPI-06 — Seuil suggéré

Seuil de réassort recommandé pour chaque couple produit / magasin, calculé selon la formule classique du stock de sécurité :

> Seuil suggéré = μ × D + z × σ × √D

| Symbole | Signification | Valeur |
|---|---|---|
| μ | Ventes moyennes par jour sur 30 jours | calculée |
| σ | Écart-type des ventes par jour sur 30 jours | calculé |
| D | Délai de réapprovisionnement en jours | paramètre, 2 par défaut |
| z | Coefficient du taux de service visé | 1,65 (taux de service de 95 %) |

- Le résultat est arrondi à l'entier supérieur.
- Moins de 14 jours de ventes : non calculable, motif `historique insuffisant`.
- Le seuil suggéré est un **conseil**. Le gestionnaire décide de l'appliquer (US-23), et le seuil n'est jamais modifié automatiquement.

## 3. Stockage

Les résultats sont enregistrés dans `kpi_snapshot` :

| Colonne | Contenu |
|---|---|
| `date_calcul` | Date du calcul (une par jour) |
| `indicateur` | `KPI-01` … `KPI-06` |
| `point_de_vente_id` | Magasin concerné, ou `NULL` pour l'ensemble |
| `produit_id` | Produit concerné, ou `NULL` pour un indicateur agrégé |
| `valeur` | Valeur numérique, ou `NULL` si non calculable |
| `details` | JSON : motif de non-calcul, classe ABC, valeur immobilisée… |

Relancer le calcul le même jour remplace l'instantané du jour. Les instantanés sont conservés 2 ans.

## 4. Exécution

- Planifié chaque nuit à 02:00 (service dédié dans Docker Compose).
- Lancement manuel : `make kpi`.
- Le calcul se fait en une seule transaction : un échec laisse l'instantané précédent intact.
- Le module journalise sa durée et le nombre de lignes produites. Il ne journalise aucune donnée métier.

## 5. Tests

- Jeu de données fixe et réduit (quelques produits sur 90 jours), avec les résultats attendus calculés à la main et documentés dans le test.
- Chaque cas « non calculable » est testé.
- Les requêtes SQL sont testées contre un vrai PostgreSQL (service de CI), et non avec des données simulées.

## 6. Exécution et droits

Le module se connecte avec un rôle PostgreSQL dédié, `stockpilot_analytics` :

| Droit | Objets |
|---|---|
| `SELECT` | Produits, catégories, points de vente, stock, mouvements |
| aucun | Utilisateurs, journal d'audit, jetons — **le module n'accède à aucune donnée personnelle** ([rgpd.md](rgpd.md#3-minimisation)) |
| `EXECUTE` | Fonction `kpi_enregistrer(...)`, déclarée `SECURITY DEFINER` : seul moyen d'écrire dans `kpi_snapshot` |

Les mouvements contiennent l'identifiant de leur auteur. Le module lit donc les mouvements à travers une **vue** qui ne contient pas cette colonne.
