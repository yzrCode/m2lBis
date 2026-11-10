<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Authentification;
use App\Core\PreparationEspaceMembre;
use App\Core\ProtectionCsrf;
use App\Core\SessionUtilisateur;
use App\Core\Vue;
use App\Models\DepotResponsables;
use DateTimeImmutable;
use PDOException;

final class ControleurResponsables
{
    private const ROUTES = [
        '/evenements' => 'evenements',
        '/evenements/nouveau' => 'evenements',
        '/actualites' => 'actualites',
        '/actualites/nouveau' => 'actualites',
        '/configuration-club' => 'configuration-club',
        '/tarifs-inscriptions' => 'tarifs-inscriptions',
        '/demandes-inscription' => 'demandes-inscription',
        '/benevoles' => 'benevoles',
        '/partenaires' => 'partenaires',
        '/budget-evenements' => 'budget-evenements',
        '/commandes' => 'commandes',
        '/commandes/nouvelle' => 'commandes',
        '/fournisseurs' => 'fournisseurs',
        '/stocks' => 'stocks',
        '/demandes' => 'demandes',
        '/tournois' => 'tournois',
        '/tournois/nouveau' => 'tournois',
        '/equipes-inscrites' => 'equipes-inscrites',
        '/terrains' => 'terrains',
        '/planning-tournoi' => 'planning-tournoi',
        '/groupes' => 'groupes',
        '/plateaux' => 'plateaux',
        '/plateaux/nouveau' => 'plateaux',
        '/animateurs' => 'animateurs',
        '/presences-ecole' => 'presences-ecole',
    ];

    private const ROLES = [
        'evenements' => 'resp_evenementiel',
        'actualites' => 'resp_evenementiel',
        'configuration-club' => 'president',
        'tarifs-inscriptions' => 'secretaire',
        'demandes-inscription' => 'secretaire',
        'benevoles' => 'resp_evenementiel',
        'partenaires' => 'resp_evenementiel',
        'budget-evenements' => 'resp_evenementiel',
        'commandes' => 'resp_achats',
        'fournisseurs' => 'resp_achats',
        'stocks' => 'resp_achats',
        'demandes' => 'resp_achats',
        'tournois' => 'resp_tournois',
        'equipes-inscrites' => 'resp_tournois',
        'terrains' => 'resp_tournois',
        'planning-tournoi' => 'resp_tournois',
        'groupes' => 'resp_ecole_foot',
        'animateurs' => 'resp_ecole_foot',
        'plateaux' => 'resp_ecole_foot',
        'presences-ecole' => 'resp_ecole_foot',
    ];

    private const URLS = [
        'evenements' => '/evenements',
        'actualites' => '/actualites',
        'configuration-club' => '/configuration-club',
        'tarifs-inscriptions' => '/tarifs-inscriptions',
        'demandes-inscription' => '/demandes-inscription',
        'benevoles' => '/benevoles',
        'partenaires' => '/partenaires',
        'budget-evenements' => '/budget-evenements',
        'commandes' => '/commandes',
        'fournisseurs' => '/fournisseurs',
        'stocks' => '/stocks',
        'demandes' => '/demandes',
        'tournois' => '/tournois',
        'equipes-inscrites' => '/equipes-inscrites',
        'terrains' => '/terrains',
        'planning-tournoi' => '/planning-tournoi',
        'groupes' => '/groupes',
        'animateurs' => '/animateurs',
        'plateaux' => '/plateaux',
        'presences-ecole' => '/presences-ecole',
    ];

    public static function afficher(): void
    {
        $membre = Authentification::exigerConnexion();
        $chemin = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/') ?: '/';
        $section = self::ROUTES[$chemin] ?? null;
        if ($section === null) {
            self::afficherErreur($membre, 404, 'Cette rubrique est introuvable.');
            return;
        }
        if (!self::autorise($membre, $section)) {
            return;
        }

        try {
            $definition = self::definition($section);
            $lignes = DepotResponsables::lister($section);
            $options = DepotResponsables::options($section);
            $plateauSelectionne = null;
            $joueurs = [];
            if ($section === 'presences-ecole' && $lignes !== []) {
                $plateauSelectionne = self::selectionnerPlateau($lignes);
                $joueurs = $plateauSelectionne === null
                    ? []
                    : DepotResponsables::joueursPourPlateau((int) $plateauSelectionne['id']);
            }
        } catch (PDOException $erreur) {
            error_log('Affichage de la rubrique ' . $section . ' : ' . $erreur->getMessage());
            self::afficherErreur($membre, 500, 'Cette rubrique ne peut pas être affichée. Vérifiez que la migration de gestion des responsables a été appliquée.');
            return;
        } catch (\InvalidArgumentException|\OutOfBoundsException $erreur) {
            self::afficherErreur($membre, 404, $erreur->getMessage());
            return;
        }

        $titre = $definition['title'];
        if (str_ends_with($chemin, '/nouveau')) {
            $titre = $definition['newTitle'];
        }
        Vue::afficher('responsables/index', PreparationEspaceMembre::preparer(
            $membre,
            self::URLS[$section],
            $titre
        ) + [
            'section' => $section,
            'definition' => $definition,
            'lignes' => $lignes,
            'options' => $options,
            'formAction' => self::URLS[$section],
            'plateauSelectionne' => $plateauSelectionne,
            'joueurs' => $joueurs,
        ], 'app');
    }

    public static function agir(): void
    {
        $membre = Authentification::exigerConnexion();
        $chemin = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/') ?: '/';
        $section = self::ROUTES[$chemin] ?? null;
        if ($section === null) {
            self::afficherErreur($membre, 404, 'Cette rubrique est introuvable.');
            return;
        }
        if (!self::autorise($membre, $section)) {
            return;
        }
        if (!ProtectionCsrf::verifierRequete()) {
            self::echouer($section, 'Session expirée. Rechargez la page puis réessayez.');
        }

        $operation = $_POST['operation'] ?? 'enregistrer';
        $idContexte = null;
        $id = null;
        if (array_key_exists('id', $_POST)) {
            $id = self::entierPoste('id');
            if ($id === null) {
                self::echouer($section, 'L’identifiant de l’élément est invalide.');
            }
        }
        try {
            if ($operation === 'supprimer') {
                if ($id === null || !DepotResponsables::supprimer($section, $id)) {
                    self::echouer($section, 'Cet élément est introuvable ou ne peut plus être supprimé.');
                }
                SessionUtilisateur::messageFlash('success', 'L’élément a été supprimé.');
            } elseif ($operation === 'statut') {
                $statut = self::valeurPostee('statut');
                if ($id === null || !DepotResponsables::changerStatut($section, $id, $statut)) {
                    self::echouer($section, 'Le statut n’a pas pu être modifié.');
                }
                SessionUtilisateur::messageFlash('success', 'Le statut a été mis à jour.');
            } elseif ($operation === 'presences') {
                $idContexte = self::enregistrerPresences($section);
            } elseif ($operation === 'enregistrer') {
                $definition = self::definition($section);
                $options = DepotResponsables::options($section);
                $donnees = self::validerSaisie($definition, $options);
                if ($id !== null) {
                    $donnees['id'] = $id;
                }
                if (!DepotResponsables::enregistrer($section, $donnees, (int) $membre['id'])) {
                    self::echouer($section, 'L’élément n’a pas pu être enregistré.');
                }
                SessionUtilisateur::messageFlash('success', $id === null ? 'L’élément a été créé.' : 'Les modifications ont été enregistrées.');
            } else {
                self::echouer($section, 'Action inconnue.');
            }
        } catch (PDOException $erreur) {
            error_log('Modification de la rubrique ' . $section . ' : ' . $erreur->getMessage());
            self::echouer($section, 'L’opération n’a pas pu aboutir. Vérifiez les informations et les éléments liés.');
        } catch (\InvalidArgumentException $erreur) {
            self::echouer($section, $erreur->getMessage());
        }

        $destination = self::URLS[$section];
        if ($section === 'presences-ecole' && $idContexte !== null) {
            $destination .= '?plateau=' . $idContexte;
        }
        rediriger($destination);
    }

    private static function autorise(array $membre, string $section): bool
    {
        if (($membre['role'] ?? '') === self::ROLES[$section]) {
            return true;
        }

        self::afficherErreur($membre, 403, 'Cette fonction est réservée au responsable concerné.');
        return false;
    }

    private static function selectionnerPlateau(array $plateaux): ?array
    {
        $valeur = $_GET['plateau'] ?? (string) $plateaux[0]['id'];
        $id = is_string($valeur)
            ? filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        if ($id === false) {
            throw new \OutOfBoundsException('Ce plateau est introuvable.');
        }
        foreach ($plateaux as $plateau) {
            if ((int) $plateau['id'] === (int) $id) {
                return $plateau;
            }
        }

        throw new \OutOfBoundsException('Ce plateau est introuvable.');
    }

    private static function enregistrerPresences(string $section): int
    {
        if ($section !== 'presences-ecole') {
            throw new \InvalidArgumentException('Cette action n’est pas disponible dans cette rubrique.');
        }
        $plateauId = self::entierPoste('plateau_id');
        $saisie = $_POST['presences'] ?? null;
        if ($plateauId === null || !is_array($saisie) || $saisie === []) {
            self::echouer($section, 'Choisissez un plateau et renseignez le statut de chaque joueur.');
        }

        $presences = [];
        foreach ($saisie as $joueurId => $statut) {
            if ((!is_string($joueurId) && !is_int($joueurId)) || !is_string($statut)) {
                self::echouer($section, 'Une présence transmise est invalide.', $plateauId);
            }
            $idValide = filter_var($joueurId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($idValide === false || isset($presences[(int) $idValide])
                || !in_array($statut, ['present', 'absent', 'retard', 'excuse'], true)) {
                self::echouer($section, 'Vérifiez les statuts de présence sélectionnés.', $plateauId);
            }
            $presences[(int) $idValide] = $statut;
        }
        if (!DepotResponsables::enregistrerPresencesPlateau($plateauId, $presences)) {
            self::echouer($section, 'Le plateau ou son effectif ne peut pas être mis à jour.', $plateauId);
        }
        SessionUtilisateur::messageFlash('success', 'Les présences du plateau ont été enregistrées.');

        return $plateauId;
    }

    private static function validerSaisie(array $definition, array $options): array
    {
        $donnees = [];
        foreach ($definition['fields'] as $champ) {
            $nom = $champ['name'];
            $valeur = $_POST[$nom] ?? '';
            if (!is_string($valeur) && !is_int($valeur)) {
                self::echouer($definition['section'], 'Le champ « ' . $champ['label'] . ' » est invalide.');
            }
            $valeur = trim((string) $valeur);

            if ($champ['type'] === 'select') {
                if ($valeur === '' && !empty($champ['nullable'])) {
                    $donnees[$nom] = null;
                    continue;
                }
                $valeursAutorisees = isset($champ['choices'])
                    ? array_column($champ['choices'], 'value')
                    : array_column($options[$champ['options']] ?? [], 'value');
                if (!in_array($valeur, array_map('strval', $valeursAutorisees), true)) {
                    self::echouer($definition['section'], 'Choisissez une valeur valide pour « ' . $champ['label'] . ' ».');
                }
                $donnees[$nom] = isset($champ['choices']) ? $valeur : (int) $valeur;
                continue;
            }

            if ($valeur === '' && empty($champ['required'])) {
                $donnees[$nom] = null;
                continue;
            }
            if ($valeur === '') {
                self::echouer($definition['section'], 'Le champ « ' . $champ['label'] . ' » est obligatoire.');
            }

            if ($champ['type'] === 'email') {
                if (!filter_var($valeur, FILTER_VALIDATE_EMAIL) || mb_strlen($valeur) > 190) {
                    self::echouer($definition['section'], 'L’adresse e-mail du champ « ' . $champ['label'] . ' » est invalide.');
                }
                $donnees[$nom] = mb_strtolower($valeur);
            } elseif ($champ['type'] === 'datetime-local' || $champ['type'] === 'date') {
                $format = $champ['type'] === 'date' ? '!Y-m-d' : '!Y-m-d\TH:i';
                $date = DateTimeImmutable::createFromFormat($format, $valeur);
                $erreurs = DateTimeImmutable::getLastErrors();
                if (
                    $date === false
                    || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))
                    || $date->format($champ['type'] === 'date' ? 'Y-m-d' : 'Y-m-d\TH:i') !== $valeur
                ) {
                    self::echouer($definition['section'], 'La date saisie pour « ' . $champ['label'] . ' » est invalide.');
                }
                $donnees[$nom] = $champ['type'] === 'date' ? $date->format('Y-m-d') : $date->format('Y-m-d H:i:s');
            } elseif ($champ['type'] === 'number') {
                if (!preg_match('/^\d{1,8}(?:[.,]\d{1,2})?$/D', $valeur)) {
                    self::echouer($definition['section'], 'Le champ « ' . $champ['label'] . ' » doit être un nombre positif valide.');
                }
                $nombre = (float) str_replace(',', '.', $valeur);
                if ($nombre > ($champ['max'] ?? 99999999)) {
                    self::echouer($definition['section'], 'La valeur de « ' . $champ['label'] . ' » est trop élevée.');
                }
                $donnees[$nom] = $nombre;
            } else {
                if (mb_strlen($valeur) > $champ['max']) {
                    self::echouer($definition['section'], 'Le champ « ' . $champ['label'] . ' » dépasse la longueur autorisée.');
                }
                $donnees[$nom] = $valeur;
            }
        }

        if (isset($donnees['date_debut'], $donnees['date_fin']) && $donnees['date_fin'] < $donnees['date_debut']) {
            self::echouer($definition['section'], 'La date de fin du tournoi doit être postérieure ou égale à la date de début.');
        }
        if (isset($donnees['debut'], $donnees['fin']) && $donnees['fin'] <= $donnees['debut']) {
            self::echouer($definition['section'], 'L’heure de fin doit être postérieure à l’heure de début.');
        }

        return $donnees;
    }

    private static function definition(string $section): array
    {
        $evenements = [
            'evenement_id' => ['label' => 'Événement', 'type' => 'select', 'options' => 'evenements', 'required' => true],
        ];
        return match ($section) {
            'actualites' => [
                'section' => $section, 'title' => 'Actualités du club', 'newTitle' => 'Publier une actualité',
                'intro' => 'Publiez les informations qui apparaîtront sur la page d’accueil publique.',
                'fields' => [
                    self::champ('titre', 'Titre', 'text', true, 150),
                    self::select('rubrique', 'Rubrique', [
                        ['value' => 'Sport', 'label' => 'Sport'],
                        ['value' => 'Équipe', 'label' => 'Équipe'],
                        ['value' => 'Club', 'label' => 'Vie du club'],
                        ['value' => 'Formation', 'label' => 'Formation'],
                    ]),
                    self::champ('date', 'Date de publication', 'datetime-local', true),
                    self::champ('excerpt', 'Résumé', 'textarea', true, 700),
                    self::select('actif', 'Publication', [
                        ['value' => '1', 'label' => 'Publié'],
                        ['value' => '0', 'label' => 'Brouillon'],
                    ]),
                ],
                'columns' => ['titre' => 'Titre', 'rubrique' => 'Rubrique', 'date' => 'Publication', 'excerpt' => 'Résumé', 'actif' => 'État'],
                'allowDelete' => true,
            ],
            'configuration-club' => [
                'section' => $section, 'title' => 'Identité du club', 'newTitle' => 'Coordonnées publiques',
                'intro' => 'Ces informations alimentent les pages publiques, les inscriptions et le pied de page.',
                'editOnly' => true, 'allowDelete' => false,
                'fields' => [
                    self::champ('nom', 'Nom du club', 'text', true, 120),
                    self::champ('sigle', 'Sigle', 'text', true, 12),
                    self::nombre('fondation', 'Année de fondation', 2100, true),
                    self::champ('adresse', 'Adresse du stade', 'text', true, 190),
                    self::champ('ville', 'Ville', 'text', true, 120),
                    self::champ('telephone', 'Téléphone', 'text', false, 30),
                    self::champ('email', 'Adresse e-mail', 'email', false),
                    self::champ('permanence', 'Horaires de permanence', 'text', false, 190),
                    self::select('inscriptions_ouvertes', 'Inscriptions', [
                        ['value' => '1', 'label' => 'Ouvertes'],
                        ['value' => '0', 'label' => 'Fermées'],
                    ]),
                    self::champ('limite', 'Date limite', 'date', false),
                ],
                'columns' => [
                    'nom' => 'Club', 'sigle' => 'Sigle', 'fondation' => 'Fondé en',
                    'adresse' => 'Stade', 'ville' => 'Ville', 'telephone' => 'Téléphone',
                    'email' => 'E-mail', 'permanence' => 'Permanence',
                    'inscriptions_ouvertes' => 'Inscriptions', 'limite' => 'Date limite',
                ],
            ],
            'tarifs-inscriptions' => [
                'section' => $section, 'title' => 'Tarifs des inscriptions', 'newTitle' => 'Ajouter un tarif',
                'intro' => 'Les catégories actives et leurs tarifs sont affichés sur la page d’accueil.',
                'fields' => [
                    self::champ('saison_id', 'Saison', 'select', true, null, 'saisons'),
                    self::champ('categorie_id', 'Catégorie', 'select', true, null, 'categories'),
                    self::champ('ages', 'Tranche d’âge', 'text', false, 40),
                    self::nombre('montant', 'Cotisation (€)', 999999.99, true),
                    self::select('actif', 'Affichage public', [
                        ['value' => '1', 'label' => 'Actif'],
                        ['value' => '0', 'label' => 'Masqué'],
                    ]),
                ],
                'columns' => ['saison' => 'Saison', 'categorie' => 'Catégorie', 'ages' => 'Âges', 'montant' => 'Cotisation (€)', 'actif' => 'État'],
                'allowDelete' => true,
            ],
            'demandes-inscription' => [
                'section' => $section, 'title' => 'Demandes d’inscription', 'newTitle' => 'Demandes reçues',
                'intro' => 'Les pré-inscriptions envoyées depuis le site sont enregistrées dans la base du club.',
                'hideCreate' => true, 'createOnly' => true, 'allowDelete' => true,
                'fields' => [],
                'columns' => [
                    'cree_le' => 'Reçue le', 'prenom' => 'Prénom', 'nom' => 'Nom',
                    'email' => 'E-mail', 'categorie' => 'Catégorie', 'saison' => 'Saison',
                    'message' => 'Message', 'statut' => 'État',
                ],
                'statusOptions' => [
                    ['value' => 'en_attente', 'label' => 'En attente'],
                    ['value' => 'contactee', 'label' => 'Contactée'],
                    ['value' => 'acceptee', 'label' => 'Acceptée'],
                    ['value' => 'refusee', 'label' => 'Refusée'],
                ],
            ],
            'evenements' => [
                'section' => $section, 'title' => 'Événements', 'newTitle' => 'Nouvel événement',
                'intro' => 'Créez et mettez à jour les événements du club.',
                'fields' => [
                    self::champ('titre', 'Nom de l’événement', 'text', true, 150),
                    self::champ('date', 'Date et heure', 'datetime-local', true),
                    self::champ('lieu', 'Lieu', 'text', true, 150),
                    self::champ('description', 'Description', 'textarea', false, 4000),
                ],
                'columns' => ['titre' => 'Événement', 'date' => 'Date', 'lieu' => 'Lieu', 'description' => 'Description'],
                'allowDelete' => true,
            ],
            'benevoles' => [
                'section' => $section, 'title' => 'Bénévoles', 'newTitle' => 'Ajouter un bénévole',
                'intro' => 'Affectez les bénévoles aux événements du club.',
                'fields' => [
                    self::champ('evenement_id', 'Événement', 'select', true, null, 'evenements'),
                    self::champ('nom', 'Nom du bénévole', 'text', true, 120),
                    self::champ('email', 'E-mail', 'email', false),
                    self::champ('telephone', 'Téléphone', 'text', false, 30),
                    self::champ('mission', 'Mission', 'text', true, 120),
                ],
                'columns' => ['evenement' => 'Événement', 'nom' => 'Bénévole', 'email' => 'E-mail', 'telephone' => 'Téléphone', 'mission' => 'Mission'],
                'allowDelete' => true,
            ],
            'partenaires' => [
                'section' => $section, 'title' => 'Partenaires', 'newTitle' => 'Ajouter un partenaire',
                'intro' => 'Suivez les partenaires associés aux événements.',
                'fields' => [
                    self::champ('evenement_id', 'Événement', 'select', true, null, 'evenements'),
                    self::champ('nom', 'Organisation', 'text', true, 150),
                    self::champ('contact', 'Contact', 'text', false, 120),
                    self::champ('email', 'E-mail', 'email', false),
                    self::nombre('contribution', 'Contribution (€)', 99999999, false),
                ],
                'columns' => ['evenement' => 'Événement', 'nom' => 'Partenaire', 'contact' => 'Contact', 'email' => 'E-mail', 'contribution' => 'Contribution (€)'],
                'allowDelete' => true,
            ],
            'budget-evenements' => [
                'section' => $section, 'title' => 'Budget des événements', 'newTitle' => 'Ajouter un poste budgétaire',
                'intro' => 'Comparez le budget prévisionnel aux dépenses réelles par événement.',
                'fields' => [
                    self::champ('evenement_id', 'Événement', 'select', true, null, 'evenements'),
                    self::champ('poste', 'Poste budgétaire', 'text', true, 150),
                    self::nombre('prevu', 'Montant prévu (€)', 99999999, true),
                    self::nombre('reel', 'Montant réel (€)', 99999999, true),
                ],
                'columns' => ['evenement' => 'Événement', 'poste' => 'Poste', 'prevu' => 'Prévu (€)', 'reel' => 'Réel (€)'],
                'allowDelete' => true,
            ],
            'fournisseurs' => [
                'section' => $section, 'title' => 'Fournisseurs', 'newTitle' => 'Ajouter un fournisseur',
                'intro' => 'Conservez les coordonnées des fournisseurs du club.',
                'fields' => [
                    self::champ('nom', 'Nom du fournisseur', 'text', true, 150),
                    self::champ('contact', 'Contact', 'text', false, 120),
                    self::champ('email', 'E-mail', 'email', false),
                    self::champ('telephone', 'Téléphone', 'text', false, 30),
                ],
                'columns' => ['nom' => 'Fournisseur', 'contact' => 'Contact', 'email' => 'E-mail', 'telephone' => 'Téléphone'],
                'allowDelete' => true,
            ],
            'commandes' => [
                'section' => $section, 'title' => 'Commandes', 'newTitle' => 'Nouvelle commande',
                'intro' => 'Enregistrez les commandes et suivez leur état.',
                'fields' => [
                    self::champ('fournisseur', 'Fournisseur', 'text', true, 100),
                    self::champ('libelle', 'Objet de la commande', 'text', true, 255),
                    self::nombre('montant', 'Montant TTC (€)', 999999.99, true),
                    self::champ('date', 'Date de commande', 'date', true),
                    self::select('statut', 'Statut', [
                        ['value' => 'en_attente', 'label' => 'En attente'],
                        ['value' => 'commandee', 'label' => 'Commandée'],
                        ['value' => 'paye', 'label' => 'Payée'],
                        ['value' => 'annulee', 'label' => 'Annulée'],
                    ]),
                ],
                'columns' => ['fournisseur' => 'Fournisseur', 'libelle' => 'Objet', 'montant' => 'Montant TTC (€)', 'date' => 'Date', 'statut' => 'Statut'],
                'statusOptions' => [
                    ['value' => 'en_attente', 'label' => 'En attente'],
                    ['value' => 'commandee', 'label' => 'Commandée'],
                    ['value' => 'paye', 'label' => 'Payée'],
                    ['value' => 'annulee', 'label' => 'Annulée'],
                ],
                'allowDelete' => true,
            ],
            'demandes' => [
                'section' => $section, 'title' => 'Demandes internes', 'newTitle' => 'Nouvelle demande d’achat',
                'intro' => 'Transmettez une demande d’achat et suivez sa décision.',
                'fields' => [
                    self::champ('libelle', 'Besoin', 'text', true, 180),
                    self::champ('description', 'Description', 'textarea', true, 3000),
                    self::nombre('montant', 'Montant estimé (€)', 99999999, false),
                ],
                'columns' => ['libelle' => 'Besoin', 'description' => 'Description', 'montant' => 'Montant estimé (€)', 'demandeur' => 'Demandeur', 'statut' => 'Statut'],
                'statusOptions' => [
                    ['value' => 'approuvee', 'label' => 'Approuvée'],
                    ['value' => 'refusee', 'label' => 'Refusée'],
                ],
                'allowDelete' => true,
                'createOnly' => true,
            ],
            'stocks' => [
                'section' => $section, 'title' => 'Stocks', 'newTitle' => 'Ajouter un article',
                'intro' => 'Mettez à jour les quantités disponibles et les seuils d’alerte.',
                'fields' => [
                    self::champ('article', 'Article', 'text', true, 180),
                    self::nombre('quantite', 'Quantité disponible', 99999999, true),
                    array_merge(self::nombre('seuil', 'Seuil d’alerte', 99999999, true), ['value_key' => 'seuil_alerte']),
                    self::champ('unite', 'Unité', 'text', true, 30),
                    self::champ('emplacement', 'Emplacement', 'text', false, 120),
                ],
                'columns' => ['article' => 'Article', 'quantite' => 'Quantité', 'seuil_alerte' => 'Seuil', 'unite' => 'Unité', 'emplacement' => 'Emplacement'],
                'allowDelete' => true,
            ],
            'tournois' => [
                'section' => $section, 'title' => 'Tournois', 'newTitle' => 'Créer un tournoi',
                'intro' => 'Préparez les tournois et gérez leur état d’ouverture.',
                'fields' => [
                    self::champ('nom', 'Nom du tournoi', 'text', true, 180),
                    self::champ('date_debut', 'Date de début', 'date', true),
                    self::champ('date_fin', 'Date de fin', 'date', true),
                    self::champ('lieu', 'Lieu', 'text', true, 150),
                    self::select('statut', 'Statut', [
                        ['value' => 'preparation', 'label' => 'Préparation'],
                        ['value' => 'ouvert', 'label' => 'Inscriptions ouvertes'],
                        ['value' => 'termine', 'label' => 'Terminé'],
                        ['value' => 'annule', 'label' => 'Annulé'],
                    ]),
                ],
                'columns' => ['nom' => 'Tournoi', 'date_debut' => 'Début', 'date_fin' => 'Fin', 'lieu' => 'Lieu', 'statut' => 'Statut'],
                'allowDelete' => true,
            ],
            'equipes-inscrites' => [
                'section' => $section, 'title' => 'Équipes inscrites', 'newTitle' => 'Inscrire une équipe',
                'intro' => 'Enregistrez les équipes participantes et leur contact.',
                'fields' => [
                    self::champ('tournoi_id', 'Tournoi', 'select', true, null, 'tournois'),
                    self::champ('nom', 'Nom de l’équipe', 'text', true, 150),
                    self::champ('contact', 'Contact', 'text', false, 120),
                    self::champ('email', 'E-mail', 'email', false),
                    self::champ('telephone', 'Téléphone', 'text', false, 30),
                ],
                'columns' => ['tournoi' => 'Tournoi', 'nom' => 'Équipe', 'contact' => 'Contact', 'email' => 'E-mail', 'telephone' => 'Téléphone'],
                'allowDelete' => true,
            ],
            'terrains' => [
                'section' => $section, 'title' => 'Terrains', 'newTitle' => 'Ajouter un terrain',
                'intro' => 'Répertoriez les terrains disponibles pour les tournois.',
                'fields' => [
                    self::champ('tournoi_id', 'Affectation', 'select', false, null, 'tournois', true),
                    self::champ('nom', 'Nom du terrain', 'text', true, 150),
                    self::champ('emplacement', 'Emplacement', 'text', true, 180),
                    self::champ('surface', 'Type de surface', 'text', false, 60),
                ],
                'columns' => ['tournoi' => 'Tournoi', 'nom' => 'Terrain', 'emplacement' => 'Emplacement', 'surface' => 'Surface'],
                'allowDelete' => true,
            ],
            'planning-tournoi' => [
                'section' => $section, 'title' => 'Planning des tournois', 'newTitle' => 'Planifier une rencontre',
                'intro' => 'Affectez les équipes et les terrains à des créneaux horaires.',
                'fields' => [
                    self::champ('tournoi_id', 'Tournoi', 'select', true, null, 'tournois'),
                    self::champ('equipe_domicile_id', 'Équipe 1', 'select', true, null, 'equipes'),
                    self::champ('equipe_exterieur_id', 'Équipe 2', 'select', true, null, 'equipes'),
                    self::champ('terrain_id', 'Terrain', 'select', false, null, 'terrains', true),
                    self::champ('debut', 'Début du match', 'datetime-local', true),
                    self::champ('fin', 'Fin du match', 'datetime-local', true),
                ],
                'columns' => ['tournoi' => 'Tournoi', 'equipe_domicile' => 'Équipe 1', 'equipe_exterieur' => 'Équipe 2', 'terrain' => 'Terrain', 'debut' => 'Début', 'fin' => 'Fin'],
                'allowDelete' => true,
            ],
            'groupes' => [
                'section' => $section, 'title' => 'Groupes école de foot', 'newTitle' => 'Créer un groupe',
                'intro' => 'Créez des groupes par catégorie et rattachez-les à une équipe pour gérer leur effectif.',
                'fields' => [
                    self::champ('nom', 'Nom du groupe', 'text', true, 120),
                    self::champ('categorie_id', 'Catégorie', 'select', true, null, 'categories'),
                    self::champ('equipe_id', 'Équipe (pour l’effectif)', 'select', false, null, 'equipes', true),
                    self::select('actif', 'État', [
                        ['value' => '1', 'label' => 'Actif'],
                        ['value' => '0', 'label' => 'Inactif'],
                    ]),
                ],
                'columns' => ['nom' => 'Groupe', 'categorie' => 'Catégorie', 'equipe' => 'Équipe liée', 'actif' => 'Actif'],
                'allowDelete' => true,
            ],
            'animateurs' => [
                'section' => $section, 'title' => 'Animateurs', 'newTitle' => 'Affecter un animateur',
                'intro' => 'Affectez les éducateurs actifs aux groupes de l’école de foot.',
                'fields' => [
                    self::champ('groupe_id', 'Groupe', 'select', true, null, 'groupes'),
                    self::champ('animateur_id', 'Animateur', 'select', true, null, 'educateurs'),
                    self::champ('fonction', 'Fonction', 'text', true, 100),
                ],
                'columns' => ['groupe' => 'Groupe', 'animateur' => 'Animateur', 'fonction' => 'Fonction'],
                'allowDelete' => true,
            ],
            'plateaux' => [
                'section' => $section, 'title' => 'Plateaux', 'newTitle' => 'Planifier un plateau',
                'intro' => 'Planifiez les rencontres et rassemblements des groupes.',
                'fields' => [
                    self::champ('groupe_id', 'Groupe', 'select', true, null, 'groupes'),
                    self::champ('titre', 'Nom du plateau', 'text', true, 180),
                    self::champ('date_heure', 'Date et heure', 'datetime-local', true),
                    self::champ('lieu', 'Lieu', 'text', true, 150),
                ],
                'columns' => ['groupe' => 'Groupe', 'titre' => 'Plateau', 'date_heure' => 'Date', 'lieu' => 'Lieu'],
                'allowDelete' => true,
            ],
            'presences-ecole' => [
                'section' => $section, 'title' => 'Présences des plateaux', 'newTitle' => 'Présences des plateaux',
                'intro' => 'Renseignez les présences de l’effectif rattaché à chaque groupe.',
                'fields' => [], 'columns' => [], 'allowDelete' => false,
            ],
            default => throw new \InvalidArgumentException('Rubrique de gestion inconnue.'),
        };
    }

    private static function champ(
        string $name,
        string $label,
        string $type,
        bool $required,
        ?int $max = null,
        ?string $options = null,
        bool $nullable = false
    ): array {
        return array_filter([
            'name' => $name, 'label' => $label, 'type' => $type,
            'required' => $required, 'max' => $max, 'options' => $options,
            'nullable' => $nullable,
        ], static fn (mixed $value): bool => $value !== null);
    }

    private static function nombre(string $name, string $label, float $max, bool $required): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'number', 'max' => $max, 'required' => $required];
    }

    private static function select(string $name, string $label, array $choices): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'select', 'required' => true, 'choices' => $choices];
    }

    private static function entierPoste(string $nom): ?int
    {
        $valeur = $_POST[$nom] ?? null;
        if (!is_string($valeur) && !is_int($valeur)) {
            return null;
        }
        $entier = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $entier === false ? null : (int) $entier;
    }

    private static function valeurPostee(string $nom): string
    {
        $valeur = $_POST[$nom] ?? '';

        return is_string($valeur) ? trim($valeur) : '';
    }

    private static function echouer(string $section, string $message, ?int $plateauId = null): never
    {
        SessionUtilisateur::messageFlash('error', $message);
        $destination = self::URLS[$section];
        if ($section === 'presences-ecole' && $plateauId !== null) {
            $destination .= '?plateau=' . $plateauId;
        }
        rediriger($destination);
    }

    private static function afficherErreur(array $membre, int $statut, string $texte): void
    {
        Vue::afficher('errors/error', [
            'status' => $statut,
            'title' => $statut === 403 ? 'Accès refusé' : ($statut === 404 ? 'Page introuvable' : 'Erreur'),
            'text' => $texte,
            'member' => $membre,
        ], 'plain', $statut);
    }
}
