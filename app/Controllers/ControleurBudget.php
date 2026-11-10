<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\RegistreRoles;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotBudget;
use PDOException;

//Gère la consultation des budgets et des dépenses par saison.
final class ControleurBudget
{
    //Affiche les enveloppes, les dépenses réalisées et le solde disponible.
    public static function index(): void
    {
        $membre = self::exigerTresorier();
        if ($membre === null) {
            return;
        }

        try {
            $saisons = DepotBudget::listerSaisons();
            $saison = self::selectionnerSaison($saisons);
            $categories = $saison === null
                ? []
                : DepotBudget::obtenirResume((int) $saison['id_saisons']);
        } catch (PDOException $erreur) {
            error_log('Affichage du budget : ' . $erreur->getMessage());
            Vue::afficher('errors/error', [
                'status' => 500,
                'title' => 'Erreur',
                'text' => 'Le budget ne peut pas être affiché. Vérifie que les migrations Opérations et Budget ont été appliquées.',
                'member' => $membre,
            ], 'plain', 500);
            return;
        }

        $totalAlloue = 0.0;
        $totalDepense = 0.0;
        foreach ($categories as &$categorie) {
            $categorie['montant_alloue'] = (float) $categorie['montant_alloue'];
            $categorie['montant_depense'] = (float) $categorie['montant_depense'];
            $categorie['reste'] = $categorie['montant_alloue'] - $categorie['montant_depense'];
            $categorie['pourcentage'] = $categorie['montant_alloue'] > 0
                ? (int) round($categorie['montant_depense'] / $categorie['montant_alloue'] * 100)
                : ($categorie['montant_depense'] > 0 ? 100 : 0);
            $totalAlloue += $categorie['montant_alloue'];
            $totalDepense += $categorie['montant_depense'];
        }
        unset($categorie);

        $donnees = PreparationEspaceMembre::preparer($membre, '/budget', 'Budget') + [
            'saisons' => $saisons,
            'saison' => $saison,
            'categories' => $categories,
            'totalAlloue' => $totalAlloue,
            'totalDepense' => $totalDepense,
            'totalReste' => $totalAlloue - $totalDepense,
        ];
        Vue::afficher('budget/index', $donnees, 'app');
    }

    //Enregistre l'enveloppe d'une catégorie de dépense.
    public static function enregistrerEnveloppe(): void
    {
        $membre = self::exigerTresorier();
        if ($membre === null) {
            return;
        }

        if (!ProtectionCsrf::verifierRequete()) {
            self::erreur('Session expirée. Réessaie.', null);
        }

        $valeurSaison = $_POST['saison_id'] ?? null;
        $valeurCategorie = $_POST['categorie_id'] ?? null;
        $valeurMontant = $_POST['montant_alloue'] ?? null;
        if (
            (!is_string($valeurSaison) && !is_int($valeurSaison))
            || (!is_string($valeurCategorie) && !is_int($valeurCategorie))
            || !is_string($valeurMontant)
        ) {
            self::erreur('Les informations de l’enveloppe sont invalides.', null);
        }

        $saisonId = filter_var(
            $valeurSaison,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $categorieId = filter_var(
            $valeurCategorie,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $montantTexte = trim($valeurMontant);
        if (
            $saisonId === false
            || $categorieId === false
            || !preg_match('/^\d{1,8}(?:[.,]\d{1,2})?$/', $montantTexte)
        ) {
            self::erreur('Saisis un montant positif ou nul valide et vérifie la catégorie.', $saisonId === false ? null : (int) $saisonId);
        }

        $saisonId = (int) $saisonId;
        try {
            $enveloppeEnregistree = DepotBudget::enregistrerEnveloppe(
                $saisonId,
                (int) $categorieId,
                (float) str_replace(',', '.', $montantTexte),
                (int) $membre['id']
            );
        } catch (PDOException $erreur) {
            error_log('Enregistrement d’une enveloppe budgétaire : ' . $erreur->getMessage());
            self::erreur('L’enveloppe n’a pas pu être enregistrée.', $saisonId);
        }

        if (!$enveloppeEnregistree) {
            self::erreur('La saison ou la catégorie sélectionnée n’existe pas ou n’est plus active.', $saisonId);
        }

        SessionUtilisateur::messageFlash('success', 'L’enveloppe budgétaire a été enregistrée.');
        rediriger('/budget?saison=' . $saisonId);
    }

    //Autorise uniquement le trésorier dont le menu comporte l'accès Budget.
    private static function exigerTresorier(): ?array
    {
        $membre = Authentification::exigerConnexion();
        if (
            ($membre['role'] ?? '') === 'tresorier'
            && RegistreRoles::elementMenu('tresorier', '/budget') !== null
        ) {
            return $membre;
        }

        Vue::afficher('errors/error', [
            'status' => 403,
            'title' => 'Accès refusé',
            'text' => 'La gestion du budget est réservée au trésorier.',
            'member' => $membre,
        ], 'plain', 403);

        return null;
    }

    //Choisit la saison demandée ou, par défaut, la saison en cours.
    private static function selectionnerSaison(array $saisons): ?array
    {
        if ($saisons === []) {
            return null;
        }

        $saisonDemandee = $_GET['saison'] ?? null;
        if (is_string($saisonDemandee) || is_int($saisonDemandee)) {
            $idSaison = filter_var(
                $saisonDemandee,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($idSaison !== false) {
                foreach ($saisons as $saison) {
                    if ((int) $saison['id_saisons'] === (int) $idSaison) {
                        return $saison;
                    }
                }
            }
            SessionUtilisateur::messageFlash('error', 'La saison demandée est invalide. La saison en cours est affichée.');
        } elseif ($saisonDemandee !== null) {
            SessionUtilisateur::messageFlash('error', 'La saison demandée est invalide. La saison en cours est affichée.');
        }

        foreach ($saisons as $saison) {
            if ((int) $saison['en_cours'] === 1) {
                return $saison;
            }
        }

        return $saisons[0];
    }

    //Retourne vers la saison concernée et affiche un message d'erreur.
    private static function erreur(string $message, ?int $saisonId): never
    {
        SessionUtilisateur::messageFlash('error', $message);
        rediriger($saisonId === null ? '/budget' : '/budget?saison=' . $saisonId);
    }
}
