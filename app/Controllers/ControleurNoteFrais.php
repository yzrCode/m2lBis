<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\RegistreRoles;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotNoteFrais;
use DateTimeImmutable;
use PDOException;

//Gère le dépôt des demandes de remboursement et leur validation.
final class ControleurNoteFrais
{
    //Affiche les notes du membre ou la file complète du trésorier.
    public static function index(): void
    {
        self::afficher(false);
    }

    //Affiche le formulaire de dépôt d'une note de frais.
    public static function nouvelle(): void
    {
        self::afficher(true);
    }

    //Vérifie et enregistre une demande en attente.
    public static function creer(): void
    {
        $membre = Authentification::exigerConnexion();
        if (!self::aAcces($membre)) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurSaisie('Session expirée. Réessaie.', []);
        }

        $saisie = [
            'libelle' => self::valeurPostee('libelle'),
            'description' => self::valeurPostee('description'),
            'date_depense' => self::valeurPostee('date_depense'),
            'montant' => self::valeurPostee('montant'),
        ];
        if (!self::dateValide($saisie['date_depense'])) {
            self::erreurSaisie('La date de la dépense est invalide.', $saisie);
        }

        if ($saisie['date_depense'] > date('Y-m-d')) {
            self::erreurSaisie('La date de la dépense ne peut pas être dans le futur.', $saisie);
        }
        if (
            $saisie['libelle'] === ''
            || mb_strlen($saisie['libelle']) > 160
            || $saisie['description'] === ''
            || mb_strlen($saisie['description']) > 2000
            || !preg_match('/^\d{1,8}(?:[.,]\d{1,2})?$/', $saisie['montant'])
            || (float) str_replace(',', '.', $saisie['montant']) <= 0
        ) {
            self::erreurSaisie('Vérifie le libellé, la description, la date et le montant.', $saisie);
        }

        try {
            DepotNoteFrais::creer([
                'utilisateur_id' => (int) $membre['id'],
                'libelle' => $saisie['libelle'],
                'description' => $saisie['description'],
                'date_depense' => $saisie['date_depense'],
                'montant' => (float) str_replace(',', '.', $saisie['montant']),
            ]);
        } catch (PDOException $erreur) {
            error_log('Dépôt d’une note de frais : ' . $erreur->getMessage());
            self::erreurSaisie('La note de frais n’a pas pu être enregistrée.', $saisie);
        }

        SessionUtilisateur::messageFlash(
            'success',
            ($membre['role'] ?? '') === 'tresorier'
                ? 'La note de frais a été enregistrée.'
                : 'La note de frais a été transmise pour validation.'
        );
        rediriger('/notes-de-frais');
    }

    //Valide ou refuse une note encore en attente.
    public static function changerStatut(string $identifiant): void
    {
        $membre = self::exigerTresorier();
        if ($membre === null) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurAction('Session expirée. Réessaie.');
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $statut = self::valeurPostee('statut');
        if ($id === false || !in_array($statut, ['validee', 'refusee'], true)) {
            self::erreurAction('La note ou le statut demandé est invalide.');
        }

        try {
            $modificationReussie = DepotNoteFrais::changerStatut((int) $id, $statut, (int) $membre['id']);
        } catch (PDOException $erreur) {
            error_log('Mise à jour du statut d’une note de frais : ' . $erreur->getMessage());
            self::erreurAction('Le statut de la note n’a pas pu être modifié.');
        }

        SessionUtilisateur::messageFlash(
            $modificationReussie ? 'success' : 'error',
            $modificationReussie
                ? ($statut === 'validee' ? 'La note de frais a été validée.' : 'La note de frais a été refusée.')
                : 'Cette note est introuvable ou a déjà été traitée.'
        );
        rediriger('/notes-de-frais');
    }

    //Permet à l'auteur de corriger le montant tant que sa note est en attente.
    public static function modifierMontant(string $identifiant): void
    {
        $membre = Authentification::exigerConnexion();
        if (!self::aAcces($membre)) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurAction('Session expirée. Réessaie.');
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $montantSaisi = self::valeurPostee('montant');
        if (
            $id === false
            || !preg_match('/^\d{1,8}(?:[.,]\d{1,2})?$/', $montantSaisi)
            || (float) str_replace(',', '.', $montantSaisi) <= 0
        ) {
            self::erreurAction('Le montant doit être un nombre strictement positif.');
        }

        try {
            $modificationReussie = DepotNoteFrais::modifierMontant(
                (int) $id,
                (int) $membre['id'],
                (float) str_replace(',', '.', $montantSaisi)
            );
        } catch (PDOException $erreur) {
            error_log('Modification du montant d’une note de frais : ' . $erreur->getMessage());
            self::erreurAction('Le montant de la note n’a pas pu être modifié.');
        }

        SessionUtilisateur::messageFlash(
            $modificationReussie ? 'success' : 'error',
            $modificationReussie
                ? 'Le montant de la note de frais a été mis à jour.'
                : 'Cette note est introuvable, ne vous appartient pas ou a déjà été traitée.'
        );
        rediriger('/notes-de-frais');
    }

    //Charge la liste et, si demandé, le formulaire.
    private static function afficher(bool $formulaireVisible): void
    {
        $membre = Authentification::exigerConnexion();
        if (!self::aAcces($membre)) {
            return;
        }
        $tresorier = ($membre['role'] ?? '') === 'tresorier';
        $statutFiltre = '';
        if ($tresorier && !$formulaireVisible) {
            $valeurStatut = $_GET['statut'] ?? '';
            if (is_string($valeurStatut) && in_array($valeurStatut, ['en_attente', 'validee', 'refusee'], true)) {
                $statutFiltre = $valeurStatut;
            }
        }
        try {
            $notes = DepotNoteFrais::lister((int) $membre['id'], $tresorier, $statutFiltre !== '' ? $statutFiltre : null);
        } catch (PDOException $erreur) {
            error_log('Affichage des notes de frais : ' . $erreur->getMessage());
            Vue::afficher('errors/error', [
                'status' => 500,
                'title' => 'Erreur',
                'text' => 'Les notes de frais ne peuvent pas être affichées. Vérifie que la migration Notes de frais a été appliquée.',
                'member' => $membre,
            ], 'plain', 500);
            return;
        }

        $donnees = PreparationEspaceMembre::preparer(
            $membre,
            '/notes-de-frais',
            $formulaireVisible ? 'Nouvelle note de frais' : 'Notes de frais'
        ) + [
            'notes' => $notes,
            'tresorier' => $tresorier,
            'statutFiltre' => $statutFiltre,
            'formulaireVisible' => $formulaireVisible,
            'ancienneSaisie' => $formulaireVisible ? SessionUtilisateur::recupererAncienneSaisie() : [],
        ];
        Vue::afficher('notes-frais/index', $donnees, 'app');
    }

    private static function aAcces(array $membre): bool
    {
        if (RegistreRoles::elementMenu((string) $membre['role'], '/notes-de-frais') !== null) {
            return true;
        }

        Vue::afficher('errors/error', [
            'status' => 403,
            'title' => 'Accès refusé',
            'text' => "Les notes de frais ne sont pas disponibles pour votre rôle.",
            'member' => $membre,
        ], 'plain', 403);

        return false;
    }

    //Autorise uniquement le trésorier à examiner les demandes.
    private static function exigerTresorier(): ?array
    {
        $membre = Authentification::exigerConnexion();
        if (($membre['role'] ?? '') === 'tresorier') {
            return $membre;
        }

        Vue::afficher('errors/error', [
            'status' => 403,
            'title' => 'Accès refusé',
            'text' => 'La validation des notes de frais est réservée au trésorier.',
            'member' => $membre,
        ], 'plain', 403);

        return null;
    }

    private static function valeurPostee(string $nom): string
    {
        $valeur = $_POST[$nom] ?? '';

        return is_string($valeur) ? trim($valeur) : '';
    }

    private static function dateValide(string $date): bool
    {
        $dateFormatee = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $dateFormatee !== false && $dateFormatee->format('Y-m-d') === $date;
    }

    private static function erreurSaisie(string $message, array $saisie): never
    {
        SessionUtilisateur::conserverAncienneSaisie($saisie);
        SessionUtilisateur::messageFlash('error', $message);
        rediriger('/notes-de-frais/nouvelle');
    }

    private static function erreurAction(string $message): never
    {
        SessionUtilisateur::messageFlash('error', $message);
        rediriger('/notes-de-frais');
    }
}
