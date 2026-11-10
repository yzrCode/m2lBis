<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;

final class DepotPresence
{
    public static function matchsPourEducateur(int $educateurId): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $requete = $connexion->prepare(
            'SELECT m.id_matchs, m.date_heure, m.adversaire, m.lieu, m.domicile,
                    e.id_equipes, e.nom_equipes, c.code_categories,
                    COUNT(DISTINCT u.id_utilisateurs) AS total_joueurs,
                    COUNT(DISTINCT p.joueur_id) AS total_renseignes,
                    COUNT(DISTINCT CASE WHEN p.statut = \'present\' THEN p.joueur_id END) AS total_presents
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             LEFT JOIN categories c ON c.id_categories = e.categorie_id
             LEFT JOIN equipes_joueurs ej ON ej.equipe_id = e.id_equipes
             LEFT JOIN utilisateurs u
                    ON u.id_utilisateurs = ej.joueur_id AND u.role = \'licencie\' AND u.actif = 1
             LEFT JOIN presences p
                    ON p.type_evenement = \'match\'
                   AND p.evenement_id = m.id_matchs
                   AND p.joueur_id = u.id_utilisateurs
             WHERE e.educateur_id = :educateur_id
               AND (m.date_heure >= DATE_SUB(NOW(), INTERVAL 30 DAY) OR p.id_presences IS NOT NULL)
             GROUP BY m.id_matchs, m.date_heure, m.adversaire, m.lieu, m.domicile,
                      e.id_equipes, e.nom_equipes, c.code_categories
             ORDER BY (m.date_heure >= NOW()) DESC,
                      CASE WHEN m.date_heure >= NOW() THEN m.date_heure END ASC,
                      CASE WHEN m.date_heure < NOW() THEN m.date_heure END DESC'
        );
        $requete->execute(['educateur_id' => $educateurId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function joueursPourMatch(int $idMatch, int $educateurId): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $requete = $connexion->prepare(
            'SELECT u.id_utilisateurs AS joueur_id, u.prenom, u.nom_utilisateurs,
                    u.num_licence, p.statut
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             INNER JOIN equipes_joueurs ej ON ej.equipe_id = e.id_equipes
             INNER JOIN utilisateurs u
                     ON u.id_utilisateurs = ej.joueur_id AND u.role = \'licencie\' AND u.actif = 1
             LEFT JOIN presences p
                    ON p.type_evenement = \'match\'
                   AND p.evenement_id = m.id_matchs
                   AND p.joueur_id = u.id_utilisateurs
             WHERE m.id_matchs = :id_match AND e.educateur_id = :educateur_id
             ORDER BY u.nom_utilisateurs, u.prenom'
        );
        $requete->execute([
            'id_match' => $idMatch,
            'educateur_id' => $educateurId,
        ]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function enregistrerFeuilleDePresence(
        int $idMatch,
        int $educateurId,
        array $statutsJoueurs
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
                         ON u.id_utilisateurs = ej.joueur_id AND u.role = \'licencie\' AND u.actif = 1
                 WHERE m.id_matchs = :id_match AND e.educateur_id = :educateur_id
                 ORDER BY u.id_utilisateurs
                 FOR UPDATE'
            );
            $requeteEffectif->execute([
                'id_match' => $idMatch,
                'educateur_id' => $educateurId,
            ]);
            $joueursAutorises = array_map('intval', $requeteEffectif->fetchAll(PDO::FETCH_COLUMN));
            if ($joueursAutorises === []) {
                $connexion->rollBack();
                return false;
            }

            $statutsSoumis = [];
            foreach ($statutsJoueurs as $joueurId => $statut) {
                if ((!is_string($joueurId) && !is_int($joueurId))
                    || !is_string($statut)
                    || !in_array($statut, ['present', 'absent', 'retard', 'excuse'], true)) {
                    $connexion->rollBack();
                    return false;
                }
                $idJoueur = filter_var($joueurId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($idJoueur === false || isset($statutsSoumis[(int) $idJoueur])) {
                    $connexion->rollBack();
                    return false;
                }
                $statutsSoumis[(int) $idJoueur] = $statut;
            }

            $idsSoumis = array_keys($statutsSoumis);
            sort($idsSoumis);
            if ($idsSoumis !== $joueursAutorises) {
                $connexion->rollBack();
                return false;
            }

            $sauvegarder = $connexion->prepare(
                'INSERT INTO presences (type_evenement, evenement_id, joueur_id, statut)
                 VALUES (\'match\', :id_match, :id_joueur, :statut)
                 ON DUPLICATE KEY UPDATE statut = VALUES(statut)'
            );
            foreach ($statutsSoumis as $idJoueur => $statut) {
                $sauvegarder->execute([
                    'id_match' => $idMatch,
                    'id_joueur' => $idJoueur,
                    'statut' => $statut,
                ]);
            }
            $connexion->commit();

            return true;
        } catch (\Throwable $erreur) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $erreur;
        }
    }
}
