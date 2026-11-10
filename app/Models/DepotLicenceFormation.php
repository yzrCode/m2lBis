<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;

//Depot qui lit et met à jour la licence et les formations d'un arbitre.
final class DepotLicenceFormation
{
    public static function licence(int $arbitreId): ?array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT numero_licence, date_delivrance, date_expiration,
                    statut_licence, niveau_qualification, categorie_arbitrage
             FROM licences_arbitres
             WHERE arbitre_id = :arbitre'
        );
        $requete->execute(['arbitre' => $arbitreId]);
        $licence = $requete->fetch(PDO::FETCH_ASSOC);

        return $licence === false ? null : $licence;
    }

    public static function formations(int $arbitreId): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT titre_formation, organisme, date_formation, statut_validation, frais
             FROM formations_arbitres
             WHERE arbitre_id = :arbitre
             ORDER BY date_formation DESC, id_formations_arbitres DESC'
        );
        $requete->execute(['arbitre' => $arbitreId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function enregistrerLicence(int $arbitreId, array $licence): void
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'INSERT INTO licences_arbitres (
                arbitre_id, numero_licence, date_delivrance, date_expiration,
                statut_licence, niveau_qualification, categorie_arbitrage
             ) VALUES (
                :arbitre, :numero, :delivrance, :expiration, :statut, :niveau, :categorie
             )
             ON DUPLICATE KEY UPDATE
                numero_licence = VALUES(numero_licence),
                date_delivrance = VALUES(date_delivrance),
                date_expiration = VALUES(date_expiration),
                statut_licence = :statut_maj,
                niveau_qualification = VALUES(niveau_qualification),
                categorie_arbitrage = VALUES(categorie_arbitrage)'
        );
        $requete->execute([
            'arbitre' => $arbitreId,
            'numero' => $licence['numero_licence'] !== '' ? $licence['numero_licence'] : null,
            'delivrance' => $licence['date_delivrance'] !== '' ? $licence['date_delivrance'] : null,
            'expiration' => $licence['date_expiration'] !== '' ? $licence['date_expiration'] : null,
            'statut' => 'en_attente',
            'statut_maj' => 'en_attente',
            'niveau' => $licence['niveau_qualification'] !== '' ? $licence['niveau_qualification'] : null,
            'categorie' => $licence['categorie_arbitrage'] !== '' ? $licence['categorie_arbitrage'] : null,
        ]);
    }

    public static function ajouterFormation(int $arbitreId, array $formation): void
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'INSERT INTO formations_arbitres
                (arbitre_id, titre_formation, organisme, date_formation, frais)
             VALUES (:arbitre, :titre, :organisme, :date, :frais)'
        );
        $requete->execute([
            'arbitre' => $arbitreId,
            'titre' => $formation['titre'],
            'organisme' => $formation['organisme'],
            'date' => $formation['date'],
            'frais' => $formation['frais'],
        ]);
    }
}
