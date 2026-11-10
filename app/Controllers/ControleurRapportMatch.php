<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\RegistreRoles;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotRapportMatch;
use PDOException;

//Gère la rédaction des rapports des matchs arbitrés.
final class ControleurRapportMatch
{
    public static function index(): void
    {
        $arbitre = self::exigerArbitre();
        if ($arbitre === null) {
            return;
        }

        try {
            $matchs = DepotRapportMatch::matchsAReporter((int) $arbitre['id']);
        } catch (PDOException $erreur) {
            error_log('Liste des rapports de match arbitrés : ' . $erreur->getMessage());
            Vue::afficher('errors/error', [
                'status' => 500,
                'title' => 'Erreur',
                'text' => 'Les rapports ne peuvent pas être chargés. Vérifie que la migration Arbitrage a été appliquée.',
                'member' => $arbitre,
            ], 'plain', 500);
            return;
        }

        $donnees = PreparationEspaceMembre::preparer($arbitre, '/rapports-match', 'Rapports de match') + [
            'matchs' => $matchs,
            'ancienneSaisie' => SessionUtilisateur::recupererAncienneSaisie(),
        ];
        Vue::afficher('arbitre/rapports', $donnees, 'app');
    }

    //Enregistre le rapport d'un match passé dont l'arbitre a accepté la désignation.
    public static function enregistrer(): void
    {
        $arbitre = self::exigerArbitre();
        if ($arbitre === null) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurSaisie('Session expirée. Réessaie.', []);
        }

        $saisie = [
            'match_id' => self::valeurPostee('match_id'),
            'score_domicile' => self::valeurPostee('score_domicile'),
            'score_exterieur' => self::valeurPostee('score_exterieur'),
            'cartons_jaunes' => self::valeurPostee('cartons_jaunes'),
            'cartons_rouges' => self::valeurPostee('cartons_rouges'),
            'remarques' => self::valeurPostee('remarques'),
        ];
        $entiersValides = true;
        foreach (['match_id', 'score_domicile', 'score_exterieur', 'cartons_jaunes', 'cartons_rouges'] as $champ) {
            $minimum = $champ === 'match_id' ? 1 : 0;
            if (
                filter_var($saisie[$champ], FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => 255]]) === false
            ) {
                $entiersValides = false;
            }
        }
        if (!$entiersValides || mb_strlen($saisie['remarques']) > 5000) {
            self::erreurSaisie('Vérifie le match, les scores, le nombre de cartons et les remarques.', $saisie);
        }

        try {
            $enregistre = DepotRapportMatch::enregistrer([
                'match_id' => (int) $saisie['match_id'],
                'arbitre_id' => (int) $arbitre['id'],
                'score_domicile' => (int) $saisie['score_domicile'],
                'score_exterieur' => (int) $saisie['score_exterieur'],
                'cartons_jaunes' => (int) $saisie['cartons_jaunes'],
                'cartons_rouges' => (int) $saisie['cartons_rouges'],
                'remarques' => $saisie['remarques'],
            ]);
        } catch (PDOException $erreur) {
            error_log('Enregistrement d’un rapport de match : ' . $erreur->getMessage());
            self::erreurSaisie('Le rapport n’a pas pu être enregistré.', $saisie);
        }

        if (!$enregistre) {
            self::erreurSaisie('Ce match n’est pas attribué à votre compte, ou il n’a pas encore été joué.', $saisie);
        }

        SessionUtilisateur::messageFlash('success', 'Le rapport de match a été enregistré.');
        rediriger('/rapports-match');
    }

    private static function exigerArbitre(): ?array
    {
        $membre = Authentification::exigerConnexion();
        if (
            ($membre['role'] ?? '') === 'arbitre'
            && RegistreRoles::elementMenu('arbitre', '/rapports-match') !== null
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

    private static function valeurPostee(string $nom): string
    {
        $valeur = $_POST[$nom] ?? '';

        return is_string($valeur) ? trim($valeur) : '';
    }

    private static function erreurSaisie(string $message, array $saisie): never
    {
        SessionUtilisateur::conserverAncienneSaisie($saisie);
        SessionUtilisateur::messageFlash('error', $message);
        rediriger('/rapports-match');
    }
}
