# RGPD

[← Sommaire](README.md)

StockPilot traite peu de données personnelles : uniquement celles des **utilisateurs de l'application** (des salariés). Les ventes ne sont rattachées à aucun client. Ce document décrit comment le projet applique le règlement dès la conception (article 25).

> Projet de démonstration : l'entreprise et ses salariés sont fictifs. Les fixtures ne contiennent que des données générées (Faker), jamais de données réelles.

---

## 1. Données personnelles traitées

| Donnée | Usage | Obligatoire |
|---|---|:-:|
| E-mail professionnel | Identifiant de connexion, envoi des liens d'activation | oui |
| Nom affiché | Attribution des actions dans l'interface | oui |
| Rôle et rattachements | Contrôle d'accès | oui |
| Empreinte du mot de passe | Authentification | oui |
| Auteur des mouvements et des décisions | Traçabilité des opérations de stock | oui |
| Adresse IP (connexions uniquement) | Sécurité : détection des tentatives d'intrusion | oui |

Aucune autre donnée n'est collectée : ni téléphone, ni adresse, ni date de naissance, ni photo.

## 2. Registre des traitements

Correspond aux fiches du registre prévues par l'article 30. Le responsable de traitement est l'entreprise qui exploite StockPilot.

| | Gestion des comptes et des accès | Traçabilité et sécurité |
|---|---|---|
| **Finalité** | Permettre aux salariés d'utiliser l'application avec les droits correspondant à leur poste | Savoir qui a fait quelle opération sensible ; détecter les accès frauduleux |
| **Base légale** | Intérêt légitime (art. 6.1.f) : organiser le travail | Intérêt légitime (art. 6.1.f) : sécuriser le système, fiabiliser le stock |
| **Personnes concernées** | Utilisateurs | Utilisateurs |
| **Données** | E-mail, nom, rôle, rattachements, empreinte du mot de passe | Auteur, action, date ; IP pour les connexions |
| **Destinataires** | Administrateurs | Administrateurs |
| **Durée de conservation** | Durée d'activité du compte, puis anonymisation | IP : 6 mois (recommandation CNIL sur la journalisation). Actions métier : aussi longtemps que les mouvements concernés, l'auteur étant anonymisé à son départ |
| **Transferts hors UE** | Aucun | Aucun |

La commande `app:audit:purge`, planifiée chaque nuit, supprime les adresses IP de plus de 6 mois.

## 3. Minimisation

- Seules les données du [tableau ci-dessus](#1-données-personnelles-traitées) sont collectées.
- **Le module Python n'a accès à aucune donnée personnelle.** Son rôle PostgreSQL ne peut pas lire les tables des utilisateurs ni le journal d'audit, et il lit les mouvements à travers une vue sans l'auteur ([indicateurs.md](indicateurs.md#6-exécution-et-droits)).
- **Limitation de finalité** : le journal d'audit sert uniquement à la traçabilité et à la sécurité. Aucun écran ne présente de statistiques par utilisateur (nombre d'actions, productivité). StockPilot n'est pas un outil de surveillance des salariés.
- Les journaux techniques (Symfony, Nginx) ne contiennent ni corps de requête, ni jeton, ni mot de passe.

## 4. Droits des personnes

| Droit | Mise en œuvre |
|---|---|
| Information (art. 13) | Page publique « Données personnelles » : finalités, bases légales, durées, droits, contact (US-28) |
| Accès et portabilité (art. 15 et 20) | Depuis « Mon compte », export JSON de son profil, de ses rattachements et de ses actions journalisées (US-26) |
| Rectification (art. 16) | L'utilisateur modifie son nom ; l'administrateur modifie l'e-mail |
| Effacement (art. 17) | Anonymisation du compte (voir ci-dessous) : l'historique des stocks doit rester juste, donc les mouvements sont conservés mais détachés de la personne |
| Opposition et limitation (art. 21 et 18) | Traitées par l'administrateur selon la procédure interne de l'entreprise (hors outil) |

## 5. Anonymisation

Commande `app:user:anonymize <id>`, aussi accessible à l'administrateur depuis l'interface (US-27). Elle est **irréversible** et s'exécute dans une seule transaction.

| Élément | Traitement |
|---|---|
| E-mail | Remplacé par `anonyme-<id>@invalid` |
| Nom | Remplacé par « Utilisateur anonymisé #<id> » |
| Mot de passe | Empreinte supprimée : connexion impossible |
| Jetons d'activation et de renouvellement | Supprimés |
| Rattachements aux PDV | Supprimés |
| Adresses IP du journal d'audit | Supprimées |
| Mouvements, transferts, décisions de réassort | Conservés, toujours liés à l'identifiant technique, qui n'est plus rattaché à une personne |
| Journal d'audit | L'anonymisation y est elle-même enregistrée, sans les anciennes valeurs |

Un test vérifie qu'après anonymisation, l'ancien e-mail et l'ancien nom n'apparaissent plus dans aucune table.

## 6. Sécurité du traitement (art. 32)

Voir [securite.md](securite.md). Points principaux : mots de passe hachés, contrôle d'accès par rôle et par point de vente, journal d'audit en ajout seul, secrets hors du dépôt.

## 7. Sous-traitants et flux sortants

- Aucun sous-traitant en développement : tout tourne en local dans Docker.
- Seul flux sortant : la vérification des mots de passe compromis (RG-SEC-02). Elle n'envoie que les 5 premiers caractères d'une empreinte SHA-1, ce qui n'est pas une donnée personnelle exploitable.

## 8. Analyse d'impact (AIPD)

**Non requise a priori.** Le traitement ne porte ni sur des données sensibles ni sur des données à grande échelle. Le journal d'audit est limité aux actions sensibles et n'est pas utilisé pour évaluer les salariés (§ 3). Cette analyse est à refaire si la finalité du journal évolue.

## 9. Violation de données

L'outil ne gère pas la procédure de notification (CNIL sous 72 h, art. 33). En revanche, le journal d'audit et la conservation des IP de connexion permettent de reconstituer les faits en cas d'incident.
