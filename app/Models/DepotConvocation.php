<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;

// Depot qui gere la lecture, la création et la mise à jour des convocations aux matchs.
final class DepotConvocation
{
    // Liste les prochains matchs et l'état des réponses des équipes de l'éducateur.
    public static function listerMatchsPourEducateur(int $educateurId): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $requete = $connexion->prepare(
            'SELECT m.id_matchs, m.date_heure, m.adversaire, m.lieu, m.domicile,
                    e.nom_equipes, cat.code_categories,
                    COUNT(c.id_convocations) AS total_convoques,
                    COALESCE(SUM(c.statut_reponse = \'present\'), 0) AS total_presents,
                    COALESCE(SUM(c.statut_reponse = \'absent\'), 0) AS total_absents,
                    COALESCE(SUM(c.statut_reponse = \'en_attente\'), 0) AS total_attente
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             LEFT JOIN categories cat ON cat.id_categories = e.categorie_id
             LEFT JOIN convocations c ON c.match_id = m.id_matchs
             WHERE e.educateur_id = :educateur_id AND m.date_heure >= NOW()
             GROUP BY m.id_matchs, m.date_heure, m.adversaire, m.lieu, m.domicile,
                      e.nom_equipes, cat.code_categories
             ORDER BY m.date_heure ASC'
        );
        $requete->execute(['educateur_id' => $educateurId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    // Liste l'effectif actif et les convocations d'un match appartenant à l'éducateur.
    public static function listerJoueursPourMatch(int $idMatch, int $educateurId): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $requete = $connexion->prepare(
            'SELECT u.id_utilisateurs AS joueur_id, u.prenom, u.nom_utilisateurs,
                    u.num_licence, u.actif,
                    c.id_convocations, c.statut_reponse
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             INNER JOIN equipes_joueurs ej ON ej.equipe_id = e.id_equipes
             INNER JOIN utilisateurs u ON u.id_utilisateurs = ej.joueur_id
             LEFT JOIN convocations c
                    ON c.match_id = m.id_matchs AND c.joueur_id = u.id_utilisateurs
             WHERE m.id_matchs = :id_match
               AND e.educateur_id = :educateur_id
               AND u.role = \'licencie\'
               AND (u.actif = 1 OR c.id_convocations IS NOT NULL)
             ORDER BY u.nom_utilisateurs ASC, u.prenom ASC'
        );
        $requete->execute(['id_match' => $idMatch, 'educateur_id' => $educateurId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    // Convoque uniquement les licenciés actifs de l'équipe de l'éducateur.
    public static function ajtJoueurs(int $idMatch, array $joueurIds, int $educateurId): bool
    {
        $joueurIds = array_values(array_unique(array_filter(
            array_map('intval', $joueurIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($joueurIds === []) {
            return false;
        }

        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $connexion->beginTransaction();

        try {
            $verifierMatch = $connexion->prepare(
                'SELECT 1 FROM matchs m
                 INNER JOIN equipes e ON e.id_equipes = m.equipe_id
                 WHERE m.id_matchs = :id_match AND e.educateur_id = :educateur_id
                 LIMIT 1'
            );
            $verifierMatch->execute(['id_match' => $idMatch, 'educateur_id' => $educateurId]);
            if ($verifierMatch->fetchColumn() === false) {
                $connexion->rollBack();
                return false;
            }

            $marqueursJoueurs = implode(', ', array_fill(0, count($joueurIds), '?'));
            $verifierJoueurs = $connexion->prepare(
                'SELECT COUNT(DISTINCT u.id_utilisateurs)
                 FROM matchs m
                 INNER JOIN equipes e ON e.id_equipes = m.equipe_id
                 INNER JOIN equipes_joueurs ej ON ej.equipe_id = e.id_equipes
                 INNER JOIN utilisateurs u ON u.id_utilisateurs = ej.joueur_id
                 WHERE m.id_matchs = ?
                   AND e.educateur_id = ?
                   AND u.role = \'licencie\' AND u.actif = 1
                   AND u.id_utilisateurs IN (' . $marqueursJoueurs . ')'
            );
            $verifierJoueurs->execute(array_merge([$idMatch, $educateurId], $joueurIds));
            if ((int) $verifierJoueurs->fetchColumn() !== count($joueurIds)) {
                $connexion->rollBack();
                return false;
            }

            $requete = $connexion->prepare(
                'INSERT IGNORE INTO convocations (match_id, joueur_id, statut_reponse)
                 SELECT m.id_matchs, u.id_utilisateurs, \'en_attente\'
                 FROM matchs m
                 INNER JOIN equipes e ON e.id_equipes = m.equipe_id
                 INNER JOIN equipes_joueurs ej ON ej.equipe_id = e.id_equipes
                 INNER JOIN utilisateurs u ON u.id_utilisateurs = ej.joueur_id
                 WHERE m.id_matchs = :id_match
                   AND e.educateur_id = :educateur_id
                   AND u.id_utilisateurs = :joueur_id
                   AND u.role = \'licencie\' AND u.actif = 1'
            );
            foreach ($joueurIds as $joueurId) {
                $requete->execute([
                    'id_match'  => $idMatch,
                    'educateur_id' => $educateurId,
                    'joueur_id' => (int) $joueurId,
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

    // Retire une convocation uniquement si le match appartient à l'éducateur.
    public static function supprimer(int $idConvocation, int $educateurId): bool
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $requete = $connexion->prepare(
            'DELETE c FROM convocations c
             INNER JOIN matchs m ON m.id_matchs = c.match_id
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             WHERE c.id_convocations = :id_convocation
               AND e.educateur_id = :educateur_id'
        );
        $requete->execute([
            'id_convocation' => $idConvocation,
            'educateur_id' => $educateurId,
        ]);

        return $requete->rowCount() > 0;
    }

    // Met à jour la réponse d'un joueur ('present', 'absent', 'en_attente').
    public static function repondre(int $idConvocation, int $idJoueur, string $statut): bool
    {
        if (!in_array($statut, ['present', 'absent', 'en_attente'], true)) {
            return false;
        }

        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $verifier = $connexion->prepare(
            'SELECT 1 FROM convocations
             WHERE id_convocations = :id_convocation AND joueur_id = :id_joueur
             LIMIT 1'
        );
        $verifier->execute([
            'id_convocation' => $idConvocation,
            'id_joueur' => $idJoueur,
        ]);
        if ($verifier->fetchColumn() === false) {
            return false;
        }

        $requete = $connexion->prepare(
            'UPDATE convocations
             SET statut_reponse = :statut
             WHERE id_convocations = :id_convocation AND joueur_id = :id_joueur'
        );

        return $requete->execute([
            'statut'         => $statut,
            'id_convocation' => $idConvocation,
            'id_joueur'      => $idJoueur,
        ]);
    }

    // Liste les convocations associées à un licencié pour son espace personnel.
    public static function listerParJoueur(int $idJoueur): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();

        $requete = $connexion->prepare(
            'SELECT c.id_convocations,
                    c.statut_reponse,
                    m.id_matchs,
                    m.date_heure,
                    m.adversaire,
                    m.lieu,
                    m.domicile,
                    e.nom_equipes
             FROM convocations c
             INNER JOIN matchs m ON m.id_matchs = c.match_id
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             WHERE c.joueur_id = :id_joueur AND m.date_heure >= NOW()
             ORDER BY m.date_heure ASC'
        );
        $requete->execute(['id_joueur' => $idJoueur]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }
}