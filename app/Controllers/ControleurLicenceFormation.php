<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\RegistreRoles;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotLicenceFormation;
use DateTimeImmutable;
use PDOException;

//Gère les informations de licence et l'historique de formation de l'arbitre.
final class ControleurLicenceFormation
{
    public static function index(): void
    {
        $arbitre = self::exigerArbitre();
        if ($arbitre === null) {
            return;
        }

        try {
            $licence = DepotLicenceFormation::licence((int) $arbitre['id']);
            $formations = DepotLicenceFormation::formations((int) $arbitre['id']);
        } catch (PDOException $erreur) {
            error_log('Consultation de licence et formations arbitrales : ' . $erreur->getMessage());
            Vue::afficher('errors/error', [
                'status' => 500,
                'title' => 'Erreur',
                'text' => 'La licence et les formations ne peuvent pas être chargées. Vérifie que la migration Arbitrage a été appliquée.',
                'member' => $arbitre,
            ], 'plain', 500);
            return;
        }

        $donnees = PreparationEspaceMembre::preparer($arbitre, '/licence-arbitre', 'Licence et formations') + [
            'licence' => $licence,
            'formations' => $formations,
            'ancienneSaisie' => SessionUtilisateur::recupererAncienneSaisie(),
        ];
        Vue::afficher('arbitre/licence-formation', $donnees, 'app');
    }

    public static function enregistrerLicence(): void
    {
        $arbitre = self::exigerArbitre();
        if ($arbitre === null) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurSaisie('Session expirée. Réessaie.', []);
        }

        $saisie = [
            'numero_licence' => self::valeurPostee('numero_licence'),
            'date_delivrance' => self::valeurPostee('date_delivrance'),
            'date_expiration' => self::valeurPostee('date_expiration'),
            'niveau_qualification' => self::valeurPostee('niveau_qualification'),
            'categorie_arbitrage' => self::valeurPostee('categorie_arbitrage'),
        ];
        if (
            mb_strlen($saisie['numero_licence']) > 60
            || mb_strlen($saisie['niveau_qualification']) > 100
            || mb_strlen($saisie['categorie_arbitrage']) > 100
            || ($saisie['date_delivrance'] !== '' && !self::dateValide($saisie['date_delivrance']))
            || ($saisie['date_expiration'] !== '' && !self::dateValide($saisie['date_expiration']))
            || (
                $saisie['date_delivrance'] !== ''
                && $saisie['date_expiration'] !== ''
                && $saisie['date_expiration'] < $saisie['date_delivrance']
            )
        ) {
            self::erreurSaisie('Vérifie les informations de la licence et ses dates.', $saisie);
        }

        try {
            DepotLicenceFormation::enregistrerLicence((int) $arbitre['id'], $saisie);
        } catch (PDOException $erreur) {
            error_log('Mise à jour de la licence arbitrale : ' . $erreur->getMessage());
            self::erreurSaisie('La licence n’a pas pu être enregistrée.', $saisie);
        }

        SessionUtilisateur::messageFlash('success', 'Les informations de licence ont été enregistrées.');
        rediriger('/licence-arbitre');
    }

    public static function ajouterFormation(): void
    {
        $arbitre = self::exigerArbitre();
        if ($arbitre === null) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::erreurSaisie('Session expirée. Réessaie.', []);
        }

        $saisie = [
            'titre' => self::valeurPostee('titre'),
            'organisme' => self::valeurPostee('organisme'),
            'date' => self::valeurPostee('date_formation'),
            'frais' => self::valeurPostee('frais'),
        ];
        if (
            $saisie['titre'] === ''
            || mb_strlen($saisie['titre']) > 160
            || $saisie['organisme'] === ''
            || mb_strlen($saisie['organisme']) > 160
            || !self::dateValide($saisie['date'])
            || !preg_match('/^\d{1,6}(?:[.,]\d{1,2})?$/', $saisie['frais'])
        ) {
            self::erreurSaisie('Vérifie le titre, l’organisme, la date et les frais de formation.', $saisie);
        }

        try {
            DepotLicenceFormation::ajouterFormation((int) $arbitre['id'], [
                'titre' => $saisie['titre'],
                'organisme' => $saisie['organisme'],
                'date' => $saisie['date'],
                'frais' => (float) str_replace(',', '.', $saisie['frais']),
            ]);
        } catch (PDOException $erreur) {
            error_log('Ajout d’une formation arbitrale : ' . $erreur->getMessage());
            self::erreurSaisie('La formation n’a pas pu être ajoutée.', $saisie);
        }

        SessionUtilisateur::messageFlash('success', 'La formation a été ajoutée à votre historique.');
        rediriger('/licence-arbitre');
    }

    private static function exigerArbitre(): ?array
    {
        $membre = Authentification::exigerConnexion();
        if (
            ($membre['role'] ?? '') === 'arbitre'
            && RegistreRoles::elementMenu('arbitre', '/licence-arbitre') !== null
        ) {
            return $membre;
        }
        Vue::afficher('errors/error', [
            'status' => 403,
            'title' => 'Accès refusé',
            'text' => 'Cette page est réservée aux arbitres.',
            'member' => $membre,
        ], 'plain', 403);

        return null;
    }

    private static function dateValide(string $date): bool
    {
        $dateFormatee = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $dateFormatee !== false && $dateFormatee->format('Y-m-d') === $date;
    }

    private static function valeurPostee(string $nom): string
    {
        $valeur = $_POST[$nom] ?? '';

        return is_string($valeur) ? trim($valeur) : '';
    }

    private static function erreurSaisie(string $message, array $saisie): never
    {
        SessionUtilisateur::conserverAncienneSaisie($saisie);
        SessionUtilisateur::messageFlash('error', $message);
        rediriger('/licence-arbitre');
    }
}
