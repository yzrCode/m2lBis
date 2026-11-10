<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;

//Depot qui lit et enregistre les opérations comptables manuelles.
final class DepotOperations
{
    //Retourne les catégories actives, éventuellement filtrées par type d'opération.
    public static function listerCategories(?string $type = null): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $sql = 'SELECT id_categories_operations, libelle_categories_operations, type_operations
                FROM categories_operations
                WHERE actif = :actif';
        $parametres = ['actif' => 1];

        if ($type !== null) {
            $sql .= ' AND type_operations = :type';
            $parametres['type'] = $type;
        }
        $sql .= ' ORDER BY type_operations, libelle_categories_operations';

        $requete = $connexion->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    //Retourne toutes les opérations avec leur catégorie et le nom du membre qui les a saisies.
    public static function listerToutes(): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT o.id_operations, o.libelle_operations, o.montant_operations,
                    o.type_operations, o.date_operation,
                    c.libelle_categories_operations,
                    CONCAT(u.prenom, \' \', u.nom_utilisateurs) AS auteur
             FROM operations o
             INNER JOIN categories_operations c
                ON c.id_categories_operations = o.categorie_id
             LEFT JOIN utilisateurs u ON u.id_utilisateurs = o.utilisateur_id
             ORDER BY o.date_operation DESC, o.id_operations DESC'
        );
        $requete->execute();

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    //Calcule les recettes, les dépenses et le solde du registre.
    public static function obtenirIndicateurs(): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT
                COALESCE(SUM(CASE WHEN type_operations = :type_recette THEN montant_operations ELSE 0 END), 0) AS recettes,
                COALESCE(SUM(CASE WHEN type_operations = :type_depense THEN montant_operations ELSE 0 END), 0) AS depenses,
                COUNT(*) AS nombre_operations
             FROM operations'
        );
        $requete->execute([
            'type_recette' => 'recette',
            'type_depense' => 'depense',
        ]);
        $indicateurs = $requete->fetch(PDO::FETCH_ASSOC);
        $recettes = (float) $indicateurs['recettes'];
        $depenses = (float) $indicateurs['depenses'];

        return [
            'recettes' => $recettes,
            'depenses' => $depenses,
            'solde' => $recettes - $depenses,
            'nombre_operations' => (int) $indicateurs['nombre_operations'],
        ];
    }

    //Enregistre une recette ou une dépense liée à une catégorie du même type.
    public static function creer(array $operation): bool
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $requete = $connexion->prepare(
            'INSERT INTO operations (
                libelle_operations, montant_operations, type_operations,
                date_operation, categorie_id, utilisateur_id
             )
             SELECT :libelle, :montant, :type, :date_operation,
                    c.id_categories_operations, :utilisateur_id
             FROM categories_operations c
             WHERE c.id_categories_operations = :categorie_id
               AND c.type_operations = :type_categorie
               AND c.actif = :actif'
        );
        $requete->execute([
            'libelle' => $operation['libelle'],
            'montant' => $operation['montant'],
            'type' => $operation['type'],
            'date_operation' => $operation['date_operation'],
            'utilisateur_id' => $operation['utilisateur_id'],
            'categorie_id' => $operation['categorie_id'],
            'type_categorie' => $operation['type'],
            'actif' => 1,
        ]);

        return $requete->rowCount() === 1;
    }
}
