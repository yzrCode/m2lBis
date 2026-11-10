<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\RegistreRoles;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotRapport;
use PDOException;

//Affiche et exporte le bilan consolidé des finances.
final class ControleurRapport
{
    //Affiche le bilan pour l'année choisie.
    public static function index(): void
    {
        $membre = self::exigerAcces();
        if ($membre === null) {
            return;
        }

        $annee = self::anneeDemandee();
        try {
            $bilan = DepotRapport::obtenirBilan($annee);
        } catch (PDOException $erreur) {
            error_log('Calcul du rapport financier : ' . $erreur->getMessage());
            Vue::afficher('errors/error', [
                'status' => 500,
                'title' => 'Erreur',
                'text' => 'Le rapport ne peut pas être calculé. Vérifie que les migrations Opérations et Notes de frais ont été appliquées.',
                'member' => $membre,
            ], 'plain', 500);
            return;
        }

        $donnees = PreparationEspaceMembre::preparer($membre, '/rapports', 'Rapport financier') + [
            'bilan' => $bilan,
            'annee' => $annee,
        ];
        Vue::afficher('rapports/index', $donnees, 'app');
    }

    //Télécharge le même bilan au format CSV.
    public static function exporterCsv(): void
    {
        $membre = self::exigerAcces();
        if ($membre === null) {
            return;
        }

        $annee = self::anneeDemandee();
        try {
            $bilan = DepotRapport::obtenirBilan($annee);
        } catch (PDOException $erreur) {
            error_log('Export du rapport financier : ' . $erreur->getMessage());
            Vue::afficher('errors/error', [
                'status' => 500,
                'title' => 'Erreur',
                'text' => 'Le rapport CSV n’a pas pu être généré.',
                'member' => $membre,
            ], 'plain', 500);
            return;
        }

        $fichier = fopen('php://output', 'wb');
        if ($fichier === false) {
            throw new \RuntimeException('Impossible d’ouvrir le flux de téléchargement du rapport.');
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="rapport-financier-' . $annee . '.csv"');
        echo "\xEF\xBB\xBF";
        fputcsv($fichier, ['Année', 'Source', 'Type', 'Montant (€)'], ';', '"', '');
        foreach ($bilan['lignes'] as $ligne) {
            fputcsv($fichier, [$annee, $ligne['source'], $ligne['type'], number_format($ligne['total'], 2, '.', '')], ';', '"', '');
        }
        fputcsv($fichier, [$annee, 'Total', 'recettes', number_format($bilan['recettes'], 2, '.', '')], ';', '"', '');
        fputcsv($fichier, [$annee, 'Total', 'depenses', number_format($bilan['depenses'], 2, '.', '')], ';', '"', '');
        fputcsv($fichier, [$annee, 'Solde', 'net', number_format($bilan['solde'], 2, '.', '')], ';', '"', '');
        fclose($fichier);
    }

    //Autorise les rôles ayant le rapport dans leur espace de pilotage.
    private static function exigerAcces(): ?array
    {
        $membre = Authentification::exigerConnexion();
        $role = (string) ($membre['role'] ?? '');
        if (
            in_array($role, ['president', 'tresorier'], true)
            && RegistreRoles::elementMenu($role, '/rapports') !== null
        ) {
            return $membre;
        }

        Vue::afficher('errors/error', [
            'status' => 403,
            'title' => 'Accès refusé',
            'text' => 'Le rapport financier est réservé au président et au trésorier.',
            'member' => $membre,
        ], 'plain', 403);

        return null;
    }

    private static function anneeDemandee(): int
    {
        $valeur = $_GET['annee'] ?? (string) date('Y');
        $annee = (is_string($valeur) || is_int($valeur))
            ? filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => (int) date('Y') + 1]])
            : false;
        if ($annee !== false) {
            return (int) $annee;
        }

        SessionUtilisateur::messageFlash('error', 'L’année demandée est invalide. Le rapport de l’année en cours est affiché.');

        return (int) date('Y');
    }
}
