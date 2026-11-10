<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;

//Depot qui gère les périodes de disponibilité d'un arbitre.
final class DepotDisponibilite
{
    public static function pourArbitre(int $arbitreId): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT id_disponibilites, date_debut, date_fin, est_disponible, commentaire
             FROM disponibilites_arbitres
             WHERE arbitre_id = :arbitre
             ORDER BY date_debut DESC, id_disponibilites DESC'
        );
        $requete->execute(['arbitre' => $arbitreId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function creer(int $arbitreId, array $disponibilite): void
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'INSERT INTO disponibilites_arbitres
                (arbitre_id, date_debut, date_fin, est_disponible, commentaire)
             VALUES (:arbitre, :debut, :fin, :disponible, :commentaire)'
        );
        $requete->execute([
            'arbitre' => $arbitreId,
            'debut' => $disponibilite['date_debut'],
            'fin' => $disponibilite['date_fin'],
            'disponible' => $disponibilite['est_disponible'],
            'commentaire' => $disponibilite['commentaire'] !== '' ? $disponibilite['commentaire'] : null,
        ]);
    }

    public static function supprimer(int $id, int $arbitreId): bool
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'DELETE FROM disponibilites_arbitres
             WHERE id_disponibilites = :id AND arbitre_id = :arbitre'
        );
        $requete->execute(['id' => $id, 'arbitre' => $arbitreId]);

        return $requete->rowCount() === 1;
    }
}
