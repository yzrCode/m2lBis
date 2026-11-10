<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotPresence;
use PDOException;

final class ControleurPresence
{
    public static function index(): void
    {
        $membre = self::exigerEducateur();
        if ($membre === null) {
            return;
        }

        try {
            $matchs = DepotPresence::matchsPourEducateur((int) $membre['id']);
        } catch (PDOException $erreur) {
            error_log('Liste des feuilles de présence : ' . $erreur->getMessage());
            self::afficherErreur(
                $membre,
                500,
                'Les feuilles de présence ne sont pas disponibles. Vérifiez que la migration de suivi des présences a été appliquée.'
            );
            return;
        }

        $matchSelectionne = null;
        $joueurs = [];
        if ($matchs !== []) {
            $valeurMatch = $_GET['match'] ?? (string) $matchs[0]['id_matchs'];
            $idDemande = is_string($valeurMatch)
                ? filter_var($valeurMatch, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : false;
            if ($idDemande === false) {
                self::afficherErreur($membre, 404, 'Cette rencontre est introuvable.');
                return;
            }

            foreach ($matchs as $match) {
                if ((int) $match['id_matchs'] === (int) $idDemande) {
                    $matchSelectionne = $match;
                    break;
                }
            }
            if ($matchSelectionne === null) {
                self::afficherErreur($membre, 404, 'Cette rencontre ne fait pas partie de vos équipes.');
                return;
            }

            try {
                $joueurs = DepotPresence::joueursPourMatch(
                    (int) $matchSelectionne['id_matchs'],
                    (int) $membre['id']
                );
            } catch (PDOException $erreur) {
                error_log('Effectif de la feuille de présence : ' . $erreur->getMessage());
                self::afficherErreur($membre, 500, 'L’effectif de cette rencontre ne peut pas être chargé.');
                return;
            }
        }

        Vue::afficher('presences/index', PreparationEspaceMembre::preparer(
            $membre,
            '/presences',
            'Feuille de présence'
        ) + [
            'matchs' => $matchs,
            'matchSelectionne' => $matchSelectionne,
            'joueurs' => $joueurs,
        ], 'app');
    }

    public static function enregistrer(): void
    {
        $membre = self::exigerEducateur();
        if ($membre === null) {
            return;
        }

        if (!ProtectionCsrf::verifierRequete()) {
            self::echouer('Session expirée. Rechargez la page puis réessayez.');
        }

        $idMatch = self::entierPoste('id_match');
        $statutsJoueurs = $_POST['statuts'] ?? null;
        if ($idMatch === null || !is_array($statutsJoueurs) || $statutsJoueurs === []) {
            self::echouer('La rencontre ou les présences transmises sont invalides.');
        }

        try {
            $succes = DepotPresence::enregistrerFeuilleDePresence(
                $idMatch,
                (int) $membre['id'],
                $statutsJoueurs
            );
        } catch (PDOException $erreur) {
            error_log('Enregistrement des présences : ' . $erreur->getMessage());
            SessionUtilisateur::messageFlash('error', 'La feuille de présence n’a pas pu être enregistrée.');
            rediriger('/presences?match=' . $idMatch);
        }

        SessionUtilisateur::messageFlash(
            $succes ? 'success' : 'error',
            $succes
                ? 'La feuille de présence a été enregistrée.'
                : 'La feuille est incomplète ou la rencontre ne fait pas partie de votre effectif.'
        );
        rediriger('/presences?match=' . $idMatch);
    }

    private static function exigerEducateur(): ?array
    {
        $membre = Authentification::exigerConnexion();
        if (($membre['role'] ?? '') === 'educateur') {
            return $membre;
        }

        self::afficherErreur($membre, 403, 'Cette page est réservée aux éducateurs.');
        return null;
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

    private static function afficherErreur(array $membre, int $statut, string $texte): void
    {
        Vue::afficher('errors/error', [
            'status' => $statut,
            'title' => $statut === 403 ? 'Accès refusé' : ($statut === 404 ? 'Rencontre introuvable' : 'Erreur'),
            'text' => $texte,
            'member' => $membre,
        ], 'plain', $statut);
    }

    private static function echouer(string $message): never
    {
        SessionUtilisateur::messageFlash('error', $message);
        rediriger('/presences');
    }
}