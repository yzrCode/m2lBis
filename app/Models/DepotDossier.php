<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use App\Core\DatesFrancaises;
use DateTimeImmutable;
use PDO;
use RuntimeException;

final class DepotDossier
{
    //Ajoute un nouveau dossier de suivi sans créer de compte de connexion.
    public static function creer(array $dossier): void
    {
        //Les pièces reçues, le statut et la date de création utilisent les valeurs par défaut de la base.
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'INSERT INTO dossiers
                (prenom_dossiers, nom_dossiers, email_dossiers, categorie_dossiers, date_naissance_dossiers)
             VALUES
                (:prenom, :nom, :email, :categorie, :date_naissance)'
        );

        $requete->bindValue(':prenom', $dossier['prenom'], PDO::PARAM_STR);
        $requete->bindValue(':nom', $dossier['nom'], PDO::PARAM_STR);
        $requete->bindValue(':email', $dossier['email'], PDO::PARAM_STR);
        $requete->bindValue(':categorie', $dossier['categorie'], PDO::PARAM_STR);
        $requete->bindValue(
            ':date_naissance',
            $dossier['date_naissance'],
            $dossier['date_naissance'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $requete->execute();
    }

    public static function lister(): array
    {
        //Les alias gardent des clés courtes côté PHP malgré les noms de colonnes de la table.
        $requete = (new BaseDeDonnees())->obtenirConnexion()->query(
            'SELECT id_dossiers AS id, prenom_dossiers AS prenom, nom_dossiers AS nom,
                    email_dossiers AS email, categorie_dossiers AS categorie, cree_le,
                    pieces_recues, pieces_total, statut_dossiers AS statut
             FROM dossiers
             ORDER BY cree_le DESC, id_dossiers DESC'
        );

        return array_map(static function (array $dossier): array {
            $piecesRecues = (int) $dossier['pieces_recues'];
            $piecesTotal = (int) $dossier['pieces_total'];
            $statut = (string) $dossier['statut'];
            $piecesManquantes = $piecesRecues < $piecesTotal;
            return [
                'id' => (int) $dossier['id'],
                'name' => trim($dossier['prenom'] . ' ' . $dossier['nom']),
                'email' => $dossier['email'],
                'category' => $dossier['categorie'],
                'date' => DatesFrancaises::dateCourte(new DateTimeImmutable($dossier['cree_le'])),
                'pieces' => $piecesRecues . ' sur ' . $piecesTotal,
                'status' => self::etat($statut, $piecesManquantes),
                //Seuls les dossiers en attente et incomplets peuvent être relancés.
                'canRelance' => $statut === 'en_attente' && $piecesManquantes,
            ];
        }, $requete->fetchAll());
    }

    public static function pourUtilisateur(int $utilisateurId): ?array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT id_dossiers AS id, prenom_dossiers AS prenom, nom_dossiers AS nom,
                    email_dossiers AS email, categorie_dossiers AS categorie,
                    date_naissance_dossiers AS date_naissance, cree_le,
                    pieces_recues, pieces_total, statut_dossiers AS statut
             FROM dossiers
             WHERE id_utilisateurs = :utilisateur_id
             ORDER BY id_dossiers DESC
             LIMIT 1'
        );
        $requete->execute(['utilisateur_id' => $utilisateurId]);
        $dossier = $requete->fetch();
        if ($dossier === false) {
            return null;
        }

        $piecesRecues = (int) $dossier['pieces_recues'];
        $piecesTotal = (int) $dossier['pieces_total'];
        return [
            'name' => trim($dossier['prenom'] . ' ' . $dossier['nom']),
            'email' => $dossier['email'],
            'category' => $dossier['categorie'],
            'birthdate' => $dossier['date_naissance'],
            'created' => DatesFrancaises::dateCourte(new DateTimeImmutable($dossier['cree_le'])),
            'received' => $piecesRecues,
            'total' => $piecesTotal,
            'missing' => max(0, $piecesTotal - $piecesRecues),
            'status' => self::etat((string) $dossier['statut'], $piecesRecues < $piecesTotal),
        ];
    }

    private static function etat(string $statut, bool $piecesManquantes): array
    {
        if ($statut === 'valide') {
            return ['tone' => 'ok', 'label' => 'Validé'];
        }
        if ($statut === 'en_attente' && $piecesManquantes) {
            return ['tone' => 'danger', 'label' => 'Pièce manquante'];
        }
        if ($statut === 'en_attente') {
            return ['tone' => 'warn', 'label' => 'À valider'];
        }

        throw new \UnexpectedValueException('Statut du dossier inconnu : ' . $statut);
    }

    //Enregistre une relance pour un dossier incomplet sans envoyer de courriel.
    public static function enregistrerRelance(int $identifiant, array $membre): bool
    {
        //Vérifie en base que le dossier existe encore et nécessite toujours une relance.
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT 1 FROM dossiers
             WHERE id_dossiers = :id AND statut_dossiers = :statut
               AND pieces_recues < pieces_total
             LIMIT 1'
        );
        $requete->execute(['id' => $identifiant, 'statut' => 'en_attente']);
        if ($requete->fetchColumn() === false) {
            return false;
        }

        //On journalise la demande ; aucun courriel n'est envoyé sans configuration de messagerie.
        $entree = json_encode([
            'at' => date('c'),
            'member' => $membre['id'],
            'role' => $membre['role'],
            'action' => 'relance_dossier',
            'dossier_id' => $identifiant,
            'label' => 'Relance enregistrée (courriel non envoyé)',
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $fichierJournal = BASE_PATH . '/storage/actions.jsonl';
        if (file_put_contents($fichierJournal, $entree . "\n", FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Impossible d’enregistrer la relance du dossier.');
        }

        return true;
    }
}
