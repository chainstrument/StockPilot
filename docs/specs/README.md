# Spécifications fonctionnelles — StockPilot

| | |
|---|---|
| Statut | Brouillon |
| Version | 0.1 |
| Date | 19/12/2026 |

## Sommaire

| Document | Contenu |
|---|---|
| Ce fichier | Objet, périmètre, acteurs, glossaire, modèle de données, exigences non fonctionnelles |
| [Règles de gestion](regles-de-gestion.md) | Règles numérotées `RG-xxx` : catalogue, stock, mouvements, réassort, import CSV |
| [Récits utilisateur](user-stories.md) | Récits `US-xx` avec critères d'acceptation, regroupés par version, et liste des écrans |
| [Indicateurs](indicateurs.md) | Définition et calcul des indicateurs du module Python |
| [Sécurité](securite.md) | Authentification, autorisations, journal d'audit, correspondance OWASP |
| [RGPD](rgpd.md) | Registre des traitements, minimisation, droits des personnes, anonymisation |

Les règles et les récits portent un identifiant stable. Les issues GitHub et les tests y font référence, par exemple `Closes #12 — US-17, RG-REA-06`.

---

## 1. Objet

StockPilot gère le stock d'un distributeur qui approvisionne plusieurs magasins depuis un entrepôt central. L'application :

- tient le stock de chaque produit dans chaque point de vente, à partir des mouvements enregistrés ;
- détecte les produits à réapprovisionner et propose des transferts depuis l'entrepôt ;
- permet à un gestionnaire de valider, modifier ou refuser ces propositions ;
- calcule des indicateurs de pilotage (ruptures, rotation, couverture, produits dormants).

## 2. Périmètre

### Inclus

- Catalogue produits et catégories, import et export CSV
- Points de vente : un entrepôt et plusieurs magasins
- Mouvements de stock : réceptions, ventes, pertes, transferts, ajustements d'inventaire
- Calcul, validation et exécution du réassort
- Tableau de bord et indicateurs calculés en Python
- Gestion des utilisateurs, des rôles et du journal d'audit
- Conformité RGPD : information, export des données personnelles, anonymisation

### Exclus (version 1)

| Hors périmètre | Conséquence |
|---|---|
| Commandes fournisseurs | Les réceptions à l'entrepôt sont saisies manuellement |
| Caisse et encaissement | Les ventes sont saisies manuellement ; l'historique de démonstration est généré par les fixtures |
| Stock en transit | Un transfert validé est immédiat : sortie de l'entrepôt et entrée en magasin dans la même transaction |
| Plusieurs entrepôts, plusieurs sociétés, plusieurs devises | Un seul entrepôt, montants en euros |
| Données clients | Les ventes ne sont rattachées à aucun client |
| Application mobile | Interface web responsive uniquement |

## 3. Acteurs et droits

| Acteur | Description |
|---|---|
| Administrateur (`ROLE_ADMIN`) | Paramètre l'application : utilisateurs, catalogue, points de vente. A tous les droits. |
| Gestionnaire (`ROLE_MANAGER`) | Rattaché à un ou plusieurs points de vente. Saisit les mouvements et les inventaires, règle les seuils et traite le réassort **uniquement sur ses points de vente**. |
| Lecteur (`ROLE_VIEWER`) | Consulte le stock, les mouvements et le tableau de bord. Aucune écriture. |
| Système | Tâches planifiées : calcul du réassort, purge des journaux. |
| Module d'indicateurs | Processus Python au compte de base de données restreint (voir [indicateurs](indicateurs.md#6-exécution-et-droits)). |

### Matrice des droits

✅ autorisé · 🔸 autorisé sur les points de vente auxquels l'utilisateur est rattaché · — refusé

| Action | Admin | Gestionnaire | Lecteur |
|---|:-:|:-:|:-:|
| Consulter le catalogue, le stock, les mouvements, le tableau de bord | ✅ | ✅ | ✅ |
| Créer ou modifier des produits et catégories, importer le catalogue | ✅ | — | — |
| Exporter le catalogue | ✅ | ✅ | ✅ |
| Gérer les points de vente | ✅ | — | — |
| Saisir une réception, une vente, une perte | ✅ | 🔸 | — |
| Faire un inventaire (ajustement) | ✅ | 🔸 | — |
| Modifier les seuils de réassort | ✅ | 🔸 (magasin de destination) | — |
| Valider ou refuser une proposition de réassort | ✅ | 🔸 (entrepôt d'origine) | — |
| Lancer le calcul du réassort manuellement | ✅ | — | — |
| Gérer les utilisateurs, anonymiser un compte | ✅ | — | — |
| Consulter le journal d'audit | ✅ | — | — |
| Consulter et exporter ses propres données personnelles | ✅ | ✅ | ✅ |

Les droits limités aux points de vente de rattachement (🔸) sont contrôlés par des *voters* Symfony, pas seulement par le rôle (voir [RG-SEC-06](securite.md#2-autorisations)).

## 4. Glossaire

| Terme | Définition |
|---|---|
| Point de vente (PDV) | Lieu qui détient du stock : l'entrepôt ou un magasin |
| Mouvement | Variation de stock datée, typée et attribuée à un utilisateur. Un mouvement n'est jamais modifié. |
| Stock courant | Quantité disponible d'un produit dans un PDV, égale à la somme de ses mouvements |
| Seuil de réassort | Quantité en dessous de laquelle un magasin doit être réapprovisionné |
| Quantité cible | Quantité visée après réapprovisionnement |
| Proposition de réassort | Transfert suggéré par le système, en attente de décision |
| Transfert | Couple de mouvements : sortie de l'entrepôt et entrée en magasin |
| Rupture | Stock courant égal à 0 sur un couple produit / magasin paramétré |
| Instantané d'indicateurs | Résultat d'un calcul d'indicateurs à une date donnée (`kpi_snapshot`) |

## 5. Modèle de données

Ce modèle est conceptuel : les noms de tables et de colonnes seront fixés à l'implémentation.

```mermaid
erDiagram
    CATEGORIE ||--o{ PRODUIT : "classe"
    PRODUIT ||--o{ STOCK_PDV : "est stocké dans"
    POINT_DE_VENTE ||--o{ STOCK_PDV : "détient"
    PRODUIT ||--o{ MOUVEMENT : "concerne"
    POINT_DE_VENTE ||--o{ MOUVEMENT : "concerne"
    UTILISATEUR ||--o{ MOUVEMENT : "saisit"
    TRANSFERT ||--|{ MOUVEMENT : "regroupe"
    PROPOSITION_REASSORT |o--o| TRANSFERT : "génère"
    PRODUIT ||--o{ PROPOSITION_REASSORT : "concerne"
    POINT_DE_VENTE ||--o{ PROPOSITION_REASSORT : "destination"
    UTILISATEUR }o--o{ POINT_DE_VENTE : "rattaché à"
    UTILISATEUR |o--o{ JOURNAL_AUDIT : "auteur"
```

| Entité | Attributs principaux |
|---|---|
| Catégorie | libellé (unique) |
| Produit | référence (unique), EAN-13, libellé, catégorie, prix d'achat, prix de vente (en centimes), actif |
| Point de vente | code (unique), nom, ville, type (`ENTREPOT` / `MAGASIN`), actif |
| Stock PDV | produit, PDV, quantité courante, seuil, quantité cible, date du dernier inventaire |
| Mouvement | type, produit, PDV, quantité signée, prix unitaire (ventes), motif, commentaire, utilisateur, date, transfert |
| Transfert | origine, destination, date, utilisateur, proposition d'origine |
| Proposition de réassort | produit, magasin, quantité calculée, quantité retenue, statut, motif de refus, auteur et date de décision |
| Utilisateur | e-mail, nom, rôle, mot de passe haché, actif, date d'anonymisation |
| Journal d'audit | date, auteur, action, type et identifiant de l'objet, valeurs avant / après, adresse IP (connexions uniquement) |
| Instantané d'indicateurs | date de calcul, indicateur, PDV, produit, valeur, détails |

## 6. Exigences non fonctionnelles

| ID | Exigence |
|---|---|
| ENF-01 | Les listes sont paginées (25 par défaut, 100 au maximum). Avec le jeu de démonstration (2 000 produits, 10 magasins, 200 000 mouvements), une liste répond en moins de 500 ms. |
| ENF-02 | Le calcul du réassort sur le jeu de démonstration dure moins de 10 secondes. |
| ENF-03 | L'interface est en français. Dates affichées en heure de Paris, stockées en UTC. |
| ENF-04 | Navigateurs : dernières versions de Firefox, Chrome, Edge et Safari. |
| ENF-05 | Accessibilité : navigation au clavier, libellés sur tous les champs, contrastes conformes au RGAA (niveau AA visé). |
| ENF-06 | L'API est documentée en OpenAPI et renvoie ses erreurs au format `application/problem+json` (RFC 9457). |
| ENF-07 | Couverture de tests d'au moins 80 % sur `backend/src/Service/`. Chaque règle de gestion a au moins un test qui cite son identifiant. |
| ENF-08 | L'environnement complet démarre avec `make install && make up`, sans autre installation que Docker. |

## 7. Questions ouvertes

| # | Question | Proposition actuelle |
|---|---|---|
| Q1 | Faut-il pouvoir importer les ventes (CSV) plutôt que les saisir ? | Hors v1. À ajouter si le temps le permet, en réutilisant le mécanisme d'import du catalogue. |
| Q2 | Faut-il un stock en transit entre l'entrepôt et les magasins ? | Non pour la v1 (transfert immédiat). |
| Q3 | Le gestionnaire peut-il appliquer lui-même le seuil suggéré par le module Python ? | Oui, en un clic, avec trace dans le journal d'audit ([KPI-06](indicateurs.md#kpi-06--seuil-suggéré)). |
