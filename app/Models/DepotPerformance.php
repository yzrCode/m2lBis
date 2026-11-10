<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;
use Throwable;

final class DepotPerformance
{
    public static function matchsPourEducateur(int $educateurId): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT m.id_matchs, m.date_heure, m.adversaire, m.lieu, m.domicile,
                    e.nom_equipes,
                    COUNT(DISTINCT u.id_utilisateurs) AS total_joueurs,
                    COUNT(DISTINCT s.joueur_id) AS joueurs_renseignes
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             LEFT JOIN equipes_joueurs ej ON ej.equipe_id = e.id_equipes
             LEFT JOIN utilisateurs u
                    ON u.id_utilisateurs = ej.joueur_id
                   AND u.role = \'licencie\' AND u.actif = 1
             LEFT JOIN statistiques_joueurs s
                    ON s.match_id = m.id_matchs AND s.joueur_id = u.id_utilisateurs
             WHERE e.educateur_id = :educateur_id
             GROUP BY m.id_matchs, m.date_heure, m.adversaire, m.lieu, m.domicile, e.nom_equipes
             ORDER BY m.date_heure DESC, m.id_matchs DESC'
        );
        $requete->execute(['educateur_id' => $educateurId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function joueursPourMatch(int $matchId, int $educateurId): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT u.id_utilisateurs AS joueur_id, u.prenom, u.nom_utilisateurs,
                    s.buts, s.passes_decisives, s.note, s.commentaire, p.statut AS presence
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             INNER JOIN equipes_joueurs ej ON ej.equipe_id = e.id_equipes
             INNER JOIN utilisateurs u
                    ON u.id_utilisateurs = ej.joueur_id
                   AND u.role = \'licencie\' AND u.actif = 1
             LEFT JOIN statistiques_joueurs s
                    ON s.match_id = m.id_matchs AND s.joueur_id = u.id_utilisateurs
             LEFT JOIN presences p
                    ON p.type_evenement = \'match\'
                   AND p.evenement_id = m.id_matchs
                   AND p.joueur_id = u.id_utilisateurs
             WHERE m.id_matchs = :match_id AND e.educateur_id = :educateur_id
             ORDER BY u.nom_utilisateurs, u.prenom'
        );
        $requete->execute([
            'match_id' => $matchId,
            'educateur_id' => $educateurId,
        ]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function pourLicencie(int $joueurId): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT m.date_heure, m.adversaire, m.lieu, m.domicile, e.nom_equipes,
                    s.buts, s.passes_decisives, s.note, s.commentaire,
                    p.statut AS presence
             FROM statistiques_joueurs s
             INNER JOIN matchs m ON m.id_matchs = s.match_id
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             LEFT JOIN presences p
                    ON p.type_evenement = \'match\'
                   AND p.evenement_id = m.id_matchs
                   AND p.joueur_id = s.joueur_id
             WHERE s.joueur_id = :joueur_id
             ORDER BY m.date_heure DESC, m.id_matchs DESC'
        );
        $requete->execute(['joueur_id' => $joueurId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function enregistrerPourMatch(
        int $matchId,
        int $educateurId,
        array $performances
    ): bool {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $connexion->beginTransaction();

        try {
            $requeteEffectif = $connexion->prepare(
                'SELECT u.id_utilisateurs
                 FROM matchs m
                 INNER JOIN equipes e ON e.id_equipes = m.equipe_id
                 INNER JOIN equipes_joueurs ej ON ej.equipe_id = e.id_equipes
                 INNER JOIN utilisateurs u
                        ON u.id_utilisateurs = ej.joueur_id
                       AND u.role = \'licencie\' AND u.actif = 1
                 WHERE m.id_matchs = :match_id AND e.educateur_id = :educateur_id
                 ORDER BY u.id_utilisateurs
                 FOR UPDATE'
            );
            $requeteEffectif->execute([
                'match_id' => $matchId,
                'educateur_id' => $educateurId,
            ]);
            $joueursAutorises = array_map('intval', $requeteEffectif->fetchAll(PDO::FETCH_COLUMN));
            if ($joueursAutorises === []) {
                $connexion->rollBack();
                return false;
            }

            $idsSoumis = array_keys($performances);
            sort($idsSoumis);
            if ($idsSoumis !== $joueursAutorises) {
                $connexion->rollBack();
                return false;
            }

            $sauvegarder = $connexion->prepare(
                'INSERT INTO statistiques_joueurs
                    (match_id, joueur_id, educateur_id, buts, passes_decisives, note, commentaire)
                 VALUES
                    (:match_id, :joueur_id, :educateur_id, :buts, :passes_decisives, :note, :commentaire)
                 ON DUPLICATE KEY UPDATE
                    educateur_id = VALUES(educateur_id),
                    buts = VALUES(buts),
                    passes_decisives = VALUES(passes_decisives),
                    note = VALUES(note),
                    commentaire = VALUES(commentaire)'
            );
            foreach ($performances as $joueurId => $performance) {
                $sauvegarder->execute([
                    'match_id' => $matchId,
                    'joueur_id' => $joueurId,
                    'educateur_id' => $educateurId,
                    'buts' => $performance['buts'],
                    'passes_decisives' => $performance['passes_decisives'],
                    'note' => $performance['note'],
                    'commentaire' => $performance['commentaire'],
                ]);
            }
            $connexion->commit();

            return true;
        } catch (Throwable $erreur) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $erreur;
        }
    }
}
