<?php

declare(strict_types=1);

namespace App\Audit;

use App\Entity\EntreeAudit;
use App\Entity\Utilisateur;
use App\Enum\ActionAudit;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Écrit dans le journal d'audit (docs/specs/securite.md § 4).
 *
 * L'entrée est ajoutée au gestionnaire d'entités sans flush : elle est enregistrée dans
 * la même transaction que la modification qu'elle décrit. Si cette modification échoue,
 * aucune trace n'est écrite.
 *
 * Pour une création, l'objet doit déjà avoir son identifiant :
 *
 *     $em->wrapInTransaction(function () use ($em, $journal, $utilisateur): void {
 *         $em->persist($utilisateur);
 *         $em->flush();
 *         $journal->enregistrer(ActionAudit::UtilisateurCree, $utilisateur, apres: [...]);
 *     });
 *
 * Garanties :
 * - aucun mot de passe, jeton ni empreinte n'est enregistré (RG-SEC-10) : les clés
 *   sensibles et les valeurs qui ressemblent à un secret sont retirées des valeurs avant / après ;
 * - l'adresse IP n'est enregistrée que pour les événements de connexion (RG-SEC-11).
 */
final readonly class JournalAudit
{
    /** Fragments de clé qui désignent un secret, comparés sans casse ni séparateurs */
    private const array CLES_SENSIBLES = ['motdepasse', 'password', 'passwd', 'jeton', 'token', 'empreinte', 'hash', 'secret'];

    /** Empreintes bcrypt / Argon2 et jetons JWT */
    private const array VALEURS_SENSIBLES = [
        '/^\$(2[abxy]|argon2(i|d|id))\$/',
        '/^eyJ[\w-]+\.[\w-]+\.[\w-]*$/',
    ];

    public function __construct(
        private EntityManagerInterface $em,
        private Security $security,
        private RequestStack $requestStack,
    ) {
    }

    /**
     * @param object|null               $objet  entité concernée, déjà enregistrée en base
     * @param array<string, mixed>|null $avant  valeurs modifiées, avant l'action
     * @param array<string, mixed>|null $apres  valeurs modifiées, après l'action
     * @param Utilisateur|null          $auteur par défaut, l'utilisateur connecté
     */
    public function enregistrer(
        ActionAudit $action,
        ?object $objet = null,
        ?array $avant = null,
        ?array $apres = null,
        ?Utilisateur $auteur = null,
    ): EntreeAudit {
        [$typeObjet, $idObjet] = null === $objet ? [null, null] : $this->identifier($objet);

        $entree = new EntreeAudit(
            action: $action,
            auteur: $auteur ?? $this->utilisateurConnecte(),
            typeObjet: $typeObjet,
            idObjet: $idObjet,
            avant: null === $avant ? null : $this->nettoyer($avant),
            apres: null === $apres ? null : $this->nettoyer($apres),
            adresseIp: $action->estUnEvenementDeConnexion() ? $this->requestStack->getMainRequest()?->getClientIp() : null,
        );

        $this->em->persist($entree);

        return $entree;
    }

    /**
     * @return array{string, int}
     */
    private function identifier(object $objet): array
    {
        $metadonnees = $this->em->getClassMetadata($objet::class);
        $identifiant = $metadonnees->getIdentifierValues($objet);

        if (1 !== \count($identifiant) || !\is_int($id = reset($identifiant))) {
            throw new \LogicException(\sprintf("L'objet %s doit être enregistré en base avant d'être journalisé (flush).", $metadonnees->getName()));
        }

        return [$metadonnees->getReflectionClass()->getShortName(), $id];
    }

    private function utilisateurConnecte(): ?Utilisateur
    {
        $utilisateur = $this->security->getUser();

        return $utilisateur instanceof Utilisateur ? $utilisateur : null;
    }

    /**
     * Retire les secrets et convertit les valeurs en JSON simple.
     *
     * @param array<mixed> $valeurs
     *
     * @return array<mixed>
     */
    private function nettoyer(array $valeurs): array
    {
        $resultat = [];

        foreach ($valeurs as $cle => $valeur) {
            if (\is_string($cle) && $this->estUneCleSensible($cle)) {
                continue;
            }

            $valeur = match (true) {
                \is_array($valeur) => $this->nettoyer($valeur),
                $valeur instanceof \DateTimeInterface => $valeur->format(\DateTimeInterface::ATOM),
                $valeur instanceof \BackedEnum => $valeur->value,
                null === $valeur, \is_scalar($valeur) => $valeur,
                default => throw new \InvalidArgumentException(\sprintf('Valeur non journalisable pour « %s » : %s.', $cle, get_debug_type($valeur))),
            };

            if (\is_string($valeur) && $this->estUneValeurSensible($valeur)) {
                continue;
            }

            $resultat[$cle] = $valeur;
        }

        return $resultat;
    }

    private function estUneCleSensible(string $cle): bool
    {
        $cle = strtolower(str_replace(['_', '-', ' '], '', $cle));

        foreach (self::CLES_SENSIBLES as $fragment) {
            if (str_contains($cle, $fragment)) {
                return true;
            }
        }

        return false;
    }

    private function estUneValeurSensible(string $valeur): bool
    {
        foreach (self::VALEURS_SENSIBLES as $motif) {
            if (1 === preg_match($motif, $valeur)) {
                return true;
            }
        }

        return false;
    }
}
