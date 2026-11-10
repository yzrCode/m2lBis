<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;

//Depot qui compare les dépenses aux enveloppes d'une saison.
final class DepotBudget
{
    //Retourne les saisons disponibles avec la saison en cours en premier.
    public static function listerSaisons(): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT id_saisons, libelle_saisons, date_debut, date_fin,
                    CURDATE() BETWEEN date_debut AND date_fin AS en_cours
             FROM saisons
             ORDER BY en_cours DESC, date_debut DESC'
        );
        $requete->execute();

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    //Retourne les enveloppes et les dépenses de chaque catégorie pour une saison.
    public static function obtenirResume(int $saisonId): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT c.id_categories_operations,
                    c.libelle_categories_operations,
                    COALESCE(b.montant_alloue, 0) AS montant_alloue,
                    COALESCE(d.montant_depense, 0) AS montant_depense
             FROM categories_operations c
             CROSS JOIN saisons s
             LEFT JOIN budgets b
                ON b.categorie_id = c.id_categories_operations
               AND b.saison_id = s.id_saisons
             LEFT JOIN (
                SELECT o.categorie_id, SUM(o.montant_operations) AS montant_depense
                FROM operations o
                INNER JOIN saisons saison_operation
                    ON o.date_operation BETWEEN saison_operation.date_debut AND saison_operation.date_fin
                WHERE o.type_operations = :type_depense
                  AND saison_operation.id_saisons = :saison_depense
                GROUP BY o.categorie_id
             ) d ON d.categorie_id = c.id_categories_operations
             WHERE c.type_operations = :type_categorie
               AND c.actif = :actif
               AND s.id_saisons = :saison'
        );
        $requete->execute([
            'type_depense' => 'depense',
            'saison_depense' => $saisonId,
            'type_categorie' => 'depense',
            'actif' => 1,
            'saison' => $saisonId,
        ]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    //Enregistre ou met à jour l'enveloppe d'une catégorie pour une saison.
    public static function enregistrerEnveloppe(
        int $saisonId,
        int $categorieId,
        float $montantAlloue,
        int $utilisateurId
    ): bool {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $verifierCible = $connexion->prepare(
            'SELECT 1
             FROM saisons s
             INNER JOIN categories_operations c
                ON c.id_categories_operations = :categorie
             WHERE s.id_saisons = :saison
               AND c.type_operations = :type
               AND c.actif = :actif
             LIMIT 1'
        );
        $verifierCible->execute([
            'categorie' => $categorieId,
            'saison' => $saisonId,
            'type' => 'depense',
            'actif' => 1,
        ]);
        if ($verifierCible->fetchColumn() === false) {
            return false;
        }

        $requete = $connexion->prepare(
            'INSERT INTO budgets (saison_id, categorie_id, montant_alloue, modifie_par)
             SELECT s.id_saisons, c.id_categories_operations, :montant, :utilisateur
             FROM saisons s
             INNER JOIN categories_operations c
                ON c.id_categories_operations = :categorie
             WHERE s.id_saisons = :saison
               AND c.type_operations = :type
               AND c.actif = :actif
             ON DUPLICATE KEY UPDATE
                montant_alloue = VALUES(montant_alloue),
                modifie_par = VALUES(modifie_par)'
        );
        $requete->execute([
            'montant' => $montantAlloue,
            'utilisateur' => $utilisateurId,
            'categorie' => $categorieId,
            'saison' => $saisonId,
            'type' => 'depense',
            'actif' => 1,
        ]);

        return true;
    }
}
