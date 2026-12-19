# Règles de gestion

[← Sommaire](README.md)

Chaque règle porte un identifiant stable `RG-<domaine>-<numéro>`, que citent les récits utilisateur, les issues et les tests.

---

## 1. Catalogue (`CAT`)

| ID | Règle |
|---|---|
| RG-CAT-01 | La **référence** d'un produit est unique, de 3 à 20 caractères (`A-Z`, `0-9`, `-`). Elle ne peut plus être modifiée après le premier mouvement du produit. |
| RG-CAT-02 | L'**EAN-13** est facultatif. S'il est renseigné, il est unique et sa clé de contrôle est vérifiée. |
| RG-CAT-03 | Les prix d'achat et de vente sont positifs ou nuls, saisis avec 2 décimales et stockés en centimes (entiers). Un prix de vente inférieur au prix d'achat déclenche un avertissement, sans bloquer l'enregistrement. |
| RG-CAT-04 | Un produit qui a des mouvements n'est jamais supprimé : il est **désactivé**. Un produit inactif ne peut recevoir qu'un ajustement d'inventaire et n'entre plus dans le calcul du réassort. |
| RG-CAT-05 | Une catégorie qui contient des produits ne peut pas être supprimée. |

## 2. Points de vente (`PDV`)

| ID | Règle |
|---|---|
| RG-PDV-01 | Le code d'un point de vente est unique. Son type est `ENTREPOT` ou `MAGASIN`. |
| RG-PDV-02 | Il existe exactement un entrepôt actif. |
| RG-PDV-03 | Un point de vente qui a des mouvements n'est jamais supprimé : il est désactivé. Un PDV inactif ne reçoit plus de mouvements et sort du calcul du réassort. |

## 3. Stock et mouvements (`MVT`)

| ID | Règle |
|---|---|
| RG-MVT-01 | Types de mouvements :<br>• `RECEPTION` (+) : entrepôt uniquement<br>• `VENTE` (−) : magasins uniquement, avec le prix unitaire de vente au moment de la vente<br>• `PERTE` (−) : motif obligatoire (casse, vol, péremption ou autre)<br>• `TRANSFERT_SORTIE` (−) et `TRANSFERT_ENTREE` (+) : créés uniquement par un transfert<br>• `AJUSTEMENT` (±) : créé uniquement par un inventaire |
| RG-MVT-02 | La quantité saisie est un entier strictement positif. Le signe découle du type, sauf pour l'ajustement, qui est signé. |
| RG-MVT-03 | Un mouvement n'est **jamais modifié ni supprimé**. Une erreur se corrige par un inventaire, qui crée un ajustement. |
| RG-MVT-04 | Le stock ne peut pas devenir négatif. Un mouvement qui le rendrait négatif est refusé, avec un message qui indique le stock disponible. |
| RG-MVT-05 | Le stock courant est enregistré dans `STOCK_PDV` et mis à jour **dans la même transaction** que le mouvement, avec un verrou sur la ligne de stock (`SELECT … FOR UPDATE`). Deux saisies simultanées ne peuvent donc pas fausser le stock. |
| RG-MVT-06 | Le stock courant est toujours égal à la somme des mouvements. La commande `app:stock:verify` détecte les écarts. Elle tourne en CI sur le jeu de démonstration et chaque nuit en planifié. |
| RG-MVT-07 | **Inventaire** : l'utilisateur saisit la quantité comptée. Le système crée un `AJUSTEMENT` égal à l'écart entre le compté et le théorique (aucun mouvement si l'écart est nul) et met à jour la date du dernier inventaire. L'opération est journalisée. |
| RG-MVT-08 | La date d'un mouvement est l'horodatage du serveur (UTC). Elle n'est pas saisissable. |

## 4. Réassort (`REA`)

### Cycle de vie d'une proposition

```mermaid
stateDiagram-v2
    [*] --> EN_ATTENTE : calcul (RG-REA-02)
    EN_ATTENTE --> EN_ATTENTE : recalcul (RG-REA-05)
    EN_ATTENTE --> VALIDEE : validation (RG-REA-07)
    EN_ATTENTE --> REFUSEE : refus (RG-REA-08)
    EN_ATTENTE --> ANNULEE : besoin résorbé (RG-REA-05)
    VALIDEE --> [*]
    REFUSEE --> [*]
    ANNULEE --> [*]
```

| ID | Règle |
|---|---|
| RG-REA-01 | Les paramètres de réassort se règlent par couple produit / magasin : seuil ≥ 0 et quantité cible > seuil. Un couple sans paramètres n'est jamais réapprovisionné. |
| RG-REA-02 | Un couple produit / magasin a besoin d'un réassort quand **stock courant < seuil**, que le produit et le magasin sont actifs, et qu'aucune proposition n'est déjà en attente pour ce couple. |
| RG-REA-03 | Besoin = quantité cible − stock courant. |
| RG-REA-04 | **Stock d'entrepôt insuffisant** : si la somme des besoins d'un produit dépasse le stock de l'entrepôt, les magasins sont servis par ordre de criticité. D'abord le rapport stock / seuil le plus faible (les ruptures passent en premier), puis l'ordre alphabétique du code magasin. Le dernier magasin servi reçoit le reliquat. Les magasins non servis n'ont pas de proposition, mais ils sont comptés dans l'indicateur « besoins non couverts » du tableau de bord. |
| RG-REA-05 | **Recalcul** : pour une proposition en attente que personne n'a modifiée, la quantité est recalculée. Si le besoin a disparu (stock ≥ seuil), elle passe à `ANNULEE`. Une proposition dont un gestionnaire a modifié la quantité n'est plus recalculée. |
| RG-REA-06 | Le calcul est lancé par la commande `app:replenishment:compute`, planifiée toutes les heures (Symfony Scheduler) et déclenchable par un administrateur depuis l'interface. Il est **idempotent** : deux exécutions de suite, sans mouvement entre elles, donnent le même résultat. Un verrou (Symfony Lock) empêche deux calculs simultanés. |
| RG-REA-07 | **Validation** : la quantité retenue peut être modifiée (1 ≤ quantité ≤ stock de l'entrepôt). Le stock de l'entrepôt est revérifié au moment de la validation, sous verrou. La validation crée un transfert (`TRANSFERT_SORTIE` à l'entrepôt, `TRANSFERT_ENTREE` au magasin) dans une seule transaction : tout est enregistré, ou rien. |
| RG-REA-08 | **Refus** : un motif est obligatoire, choisi dans une liste fermée (stock réservé, produit en fin de vie, quantité inadaptée, autre), avec un commentaire libre facultatif. |
| RG-REA-09 | Les décisions (validation, modification de quantité, refus) sont enregistrées dans le journal d'audit. |

## 5. Import et export CSV (`IMP`)

| ID | Règle |
|---|---|
| RG-IMP-01 | Format : UTF-8 (BOM accepté), séparateur `;`, ligne d'en-tête obligatoire. Colonnes : `reference;ean;libelle;categorie;prix_achat;prix_vente;actif`. Taille maximale : 2 Mo et 5 000 lignes. |
| RG-IMP-02 | Chaque ligne est vérifiée selon les mêmes règles qu'une saisie dans l'interface (RG-CAT-01 à 03). |
| RG-IMP-03 | L'import est **tout ou rien** : s'il y a au moins une erreur, aucune ligne n'est importée. Le rapport d'erreurs indique, pour chaque erreur, la ligne, la colonne, la valeur et le message. |
| RG-IMP-04 | Les produits sont rapprochés par référence : référence connue → mise à jour, référence inconnue → création. Une catégorie inconnue est une erreur : aucune catégorie n'est créée implicitement. |
| RG-IMP-05 | Un **mode simulation** affiche le nombre de créations et de mises à jour sans rien enregistrer. |
| RG-IMP-06 | L'export utilise le même format que l'import et peut donc être réimporté. Pour empêcher l'injection de formules dans un tableur, toute cellule qui commence par `=`, `+`, `-`, `@`, une tabulation ou un retour chariot est préfixée par une apostrophe. |
| RG-IMP-07 | Le fichier importé est traité en mémoire puis supprimé. Il n'est jamais servi publiquement ni conservé. |
