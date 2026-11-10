# AS Nancy Lorraine : site public + espace membre

PHP 8.1+ (extensions `mbstring`, `zip` et `gd`) et Composer sont requis.

```bash
composer install
php -S localhost:8000 -t public public/index.php
```
Puis ouvrir http://localhost:8000 (site visiteur) ou http://localhost:8000/connexion (espace membre).

## Ce que contient le projet

| Zone | Contenu |
|---|---|
| **Site public** `/` | Résultats, bilans des équipes, calendriers par équipe (+ export `.ics`), actualités, événements et inscriptions. Les informations sont lues dans MySQL. |
| **Espace membre** `/tableau-de-bord` | Un tableau de bord propre à chacun des 10 rôles : licencié/parent, éducateur, secrétaire, président, trésorier, arbitre, responsable événementiel, achats, organisation des tournois, école de foot. |

## Connexion à MySQL et comptes membres

La connexion MySQL est configurée dans `app/Config/BaseDeDonnees.php` (WampServer local par défaut :
`localhost`, base `m2l_football`, utilisateur `root`, mot de passe vide). Les comptes de connexion
sont lus et créés dans votre table `utilisateurs` existante. Les demandes en attente sont stockées
dans la table `demandes_comptes` de la même base.

Le dépôt utilise `id_utilisateurs`, `prenom`, `nom_utilisateurs`, `email`, `mdp_hash`, `role` et
`actif`. Seuls les comptes dont `actif = 1` peuvent se connecter. Le rôle doit correspondre à une
valeur définie dans `app/Config/roles.php`. `mdp_hash` doit contenir un hash produit par
`password_hash`, jamais le mot de passe en clair.

### Demandes de compte du personnel
La table `demandes_comptes` est créée dans la base `m2l_football`. Le lien « Vous êtes membre du
personnel ? » sur la page de connexion ouvre le formulaire de demande. Le président traite les
demandes depuis « Utilisateurs et rôles » dans son espace membre. Une acceptation crée et active
le compte dans `utilisateurs` ; un refus ne crée aucun compte. Les rôles `president` et `licencie`
ne peuvent pas être demandés depuis le formulaire.

Ne publiez jamais de vrais mots de passe ni des identifiants de base de données. Remplacez les
identifiants locaux par une configuration privée adaptée avant tout déploiement.

### Importer des licenciés
L’import du secrétariat accepte un fichier CSV (séparateur virgule ou point-virgule) ou XLSX de
2 Mo maximum. Les colonnes obligatoires sont `nom`, `prenom`, `date_naissance`, `categorie`,
`email_licencie` et `email_responsable`. L’adresse du licencié doit être unique : elle sert à se
connecter. Le responsable reçoit les notifications de dossier.

Les migrations de schéma sont conservées dans `database/migrations.php` et leur historique dans la
table `schema_migrations`. Depuis la racine du projet, exécutez `php bin/migrate.php` après avoir
sauvegardé la base. Le lanceur applique uniquement les migrations manquantes et peut être relancé
sans recréer les données existantes.

Les accès sont envoyés par SMTP. Copiez `.env.example` vers `.env` à la racine du projet, puis
remplacez les valeurs d’exemple par la configuration SMTP réelle du club et l’URL de l’application.
`.env` est ignoré par Git : n’y mettez jamais de vrais identifiants dans un fichier suivi par Git.
Si le mot de passe SMTP contient des caractères spéciaux tels que `#` ou `$`, placez-le entre guillemets.
Tant que les paramètres SMTP obligatoires ne sont pas renseignés, l’import est refusé avant toute
création de compte. Si le serveur refuse ensuite un envoi, une page non mise en cache affiche une
seule fois les accès concernés afin que la secrétaire puisse les transmettre de manière sûre.

## Données du membre connecté

Nom, prénom, e-mail et rôle viennent de la **session** (`Authentification::verifierIdentifiants`) et sont rendus côté serveur dans la barre latérale, la barre du haut et le titre « Bonjour, Prénom ». Le menu est aussi rendu par PHP.

Le JSON embarqué dans `#dashboard-data` ne contient **que** les données du rôle du membre connecté : `meta`, `hero`, `agenda`, `kpis`, `panels`, `notifications`. Les indicateurs, événements et listes sont préparés depuis MySQL ; aucun fichier JSON de démonstration n'alimente les tableaux de bord. Aucun menu, aucun autre rôle, aucune donnée de profil n'est inclus. Le rôle vient de la session et passe par la liste blanche `app/Config/roles.php`.

## Architecture (MVC)

```
public/index.php          front controller + routes + en-têtes de sécurité
app/Core/                 Routeur, Vue, Authentification, ProtectionCsrf, SessionUtilisateur, RegistreRoles, PreparationEspaceMembre, DatesFrancaises
app/Config/roles.php      les 10 rôles : libellé, action principale, menu
app/Config/BaseDeDonnees.php connexion PDO à MySQL
app/Controllers/          contrôleurs de l'accueil, connexion, calendrier, tableau de bord, import et inscriptions
app/Models/               dépôts Club, TableauBord, Utilisateurs, DemandesCompte et Import
app/Services/             envoi des accès temporaires par SMTP
app/Views/                layouts (site, app, plain), home, dashboard, auth, import, errors
database/migrations.php  registre PHP des migrations MySQL
public/assets/            css (base, site, dashboard) et js (site, dashboard, theme)
public/images/            photos du stade, des supporters et de l'effectif
storage/                  journaux d'actions (non versionné)
```

### Parcours d'une requête
1. `public/index.php` démarre la session, applique les en-têtes de sécurité et associe chaque URL à un contrôleur.
2. Le contrôleur vérifie les droits et récupère les données nécessaires auprès d'un dépôt.
3. Les comptes, le calendrier et les tableaux de bord sont lus dans MySQL via PDO.
4. `Vue` affiche le résultat dans un gabarit commun.

Gardez une responsabilité par couche : les règles de présentation vont dans les vues, les contrôles d'accès et la validation dans les contrôleurs, et l'accès aux données dans `app/Models/`. Les commentaires expliquent les choix non évidents (sécurité, calcul métier) ; ils évitent de répéter ce que le nom des méthodes rend déjà clair.

### Lire et modifier le code
Les classes et méthodes écrites pour le projet portent des noms français : par exemple
`ControleurDemandesCompte::envoyerDemande()`, `DepotDemandesCompte::accepterDemande()` et
`Authentification::exigerConnexion()`. Les noms des variables de traitement sont également
francisés pour faciliter la lecture du parcours des données. Quelques clés restent stables entre
contrôleurs et vues pour transmettre les informations à leurs gabarits ; les colonnes SQL, les
clés JSON, les champs de formulaire et les attributs HTML/JavaScript restent eux aussi inchangés
car ils servent de contrats avec d'autres parties du projet. Les commentaires expliquent surtout
les étapes moins évidentes, comme le contrôle CSRF, les transactions SQL et la vérification du rôle.

Certains noms restent volontairement inchangés car ils sont des contrats avec d'autres parties :
les adresses web (`/connexion`), les colonnes SQL (`mdp_hash`), les clés des fichiers JSON
(`team`, `time`), les champs de formulaire (`email`, `password`) et les attributs
HTML/JavaScript (`data-*`). Les traduire demanderait de modifier en même temps la base, les données
enregistrées ou les scripts du navigateur.

### Données en base
`DepotUtilisateurs` interroge la table MySQL existante `utilisateurs` avec une requête préparée.
Les dossiers affichés au secrétariat et « Mon dossier » du licencié/parent utilisent la relation
`dossiers.id_utilisateurs`. Les pièces restent suivies par nombre et par état ; les fichiers ne sont
pas stockés. Les éducateurs enregistrent buts, passes décisives, notes et commentaires par match ;
les présences déjà saisies sont relues depuis les feuilles de match.

Les responsables disposent de gestion en base pour les événements, actualités, tarifs et demandes
d’inscription, la configuration du club, les bénévoles, partenaires et budgets, les fournisseurs,
demandes d’achat, commandes et stocks, les tournois, inscriptions d’équipes, terrains et planning,
ainsi que les groupes, animateurs, plateaux et présences de l’école de foot. L’accueil public lit
ces contenus directement depuis MySQL ; les demandes de pré-inscription sont enregistrées dans la
même base.

Les cotisations restent gérées par la secrétaire et le trésorier ; elles ne sont plus accessibles
aux licenciés/parents. Les notes de frais ne sont pas accessibles à ce rôle non plus. Les pages
Calendrier et tableaux de bord s’appuient sur les données MySQL et les droits du rôle connecté.
Les états lu/non lu des notifications sont enregistrés par compte dans `notifications_lues`.

### Ajouter un rôle
1. Une entrée dans `app/Config/roles.php` (libellé, menu, action principale).
2. Les indicateurs et listes réels du rôle dans `DepotTableauBord`, avec les requêtes SQL adaptées.
Les panneaux du tableau de bord utilisent notamment les types `table` et `import`.

## Sécurité en place
- Mots de passe : `password_hash` / `password_verify`, temps de réponse constant, blocage 60 s après 5 échecs, `session_regenerate_id` à la connexion, cookie `HttpOnly` + `SameSite=Lax` (+ `Secure` en HTTPS). Les comptes importés doivent remplacer leur mot de passe provisoire avant d’accéder à l’espace membre.
- CSRF sur tous les formulaires POST et sur les appels `fetch`.
- RBAC serveur : une section hors du menu du rôle renvoie 403. `/api/actions` reconstruit le tableau de bord du rôle connecté et refuse tout chemin qui n'y figure pas (aucune action d'un autre rôle n'est déclenchable).
- Échappement systématique (`echapperHtml()`), JSON injecté avec `JSON_HEX_*`, pas de redirection ouverte, liste blanche sur l'export `.ics`.
- Pré-inscription : champ piège anti-robots, 3 envois/heure/session.
- Import des licenciés : CSRF, rôle secrétaire, limite de taille, validation des colonnes, e-mails et dates, requêtes préparées et transaction SQL.
- CSP stricte (`script-src 'self'`), `X-Frame-Options`, `nosniff`.

## À brancher côté métier
Les endroits sont marqués `À relier au métier` : `ControleurActions` (valider, relancer,
confirmer…) et `ControleurInscription` (création du dossier et courriel au secrétariat). Les autres
sections du menu (`ControleurModule`) affichent encore une page d’attente tant que leur logique
métier n’est pas créée.

## Déploiement
Servez `public/` comme racine web. Apache : `public/.htaccess` fourni. Nginx : `try_files $uri /index.php?$query_string;`.
Droits d'écriture sur `storage/`. Polices : Archivo et Figtree via Google Fonts (à auto-héberger si vous le souhaitez, et adapter la CSP).
