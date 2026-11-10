<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;

//Depot qui rassemble les données financières validées d'une année civile.
final class DepotRapport
{
    //Calcule les totaux de chaque source comptable pour l'année demandée.
    public static function obtenirBilan(int $annee): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $operations = $connexion->prepare(
            'SELECT type_operations AS type,
                    COALESCE(SUM(montant_operations), 0) AS total
             FROM operations
             WHERE date_operation >= :debut AND date_operation < :fin
             GROUP BY type_operations'
        );
        $operations->execute([
            'debut' => $annee . '-01-01',
            'fin' => ($annee + 1) . '-01-01',
        ]);
        $totauxOperations = [];
        foreach ($operations->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $totauxOperations[$ligne['type']] = (float) $ligne['total'];
        }

        $cotisations = $connexion->prepare(
            'SELECT COALESCE(SUM(COALESCE(c.montant_du, 150.00)), 0)
             FROM cotisations c
             INNER JOIN saisons s ON s.id_saisons = c.saison_id
             INNER JOIN utilisateurs u
                ON u.id_utilisateurs = c.utilisateur_id
               AND u.role = :role
             WHERE c.statut_cotisations = :statut
               AND s.date_debut >= :debut AND s.date_debut < :fin
               AND c.id_cotisations = (
                    SELECT MAX(c2.id_cotisations)
                    FROM cotisations c2
                    WHERE c2.utilisateur_id = c.utilisateur_id
                      AND c2.saison_id = c.saison_id
               )'
        );
        $cotisations->execute([
            'role' => 'licencie',
            'statut' => 'payee',
            'debut' => $annee . '-01-01',
            'fin' => ($annee + 1) . '-01-01',
        ]);

        $achats = $connexion->prepare(
            'SELECT COALESCE(SUM(montant_ttc), 0)
             FROM achats_fournisseurs
             WHERE LOWER(TRIM(statut_fournisseurs)) IN
                   (:paye, :paye_accent, :payee, :payee_accent)
               AND date_cmd >= :debut AND date_cmd < :fin'
        );
        $achats->execute([
            'paye' => 'paye',
            'paye_accent' => 'payé',
            'payee' => 'payee',
            'payee_accent' => 'payée',
            'debut' => $annee . '-01-01',
            'fin' => ($annee + 1) . '-01-01',
        ]);

        $notes = $connexion->prepare(
            'SELECT COALESCE(SUM(montant_notes_frais), 0)
             FROM notes_frais
             WHERE statut_notes_frais = :statut
               AND date_depense >= :debut AND date_depense < :fin'
        );
        $notes->execute([
            'statut' => 'validee',
            'debut' => $annee . '-01-01',
            'fin' => ($annee + 1) . '-01-01',
        ]);

        $lignes = [
            ['source' => 'Opérations — recettes', 'type' => 'recette', 'total' => $totauxOperations['recette'] ?? 0.0],
            ['source' => 'Opérations — dépenses', 'type' => 'depense', 'total' => $totauxOperations['depense'] ?? 0.0],
            ['source' => 'Cotisations payées', 'type' => 'recette', 'total' => (float) $cotisations->fetchColumn()],
            ['source' => 'Achats fournisseurs payés', 'type' => 'depense', 'total' => (float) $achats->fetchColumn()],
            ['source' => 'Notes de frais validées', 'type' => 'depense', 'total' => (float) $notes->fetchColumn()],
        ];
        $recettes = 0.0;
        $depenses = 0.0;
        foreach ($lignes as $ligne) {
            if ($ligne['type'] === 'recette') {
                $recettes += $ligne['total'];
            } else {
                $depenses += $ligne['total'];
            }
        }

        return [
            'annee' => $annee,
            'recettes' => $recettes,
            'depenses' => $depenses,
            'solde' => $recettes - $depenses,
            'lignes' => $lignes,
        ];
    }
}
