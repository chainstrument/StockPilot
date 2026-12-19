# Récits utilisateur

[← Sommaire](README.md)

Les récits sont regroupés par version (jalons GitHub). Chacun deviendra une issue, avec ses critères d'acceptation en liste de cases à cocher.

---

## v0.1 — Socle : authentification, catalogue, stock

| ID | Récit | Critères d'acceptation |
|---|---|---|
| US-01 | En tant qu'utilisateur, je veux me connecter avec mon e-mail et mon mot de passe pour accéder à l'application. | • Un message générique s'affiche en cas d'échec, sans indiquer si le compte existe ([RG-SEC-03](securite.md#1-authentification))<br>• Après 5 échecs en 15 minutes, les tentatives sont bloquées<br>• Les connexions réussies et échouées sont journalisées |
| US-02 | En tant qu'utilisateur, je veux rester connecté pendant ma session et pouvoir me déconnecter. | • La session est renouvelée sans action de ma part tant que le jeton de renouvellement est valide<br>• La déconnexion révoque ce jeton |
| US-03 | En tant qu'administrateur, je veux créer, modifier et désactiver des comptes, et les rattacher à des points de vente. | • Le nouvel utilisateur reçoit un lien d'activation à usage unique, valable 24 h<br>• Un changement de rôle ou de rattachement est journalisé |
| US-04 | En tant qu'utilisateur, je veux définir mon mot de passe, le changer, ou le réinitialiser si je l'ai oublié. | • La politique de mot de passe est appliquée ([RG-SEC-02](securite.md#1-authentification))<br>• Un changement de mot de passe révoque mes autres sessions<br>• La demande de réinitialisation affiche la même réponse que l'e-mail existe ou non |
| US-05 | En tant qu'administrateur, je veux gérer les catégories. | • RG-CAT-05 |
| US-06 | En tant qu'administrateur, je veux créer, modifier et désactiver des produits. | • RG-CAT-01 à RG-CAT-04<br>• Les erreurs de saisie s'affichent à côté du champ concerné |
| US-07 | En tant qu'utilisateur, je veux rechercher et filtrer les produits (texte, catégorie, statut). | • La recherche porte sur la référence, l'EAN et le libellé<br>• Liste paginée (ENF-01) |
| US-08 | En tant qu'administrateur, je veux gérer les points de vente. | • RG-PDV-01 à RG-PDV-03 |
| US-09 | En tant qu'utilisateur, je veux consulter le stock d'un point de vente, avec seuils et alertes. | • Les produits sous le seuil et en rupture sont mis en évidence<br>• Filtre « sous le seuil » |
| US-10 | En tant que gestionnaire, je veux saisir une réception, une vente ou une perte sur mes points de vente. | • RG-MVT-01 à RG-MVT-05 et RG-MVT-08<br>• Une saisie sur un PDV auquel je ne suis pas rattaché est refusée (403) |
| US-11 | En tant que gestionnaire, je veux saisir un inventaire. | • RG-MVT-07<br>• L'écart est affiché avant confirmation |
| US-12 | En tant qu'utilisateur, je veux consulter l'historique des mouvements. | • Filtres : PDV, produit, type, période, auteur<br>• Tri par date décroissante |

## v0.2 — Réassort

| ID | Récit | Critères d'acceptation |
|---|---|---|
| US-13 | En tant que gestionnaire, je veux régler le seuil et la quantité cible des produits de mes magasins. | • RG-REA-01<br>• Toute modification est journalisée |
| US-14 | En tant qu'administrateur, je veux que les propositions de réassort soient calculées automatiquement, et pouvoir lancer le calcul moi-même. | • RG-REA-02 à RG-REA-06<br>• Un compte rendu du calcul s'affiche : propositions créées, mises à jour, annulées, besoins non couverts |
| US-15 | En tant que gestionnaire de l'entrepôt, je veux voir les propositions en attente, avec le stock du magasin et de l'entrepôt. | • Tri par criticité (RG-REA-04)<br>• Filtres : magasin, catégorie |
| US-16 | En tant que gestionnaire de l'entrepôt, je veux valider une proposition, en modifiant la quantité si besoin. | • RG-REA-07, RG-REA-09<br>• Si le stock de l'entrepôt a baissé entre-temps, la validation est refusée avec un message clair |
| US-17 | En tant que gestionnaire de l'entrepôt, je veux refuser une proposition. | • RG-REA-08, RG-REA-09 |
| US-18 | En tant qu'utilisateur, je veux consulter l'historique des transferts. | • Chaque transfert renvoie à sa proposition d'origine |
| US-19 | En tant qu'administrateur, je veux consulter le journal d'audit. | • Filtres : auteur, action, période<br>• Lecture seule, aucune modification possible ([RG-SEC-09](securite.md#4-journal-daudit)) |

## v0.3 — Tableau de bord et indicateurs

| ID | Récit | Critères d'acceptation |
|---|---|---|
| US-20 | En tant qu'utilisateur, je veux un tableau de bord qui résume la situation. | • Ruptures par magasin, propositions en attente, besoins non couverts, top 10 des ventes sur 30 jours<br>• Le tableau de bord ne présente aucune statistique par utilisateur ([rgpd.md](rgpd.md#3-minimisation)) |
| US-21 | En tant qu'administrateur, je veux que les indicateurs soient calculés chaque nuit. | • [KPI-01 à KPI-05](indicateurs.md)<br>• Relancer le calcul le même jour remplace l'instantané du jour |
| US-22 | En tant qu'utilisateur, je veux voir l'évolution des indicateurs sur les 90 derniers jours. | • Graphique par indicateur, filtrable par magasin<br>• Une valeur non calculable est signalée, et non affichée comme 0 |
| US-23 | En tant que gestionnaire, je veux voir le seuil suggéré à côté du seuil actuel et pouvoir l'appliquer. | • [KPI-06](indicateurs.md#kpi-06--seuil-suggéré)<br>• Application journalisée |

## v0.4 — Import / export et RGPD

| ID | Récit | Critères d'acceptation |
|---|---|---|
| US-24 | En tant qu'administrateur, je veux importer le catalogue depuis un fichier CSV. | • RG-IMP-01 à RG-IMP-05, RG-IMP-07<br>• Un import est journalisé avec son nombre de créations et de mises à jour |
| US-25 | En tant qu'utilisateur, je veux exporter le catalogue en CSV. | • RG-IMP-06 |
| US-26 | En tant qu'utilisateur, je veux consulter et télécharger les données personnelles que l'application détient sur moi. | • Export JSON : profil, rattachements, actions journalisées ([rgpd.md](rgpd.md#4-droits-des-personnes)) |
| US-27 | En tant qu'administrateur, je veux anonymiser le compte d'un utilisateur parti, en conservant l'historique des mouvements. | • [Règles d'anonymisation](rgpd.md#5-anonymisation)<br>• Double confirmation, opération irréversible |
| US-28 | En tant qu'utilisateur, je veux savoir quelles données me concernent et pourquoi elles sont traitées. | • Page « Données personnelles » accessible depuis le pied de page, y compris sans être connecté |

## v1.0 — Finalisation

Cette version ne contient pas de récits, seulement des tâches techniques (voir ci-dessous).

---

## Tâches techniques

Elles ne sont pas des récits utilisateur, mais elles sont nécessaires pour les livrer.

| ID | Version | Tâche |
|---|---|---|
| T-01 | v0.1 | Environnement Docker : PHP-FPM, Nginx, PostgreSQL 16, Node, Mailpit ; `Makefile` (ENF-08) |
| T-02 | v0.1 | Squelette de l'API Symfony : outils qualité, OpenAPI, erreurs `problem+json`, DTO |
| T-03 | v0.1 | Squelette de l'application Vue.js : Pinia, Router, client API, ESLint `vue/no-v-html` |
| T-04 | v0.1 | CI initiale : analyse statique et tests avec PostgreSQL, CI obligatoire avant fusion |
| T-05 | v0.1 | Modèle de données, contraintes en base, rôles PostgreSQL, fixtures |
| T-06 | v0.1 | Écriture du journal d'audit (RG-SEC-09 à 11) |
| T-07 | v0.4 | Purge des adresses IP du journal d'audit (`app:audit:purge`) |
| T-08 | v1.0 | CI complète : pytest, audits de dépendances, gitleaks, build des images, couverture (ENF-07) |
| T-09 | v1.0 | En-têtes de sécurité et CSP ([securite.md](securite.md#5-protection-de-lapplication)) |
| T-10 | v1.0 | Jeu de démonstration volumineux et performances (ENF-01, ENF-02) |
| T-11 | v1.0 | Documentation finale : README, OpenAPI, captures d'écran |

---

## Écrans

| Route | Écran | Rôles | Récits |
|---|---|---|---|
| `/connexion` | Connexion | public | US-01 |
| `/mot-de-passe/*` | Activation, mot de passe oublié | public | US-03, US-04 |
| `/donnees-personnelles` | Informations RGPD | public | US-28 |
| `/` | Tableau de bord | tous | US-20, US-22 |
| `/produits` | Catalogue : liste, fiche, import, export | tous (écriture : admin) | US-05 à US-07, US-24, US-25 |
| `/points-de-vente` | Points de vente | tous (écriture : admin) | US-08 |
| `/stock/:pdv` | Stock d'un PDV, seuils | tous (écriture : gestionnaire rattaché) | US-09, US-13, US-23 |
| `/mouvements` | Historique et saisie des mouvements | tous (saisie : gestionnaire rattaché) | US-10, US-12 |
| `/inventaire/:pdv` | Saisie d'inventaire | gestionnaire rattaché, admin | US-11 |
| `/reassort` | Propositions en attente | gestionnaire de l'entrepôt, admin | US-14 à US-17 |
| `/transferts` | Historique des transferts | tous | US-18 |
| `/admin/utilisateurs` | Utilisateurs | admin | US-03, US-27 |
| `/admin/audit` | Journal d'audit | admin | US-19 |
| `/mon-compte` | Profil, mot de passe, export de mes données | tous | US-04, US-26 |

Côté Vue Router, chaque route déclare les rôles attendus pour masquer ce qui n'est pas accessible. **Ce filtrage n'est qu'une commodité d'affichage** : le contrôle d'accès réel est toujours fait par l'API.
