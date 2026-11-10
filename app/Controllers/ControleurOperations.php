<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\RegistreRoles;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotOperations;
use DateTimeImmutable;
use PDOException;

//Gère la consultation et la saisie des opérations par le trésorier.
final class ControleurOperations
{
    //Autorise uniquement le trésorier dont le menu comporte ces opérations.
    private static function exigerTresorier(): ?array
    {
        $membre = Authentification::exigerConnexion();
        if (
            ($membre['role'] ?? '') === 'tresorier'
            && RegistreRoles::elementMenu('tresorier', '/operations') !== null
        ) {
            return $membre;
        }

        Vue::afficher('errors/error', [
            'status' => 403,
            'title' => 'Accès refusé',
            'text' => 'La gestion des opérations est réservée au trésorier.',
            'member' => $membre,
        ], 'plain', 403);

        return null;
    }


    //Affiche la liste et le bilan des opérations enregistrées.
    public static function lister(): void
    {
        self::afficher(false);
    }

    //Affiche le formulaire de saisie d'une opération.
    public static function afficherNouvelle(): void
    {
        self::afficher(true);
    }

    //Vérifie puis enregistre une recette ou une dépense.
    public static function creer(): void
    {
        $membre = self::exigerTresorier();
        if ($membre === null) {
            return;
        }

        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurSaisie('Session expirée. Réessaie.', []);
        }

        $saisie = [
            'libelle' => self::valeurPostee('libelle'),
            'montant' => self::valeurPostee('montant'),
            'type' => self::valeurPostee('type'),
            'date_operation' => self::valeurPostee('date_operation'),
            'categorie_id' => self::valeurPostee('categorie_id'),
        ];

        $idCategorie = filter_var(
            $saisie['categorie_id'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if (
            $saisie['libelle'] === ''
            || mb_strlen($saisie['libelle']) > 160
            || !in_array($saisie['type'], ['recette', 'depense'], true)
            || $idCategorie === false
            || !preg_match('/^\d{1,8}(?:[.,]\d{1,2})?$/', $saisie['montant'])
            || (float) str_replace(',', '.', $saisie['montant']) <= 0
            || !self::dateValide($saisie['date_operation'])
        ) {
            self::erreurSaisie('Vérifie le libellé, le montant, le type, la date et la catégorie.', $saisie);
        }

        $operation = [
            'libelle' => $saisie['libelle'],
            'montant' => (float) str_replace(',', '.', $saisie['montant']),
            'type' => $saisie['type'],
            'date_operation' => $saisie['date_operation'],
            'categorie_id' => (int) $idCategorie,
            'utilisateur_id' => (int) $membre['id'],
        ];

        try {
            $operationCreee = DepotOperations::creer($operation);
        } catch (PDOException $erreur) {
            error_log('Création d’une opération comptable : ' . $erreur->getMessage());
            self::erreurSaisie('L’opération n’a pas pu être enregistrée.', $saisie);
        }

        if (!$operationCreee) {
            self::erreurSaisie('La catégorie choisie ne correspond pas au type de l’opération.', $saisie);
        }

        SessionUtilisateur::messageFlash('success', 'L’opération a bien été enregistrée.');
        rediriger('/operations');
    }

    //Charge les données nécessaires à la liste ou au formulaire.
    private static function afficher(bool $formulaireVisible): void
    {
        $membre = self::exigerTresorier();
        if ($membre === null) {
            return;
        }

        try {
            $operations = DepotOperations::listerToutes();
            $indicateurs = DepotOperations::obtenirIndicateurs();
            $categories = DepotOperations::listerCategories();
        } catch (PDOException $erreur) {
            error_log('Affichage des opérations comptables : ' . $erreur->getMessage());
            Vue::afficher('errors/error', [
                'status' => 500,
                'title' => 'Erreur',
                'text' => 'Les opérations ne peuvent pas être affichées. Vérifie que la migration comptable a été appliquée.',
                'member' => $membre,
            ], 'plain', 500);
            return;
        }

        $donnees = PreparationEspaceMembre::preparer(
            $membre,
            '/operations',
            $formulaireVisible ? 'Nouvelle opération' : 'Opérations'
        ) + [
            'operations' => $operations,
            'indicateurs' => $indicateurs,
            'categories' => $categories,
            'formulaireVisible' => $formulaireVisible,
            'ancienneSaisie' => $formulaireVisible ? SessionUtilisateur::recupererAncienneSaisie() : [],
        ];
        Vue::afficher('operations/index', $donnees, 'app');
    }


    //Récupère un champ texte sans accepter un tableau envoyé à sa place.
    private static function valeurPostee(string $nom): string
    {
        $valeur = $_POST[$nom] ?? '';

        return is_string($valeur) ? trim($valeur) : '';
    }

    //Vérifie que la date saisie existe réellement et respecte le format attendu.
    private static function dateValide(string $date): bool
    {
        $dateFormatee = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $dateFormatee !== false && $dateFormatee->format('Y-m-d') === $date;
    }

    //Conserve les champs et explique pourquoi le formulaire a été refusé.
    private static function erreurSaisie(string $message, array $saisie): never
    {
        SessionUtilisateur::conserverAncienneSaisie($saisie);
        SessionUtilisateur::messageFlash('error', $message);
        rediriger('/operations/nouvelle');
    }
}
