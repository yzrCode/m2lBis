<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotConvocation;
use PDOException;

final class ControleurConvocation
{
    public static function index(): void
    {
        $membre = Authentification::exigerConnexion();
        if (($membre['role'] ?? '') === 'licencie') {
            self::afficherConvocationsJoueur($membre);
            return;
        }
        if (($membre['role'] ?? '') !== 'educateur') {
            self::afficherErreur($membre, 403, 'Cette page est réservée aux éducateurs et aux licenciés.');
            return;
        }

        try {
            $matchs = DepotConvocation::listerMatchsPourEducateur((int) $membre['id']);
        } catch (PDOException $erreur) {
            error_log('Affichage des convocations : ' . $erreur->getMessage());
            self::afficherErreur($membre, 500, 'Les convocations ne peuvent pas être affichées pour le moment.');
            return;
        }

        $idMatch = null;
        $joueurs = [];
        if ($matchs !== []) {
            $valeurMatch = $_GET['match'] ?? (string) $matchs[0]['id_matchs'];
            $idDemande = is_string($valeurMatch)
                ? filter_var($valeurMatch, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : false;
            if ($idDemande === false) {
                self::afficherErreur($membre, 404, 'Ce match est introuvable.');
                return;
            }

            foreach ($matchs as $match) {
                if ((int) $match['id_matchs'] === (int) $idDemande) {
                    $idMatch = (int) $idDemande;
                    break;
                }
            }
            if ($idMatch === null) {
                self::afficherErreur($membre, 404, 'Ce match n’existe pas ou ne fait pas partie de vos équipes.');
                return;
            }

            try {
                $joueurs = DepotConvocation::listerJoueursPourMatch($idMatch, (int) $membre['id']);
            } catch (PDOException $erreur) {
                error_log('Affichage de l’effectif à convoquer : ' . $erreur->getMessage());
                self::afficherErreur($membre, 500, 'L’effectif de ce match ne peut pas être affiché pour le moment.');
                return;
            }
        }

        $matchSelectionne = null;
        foreach ($matchs as $match) {
            if ((int) $match['id_matchs'] === $idMatch) {
                $matchSelectionne = $match;
                break;
            }
        }

        Vue::afficher('convocations/index', PreparationEspaceMembre::preparer(
            $membre,
            '/convocations',
            'Convocations'
        ) + [
            'matchs' => $matchs,
            'matchSelectionne' => $matchSelectionne,
            'joueurs' => $joueurs,
        ], 'app');
    }

    public static function ajouter(): void
    {
        $membre = self::exigerEducateur();
        if ($membre === null) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            SessionUtilisateur::messageFlash('error', 'Session expirée. Rechargez la page puis réessayez.');
            rediriger('/convocations');
        }

        $idMatch = self::entierPoste('id_match');
        $joueurIds = $_POST['joueur_ids'] ?? null;
        if ($idMatch === null || !is_array($joueurIds) || $joueurIds === []) {
            SessionUtilisateur::messageFlash('error', 'Sélectionnez au moins un joueur à convoquer.');
            rediriger('/convocations');
        }

        $joueurIdsValides = [];
        foreach ($joueurIds as $joueurId) {
            if (!is_string($joueurId) && !is_int($joueurId)) {
                SessionUtilisateur::messageFlash('error', 'La sélection des joueurs est invalide.');
                rediriger('/convocations?match=' . $idMatch);
            }
            $idValide = filter_var($joueurId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($idValide === false) {
                SessionUtilisateur::messageFlash('error', 'La sélection des joueurs est invalide.');
                rediriger('/convocations?match=' . $idMatch);
            }
            $joueurIdsValides[] = (int) $idValide;
        }

        try {
            $reussi = DepotConvocation::ajtJoueurs(
                $idMatch,
                $joueurIdsValides,
                (int) $membre['id']
            );
        } catch (PDOException $erreur) {
            error_log('Ajout des convocations : ' . $erreur->getMessage());
            SessionUtilisateur::messageFlash('error', 'La convocation n’a pas pu être enregistrée.');
            rediriger('/convocations?match=' . $idMatch);
        }

        SessionUtilisateur::messageFlash(
            $reussi ? 'success' : 'error',
            $reussi
                ? 'Les joueurs sélectionnés ont été convoqués.'
                : 'Aucun joueur admissible n’a été convoqué. Vérifiez le match et l’effectif.'
        );
        rediriger('/convocations?match=' . $idMatch);
    }

    public static function supprimer(): void
    {
        $membre = self::exigerEducateur();
        if ($membre === null) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            SessionUtilisateur::messageFlash('error', 'Session expirée. Rechargez la page puis réessayez.');
            rediriger('/convocations');
        }

        $idConvocation = self::entierPoste('id_convocation');
        $idMatch = self::entierPoste('id_match');
        if ($idConvocation === null || $idMatch === null) {
            SessionUtilisateur::messageFlash('error', 'La convocation à retirer est invalide.');
            rediriger('/convocations');
        }

        try {
            $reussi = DepotConvocation::supprimer($idConvocation, (int) $membre['id']);
        } catch (PDOException $erreur) {
            error_log('Suppression d’une convocation : ' . $erreur->getMessage());
            SessionUtilisateur::messageFlash('error', 'La convocation n’a pas pu être retirée.');
            rediriger('/convocations?match=' . $idMatch);
        }

        SessionUtilisateur::messageFlash(
            $reussi ? 'success' : 'error',
            $reussi
                ? 'Le joueur a été retiré de la convocation.'
                : 'Cette convocation est introuvable ou ne fait pas partie de vos équipes.'
        );
        rediriger('/convocations?match=' . $idMatch);
    }

    public static function repondre(): void
    {
        $membre = Authentification::exigerConnexion();
        if (($membre['role'] ?? '') !== 'licencie') {
            self::afficherErreur($membre, 403, 'Cette action est réservée aux licenciés.');
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            SessionUtilisateur::messageFlash('error', 'Session expirée. Rechargez la page puis réessayez.');
            rediriger('/convocations');
        }

        $idConvocation = self::entierPoste('id_convocation');
        $statut = $_POST['statut'] ?? null;
        if ($idConvocation === null || !is_string($statut) || !in_array($statut, ['present', 'absent'], true)) {
            SessionUtilisateur::messageFlash('error', 'Votre réponse est invalide.');
            rediriger('/convocations');
        }

        try {
            $reussi = DepotConvocation::repondre($idConvocation, (int) $membre['id'], $statut);
        } catch (PDOException $erreur) {
            error_log('Réponse à une convocation : ' . $erreur->getMessage());
            SessionUtilisateur::messageFlash('error', 'Votre réponse n’a pas pu être enregistrée.');
            rediriger('/convocations');
        }

        SessionUtilisateur::messageFlash(
            $reussi ? 'success' : 'error',
            $reussi
                ? 'Votre réponse a bien été enregistrée.'
                : 'Cette convocation est introuvable ou votre réponse ne peut pas être enregistrée.'
        );
        rediriger('/convocations');
    }

    private static function afficherConvocationsJoueur(array $membre): void
    {
        try {
            $convocations = DepotConvocation::listerParJoueur((int) $membre['id']);
        } catch (PDOException $erreur) {
            error_log('Affichage des convocations du licencié : ' . $erreur->getMessage());
            self::afficherErreur($membre, 500, 'Vos convocations ne peuvent pas être affichées pour le moment.');
            return;
        }

        Vue::afficher('convocations/mes-convocations', PreparationEspaceMembre::preparer(
            $membre,
            '/convocations',
            'Mes convocations'
        ) + [
            'convocations' => $convocations,
        ], 'app');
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
            'title' => $statut === 404 ? 'Match introuvable' : ($statut === 403 ? 'Accès refusé' : 'Erreur'),
            'text' => $texte,
            'member' => $membre,
        ], 'plain', $statut);
    }
}
