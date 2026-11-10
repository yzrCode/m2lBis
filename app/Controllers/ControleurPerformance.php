<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotPerformance;
use PDOException;

final class ControleurPerformance
{
    public static function index(): void
    {
        $membre = Authentification::exigerConnexion();
        $role = $membre['role'] ?? '';

        if ($role === 'licencie') {
            try {
                $performances = DepotPerformance::pourLicencie((int) $membre['id']);
            } catch (PDOException $erreur) {
                error_log('Consultation des performances : ' . $erreur->getMessage());
                self::afficherErreur($membre, 500, 'Les performances ne peuvent pas être affichées. Vérifiez que la migration Statistiques joueurs a été appliquée.');
                return;
            }

            Vue::afficher('statistiques/index', PreparationEspaceMembre::preparer(
                $membre,
                '/statistiques',
                'Mes performances'
            ) + ['performances' => $performances], 'app');
            return;
        }

        if ($role !== 'educateur') {
            self::afficherErreur($membre, 403, 'Cette page est réservée aux licenciés et aux éducateurs.');
            return;
        }

        try {
            $matchs = DepotPerformance::matchsPourEducateur((int) $membre['id']);
            $matchSelectionne = self::matchSelectionne($matchs);
            $joueurs = $matchSelectionne === null
                ? []
                : DepotPerformance::joueursPourMatch(
                    (int) $matchSelectionne['id_matchs'],
                    (int) $membre['id']
                );
        } catch (PDOException $erreur) {
            error_log('Consultation des statistiques des joueurs : ' . $erreur->getMessage());
            self::afficherErreur($membre, 500, 'Les statistiques ne peuvent pas être affichées. Vérifiez que la migration Statistiques joueurs a été appliquée.');
            return;
        } catch (\OutOfBoundsException $erreur) {
            self::afficherErreur($membre, 404, 'Cette rencontre ne fait pas partie de vos équipes.');
            return;
        }

        Vue::afficher('statistiques/index', PreparationEspaceMembre::preparer(
            $membre,
            '/statistiques',
            'Statistiques joueurs'
        ) + [
            'matchs' => $matchs,
            'matchSelectionne' => $matchSelectionne,
            'joueurs' => $joueurs,
        ], 'app');
    }

    public static function enregistrer(): void
    {
        $membre = Authentification::exigerConnexion();
        if (($membre['role'] ?? '') !== 'educateur') {
            self::afficherErreur($membre, 403, 'Seul l’éducateur de l’équipe peut modifier ces statistiques.');
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::echouer('Session expirée. Rechargez la page puis réessayez.', null);
        }

        $idMatch = self::entierPoste('id_match');
        $saisie = $_POST['statistiques'] ?? null;
        if ($idMatch === null || !is_array($saisie) || $saisie === []) {
            self::echouer('La rencontre ou les statistiques transmises sont invalides.', $idMatch);
        }

        $performances = [];
        foreach ($saisie as $idJoueur => $valeurs) {
            if ((!is_string($idJoueur) && !is_int($idJoueur)) || !is_array($valeurs)) {
                self::echouer('Une ligne de statistiques est invalide.', $idMatch);
            }
            $joueurId = filter_var($idJoueur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $buts = self::entierSaisi($valeurs['buts'] ?? null, 99);
            $passes = self::entierSaisi($valeurs['passes_decisives'] ?? null, 99);
            $noteSaisie = $valeurs['note'] ?? '';
            $commentaire = $valeurs['commentaire'] ?? '';
            if (
                $joueurId === false
                || $buts === null
                || $passes === null
                || !is_string($noteSaisie)
                || !is_string($commentaire)
                || mb_strlen($commentaire) > 500
            ) {
                self::echouer('Vérifiez les buts, passes, note et commentaire saisis.', $idMatch);
            }

            $note = null;
            if ($noteSaisie !== '') {
                if (!preg_match('/^(?:10(?:[.,]0)?|[0-9](?:[.,][0-9])?)$/D', $noteSaisie)) {
                    self::echouer('La note doit être comprise entre 0 et 10 avec au plus une décimale.', $idMatch);
                }
                $note = (float) str_replace(',', '.', $noteSaisie);
            }
            if (isset($performances[(int) $joueurId])) {
                self::echouer('Un joueur apparaît plusieurs fois dans la feuille.', $idMatch);
            }

            $performances[(int) $joueurId] = [
                'buts' => $buts,
                'passes_decisives' => $passes,
                'note' => $note,
                'commentaire' => trim($commentaire) === '' ? null : trim($commentaire),
            ];
        }

        try {
            $enregistre = DepotPerformance::enregistrerPourMatch(
                $idMatch,
                (int) $membre['id'],
                $performances
            );
        } catch (PDOException $erreur) {
            error_log('Enregistrement des statistiques : ' . $erreur->getMessage());
            self::echouer('Les statistiques n’ont pas pu être enregistrées.', $idMatch);
        }

        SessionUtilisateur::messageFlash(
            $enregistre ? 'success' : 'error',
            $enregistre
                ? 'Les statistiques de la rencontre ont été enregistrées.'
                : 'La rencontre ou l’effectif ne fait pas partie de vos équipes.'
        );
        rediriger('/statistiques?match=' . $idMatch);
    }

    private static function matchSelectionne(array $matchs): ?array
    {
        if ($matchs === []) {
            return null;
        }

        $valeur = $_GET['match'] ?? (string) $matchs[0]['id_matchs'];
        $id = is_string($valeur)
            ? filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        if ($id === false) {
            throw new \OutOfBoundsException();
        }
        foreach ($matchs as $match) {
            if ((int) $match['id_matchs'] === (int) $id) {
                return $match;
            }
        }

        throw new \OutOfBoundsException();
    }

    private static function entierPoste(string $nom): ?int
    {
        $valeur = $_POST[$nom] ?? null;
        if (!is_string($valeur) && !is_int($valeur)) {
            return null;
        }
        $entier = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $entier === false ? null : (int) $entier;
    }

    private static function entierSaisi(mixed $valeur, int $maximum): ?int
    {
        if (!is_string($valeur) && !is_int($valeur)) {
            return null;
        }
        $entier = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $maximum]]);

        return $entier === false ? null : (int) $entier;
    }

    private static function afficherErreur(array $membre, int $statut, string $texte): void
    {
        Vue::afficher('errors/error', [
            'status' => $statut,
            'title' => $statut === 403 ? 'Accès refusé' : ($statut === 404 ? 'Rencontre introuvable' : 'Erreur'),
            'text' => $texte,
            'member' => $membre,
        ], 'plain', $statut);
    }

    private static function echouer(string $message, ?int $idMatch): never
    {
        SessionUtilisateur::messageFlash('error', $message);
        rediriger($idMatch === null ? '/statistiques' : '/statistiques?match=' . $idMatch);
    }
}
