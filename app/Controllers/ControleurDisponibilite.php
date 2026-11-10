<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\RegistreRoles;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotDisponibilite;
use DateTimeImmutable;
use PDOException;

//Gère les périodes où l'arbitre est disponible ou indisponible.
final class ControleurDisponibilite
{
    public static function index(): void
    {
        $arbitre = self::exigerArbitre();
        if ($arbitre === null) {
            return;
        }

        try {
            $disponibilites = DepotDisponibilite::pourArbitre((int) $arbitre['id']);
        } catch (PDOException $erreur) {
            error_log('Liste des disponibilités arbitrales : ' . $erreur->getMessage());
            Vue::afficher('errors/error', [
                'status' => 500,
                'title' => 'Erreur',
                'text' => 'Les disponibilités ne peuvent pas être chargées. Vérifie que la migration Arbitrage a été appliquée.',
                'member' => $arbitre,
            ], 'plain', 500);
            return;
        }

        $donnees = PreparationEspaceMembre::preparer($arbitre, '/disponibilites', 'Mes disponibilités') + [
            'disponibilites' => $disponibilites,
            'ancienneSaisie' => SessionUtilisateur::recupererAncienneSaisie(),
        ];
        Vue::afficher('arbitre/disponibilites', $donnees, 'app');
    }

    public static function creer(): void
    {
        $arbitre = self::exigerArbitre();
        if ($arbitre === null) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurSaisie('Session expirée. Réessaie.', []);
        }

        $saisie = [
            'date_debut' => self::valeurPostee('date_debut'),
            'date_fin' => self::valeurPostee('date_fin'),
            'est_disponible' => self::valeurPostee('est_disponible'),
            'commentaire' => self::valeurPostee('commentaire'),
        ];
        if (
            !self::dateValide($saisie['date_debut'])
            || !self::dateValide($saisie['date_fin'])
            || $saisie['date_fin'] < $saisie['date_debut']
            || !in_array($saisie['est_disponible'], ['0', '1'], true)
            || mb_strlen($saisie['commentaire']) > 500
        ) {
            self::erreurSaisie('Vérifie les dates, le statut et le commentaire.', $saisie);
        }

        try {
            DepotDisponibilite::creer((int) $arbitre['id'], [
                'date_debut' => $saisie['date_debut'],
                'date_fin' => $saisie['date_fin'],
                'est_disponible' => (int) $saisie['est_disponible'],
                'commentaire' => $saisie['commentaire'],
            ]);
        } catch (PDOException $erreur) {
            error_log('Enregistrement d’une disponibilité arbitrale : ' . $erreur->getMessage());
            self::erreurSaisie('La période n’a pas pu être enregistrée.', $saisie);
        }

        SessionUtilisateur::messageFlash('success', 'La période a été enregistrée.');
        rediriger('/disponibilites');
    }

    public static function supprimer(string $identifiant): void
    {
        $arbitre = self::exigerArbitre();
        if ($arbitre === null) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurAction('Session expirée. Réessaie.');
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            self::erreurAction('La période sélectionnée est invalide.');
        }
        try {
            $supprimee = DepotDisponibilite::supprimer((int) $id, (int) $arbitre['id']);
        } catch (PDOException $erreur) {
            error_log('Suppression d’une disponibilité arbitrale : ' . $erreur->getMessage());
            self::erreurAction('La période n’a pas pu être supprimée.');
        }

        SessionUtilisateur::messageFlash(
            $supprimee ? 'success' : 'error',
            $supprimee ? 'La période a été supprimée.' : 'Cette période est introuvable.'
        );
        rediriger('/disponibilites');
    }

    private static function exigerArbitre(): ?array
    {
        $membre = Authentification::exigerConnexion();
        if (
            ($membre['role'] ?? '') === 'arbitre'
            && RegistreRoles::elementMenu('arbitre', '/disponibilites') !== null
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

    private static function dateValide(string $date): bool
    {
        $dateFormatee = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $dateFormatee !== false && $dateFormatee->format('Y-m-d') === $date;
    }

    private static function valeurPostee(string $nom): string
    {
        $valeur = $_POST[$nom] ?? '';

        return is_string($valeur) ? trim($valeur) : '';
    }

    private static function erreurSaisie(string $message, array $saisie): never
    {
        SessionUtilisateur::conserverAncienneSaisie($saisie);
        SessionUtilisateur::messageFlash('error', $message);
        rediriger('/disponibilites');
    }

    private static function erreurAction(string $message): never
    {
        SessionUtilisateur::messageFlash('error', $message);
        rediriger('/disponibilites');
    }
}
