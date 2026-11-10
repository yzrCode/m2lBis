<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;

//Depot qui liste les rapports attendus et enregistre ceux de l'arbitre désigné.
final class DepotRapportMatch
{
    public static function matchsAReporter(int $arbitreId): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT m.id_matchs, m.date_heure, m.adversaire, m.domicile, m.lieu,
                    e.nom_equipes, d.role_arbitre,
                    r.id_rapports_match, r.score_domicile, r.score_exterieur,
                    r.cartons_jaunes, r.cartons_rouges, r.remarques, r.statut_rapport
             FROM designations_arbitres d
             INNER JOIN matchs m ON m.id_matchs = d.match_id
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             LEFT JOIN rapports_match r
                ON r.match_id = m.id_matchs AND r.arbitre_id = d.arbitre_id
             WHERE d.arbitre_id = :arbitre
               AND d.statut_designation = :acceptee
               AND m.date_heure < NOW()
             ORDER BY m.date_heure DESC'
        );
        $requete->execute(['arbitre' => $arbitreId, 'acceptee' => 'acceptee']);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function enregistrer(array $rapport): bool
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $requete = $connexion->prepare(
            'INSERT INTO rapports_match (
                match_id, arbitre_id, score_domicile, score_exterieur,
                cartons_jaunes, cartons_rouges, remarques, statut_rapport
             )
             SELECT m.id_matchs, d.arbitre_id, :score_domicile, :score_exterieur,
                    :jaunes, :rouges, :remarques, :soumis
             FROM matchs m
             INNER JOIN designations_arbitres d
                ON d.match_id = m.id_matchs
               AND d.arbitre_id = :arbitre
               AND d.statut_designation = :acceptee
             WHERE m.id_matchs = :match
               AND m.date_heure < NOW()
             ON DUPLICATE KEY UPDATE
                score_domicile = VALUES(score_domicile),
                score_exterieur = VALUES(score_exterieur),
                cartons_jaunes = VALUES(cartons_jaunes),
                cartons_rouges = VALUES(cartons_rouges),
                remarques = VALUES(remarques),
                statut_rapport = VALUES(statut_rapport),
                soumis_le = CURRENT_TIMESTAMP'
        );
        $requete->execute([
            'score_domicile' => $rapport['score_domicile'],
            'score_exterieur' => $rapport['score_exterieur'],
            'jaunes' => $rapport['cartons_jaunes'],
            'rouges' => $rapport['cartons_rouges'],
            'remarques' => $rapport['remarques'] !== '' ? $rapport['remarques'] : null,
            'soumis' => 'soumis',
            'arbitre' => $rapport['arbitre_id'],
            'acceptee' => 'acceptee',
            'match' => $rapport['match_id'],
        ]);

        $verifier = $connexion->prepare(
            'SELECT 1 FROM rapports_match
             WHERE match_id = :match AND arbitre_id = :arbitre
             LIMIT 1'
        );
        $verifier->execute([
            'match' => $rapport['match_id'],
            'arbitre' => $rapport['arbitre_id'],
        ]);

        return $verifier->fetchColumn() !== false;
    }

    public static function nombreAReporter(int $arbitreId): int
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT COUNT(*)
             FROM designations_arbitres d
             INNER JOIN matchs m ON m.id_matchs = d.match_id
             LEFT JOIN rapports_match r
                ON r.match_id = d.match_id AND r.arbitre_id = d.arbitre_id
             WHERE d.arbitre_id = :arbitre
               AND d.statut_designation = :acceptee
               AND m.date_heure < NOW()
               AND (r.id_rapports_match IS NULL OR r.statut_rapport = :a_completer)'
        );
        $requete->execute([
            'arbitre' => $arbitreId,
            'acceptee' => 'acceptee',
            'a_completer' => 'a_completer',
        ]);

        return (int) $requete->fetchColumn();
    }
}
