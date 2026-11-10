<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;

//Depot qui lit, attribue et met à jour les désignations arbitrales.
final class DepotDesignation
{
    //Liste les désignations personnelles avec les informations du match.
    public static function pourArbitre(int $arbitreId): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT d.id_designations, d.statut_designation, d.role_arbitre,
                    m.id_matchs, m.date_heure, m.lieu, m.adversaire, m.domicile,
                    e.nom_equipes,
                    r.id_rapports_match, r.statut_rapport
             FROM designations_arbitres d
             INNER JOIN matchs m ON m.id_matchs = d.match_id
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             LEFT JOIN rapports_match r
                ON r.match_id = m.id_matchs AND r.arbitre_id = d.arbitre_id
             WHERE d.arbitre_id = :arbitre
             ORDER BY (d.statut_designation = \'en_attente\') DESC,
                      m.date_heure DESC, d.id_designations DESC'
        );
        $requete->execute(['arbitre' => $arbitreId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    //Met à jour le statut uniquement pour une désignation en attente de cet arbitre.
    public static function repondre(int $idDesignation, int $arbitreId, string $statut): bool
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'UPDATE designations_arbitres
             SET statut_designation = :statut
             WHERE id_designations = :id
               AND arbitre_id = :arbitre
               AND statut_designation = :attente'
        );
        $requete->execute([
            'statut' => $statut,
            'id' => $idDesignation,
            'arbitre' => $arbitreId,
            'attente' => 'en_attente',
        ]);

        return $requete->rowCount() === 1;
    }

    //Liste les matchs à venir et les arbitres actifs pour le formulaire président.
    public static function donneesAttribution(): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $matchs = $connexion->query(
            'SELECT m.id_matchs, m.date_heure, m.adversaire, m.domicile, e.nom_equipes
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             WHERE m.date_heure >= NOW()
             ORDER BY m.date_heure'
        )->fetchAll(PDO::FETCH_ASSOC);
        $arbitres = $connexion->prepare(
            'SELECT id_utilisateurs, prenom, nom_utilisateurs
             FROM utilisateurs
             WHERE role = :role AND actif = :actif
             ORDER BY nom_utilisateurs, prenom'
        );
        $arbitres->execute(['role' => 'arbitre', 'actif' => 1]);

        return ['matchs' => $matchs, 'arbitres' => $arbitres->fetchAll(PDO::FETCH_ASSOC)];
    }

    //Liste les affectations avec le match, l'arbitre et le statut de réponse.
    public static function toutes(): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT d.id_designations, d.role_arbitre, d.statut_designation,
                    m.date_heure, m.adversaire, m.domicile, e.nom_equipes,
                    CONCAT(u.prenom, \' \', u.nom_utilisateurs) AS arbitre
             FROM designations_arbitres d
             INNER JOIN matchs m ON m.id_matchs = d.match_id
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             INNER JOIN utilisateurs u ON u.id_utilisateurs = d.arbitre_id
             ORDER BY m.date_heure DESC, u.nom_utilisateurs'
        );
        $requete->execute();

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    //Crée une désignation seulement pour un match futur et un arbitre actif.
    public static function attribuer(int $matchId, int $arbitreId, string $role): bool
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'INSERT INTO designations_arbitres (match_id, arbitre_id, role_arbitre)
             SELECT m.id_matchs, u.id_utilisateurs, :role
             FROM matchs m
             INNER JOIN utilisateurs u
                ON u.id_utilisateurs = :arbitre
               AND u.role = :type_arbitre
               AND u.actif = :actif
             WHERE m.id_matchs = :match
               AND m.date_heure >= NOW()'
        );
        $requete->execute([
            'role' => $role,
            'arbitre' => $arbitreId,
            'type_arbitre' => 'arbitre',
            'actif' => 1,
            'match' => $matchId,
        ]);

        return $requete->rowCount() === 1;
    }

    //Retourne le nombre de désignations en attente d'un arbitre.
    public static function nombreEnAttente(int $arbitreId): int
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT COUNT(*) FROM designations_arbitres
             WHERE arbitre_id = :arbitre AND statut_designation = :statut'
        );
        $requete->execute(['arbitre' => $arbitreId, 'statut' => 'en_attente']);

        return (int) $requete->fetchColumn();
    }
}
