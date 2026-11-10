<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\ProtectionCsrf;
use App\Core\SessionUtilisateur;
use App\Models\DepotPreinscription;
use PDOException;

//Pré-inscription en ligne depuis l'accueil public.
final class ControleurInscription
{
    public static function enregistrer(): void
    {
        $saisie = [
            'prenom'    => trim((string) ($_POST['prenom'] ?? '')),
            'nom'       => trim((string) ($_POST['nom'] ?? '')),
            'email'     => trim((string) ($_POST['email'] ?? '')),
            'categorie' => trim((string) ($_POST['categorie'] ?? '')),
            'message'   => trim((string) ($_POST['message'] ?? '')),
        ];

        if (!ProtectionCsrf::verifierRequete()) {
            self::echouer($saisie, 'Session expirée, veuillez réessayer.');
        }
        if (($_POST['website'] ?? '') !== '') {          //champ piège anti-robots
            rediriger('/#inscriptions');
        }
        $envoisRecents = array_filter($_SESSION['inscriptions'] ?? [], static fn ($t) => $t > time() - 3600);
        if (count($envoisRecents) >= 3) {
            self::echouer($saisie, 'Trop de demandes envoyées. Réessayez plus tard.');
        }
        if (
            $saisie['prenom'] === '' || $saisie['nom'] === ''
            || mb_strlen($saisie['prenom']) > 60 || mb_strlen($saisie['nom']) > 60
        ) {
            self::echouer($saisie, 'Indiquez un prénom et un nom.');
        }
        if (!filter_var($saisie['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($saisie['email']) > 190) {
            self::echouer($saisie, "L'adresse e-mail n'est pas valide.");
        }
        $categorieId = filter_var(
            $saisie['categorie'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($categorieId === false) {
            self::echouer($saisie, 'Choisissez une catégorie.');
        }
        $saisie['categorie'] = (int) $categorieId;
        $saisie['message'] = mb_substr($saisie['message'], 0, 500);

        try {
            $enregistree = DepotPreinscription::enregistrer($saisie);
        } catch (PDOException $erreur) {
            error_log('Enregistrement d’une pré-inscription : ' . $erreur->getMessage());
            self::echouer($saisie, 'La demande n’a pas pu être enregistrée. Réessayez plus tard.');
        }
        if (!$enregistree) {
            self::echouer($saisie, 'Les inscriptions ne sont pas ouvertes pour cette catégorie.');
        }

        $envoisRecents[] = time();
        $_SESSION['inscriptions'] = array_values($envoisRecents);

        SessionUtilisateur::messageFlash('success', 'Merci ' . $saisie['prenom'] . ', votre demande est bien reçue. Le secrétariat vous répond sous 48 heures.');
        rediriger('/#inscriptions');
    }

    private static function echouer(array $saisie, string $message): never
    {
        SessionUtilisateur::conserverAncienneSaisie($saisie);
        SessionUtilisateur::messageFlash('error', $message);
        rediriger('/#inscriptions');
    }
}
