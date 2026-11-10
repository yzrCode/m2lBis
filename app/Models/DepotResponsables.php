<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use PDO;
use Throwable;

final class DepotResponsables
{
    public static function lister(string $section): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $sql = match ($section) {
            'evenements' => 'SELECT id_evenements AS id, titre_evenements AS titre,
                                    description_evenements AS description, lieu,
                                    DATE_FORMAT(date_debut, \'%Y-%m-%dT%H:%i\') AS date
                             FROM evenements ORDER BY date_debut DESC, id_evenements DESC',
            'actualites' => 'SELECT id_actualites AS id, titre, rubrique,
                                    resume AS excerpt,
                                    DATE_FORMAT(publie_le, \'%Y-%m-%dT%H:%i\') AS date,
                                    actif
                             FROM actualites ORDER BY publie_le DESC, id_actualites DESC',
            'tarifs-inscriptions' => 'SELECT t.id_tarifs_inscriptions AS id, t.saison_id,
                                             s.libelle_saisons AS saison, t.categorie_id,
                                             c.code_categories AS categorie, t.tranche_age AS ages,
                                             t.montant, t.actif
                                      FROM tarifs_inscriptions t
                                      INNER JOIN saisons s ON s.id_saisons = t.saison_id
                                      INNER JOIN categories c ON c.id_categories = t.categorie_id
                                      ORDER BY s.date_debut DESC, c.code_categories',
            'demandes-inscription' => 'SELECT d.id_demandes_preinscription AS id,
                                              d.prenom, d.nom, d.email, d.message,
                                              s.libelle_saisons AS saison,
                                              c.code_categories AS categorie, d.statut, d.cree_le
                                       FROM demandes_preinscription d
                                       INNER JOIN saisons s ON s.id_saisons = d.saison_id
                                       INNER JOIN categories c ON c.id_categories = d.categorie_id
                                       ORDER BY d.cree_le DESC, d.id_demandes_preinscription DESC',
            'configuration-club' => 'SELECT id_site AS id, nom, sigle, annee_fondation AS fondation,
                                            adresse, ville, telephone, email, permanence,
                                            inscriptions_ouvertes, date_limite_inscriptions AS limite
                                     FROM site_club WHERE id_site = 1',
            'benevoles' => 'SELECT b.id_benevoles AS id, b.evenement_id,
                                   e.titre_evenements AS evenement, b.nom, b.email,
                                   b.telephone, b.mission
                            FROM evenements_benevoles b
                            INNER JOIN evenements e ON e.id_evenements = b.evenement_id
                            ORDER BY e.date_debut DESC, b.nom',
            'partenaires' => 'SELECT p.id_partenaires AS id, p.evenement_id,
                                     e.titre_evenements AS evenement, p.nom, p.contact,
                                     p.email, p.contribution
                              FROM evenements_partenaires p
                              INNER JOIN evenements e ON e.id_evenements = p.evenement_id
                              ORDER BY e.date_debut DESC, p.nom',
            'budget-evenements' => 'SELECT b.id_budgets_evenements AS id, b.evenement_id,
                                           e.titre_evenements AS evenement, b.poste,
                                           b.montant_prevu AS prevu, b.montant_reel AS reel
                                    FROM budgets_evenements b
                                    INNER JOIN evenements e ON e.id_evenements = b.evenement_id
                                    ORDER BY e.date_debut DESC, b.poste',
            'fournisseurs' => 'SELECT id_fournisseurs AS id, nom, contact, email, telephone
                               FROM fournisseurs ORDER BY nom',
            'commandes' => 'SELECT id_achats_fournisseurs AS id, fournisseur, libelle_fournisseurs AS libelle,
                                   montant_ttc AS montant, date_cmd AS date, statut_fournisseurs AS statut
                            FROM achats_fournisseurs
                            ORDER BY date_cmd DESC, id_achats_fournisseurs DESC',
            'demandes' => 'SELECT d.id_demandes_achats AS id, d.libelle, d.description,
                                  d.montant_estime AS montant, d.statut, d.cree_le,
                                  CONCAT(u.prenom, \' \', u.nom_utilisateurs) AS demandeur
                           FROM demandes_achats d
                           INNER JOIN utilisateurs u ON u.id_utilisateurs = d.demandeur_id
                           ORDER BY d.cree_le DESC, d.id_demandes_achats DESC',
            'stocks' => 'SELECT id_stocks AS id, article, quantite, seuil_alerte, unite, emplacement
                         FROM stocks ORDER BY article',
            'tournois' => 'SELECT id_tournois AS id, nom, date_debut, date_fin, lieu, statut
                           FROM tournois ORDER BY date_debut DESC, id_tournois DESC',
            'equipes-inscrites' => 'SELECT te.id_tournoi_equipes AS id, te.tournoi_id,
                                           t.nom AS tournoi, te.nom, te.contact, te.email, te.telephone
                                    FROM tournoi_equipes te
                                    INNER JOIN tournois t ON t.id_tournois = te.tournoi_id
                                    ORDER BY t.date_debut DESC, te.nom',
            'terrains' => 'SELECT f.id_terrains_tournoi AS id, f.tournoi_id,
                                  t.nom AS tournoi, f.nom, f.emplacement, f.surface
                           FROM terrains_tournoi f
                           LEFT JOIN tournois t ON t.id_tournois = f.tournoi_id
                           ORDER BY t.date_debut DESC, f.nom',
            'planning-tournoi' => 'SELECT p.id_planning_tournois AS id, p.tournoi_id,
                                          t.nom AS tournoi, p.terrain_id, f.nom AS terrain,
                                          p.equipe_domicile_id, d.nom AS equipe_domicile,
                                          p.equipe_exterieur_id, x.nom AS equipe_exterieur,
                                          DATE_FORMAT(p.date_heure_debut, \'%Y-%m-%dT%H:%i\') AS debut,
                                          DATE_FORMAT(p.date_heure_fin, \'%Y-%m-%dT%H:%i\') AS fin
                                   FROM planning_tournois p
                                   INNER JOIN tournois t ON t.id_tournois = p.tournoi_id
                                   LEFT JOIN terrains_tournoi f ON f.id_terrains_tournoi = p.terrain_id
                                   INNER JOIN tournoi_equipes d ON d.id_tournoi_equipes = p.equipe_domicile_id
                                   INNER JOIN tournoi_equipes x ON x.id_tournoi_equipes = p.equipe_exterieur_id
                                   ORDER BY p.date_heure_debut',
            'groupes' => 'SELECT g.id_groupes_foot AS id, g.equipe_id, g.nom,
                                  g.categorie_id, c.code_categories AS categorie,
                                  e.nom_equipes AS equipe, g.actif
                           FROM groupes_foot g
                           INNER JOIN categories c ON c.id_categories = g.categorie_id
                           LEFT JOIN equipes e ON e.id_equipes = g.equipe_id
                           ORDER BY c.code_categories, g.nom',
            'animateurs' => 'SELECT ga.id_groupes_animateurs AS id, ga.groupe_id,
                                    g.nom AS groupe, ga.animateur_id,
                                    CONCAT(u.prenom, \' \', u.nom_utilisateurs) AS animateur,
                                    ga.fonction
                             FROM groupes_animateurs ga
                             INNER JOIN groupes_foot g ON g.id_groupes_foot = ga.groupe_id
                             INNER JOIN utilisateurs u ON u.id_utilisateurs = ga.animateur_id
                             ORDER BY g.nom, animateur',
            'plateaux' => 'SELECT p.id_plateaux_foot AS id, p.groupe_id,
                                  g.nom AS groupe, p.titre,
                                  DATE_FORMAT(p.date_heure, \'%Y-%m-%dT%H:%i\') AS date_heure,
                                  p.lieu
                           FROM plateaux_foot p
                           INNER JOIN groupes_foot g ON g.id_groupes_foot = p.groupe_id
                           ORDER BY p.date_heure DESC',
            'presences-ecole' => 'SELECT p.id_plateaux_foot AS id, p.titre, p.groupe_id,
                                         g.nom AS groupe,
                                         DATE_FORMAT(p.date_heure, \'%Y-%m-%dT%H:%i\') AS date_heure,
                                         p.lieu
                                  FROM plateaux_foot p
                                  INNER JOIN groupes_foot g ON g.id_groupes_foot = p.groupe_id
                                  ORDER BY p.date_heure DESC',
            default => throw new \InvalidArgumentException('Rubrique de gestion inconnue.'),
        };

        return $connexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function options(string $section): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $options = [];

        if (in_array($section, ['benevoles', 'partenaires', 'budget-evenements'], true)) {
            $options['evenements'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT id_evenements AS value, titre_evenements AS label FROM evenements ORDER BY date_debut DESC'
            );
        }
        if ($section === 'tarifs-inscriptions') {
            $options['saisons'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT id_saisons AS value, libelle_saisons AS label
                 FROM saisons ORDER BY date_debut DESC'
            );
            $options['categories'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT id_categories AS value, code_categories AS label
                 FROM categories ORDER BY code_categories'
            );
        }
        if (in_array($section, ['equipes-inscrites', 'terrains', 'planning-tournoi'], true)) {
            $options['tournois'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT id_tournois AS value, nom AS label FROM tournois ORDER BY date_debut DESC'
            );
        }
        if ($section === 'terrains') {
            array_unshift($options['tournois'], ['value' => '', 'label' => 'Terrain commun']);
        }
        if ($section === 'planning-tournoi') {
            $options['terrains'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT id_terrains_tournoi AS value, nom AS label FROM terrains_tournoi ORDER BY nom'
            );
            $options['equipes'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT te.id_tournoi_equipes AS value,
                        CONCAT(t.nom, \' — \', te.nom) AS label
                 FROM tournoi_equipes te
                 INNER JOIN tournois t ON t.id_tournois = te.tournoi_id
                 ORDER BY t.date_debut DESC, te.nom'
            );
        }
        if ($section === 'groupes') {
            $options['categories'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT id_categories AS value, code_categories AS label FROM categories ORDER BY code_categories'
            );
            $options['equipes'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT id_equipes AS value, nom_equipes AS label FROM equipes ORDER BY nom_equipes'
            );
            array_unshift($options['equipes'], ['value' => '', 'label' => 'Aucune équipe liée']);
        }
        if (in_array($section, ['animateurs', 'plateaux'], true)) {
            $options['groupes'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT id_groupes_foot AS value, nom AS label FROM groupes_foot WHERE actif = 1 ORDER BY nom'
            );
        }
        if ($section === 'animateurs') {
            $options['educateurs'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT id_utilisateurs AS value,
                        CONCAT(prenom, \' \', nom_utilisateurs) AS label
                 FROM utilisateurs WHERE role = \'educateur\' AND actif = 1
                 ORDER BY nom_utilisateurs, prenom'
            );
        }
        if ($section === 'presences-ecole') {
            $options['plateaux'] = self::optionsDepuisRequete(
                $connexion,
                'SELECT p.id_plateaux_foot AS value,
                        CONCAT(DATE_FORMAT(p.date_heure, \'%d/%m/%Y %H:%i\'), \' — \', p.titre) AS label
                 FROM plateaux_foot p ORDER BY p.date_heure DESC'
            );
        }

        return $options;
    }

    public static function joueursPourPlateau(int $plateauId): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT u.id_utilisateurs AS id, u.prenom, u.nom_utilisateurs AS nom,
                    pp.statut
             FROM plateaux_foot p
             INNER JOIN groupes_foot g ON g.id_groupes_foot = p.groupe_id
             INNER JOIN equipes_joueurs ej ON ej.equipe_id = g.equipe_id
             INNER JOIN utilisateurs u
                    ON u.id_utilisateurs = ej.joueur_id
                   AND u.role = \'licencie\' AND u.actif = 1
             LEFT JOIN presences_plateaux pp
                    ON pp.plateau_id = p.id_plateaux_foot
                   AND pp.joueur_id = u.id_utilisateurs
             WHERE p.id_plateaux_foot = :plateau_id
             ORDER BY u.nom_utilisateurs, u.prenom'
        );
        $requete->execute(['plateau_id' => $plateauId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function enregistrer(string $section, array $donnees, int $utilisateurId): bool
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $id = $donnees['id'] ?? null;

        switch ($section) {
            case 'evenements':
                $requete = $id === null
                    ? $connexion->prepare(
                        'INSERT INTO evenements
                            (titre_evenements, description_evenements, lieu, date_debut, createur_id)
                         VALUES (:titre, :description, :lieu, :date, :createur)'
                    )
                    : $connexion->prepare(
                        'UPDATE evenements
                         SET titre_evenements = :titre, description_evenements = :description,
                             lieu = :lieu, date_debut = :date
                         WHERE id_evenements = :id'
                    );
                $parametres = [
                    'titre' => $donnees['titre'],
                    'description' => $donnees['description'],
                    'lieu' => $donnees['lieu'],
                    'date' => $donnees['date'],
                ];
                if ($id === null) {
                    $parametres['createur'] = $utilisateurId;
                } else {
                    $parametres['id'] = $id;
                }
                break;

            case 'actualites':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO actualites (titre, rubrique, resume, publie_le, actif, cree_par)
                     VALUES (:titre, :rubrique, :excerpt, :date, :actif, :auteur)',
                    'UPDATE actualites
                     SET titre = :titre, rubrique = :rubrique, resume = :excerpt,
                         publie_le = :date, actif = :actif
                     WHERE id_actualites = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                if ($id === null) {
                    $parametres['auteur'] = $utilisateurId;
                }
                break;

            case 'tarifs-inscriptions':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO tarifs_inscriptions (saison_id, categorie_id, tranche_age, montant, actif)
                     VALUES (:saison_id, :categorie_id, :ages, :montant, :actif)',
                    'UPDATE tarifs_inscriptions
                     SET saison_id = :saison_id, categorie_id = :categorie_id,
                         tranche_age = :ages, montant = :montant, actif = :actif
                     WHERE id_tarifs_inscriptions = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'configuration-club':
                if ($id !== 1) {
                    return false;
                }
                $requete = $connexion->prepare(
                    'UPDATE site_club
                     SET nom = :nom, sigle = :sigle, annee_fondation = :fondation,
                         adresse = :adresse, ville = :ville, telephone = :telephone,
                         email = :email, permanence = :permanence,
                         inscriptions_ouvertes = :inscriptions_ouvertes,
                         date_limite_inscriptions = :limite
                     WHERE id_site = 1'
                );
                $parametres = $donnees;
                break;

            case 'benevoles':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO evenements_benevoles (evenement_id, nom, email, telephone, mission)
                     VALUES (:evenement_id, :nom, :email, :telephone, :mission)',
                    'UPDATE evenements_benevoles
                     SET evenement_id = :evenement_id, nom = :nom, email = :email,
                         telephone = :telephone, mission = :mission WHERE id_benevoles = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'partenaires':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO evenements_partenaires (evenement_id, nom, contact, email, contribution)
                     VALUES (:evenement_id, :nom, :contact, :email, :contribution)',
                    'UPDATE evenements_partenaires
                     SET evenement_id = :evenement_id, nom = :nom, contact = :contact,
                         email = :email, contribution = :contribution WHERE id_partenaires = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'budget-evenements':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO budgets_evenements (evenement_id, poste, montant_prevu, montant_reel)
                     VALUES (:evenement_id, :poste, :prevu, :reel)',
                    'UPDATE budgets_evenements
                     SET evenement_id = :evenement_id, poste = :poste,
                         montant_prevu = :prevu, montant_reel = :reel
                     WHERE id_budgets_evenements = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'fournisseurs':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO fournisseurs (nom, contact, email, telephone)
                     VALUES (:nom, :contact, :email, :telephone)',
                    'UPDATE fournisseurs
                     SET nom = :nom, contact = :contact, email = :email, telephone = :telephone
                     WHERE id_fournisseurs = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'commandes':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO achats_fournisseurs
                        (fournisseur, libelle_fournisseurs, montant_ttc, date_cmd, statut_fournisseurs, acheteur_id)
                     VALUES (:fournisseur, :libelle, :montant, :date, :statut, :acheteur)',
                    'UPDATE achats_fournisseurs
                     SET fournisseur = :fournisseur, libelle_fournisseurs = :libelle,
                         montant_ttc = :montant, date_cmd = :date, statut_fournisseurs = :statut
                     WHERE id_achats_fournisseurs = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                if ($id === null) {
                    $parametres['acheteur'] = $utilisateurId;
                }
                break;

            case 'demandes':
                if ($id !== null) {
                    throw new \InvalidArgumentException('Les demandes d’achat ne peuvent être modifiées après leur envoi.');
                }
                $requete = $connexion->prepare(
                    'INSERT INTO demandes_achats (demandeur_id, libelle, description, montant_estime)
                     VALUES (:demandeur, :libelle, :description, :montant)'
                );
                $parametres = $donnees + ['demandeur' => $utilisateurId];
                break;

            case 'stocks':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO stocks (article, quantite, seuil_alerte, unite, emplacement)
                     VALUES (:article, :quantite, :seuil, :unite, :emplacement)',
                    'UPDATE stocks
                     SET article = :article, quantite = :quantite, seuil_alerte = :seuil,
                         unite = :unite, emplacement = :emplacement WHERE id_stocks = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'tournois':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO tournois (organisateur_id, nom, date_debut, date_fin, lieu, statut)
                     VALUES (:organisateur, :nom, :date_debut, :date_fin, :lieu, :statut)',
                    'UPDATE tournois
                     SET nom = :nom, date_debut = :date_debut, date_fin = :date_fin,
                         lieu = :lieu, statut = :statut WHERE id_tournois = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                if ($id === null) {
                    $parametres['organisateur'] = $utilisateurId;
                }
                break;

            case 'equipes-inscrites':
                self::verifierTournoiOuvert($connexion, (int) $donnees['tournoi_id']);
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO tournoi_equipes (tournoi_id, nom, contact, email, telephone)
                     VALUES (:tournoi_id, :nom, :contact, :email, :telephone)',
                    'UPDATE tournoi_equipes
                     SET tournoi_id = :tournoi_id, nom = :nom, contact = :contact,
                         email = :email, telephone = :telephone WHERE id_tournoi_equipes = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'terrains':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO terrains_tournoi (tournoi_id, nom, emplacement, surface)
                     VALUES (:tournoi_id, :nom, :emplacement, :surface)',
                    'UPDATE terrains_tournoi
                     SET tournoi_id = :tournoi_id, nom = :nom, emplacement = :emplacement,
                         surface = :surface WHERE id_terrains_tournoi = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'planning-tournoi':
                self::verifierEquipesTournoi(
                    $connexion,
                    (int) $donnees['tournoi_id'],
                    (int) $donnees['equipe_domicile_id'],
                    (int) $donnees['equipe_exterieur_id'],
                    $donnees['terrain_id'] === null ? null : (int) $donnees['terrain_id']
                );
                self::verifierCreneauTournoi($connexion, $donnees, $id);
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO planning_tournois
                        (tournoi_id, terrain_id, equipe_domicile_id, equipe_exterieur_id, date_heure_debut, date_heure_fin)
                     VALUES (:tournoi_id, :terrain_id, :equipe_domicile_id, :equipe_exterieur_id, :debut, :fin)',
                    'UPDATE planning_tournois
                     SET tournoi_id = :tournoi_id, terrain_id = :terrain_id,
                         equipe_domicile_id = :equipe_domicile_id,
                         equipe_exterieur_id = :equipe_exterieur_id,
                         date_heure_debut = :debut, date_heure_fin = :fin
                     WHERE id_planning_tournois = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'groupes':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO groupes_foot (equipe_id, nom, categorie_id, actif)
                     VALUES (:equipe_id, :nom, :categorie_id, :actif)',
                    'UPDATE groupes_foot
                     SET equipe_id = :equipe_id, nom = :nom, categorie_id = :categorie_id,
                         actif = :actif WHERE id_groupes_foot = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'animateurs':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO groupes_animateurs (groupe_id, animateur_id, fonction)
                     VALUES (:groupe_id, :animateur_id, :fonction)',
                    'UPDATE groupes_animateurs
                     SET groupe_id = :groupe_id, animateur_id = :animateur_id, fonction = :fonction
                     WHERE id_groupes_animateurs = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            case 'plateaux':
                $requete = self::requeteInsertOuUpdate(
                    $connexion,
                    $id,
                    'INSERT INTO plateaux_foot (groupe_id, titre, date_heure, lieu)
                     VALUES (:groupe_id, :titre, :date_heure, :lieu)',
                    'UPDATE plateaux_foot
                     SET groupe_id = :groupe_id, titre = :titre,
                         date_heure = :date_heure, lieu = :lieu WHERE id_plateaux_foot = :id',
                    $donnees
                );
                $parametres = self::avecId($donnees, $id);
                break;

            default:
                throw new \InvalidArgumentException('Cette rubrique ne peut pas être enregistrée directement.');
        }

        $requete->execute($parametres);

        return $id === null
            ? $connexion->lastInsertId() !== '0'
            : self::existe($section, (int) $id);
    }

    public static function supprimer(string $section, int $id): bool
    {
        $tableEtCle = match ($section) {
            'evenements' => ['evenements', 'id_evenements'],
            'actualites' => ['actualites', 'id_actualites'],
            'tarifs-inscriptions' => ['tarifs_inscriptions', 'id_tarifs_inscriptions'],
            'demandes-inscription' => ['demandes_preinscription', 'id_demandes_preinscription'],
            'benevoles' => ['evenements_benevoles', 'id_benevoles'],
            'partenaires' => ['evenements_partenaires', 'id_partenaires'],
            'budget-evenements' => ['budgets_evenements', 'id_budgets_evenements'],
            'fournisseurs' => ['fournisseurs', 'id_fournisseurs'],
            'commandes' => ['achats_fournisseurs', 'id_achats_fournisseurs'],
            'demandes' => ['demandes_achats', 'id_demandes_achats'],
            'stocks' => ['stocks', 'id_stocks'],
            'tournois' => ['tournois', 'id_tournois'],
            'equipes-inscrites' => ['tournoi_equipes', 'id_tournoi_equipes'],
            'terrains' => ['terrains_tournoi', 'id_terrains_tournoi'],
            'planning-tournoi' => ['planning_tournois', 'id_planning_tournois'],
            'groupes' => ['groupes_foot', 'id_groupes_foot'],
            'animateurs' => ['groupes_animateurs', 'id_groupes_animateurs'],
            'plateaux' => ['plateaux_foot', 'id_plateaux_foot'],
            default => throw new \InvalidArgumentException('La suppression n’est pas disponible pour cette rubrique.'),
        };
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'DELETE FROM ' . $tableEtCle[0] . ' WHERE ' . $tableEtCle[1] . ' = :id'
        );
        $requete->execute(['id' => $id]);

        return $requete->rowCount() === 1;
    }

    public static function changerStatut(string $section, int $id, string $statut): bool
    {
        [$table, $cle, $colonne, $statuts] = match ($section) {
            'demandes' => ['demandes_achats', 'id_demandes_achats', 'statut', ['approuvee', 'refusee']],
            'demandes-inscription' => ['demandes_preinscription', 'id_demandes_preinscription', 'statut', ['en_attente', 'contactee', 'acceptee', 'refusee']],
            'commandes' => ['achats_fournisseurs', 'id_achats_fournisseurs', 'statut_fournisseurs', ['en_attente', 'commandee', 'paye', 'annulee']],
            'tournois' => ['tournois', 'id_tournois', 'statut', ['preparation', 'ouvert', 'termine', 'annule']],
            default => throw new \InvalidArgumentException('Le statut ne peut pas être modifié dans cette rubrique.'),
        };
        if (!in_array($statut, $statuts, true)) {
            throw new \InvalidArgumentException('Statut invalide.');
        }
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'UPDATE ' . $table . ' SET ' . $colonne . ' = :statut WHERE ' . $cle . ' = :id'
            . ($section === 'demandes' ? ' AND statut = \'en_attente\'' : '')
        );
        $requete->execute(['statut' => $statut, 'id' => $id]);

        return $requete->rowCount() === 1
            || ($section !== 'demandes' && self::existe($section, $id));
    }

    public static function enregistrerPresencesPlateau(int $plateauId, array $presences): bool
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $connexion->beginTransaction();
        try {
            $requeteEffectif = $connexion->prepare(
                'SELECT u.id_utilisateurs
                 FROM plateaux_foot p
                 INNER JOIN groupes_foot g ON g.id_groupes_foot = p.groupe_id
                 INNER JOIN equipes_joueurs ej ON ej.equipe_id = g.equipe_id
                 INNER JOIN utilisateurs u
                        ON u.id_utilisateurs = ej.joueur_id
                       AND u.role = \'licencie\' AND u.actif = 1
                 WHERE p.id_plateaux_foot = :plateau_id
                 ORDER BY u.id_utilisateurs
                 FOR UPDATE'
            );
            $requeteEffectif->execute(['plateau_id' => $plateauId]);
            $joueursAutorises = array_map('intval', $requeteEffectif->fetchAll(PDO::FETCH_COLUMN));
            $idsSoumis = array_keys($presences);
            sort($idsSoumis);
            if ($joueursAutorises === [] || $idsSoumis !== $joueursAutorises) {
                $connexion->rollBack();
                return false;
            }

            $sauvegarder = $connexion->prepare(
                'INSERT INTO presences_plateaux (plateau_id, joueur_id, statut)
                 VALUES (:plateau_id, :joueur_id, :statut)
                 ON DUPLICATE KEY UPDATE statut = VALUES(statut)'
            );
            foreach ($presences as $joueurId => $statut) {
                if (!in_array($statut, ['present', 'absent', 'retard', 'excuse'], true)) {
                    $connexion->rollBack();
                    return false;
                }
                $sauvegarder->execute([
                    'plateau_id' => $plateauId,
                    'joueur_id' => $joueurId,
                    'statut' => $statut,
                ]);
            }
            $connexion->commit();

            return true;
        } catch (Throwable $erreur) {
            if ($connexion->inTransaction()) {
                $connexion->rollBack();
            }
            throw $erreur;
        }
    }

    private static function verifierEquipesTournoi(
        \PDO $connexion,
        int $tournoiId,
        int $equipeDomicileId,
        int $equipeExterieurId,
        ?int $terrainId
    ): void {
        if ($equipeDomicileId === $equipeExterieurId) {
            throw new \InvalidArgumentException('Une équipe ne peut pas jouer contre elle-même.');
        }
        $requete = $connexion->prepare(
            'SELECT COUNT(*) FROM tournoi_equipes
             WHERE tournoi_id = :tournoi_id AND id_tournoi_equipes IN (:domicile, :exterieur)'
        );
        $requete->execute([
            'tournoi_id' => $tournoiId,
            'domicile' => $equipeDomicileId,
            'exterieur' => $equipeExterieurId,
        ]);
        if ((int) $requete->fetchColumn() !== 2) {
            throw new \InvalidArgumentException('Les deux équipes doivent être inscrites au tournoi sélectionné.');
        }

        if ($terrainId !== null) {
            $terrain = $connexion->prepare(
                'SELECT 1 FROM terrains_tournoi WHERE id_terrains_tournoi = :id
                 AND (tournoi_id IS NULL OR tournoi_id = :tournoi_id)'
            );
            $terrain->execute(['id' => $terrainId, 'tournoi_id' => $tournoiId]);
            if ($terrain->fetchColumn() === false) {
                throw new \InvalidArgumentException('Le terrain sélectionné n’est pas disponible pour ce tournoi.');
            }
        }

        self::verifierTournoiOuvert($connexion, $tournoiId, ['preparation', 'ouvert']);
    }

    private static function verifierTournoiOuvert(
        \PDO $connexion,
        int $tournoiId,
        array $statutsAutorises = ['ouvert']
    ): void {
        $requete = $connexion->prepare('SELECT statut FROM tournois WHERE id_tournois = :id');
        $requete->execute(['id' => $tournoiId]);
        $statut = $requete->fetchColumn();
        if ($statut === false || !in_array($statut, $statutsAutorises, true)) {
            throw new \InvalidArgumentException('Le tournoi doit être ouvert pour cette opération.');
        }
    }

    private static function verifierCreneauTournoi(\PDO $connexion, array $donnees, ?int $id): void
    {
        $datesTournoi = $connexion->prepare(
            'SELECT date_debut, date_fin FROM tournois WHERE id_tournois = :id'
        );
        $datesTournoi->execute(['id' => $donnees['tournoi_id']]);
        $periode = $datesTournoi->fetch(PDO::FETCH_ASSOC);
        if (
            $periode === false
            || substr($donnees['debut'], 0, 10) < $periode['date_debut']
            || substr($donnees['fin'], 0, 10) > $periode['date_fin']
        ) {
            throw new \InvalidArgumentException('Le créneau doit se dérouler pendant les dates du tournoi.');
        }

        $conflits = $connexion->prepare(
            'SELECT COUNT(*)
             FROM planning_tournois
             WHERE date_heure_debut < :fin
               AND date_heure_fin > :debut
               AND (
                    equipe_domicile_id IN (:domicile_a, :exterieur_a)
                    OR equipe_exterieur_id IN (:domicile_b, :exterieur_b)
                    OR (:terrain_actif = 1 AND terrain_id = :terrain_id)
               )
               AND id_planning_tournois <> :id'
        );
        $conflits->execute([
            'fin' => $donnees['fin'],
            'debut' => $donnees['debut'],
            'domicile_a' => $donnees['equipe_domicile_id'],
            'exterieur_a' => $donnees['equipe_exterieur_id'],
            'domicile_b' => $donnees['equipe_domicile_id'],
            'exterieur_b' => $donnees['equipe_exterieur_id'],
            'terrain_actif' => $donnees['terrain_id'] === null ? 0 : 1,
            'terrain_id' => $donnees['terrain_id'] ?? 0,
            'id' => $id ?? 0,
        ]);
        if ((int) $conflits->fetchColumn() > 0) {
            throw new \InvalidArgumentException('Une équipe ou un terrain est déjà utilisé sur ce créneau.');
        }
    }

    private static function optionsDepuisRequete(\PDO $connexion, string $sql): array
    {
        return $connexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function requeteInsertOuUpdate(
        \PDO $connexion,
        ?int $id,
        string $insert,
        string $update,
        array $donnees
    ): \PDOStatement {
        return $connexion->prepare($id === null ? $insert : $update);
    }

    private static function avecId(array $donnees, ?int $id): array
    {
        return $id === null ? $donnees : $donnees + ['id' => $id];
    }

    private static function existe(string $section, int $id): bool
    {
        [$table, $cle] = match ($section) {
            'evenements' => ['evenements', 'id_evenements'],
            'actualites' => ['actualites', 'id_actualites'],
            'tarifs-inscriptions' => ['tarifs_inscriptions', 'id_tarifs_inscriptions'],
            'demandes-inscription' => ['demandes_preinscription', 'id_demandes_preinscription'],
            'configuration-club' => ['site_club', 'id_site'],
            'benevoles' => ['evenements_benevoles', 'id_benevoles'],
            'partenaires' => ['evenements_partenaires', 'id_partenaires'],
            'budget-evenements' => ['budgets_evenements', 'id_budgets_evenements'],
            'fournisseurs' => ['fournisseurs', 'id_fournisseurs'],
            'commandes' => ['achats_fournisseurs', 'id_achats_fournisseurs'],
            'demandes' => ['demandes_achats', 'id_demandes_achats'],
            'stocks' => ['stocks', 'id_stocks'],
            'tournois' => ['tournois', 'id_tournois'],
            'equipes-inscrites' => ['tournoi_equipes', 'id_tournoi_equipes'],
            'terrains' => ['terrains_tournoi', 'id_terrains_tournoi'],
            'planning-tournoi' => ['planning_tournois', 'id_planning_tournois'],
            'groupes' => ['groupes_foot', 'id_groupes_foot'],
            'animateurs' => ['groupes_animateurs', 'id_groupes_animateurs'],
            'plateaux' => ['plateaux_foot', 'id_plateaux_foot'],
            default => throw new \InvalidArgumentException('Rubrique de gestion inconnue.'),
        };
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT 1 FROM ' . $table . ' WHERE ' . $cle . ' = :id LIMIT 1'
        );
        $requete->execute(['id' => $id]);

        return $requete->fetchColumn() !== false;
    }
}
