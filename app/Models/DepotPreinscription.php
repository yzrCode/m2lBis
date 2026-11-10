<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;

final class DepotPreinscription
{
    public static function enregistrer(array $demande): bool
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'INSERT INTO demandes_preinscription
                (saison_id, categorie_id, prenom, nom, email, message)
             SELECT s.id_saisons, t.categorie_id, :prenom, :nom, :email, :message
             FROM saisons s
             INNER JOIN tarifs_inscriptions t ON t.saison_id = s.id_saisons
             INNER JOIN site_club c ON c.id_site = 1
             WHERE t.categorie_id = :categorie
               AND t.actif = 1
               AND CURDATE() BETWEEN s.date_debut AND s.date_fin
               AND c.inscriptions_ouvertes = 1
               AND (c.date_limite_inscriptions IS NULL OR c.date_limite_inscriptions >= CURDATE())
             LIMIT 1'
        );
        $requete->execute([
            'prenom' => $demande['prenom'],
            'nom' => $demande['nom'],
            'email' => $demande['email'],
            'message' => $demande['message'],
            'categorie' => $demande['categorie'],
        ]);

        return $requete->rowCount() === 1;
    }
}
