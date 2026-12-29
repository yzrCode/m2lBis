<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;

//Depot qui enregistre les notes de frais et leur validation.
final class DepotNoteFrais
{
    //Retourne les notes du membre ou toutes les notes pour le trésorier.
    public static function lister(int $utilisateurId, bool $tresorier, ?string $statut = null): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $sql = 'SELECT n.id_notes_frais, n.libelle_notes_frais,
                       n.description_notes_frais, n.date_depense,
                       n.montant_notes_frais, n.statut_notes_frais, n.utilisateur_id,
                       n.soumise_le, n.examinee_le,
                       CONCAT(a.prenom, \' \', a.nom_utilisateurs) AS auteur,
                       CONCAT(r.prenom, \' \', r.nom_utilisateurs) AS examinateur
                FROM notes_frais n
                INNER JOIN utilisateurs a ON a.id_utilisateurs = n.utilisateur_id
                LEFT JOIN utilisateurs r ON r.id_utilisateurs = n.examinee_par';
        $parametres = [];

        $conditions = [];
        if (!$tresorier) {
            $conditions[] = 'n.utilisateur_id = :utilisateur_id';
            $parametres['utilisateur_id'] = $utilisateurId;
        }
        if ($tresorier && $statut !== null) {
            $conditions[] = 'n.statut_notes_frais = :statut';
            $parametres['statut'] = $statut;
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY (n.statut_notes_frais = \'en_attente\') DESC,
                           n.soumise_le DESC, n.id_notes_frais DESC';

        $requete = $connexion->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    //Enregistre une nouvelle demande de remboursement en attente.
    public static function creer(array $note): void
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'INSERT INTO notes_frais (
                utilisateur_id, libelle_notes_frais, description_notes_frais,
                date_depense, montant_notes_frais
             ) VALUES (
                :utilisateur_id, :libelle, :description, :date_depense, :montant
             )'
        );
        $requete->execute([
            'utilisateur_id' => $note['utilisateur_id'],
            'libelle' => $note['libelle'],
            'description' => $note['description'],
            'date_depense' => $note['date_depense'],
            'montant' => $note['montant'],
        ]);
    }

    //Limite la correction au montant d'une note en attente appartenant à son auteur.
    public static function modifierMontant(int $id, int $utilisateurId, float $montant): bool
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $requete = $connexion->prepare(
            'UPDATE notes_frais
             SET montant_notes_frais = :montant
             WHERE id_notes_frais = :id
               AND utilisateur_id = :utilisateur_id
               AND statut_notes_frais = :en_attente'
        );
        $requete->execute([
            'montant' => $montant,
            'id' => $id,
            'utilisateur_id' => $utilisateurId,
            'en_attente' => 'en_attente',
        ]);

        if ($requete->rowCount() === 1) {
            return true;
        }

        $verifier = $connexion->prepare(
            'SELECT 1 FROM notes_frais
             WHERE id_notes_frais = :id
               AND utilisateur_id = :utilisateur_id
               AND statut_notes_frais = :en_attente
               AND montant_notes_frais = :montant'
        );
        $verifier->execute([
            'id' => $id,
            'utilisateur_id' => $utilisateurId,
            'en_attente' => 'en_attente',
            'montant' => $montant,
        ]);

        return $verifier->fetchColumn() !== false;
    }

    //Change le statut uniquement si la note est encore en attente.
    public static function changerStatut(int $id, string $statut, int $examinateurId): bool
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'UPDATE notes_frais
             SET statut_notes_frais = :statut,
                 examinee_par = :examinateur,
                 examinee_le = CURRENT_TIMESTAMP
             WHERE id_notes_frais = :id
               AND statut_notes_frais = :en_attente'
        );
        $requete->execute([
            'statut' => $statut,
            'examinateur' => $examinateurId,
            'id' => $id,
            'en_attente' => 'en_attente',
        ]);

        return $requete->rowCount() === 1;
    }
}
