<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Événements enregistrés dans le journal d'audit (docs/specs/securite.md § 4).
 *
 * La liste est dupliquée dans la contrainte chk_journal_audit_action :
 * un test vérifie que la base accepte chaque valeur.
 */
enum ActionAudit: string
{
    // Accès
    case ConnexionReussie = 'CONNEXION_REUSSIE';
    case ConnexionEchouee = 'CONNEXION_ECHOUEE';
    case BlocageForceBrute = 'BLOCAGE_FORCE_BRUTE';
    case MotDePasseChange = 'MOT_DE_PASSE_CHANGE';
    case MotDePasseReinitialise = 'MOT_DE_PASSE_REINITIALISE';

    // Utilisateurs
    case UtilisateurCree = 'UTILISATEUR_CREE';
    case UtilisateurModifie = 'UTILISATEUR_MODIFIE';
    case RoleModifie = 'ROLE_MODIFIE';
    case RattachementsModifies = 'RATTACHEMENTS_MODIFIES';
    case UtilisateurDesactive = 'UTILISATEUR_DESACTIVE';
    case UtilisateurAnonymise = 'UTILISATEUR_ANONYMISE';
    case DonneesPersonnellesExportees = 'DONNEES_PERSONNELLES_EXPORTEES';

    // Stock
    case Inventaire = 'INVENTAIRE';
    case Perte = 'PERTE';

    // Réassort
    case ParametresReassortModifies = 'PARAMETRES_REASSORT_MODIFIES';
    case SeuilSuggereApplique = 'SEUIL_SUGGERE_APPLIQUE';
    case PropositionValidee = 'PROPOSITION_VALIDEE';
    case PropositionRefusee = 'PROPOSITION_REFUSEE';
    case CalculReassortLance = 'CALCUL_REASSORT_LANCE';

    // Catalogue
    case ImportCatalogue = 'IMPORT_CATALOGUE';

    /**
     * Seuls ces événements enregistrent l'adresse IP (RG-SEC-11).
     */
    public function estUnEvenementDeConnexion(): bool
    {
        return \in_array($this, [self::ConnexionReussie, self::ConnexionEchouee, self::BlocageForceBrute], true);
    }
}
