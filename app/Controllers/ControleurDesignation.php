<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\RegistreRoles;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotDesignation;
use PDOException;

//Gère les désignations proposées aux arbitres et leur réponse.
final class ControleurDesignation
{
    public static function index(): void
    {
        $arbitre = self::exigerArbitre();
        if ($arbitre === null) {
            return;
        }

        try {
            $designations = DepotDesignation::pourArbitre((int) $arbitre['id']);
        } catch (PDOException $erreur) {
            error_log('Liste des désignations arbitrales : ' . $erreur->getMessage());
            self::erreurServeur($arbitre, 'Les désignations ne peuvent pas être chargées. Vérifie que la migration Arbitrage a été appliquée.');
            return;
        }

        $donnees = PreparationEspaceMembre::preparer($arbitre, '/designations', 'Mes désignations') + [
            'designations' => $designations,
        ];
        Vue::afficher('arbitre/designations', $donnees, 'app');
    }

    //Accepte ou refuse une désignation en attente appartenant à l'arbitre connecté.
    public static function repondre(string $identifiant): void
    {
        $arbitre = self::exigerArbitre();
        if ($arbitre === null) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurAction('Session expirée. Réessaie.');
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $statut = self::valeurPostee('statut');
        if ($id === false || !in_array($statut, ['acceptee', 'refusee'], true)) {
            self::erreurAction('La désignation ou la réponse est invalide.');
        }

        try {
            $modifiee = DepotDesignation::repondre((int) $id, (int) $arbitre['id'], $statut);
        } catch (PDOException $erreur) {
            error_log('Réponse à une désignation arbitrale : ' . $erreur->getMessage());
            self::erreurAction('La réponse n’a pas pu être enregistrée.');
        }

        SessionUtilisateur::messageFlash(
            $modifiee ? 'success' : 'error',
            $modifiee
                ? ($statut === 'acceptee' ? 'La désignation a été acceptée.' : 'La désignation a été refusée.')
                : 'Cette désignation est introuvable ou a déjà reçu une réponse.'
        );
        rediriger('/designations');
    }

    //Affiche l'écran de création réservé au président.
    public static function gerer(): void
    {
        $president = self::exigerPresident();
        if ($president === null) {
            return;
        }

        try {
            $donneesAttribution = DepotDesignation::donneesAttribution();
            $designations = DepotDesignation::toutes();
        } catch (PDOException $erreur) {
            error_log('Préparation des désignations arbitrales : ' . $erreur->getMessage());
            self::erreurServeur($president, 'Les éléments nécessaires à la désignation ne peuvent pas être chargés.');
            return;
        }

        $donnees = PreparationEspaceMembre::preparer($president, '/designations/gerer', 'Attributions arbitrales') + [
            'matchs' => $donneesAttribution['matchs'],
            'arbitres' => $donneesAttribution['arbitres'],
            'designations' => $designations,
        ];
        Vue::afficher('arbitre/gerer-designations', $donnees, 'app');
    }

    //Attribue un match futur à un arbitre actif.
    public static function attribuer(): void
    {
        $president = self::exigerPresident();
        if ($president === null) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurAction('Session expirée. Réessaie.', '/designations/gerer');
        }

        $match = filter_var(self::valeurPostee('match_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $arbitre = filter_var(self::valeurPostee('arbitre_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $role = self::valeurPostee('role_arbitre');
        if ($match === false || $arbitre === false || !in_array($role, ['Arbitre central', 'Assistant', 'Quatrième arbitre'], true)) {
            self::erreurAction('Choisis un match, un arbitre et un rôle valides.', '/designations/gerer');
        }

        try {
            $attribuee = DepotDesignation::attribuer((int) $match, (int) $arbitre, $role);
        } catch (PDOException $erreur) {
            error_log('Attribution d’un arbitre : ' . $erreur->getMessage());
            self::erreurAction('La désignation n’a pas pu être créée. Vérifie qu’elle n’existe pas déjà.', '/designations/gerer');
        }

        SessionUtilisateur::messageFlash(
            $attribuee ? 'success' : 'error',
            $attribuee ? 'La désignation a été créée.' : 'Le match ou l’arbitre est invalide, ou cette désignation existe déjà.'
        );
        rediriger('/designations/gerer');
    }

    private static function exigerArbitre(): ?array
    {
        $membre = Authentification::exigerConnexion();
        if (
            ($membre['role'] ?? '') === 'arbitre'
            && RegistreRoles::elementMenu('arbitre', '/designations') !== null
        ) {
            return $membre;
        }

        Vue::afficher('errors/error', [
            'status' => 403,
            'title' => 'Accès refusé',
            'text' => 'Cette page est réservée aux arbitres.',
            'member' => $membre,
        ], 'plain', 403);

        return null;
    }

    private static function exigerPresident(): ?array
    {
        $membre = Authentification::exigerConnexion();
        if (($membre['role'] ?? '') === 'president') {
            return $membre;
        }

        Vue::afficher('errors/error', [
            'status' => 403,
            'title' => 'Accès refusé',
            'text' => 'La création des désignations est réservée au président.',
            'member' => $membre,
        ], 'plain', 403);

        return null;
    }

    private static function valeurPostee(string $nom): string
    {
        $valeur = $_POST[$nom] ?? '';

        return is_string($valeur) ? trim($valeur) : '';
    }

    private static function erreurAction(string $message, string $destination = '/designations'): never
    {
        SessionUtilisateur::messageFlash('error', $message);
        rediriger($destination);
    }

    private static function erreurServeur(array $membre, string $message): void
    {
        Vue::afficher('errors/error', [
            'status' => 500,
            'title' => 'Erreur',
            'text' => $message,
            'member' => $membre,
        ], 'plain', 500);
    }
}
