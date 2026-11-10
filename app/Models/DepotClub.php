<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\BaseDeDonnees;
use App\Core\DatesFrancaises;
use DateTimeImmutable;
use PDO;
use RuntimeException;

final class DepotClub
{
    public static function saison(): array
    {
        return self::saisonCourante();
    }

    public static function equipe(string $identifiant): ?array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT e.id_equipes AS id, e.nom_equipes AS name
             FROM equipes e
             INNER JOIN saisons s ON s.id_saisons = e.saison_id
             WHERE e.id_equipes = :id
               AND CURDATE() BETWEEN s.date_debut AND s.date_fin
             LIMIT 1'
        );
        $requete->execute(['id' => $identifiant]);
        $equipe = $requete->fetch(PDO::FETCH_ASSOC);

        return $equipe === false ? null : ['id' => (string) $equipe['id'], 'name' => $equipe['name']];
    }

    public static function calendrierBrut(string $identifiantEquipe): array
    {
        $requete = (new BaseDeDonnees())->obtenirConnexion()->prepare(
            'SELECT m.date_heure, m.domicile, m.adversaire, m.lieu,
                    c.code_categories AS competition
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             INNER JOIN categories c ON c.id_categories = e.categorie_id
             WHERE e.id_equipes = :equipe AND m.date_heure >= NOW()
             ORDER BY m.date_heure'
        );
        $requete->execute(['equipe' => $identifiantEquipe]);

        return array_map(static fn (array $match): array => [
            $match['date_heure'],
            (bool) $match['domicile'] ? 'H' : 'A',
            $match['adversaire'],
            $match['lieu'] ?? '',
            $match['competition'],
        ], $requete->fetchAll(PDO::FETCH_ASSOC));
    }

    public static function accueil(): array
    {
        $connexion = (new BaseDeDonnees())->obtenirConnexion();
        $saison = self::saisonCourante($connexion);
        $club = $connexion->query('SELECT * FROM site_club WHERE id_site = 1')->fetch(PDO::FETCH_ASSOC);
        if ($club === false) {
            throw new RuntimeException('Les paramètres publics du club sont absents de la base.');
        }

        $equipes = self::equipes($connexion, (int) $saison['id']);
        $resultats = self::resultats($connexion, (int) $saison['id']);
        $classements = self::bilanEquipes($connexion, (int) $saison['id']);
        $calendriers = self::calendriers($connexion, $equipes);
        $actualites = self::actualites($connexion);
        $evenements = self::evenements($connexion);
        $tarifs = self::tarifs($connexion, (int) $saison['id']);
        $prochainMatch = self::prochainMatch($connexion, (int) $saison['id']);

        return [
            'club' => [
                'name' => $club['nom'],
                'short' => $club['sigle'],
                'founded' => (int) $club['annee_fondation'],
                'address' => $club['adresse'],
                'city' => $club['ville'],
                'phone' => $club['telephone'],
                'email' => $club['email'],
                'permanence' => $club['permanence'],
            ],
            'season' => ['id' => (int) $saison['id'], 'label' => $saison['label']],
            'stats' => self::statistiques($connexion, (int) $saison['id']),
            'teams' => $equipes,
            'next' => $prochainMatch,
            'results' => $resultats,
            'standings' => $classements,
            'calendars' => $calendriers,
            'news' => $actualites,
            'events' => $evenements,
            'registration' => [
                'open' => (bool) $club['inscriptions_ouvertes']
                    && ($club['date_limite_inscriptions'] === null
                        || $club['date_limite_inscriptions'] >= date('Y-m-d')),
                'deadline' => $club['date_limite_inscriptions'] === null
                    ? null
                    : self::dateFrancaise($club['date_limite_inscriptions']),
                'prices' => $tarifs,
            ],
        ];
    }

    private static function saisonCourante(?PDO $connexion = null): array
    {
        $connexion ??= (new BaseDeDonnees())->obtenirConnexion();
        $requete = $connexion->query(
            'SELECT id_saisons AS id, libelle_saisons AS label
             FROM saisons
             WHERE CURDATE() BETWEEN date_debut AND date_fin
             ORDER BY date_debut DESC
             LIMIT 1'
        );
        $saison = $requete->fetch(PDO::FETCH_ASSOC);
        if ($saison === false) {
            throw new RuntimeException('Aucune saison en cours n’est configurée dans la base.');
        }

        return $saison;
    }

    private static function equipes(PDO $connexion, int $saisonId): array
    {
        $requete = $connexion->prepare(
            'SELECT e.id_equipes AS id, e.nom_equipes AS name,
                    c.code_categories AS competition
             FROM equipes e
             INNER JOIN categories c ON c.id_categories = e.categorie_id
             WHERE e.saison_id = :saison
             ORDER BY c.code_categories, e.nom_equipes'
        );
        $requete->execute(['saison' => $saisonId]);

        return array_map(static fn (array $equipe): array => [
            'id' => (string) $equipe['id'],
            'name' => $equipe['name'],
            'competition' => $equipe['competition'],
        ], $requete->fetchAll(PDO::FETCH_ASSOC));
    }

    private static function statistiques(PDO $connexion, int $saisonId): array
    {
        $requeteLicencies = $connexion->query(
            "SELECT COUNT(*) FROM utilisateurs WHERE role = 'licencie' AND actif = 1"
        );
        $requeteEquipes = $connexion->prepare('SELECT COUNT(*) FROM equipes WHERE saison_id = :saison');
        $requeteEducateurs = $connexion->query(
            "SELECT COUNT(*) FROM utilisateurs WHERE role = 'educateur' AND actif = 1"
        );
        $requeteMatchs = $connexion->prepare(
            'SELECT COUNT(*)
             FROM matchs m INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             WHERE e.saison_id = :saison AND m.buts_m2l IS NOT NULL AND m.buts_adversaire IS NOT NULL'
        );
        $requeteEquipes->execute(['saison' => $saisonId]);
        $requeteMatchs->execute(['saison' => $saisonId]);

        return [
            ['value' => (int) $requeteLicencies->fetchColumn(), 'label' => 'licenciés actifs'],
            ['value' => (int) $requeteEquipes->fetchColumn(), 'label' => 'équipes engagées'],
            ['value' => (int) $requeteEducateurs->fetchColumn(), 'label' => 'éducateurs'],
            ['value' => (int) $requeteMatchs->fetchColumn(), 'label' => 'résultats enregistrés'],
        ];
    }

    private static function resultats(PDO $connexion, int $saisonId): array
    {
        $requete = $connexion->prepare(
            'SELECT m.date_heure, m.adversaire, m.domicile, m.buts_m2l, m.buts_adversaire,
                    e.id_equipes, e.nom_equipes, c.code_categories AS competition
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             INNER JOIN categories c ON c.id_categories = e.categorie_id
             WHERE e.saison_id = :saison
               AND m.date_heure < NOW()
               AND m.buts_m2l IS NOT NULL AND m.buts_adversaire IS NOT NULL
             ORDER BY m.date_heure DESC, m.id_matchs DESC
             LIMIT 12'
        );
        $requete->execute(['saison' => $saisonId]);

        return array_map(static function (array $match): array {
            $domicile = (bool) $match['domicile'];
            $butsClub = (int) $match['buts_m2l'];
            $butsAdversaire = (int) $match['buts_adversaire'];
            $date = new DateTimeImmutable($match['date_heure']);

            return [
                'team' => (string) $match['id_equipes'],
                'teamName' => $match['nom_equipes'],
                'date' => DatesFrancaises::dateCourte($date),
                'competition' => $match['competition'],
                'home' => $domicile ? 'ASNL ' . $match['nom_equipes'] : $match['adversaire'],
                'away' => $domicile ? $match['adversaire'] : 'ASNL ' . $match['nom_equipes'],
                'hs' => $domicile ? $butsClub : $butsAdversaire,
                'as' => $domicile ? $butsAdversaire : $butsClub,
                'usHome' => $domicile,
                'outcome' => $butsClub > $butsAdversaire
                    ? 'V'
                    : ($butsClub === $butsAdversaire ? 'N' : 'D'),
            ];
        }, $requete->fetchAll(PDO::FETCH_ASSOC));
    }

    private static function bilanEquipes(PDO $connexion, int $saisonId): array
    {
        $requete = $connexion->prepare(
            'SELECT e.id_equipes, e.nom_equipes, c.code_categories AS competition,
                    COUNT(m.id_matchs) AS joues,
                    SUM(m.buts_m2l > m.buts_adversaire) AS gagnes,
                    SUM(m.buts_m2l = m.buts_adversaire) AS nuls,
                    SUM(m.buts_m2l < m.buts_adversaire) AS perdus,
                    COALESCE(SUM(m.buts_m2l), 0) AS buts_pour,
                    COALESCE(SUM(m.buts_adversaire), 0) AS buts_contre
             FROM equipes e
             INNER JOIN categories c ON c.id_categories = e.categorie_id
             LEFT JOIN matchs m
                    ON m.equipe_id = e.id_equipes
                   AND m.date_heure < NOW()
                   AND m.buts_m2l IS NOT NULL
                   AND m.buts_adversaire IS NOT NULL
             WHERE e.saison_id = :saison
             GROUP BY e.id_equipes, e.nom_equipes, c.code_categories
             ORDER BY c.code_categories, e.nom_equipes'
        );
        $requete->execute(['saison' => $saisonId]);
        $lignes = array_map(static function (array $equipe): array {
            $gagnes = (int) $equipe['gagnes'];
            $nuls = (int) $equipe['nuls'];
            $butsPour = (int) $equipe['buts_pour'];
            $butsContre = (int) $equipe['buts_contre'];

            return [
                'id' => (string) $equipe['id_equipes'],
                'name' => $equipe['nom_equipes'],
                'competition' => $equipe['competition'],
                'j' => (int) $equipe['joues'],
                'g' => $gagnes,
                'n' => $nuls,
                'p' => (int) $equipe['perdus'],
                'bp' => $butsPour,
                'bc' => $butsContre,
                'diff' => $butsPour - $butsContre,
                'pts' => 3 * $gagnes + $nuls,
            ];
        }, $requete->fetchAll(PDO::FETCH_ASSOC));

        return [['id' => 'equipes', 'label' => 'Toutes les équipes', 'competition' => 'Résultats de la saison', 'rows' => $lignes]];
    }

    private static function calendriers(PDO $connexion, array $equipes): array
    {
        $calendriers = [];
        $requete = $connexion->prepare(
            'SELECT m.date_heure, m.domicile, m.adversaire, m.lieu,
                    c.code_categories AS competition
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             INNER JOIN categories c ON c.id_categories = e.categorie_id
             WHERE e.id_equipes = :equipe AND m.date_heure >= NOW()
             ORDER BY m.date_heure'
        );
        foreach ($equipes as $equipe) {
            $requete->execute(['equipe' => $equipe['id']]);
            $calendriers[$equipe['id']] = array_map(
                static function (array $match) use ($equipe): array {
                    $date = new DateTimeImmutable($match['date_heure']);
                    $club = 'ASNL ' . $equipe['name'];
                    $titre = (bool) $match['domicile']
                        ? $club . ' – ' . $match['adversaire']
                        : $match['adversaire'] . ' – ' . $club;

                    return [
                        'day' => $date->format('j'),
                        'month' => DatesFrancaises::mois($date, true),
                        'weekday' => ucfirst(mb_substr(DatesFrancaises::jourSemaine($date), 0, 3)) . '.',
                        'time' => DatesFrancaises::heure($date),
                        'site' => (bool) $match['domicile'] ? 'H' : 'A',
                        'title' => $titre,
                        'venue' => $match['lieu'] ?? '',
                        'competition' => $match['competition'],
                    ];
                },
                $requete->fetchAll(PDO::FETCH_ASSOC)
            );
        }

        return $calendriers;
    }

    private static function actualites(PDO $connexion): array
    {
        $requete = $connexion->query(
            'SELECT titre AS title, rubrique AS tag, resume AS excerpt, publie_le
             FROM actualites
             WHERE actif = 1 AND publie_le <= NOW()
             ORDER BY publie_le DESC, id_actualites DESC
             LIMIT 4'
        );

        return array_map(static function (array $actualite): array {
            $date = new DateTimeImmutable($actualite['publie_le']);

            return $actualite + [
                'iso' => $date->format('Y-m-d'),
                'dateLabel' => $date->format('j') . ' ' . DatesFrancaises::mois($date) . ' ' . $date->format('Y'),
            ];
        }, $requete->fetchAll(PDO::FETCH_ASSOC));
    }

    private static function evenements(PDO $connexion): array
    {
        $requete = $connexion->query(
            'SELECT titre_evenements AS title, description_evenements AS text,
                    lieu AS place, date_debut
             FROM evenements
             WHERE date_debut >= NOW()
             ORDER BY date_debut
             LIMIT 6'
        );

        return array_map(static function (array $evenement): array {
            $date = new DateTimeImmutable($evenement['date_debut']);

            return $evenement + [
                'tag' => 'Vie du club',
                'day' => $date->format('j'),
                'month' => DatesFrancaises::mois($date, true),
                'range' => DatesFrancaises::dateLongue($date),
                'time' => DatesFrancaises::heure($date),
            ];
        }, $requete->fetchAll(PDO::FETCH_ASSOC));
    }

    private static function tarifs(PDO $connexion, int $saisonId): array
    {
        $requete = $connexion->prepare(
            'SELECT c.id_categories AS category_id, c.code_categories AS cat,
                    c.libelle_categories AS label, t.tranche_age AS ages, t.montant AS price
             FROM tarifs_inscriptions t
             INNER JOIN categories c ON c.id_categories = t.categorie_id
             WHERE t.saison_id = :saison AND t.actif = 1
             ORDER BY c.code_categories'
        );
        $requete->execute(['saison' => $saisonId]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function prochainMatch(PDO $connexion, int $saisonId): ?array
    {
        $requete = $connexion->prepare(
            'SELECT m.date_heure, m.domicile, m.adversaire, m.lieu,
                    e.nom_equipes AS team, c.code_categories AS competition
             FROM matchs m
             INNER JOIN equipes e ON e.id_equipes = m.equipe_id
             INNER JOIN categories c ON c.id_categories = e.categorie_id
             WHERE e.saison_id = :saison AND m.date_heure >= NOW()
             ORDER BY m.date_heure, m.id_matchs
             LIMIT 1'
        );
        $requete->execute(['saison' => $saisonId]);
        $match = $requete->fetch(PDO::FETCH_ASSOC);
        if ($match === false) {
            return null;
        }

        $date = new DateTimeImmutable($match['date_heure']);

        return [
            'team' => $match['team'],
            'competition' => $match['competition'],
            'opponent' => $match['adversaire'],
            'home' => (bool) $match['domicile'],
            'kickoff' => $date->format(DateTimeImmutable::ATOM),
            'venue' => $match['lieu'] ?? '',
            'label' => DatesFrancaises::dateLongue($date) . ', ' . DatesFrancaises::heure($date),
            'now' => (new DateTimeImmutable())->format(DateTimeImmutable::ATOM),
        ];
    }

    private static function dateFrancaise(string $dateTexte): string
    {
        $date = new DateTimeImmutable($dateTexte);

        return $date->format('j') . ' ' . DatesFrancaises::mois($date) . ' ' . $date->format('Y');
    }
}
