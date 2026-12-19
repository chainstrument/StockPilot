# Sécurité

[← Sommaire](README.md)

Règles numérotées `RG-SEC-xx`. Le principe de départ est **le refus par défaut** : toute route de l'API exige une authentification, sauf celles listées explicitement comme publiques.

---

## 1. Authentification

| ID | Règle |
|---|---|
| RG-SEC-01 | **Jetons.** La connexion renvoie un jeton d'accès JWT valable 15 minutes, que le front garde en mémoire (jamais dans `localStorage`). Elle dépose aussi un jeton de renouvellement valable 7 jours, dans un cookie `HttpOnly`, `Secure`, `SameSite=Strict`, limité au chemin `/api/token/refresh`. Ce jeton change à chaque utilisation. Il est révoqué à la déconnexion, au changement de mot de passe et à la désactivation du compte. |
| RG-SEC-02 | **Mots de passe.** Au moins 12 caractères. Les mots de passe présents dans des fuites connues sont refusés (contrainte `NotCompromisedPassword` : seuls les 5 premiers caractères de l'empreinte SHA-1 sont envoyés). Ils sont hachés avec l'algorithme `auto` de Symfony (bcrypt ou argon2id). |
| RG-SEC-03 | **Force brute.** Au plus 5 tentatives de connexion en 15 minutes par couple e-mail / IP (`login_throttling`). Les messages d'erreur sont identiques que le compte existe ou non. |
| RG-SEC-04 | **Activation et réinitialisation.** Seul un administrateur crée un compte. Le premier mot de passe se définit via un lien à usage unique, valable 24 h. Le jeton est aléatoire (256 bits) et seule son empreinte est stockée en base. La réinitialisation suit le même mécanisme. En développement, les e-mails sont captés par Mailpit. |

## 2. Autorisations

| ID | Règle |
|---|---|
| RG-SEC-05 | Chaque route déclare le rôle minimum requis (`#[IsGranted]`). La hiérarchie est `ROLE_ADMIN` > `ROLE_MANAGER` > `ROLE_VIEWER`. |
| RG-SEC-06 | Les droits liés aux points de vente (🔸 dans la [matrice](README.md#matrice-des-droits)) sont vérifiés par des **voters** Symfony : `PointDeVenteVoter`, `PropositionReassortVoter`. Le rôle seul ne suffit pas. |
| RG-SEC-07 | Les identifiants transmis dans les requêtes sont toujours revérifiés côté serveur. Un gestionnaire qui modifie l'identifiant d'un PDV dans une requête obtient une erreur 403, pas les données (protection contre les IDOR). |
| RG-SEC-08 | Des tests fonctionnels vérifient, pour chaque route en écriture, que les rôles non autorisés et les gestionnaires non rattachés reçoivent 401 ou 403. |

## 3. Validation des entrées

- Les données reçues sont désérialisées dans des **DTO** validés par le Validator de Symfony, jamais directement dans les entités. Les champs inconnus sont rejetés.
- Les requêtes passent par Doctrine (requêtes paramétrées). Aucune requête SQL n'est construite par concaténation. Côté Python, les requêtes psycopg sont également paramétrées.
- Taille des requêtes limitée, et pagination limitée à 100 éléments.
- Import CSV : type MIME et taille contrôlés, fichier jamais servi publiquement ([RG-IMP-07](regles-de-gestion.md#5-import-et-export-csv-imp)).

## 4. Journal d'audit

| ID | Règle |
|---|---|
| RG-SEC-09 | Le journal est **en ajout seul** : le rôle PostgreSQL de l'application n'a que `INSERT` et `SELECT` sur la table (`UPDATE` et `DELETE` sont révoqués). Seule la commande de purge, avec un rôle distinct, peut supprimer des lignes. |
| RG-SEC-10 | Chaque entrée contient : date, auteur, action, type et identifiant de l'objet, valeurs avant / après en JSON. **Jamais** de mot de passe, de jeton ni d'empreinte. |
| RG-SEC-11 | L'adresse IP n'est enregistrée que pour les événements de connexion. Elle est supprimée au bout de 6 mois ([rgpd.md](rgpd.md#2-registre-des-traitements)). |

Événements journalisés :

| Domaine | Événements |
|---|---|
| Accès | connexion réussie, connexion échouée, blocage pour force brute, changement et réinitialisation de mot de passe |
| Utilisateurs | création, modification, changement de rôle ou de rattachement, désactivation, anonymisation, export de ses données |
| Stock | inventaire, perte |
| Réassort | modification des paramètres, application d'un seuil suggéré, validation, refus, lancement manuel du calcul |
| Catalogue | import CSV |

## 5. Protection de l'application

| Mesure | Mise en œuvre |
|---|---|
| XSS | Vue échappe le contenu par défaut. `v-html` est interdit (règle ESLint `vue/no-v-html`). |
| En-têtes HTTP (Nginx) | `Content-Security-Policy` stricte (pas de `unsafe-inline`), `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `frame-ancestors 'none'`, `Strict-Transport-Security` en production |
| CORS | Seule l'origine du front est autorisée (NelmioCorsBundle). |
| CSRF | L'API s'authentifie par en-tête `Authorization`, qu'un site tiers ne peut pas envoyer. Le cookie de renouvellement est protégé par `SameSite=Strict` et limité à une seule route. |
| Erreurs | Pas de trace d'exécution en production. Réponses au format `problem+json`, sans détails internes. |
| Secrets | Variables d'environnement uniquement. `.env.dist` ne contient aucune valeur réelle. Les clés JWT sont générées par `make install` et ignorées par Git. |
| Dépendances | `composer audit`, `npm audit`, `pip-audit` et `gitleaks` en CI ; Dependabot activé |

## 6. Correspondance avec l'OWASP Top 10 (2021)

| Risque | Réponse dans StockPilot |
|---|---|
| A01 Contrôle d'accès défaillant | Refus par défaut, voters, protection contre les IDOR, tests d'accès par route (RG-SEC-05 à 08) |
| A02 Défaillances cryptographiques | Hachage `auto`, empreintes de jetons, HTTPS et HSTS en production |
| A03 Injection | Doctrine et psycopg paramétrés, DTO validés, CSP, neutralisation des formules CSV (RG-IMP-06) |
| A04 Conception non sécurisée | Ces spécifications : règles explicites, cas limites, transactions et verrous (RG-MVT-05, RG-REA-07) |
| A05 Mauvaise configuration | En-têtes HTTP, mode debug désactivé en production, configuration par environnement |
| A06 Composants vulnérables | Audits de dépendances en CI, Dependabot |
| A07 Identification et authentification | RG-SEC-01 à 04 |
| A08 Intégrité des logiciels et des données | Fichiers de verrouillage des dépendances, CI obligatoire avant fusion, mouvements immuables (RG-MVT-03) |
| A09 Journalisation et surveillance | Journal d'audit en ajout seul (RG-SEC-09 à 11) |
| A10 SSRF | L'application n'appelle aucune URL fournie par un utilisateur |
