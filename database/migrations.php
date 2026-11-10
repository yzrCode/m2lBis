<?php
declare(strict_types=1);

$executer = static function (PDO $connexion, string $sql): void {
    foreach (explode(';', $sql) as $requete) {
        $requete = trim($requete);
        if ($requete !== '') {
            $connexion->exec($requete);
        }
    }
};

$colonneExiste = static function (PDO $connexion, string $table, string $colonne): bool {
    $requete = $connexion->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :colonne'
    );
    $requete->execute(['table' => $table, 'colonne' => $colonne]);
    return $requete->fetchColumn() !== false;
};

$indexExiste = static function (PDO $connexion, string $table, string $index): bool {
    $requete = $connexion->prepare(
        'SELECT 1 FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :index'
    );
    $requete->execute(['table' => $table, 'index' => $index]);
    return $requete->fetchColumn() !== false;
};

$contrainteExiste = static function (PDO $connexion, string $table, string $contrainte): bool {
    $requete = $connexion->prepare(
        'SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = :table AND CONSTRAINT_NAME = :contrainte'
    );
    $requete->execute(['table' => $table, 'contrainte' => $contrainte]);
    return $requete->fetchColumn() !== false;
};

return [
    '20261019_import_comptes_licencies' => static function (PDO $connexion) use (
        $colonneExiste,
        $indexExiste,
        $contrainteExiste
    ): void {
        if (!$colonneExiste($connexion, 'utilisateurs', 'doit_changer_mot_de_passe')) {
            $connexion->exec(
                'ALTER TABLE utilisateurs
                 ADD COLUMN doit_changer_mot_de_passe TINYINT(1) NOT NULL DEFAULT 0 AFTER actif'
            );
        }
        if (!$colonneExiste($connexion, 'dossiers', 'id_utilisateurs')) {
            $connexion->exec('ALTER TABLE dossiers ADD COLUMN id_utilisateurs INT UNSIGNED NULL AFTER id_dossiers');
        }
        if (!$colonneExiste($connexion, 'dossiers', 'date_naissance_dossiers')) {
            $connexion->exec(
                'ALTER TABLE dossiers ADD COLUMN date_naissance_dossiers DATE NULL AFTER categorie_dossiers'
            );
        }
        if (!$indexExiste($connexion, 'dossiers', 'idx_dossiers_utilisateur')) {
            $connexion->exec('ALTER TABLE dossiers ADD INDEX idx_dossiers_utilisateur (id_utilisateurs)');
        }
        if (!$contrainteExiste($connexion, 'dossiers', 'fk_dossiers_utilisateur')) {
            $connexion->exec(
                'ALTER TABLE dossiers
                 ADD CONSTRAINT fk_dossiers_utilisateur
                 FOREIGN KEY (id_utilisateurs) REFERENCES utilisateurs (id_utilisateurs) ON DELETE SET NULL'
            );
        }
    },
    '20261020_notifications_lues' => static function (PDO $connexion) use ($executer): void {
        $executer($connexion, <<<'SQL'
CREATE TABLE IF NOT EXISTS notifications_lues (
    id_notifications_lues INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    cle_notification CHAR(64) NOT NULL,
    lue_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_notification_utilisateur (utilisateur_id, cle_notification),
    CONSTRAINT fk_notifications_lues_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE
)
SQL);
    },
    '20261020_suivi_certificats' => static function (PDO $connexion) use ($executer): void {
        $executer($connexion, <<<'SQL'
CREATE TABLE IF NOT EXISTS certificats (
    id_certificats INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    saison_id INT UNSIGNED NOT NULL,
    statut_certificats VARCHAR(20) NOT NULL DEFAULT 'manquant',
    date_reception DATE NULL,
    modifie_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_certificats_utilisateur_saison (utilisateur_id, saison_id),
    CONSTRAINT fk_certificats_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT fk_certificats_saison
        FOREIGN KEY (saison_id) REFERENCES saisons (id_saisons) ON DELETE CASCADE
)
SQL);
    },
    '20261023_arbitrage' => static function (PDO $connexion) use ($executer): void {
        $executer($connexion, <<<'SQL'
CREATE TABLE IF NOT EXISTS designations_arbitres (
    id_designations INT UNSIGNED NOT NULL AUTO_INCREMENT,
    match_id INT UNSIGNED NOT NULL,
    arbitre_id INT UNSIGNED NOT NULL,
    role_arbitre VARCHAR(40) NOT NULL DEFAULT 'Arbitre central',
    statut_designation VARCHAR(20) NOT NULL DEFAULT 'en_attente',
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_designations),
    UNIQUE KEY designation_match_arbitre_unique (match_id, arbitre_id),
    KEY designation_arbitre_statut (arbitre_id, statut_designation),
    CONSTRAINT designation_match_fk FOREIGN KEY (match_id) REFERENCES matchs (id_matchs) ON DELETE CASCADE,
    CONSTRAINT designation_arbitre_fk FOREIGN KEY (arbitre_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT designation_statut_check CHECK (statut_designation IN ('en_attente', 'acceptee', 'refusee'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS disponibilites_arbitres (
    id_disponibilites INT UNSIGNED NOT NULL AUTO_INCREMENT,
    arbitre_id INT UNSIGNED NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    est_disponible TINYINT(1) NOT NULL DEFAULT 1,
    commentaire VARCHAR(500) DEFAULT NULL,
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_disponibilites),
    KEY disponibilite_arbitre_date (arbitre_id, date_debut, date_fin),
    CONSTRAINT disponibilite_arbitre_fk FOREIGN KEY (arbitre_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT disponibilite_dates_check CHECK (date_fin >= date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rapports_match (
    id_rapports_match INT UNSIGNED NOT NULL AUTO_INCREMENT,
    match_id INT UNSIGNED NOT NULL,
    arbitre_id INT UNSIGNED NOT NULL,
    score_domicile TINYINT UNSIGNED NOT NULL,
    score_exterieur TINYINT UNSIGNED NOT NULL,
    cartons_jaunes TINYINT UNSIGNED NOT NULL DEFAULT 0,
    cartons_rouges TINYINT UNSIGNED NOT NULL DEFAULT 0,
    remarques TEXT DEFAULT NULL,
    statut_rapport VARCHAR(20) NOT NULL DEFAULT 'soumis',
    soumis_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_rapports_match),
    UNIQUE KEY rapport_match_arbitre_unique (match_id, arbitre_id),
    KEY rapport_arbitre_date (arbitre_id, soumis_le),
    CONSTRAINT rapport_match_fk FOREIGN KEY (match_id) REFERENCES matchs (id_matchs) ON DELETE CASCADE,
    CONSTRAINT rapport_arbitre_fk FOREIGN KEY (arbitre_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT rapport_statut_check CHECK (statut_rapport IN ('soumis', 'a_completer', 'valide'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS licences_arbitres (
    id_licences_arbitres INT UNSIGNED NOT NULL AUTO_INCREMENT,
    arbitre_id INT UNSIGNED NOT NULL,
    numero_licence VARCHAR(60) DEFAULT NULL,
    date_delivrance DATE DEFAULT NULL,
    date_expiration DATE DEFAULT NULL,
    statut_licence VARCHAR(30) NOT NULL DEFAULT 'en_attente',
    niveau_qualification VARCHAR(100) DEFAULT NULL,
    categorie_arbitrage VARCHAR(100) DEFAULT NULL,
    modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_licences_arbitres),
    UNIQUE KEY licence_arbitre_unique (arbitre_id),
    CONSTRAINT licence_arbitre_fk FOREIGN KEY (arbitre_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT licence_dates_check CHECK (date_expiration IS NULL OR date_delivrance IS NULL OR date_expiration >= date_delivrance)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS formations_arbitres (
    id_formations_arbitres INT UNSIGNED NOT NULL AUTO_INCREMENT,
    arbitre_id INT UNSIGNED NOT NULL,
    titre_formation VARCHAR(160) NOT NULL,
    organisme VARCHAR(160) NOT NULL,
    date_formation DATE NOT NULL,
    statut_validation VARCHAR(30) NOT NULL DEFAULT 'en_attente',
    frais DECIMAL(8,2) NOT NULL DEFAULT 0,
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_formations_arbitres),
    KEY formation_arbitre_date (arbitre_id, date_formation),
    CONSTRAINT formation_arbitre_fk FOREIGN KEY (arbitre_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT formation_frais_check CHECK (frais >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    },
    '20261023_operations_comptables' => static function (PDO $connexion) use ($executer): void {
        $executer($connexion, <<<'SQL'
CREATE TABLE IF NOT EXISTS categories_operations (
    id_categories_operations INT UNSIGNED NOT NULL AUTO_INCREMENT,
    libelle_categories_operations VARCHAR(80) NOT NULL,
    type_operations VARCHAR(20) NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_categories_operations),
    UNIQUE KEY categorie_operation_unique (libelle_categories_operations, type_operations),
    CONSTRAINT categories_operations_type_check CHECK (type_operations IN ('recette', 'depense'))
);

INSERT IGNORE INTO categories_operations (libelle_categories_operations, type_operations) VALUES
    ('Cotisations', 'recette'),
    ('Subventions', 'recette'),
    ('Dons', 'recette'),
    ('Buvette et événements', 'recette'),
    ('Autres recettes', 'recette'),
    ('Équipement sportif', 'depense'),
    ('Déplacements', 'depense'),
    ('Entretien et matériel', 'depense'),
    ('Frais administratifs', 'depense'),
    ('Autres dépenses', 'depense');

CREATE TABLE IF NOT EXISTS operations (
    id_operations INT UNSIGNED NOT NULL AUTO_INCREMENT,
    libelle_operations VARCHAR(160) NOT NULL,
    montant_operations DECIMAL(10,2) NOT NULL,
    type_operations VARCHAR(20) NOT NULL,
    date_operation DATE NOT NULL,
    categorie_id INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED DEFAULT NULL,
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_operations),
    KEY operation_date (date_operation),
    KEY operation_categorie (categorie_id),
    KEY operation_utilisateur (utilisateur_id),
    CONSTRAINT operations_categorie_fk FOREIGN KEY (categorie_id) REFERENCES categories_operations (id_categories_operations),
    CONSTRAINT operations_utilisateur_fk FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE SET NULL,
    CONSTRAINT operations_montant_check CHECK (montant_operations > 0),
    CONSTRAINT operations_type_check CHECK (type_operations IN ('recette', 'depense'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    },
    '20261023_budgets_saison' => static function (PDO $connexion) use ($executer): void {
        $executer($connexion, <<<'SQL'
CREATE TABLE IF NOT EXISTS budgets (
    id_budgets INT UNSIGNED NOT NULL AUTO_INCREMENT,
    saison_id INT UNSIGNED NOT NULL,
    categorie_id INT UNSIGNED NOT NULL,
    montant_alloue DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    modifie_par INT UNSIGNED DEFAULT NULL,
    modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_budgets),
    UNIQUE KEY budget_saison_categorie_unique (saison_id, categorie_id),
    KEY budget_categorie (categorie_id),
    KEY budget_modifie_par (modifie_par),
    CONSTRAINT budgets_saison_fk FOREIGN KEY (saison_id) REFERENCES saisons (id_saisons) ON DELETE CASCADE,
    CONSTRAINT budgets_categorie_fk FOREIGN KEY (categorie_id) REFERENCES categories_operations (id_categories_operations),
    CONSTRAINT budgets_modifie_par_fk FOREIGN KEY (modifie_par) REFERENCES utilisateurs (id_utilisateurs) ON DELETE SET NULL,
    CONSTRAINT budgets_montant_check CHECK (montant_alloue >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    },
    '20261023_notes_frais' => static function (PDO $connexion) use ($executer): void {
        $executer($connexion, <<<'SQL'
CREATE TABLE IF NOT EXISTS notes_frais (
    id_notes_frais INT UNSIGNED NOT NULL AUTO_INCREMENT,
    utilisateur_id INT UNSIGNED NOT NULL,
    libelle_notes_frais VARCHAR(160) NOT NULL,
    description_notes_frais TEXT NOT NULL,
    date_depense DATE NOT NULL,
    montant_notes_frais DECIMAL(10,2) NOT NULL,
    statut_notes_frais VARCHAR(20) NOT NULL DEFAULT 'en_attente',
    soumise_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    examinee_par INT UNSIGNED DEFAULT NULL,
    examinee_le DATETIME DEFAULT NULL,
    PRIMARY KEY (id_notes_frais),
    KEY note_frais_utilisateur (utilisateur_id),
    KEY note_frais_statut_date (statut_notes_frais, date_depense),
    CONSTRAINT notes_frais_utilisateur_fk FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id_utilisateurs),
    CONSTRAINT notes_frais_examinateur_fk FOREIGN KEY (examinee_par) REFERENCES utilisateurs (id_utilisateurs) ON DELETE SET NULL,
    CONSTRAINT notes_frais_montant_check CHECK (montant_notes_frais > 0),
    CONSTRAINT notes_frais_statut_check CHECK (statut_notes_frais IN ('en_attente', 'validee', 'refusee'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    },
    '20261027_suivi_presences' => static function (PDO $connexion) use ($executer): void {
        $executer($connexion, <<<'SQL'
CREATE TABLE IF NOT EXISTS presences (
    id_presences INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type_evenement VARCHAR(20) NOT NULL,
    evenement_id INT UNSIGNED NOT NULL,
    joueur_id INT UNSIGNED NOT NULL,
    statut VARCHAR(20) NOT NULL,
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_presences),
    UNIQUE KEY presence_evenement_joueur_unique (type_evenement, evenement_id, joueur_id),
    KEY presence_joueur_statut (joueur_id, statut),
    CONSTRAINT presence_joueur_fk FOREIGN KEY (joueur_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT presence_statut_check CHECK (statut IN ('present', 'absent', 'retard', 'excuse'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    },
    '20261102_gestion_responsables' => static function (PDO $connexion) use ($executer): void {
        $executer($connexion, <<<'SQL'
CREATE TABLE IF NOT EXISTS evenements_benevoles (
    id_benevoles INT UNSIGNED NOT NULL AUTO_INCREMENT,
    evenement_id INT UNSIGNED NOT NULL,
    nom VARCHAR(120) NOT NULL,
    email VARCHAR(190) DEFAULT NULL,
    telephone VARCHAR(30) DEFAULT NULL,
    mission VARCHAR(120) NOT NULL,
    PRIMARY KEY (id_benevoles),
    KEY benevole_evenement (evenement_id),
    CONSTRAINT benevole_evenement_fk FOREIGN KEY (evenement_id) REFERENCES evenements (id_evenements) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS evenements_partenaires (
    id_partenaires INT UNSIGNED NOT NULL AUTO_INCREMENT,
    evenement_id INT UNSIGNED NOT NULL,
    nom VARCHAR(150) NOT NULL,
    contact VARCHAR(120) DEFAULT NULL,
    email VARCHAR(190) DEFAULT NULL,
    contribution DECIMAL(10,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (id_partenaires),
    KEY partenaire_evenement (evenement_id),
    CONSTRAINT partenaire_evenement_fk FOREIGN KEY (evenement_id) REFERENCES evenements (id_evenements) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS budgets_evenements (
    id_budgets_evenements INT UNSIGNED NOT NULL AUTO_INCREMENT,
    evenement_id INT UNSIGNED NOT NULL,
    poste VARCHAR(150) NOT NULL,
    montant_prevu DECIMAL(10,2) NOT NULL DEFAULT 0,
    montant_reel DECIMAL(10,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (id_budgets_evenements),
    KEY budget_evenement (evenement_id),
    CONSTRAINT budget_evenement_fk FOREIGN KEY (evenement_id) REFERENCES evenements (id_evenements) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fournisseurs (
    id_fournisseurs INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    contact VARCHAR(120) DEFAULT NULL,
    email VARCHAR(190) DEFAULT NULL,
    telephone VARCHAR(30) DEFAULT NULL,
    PRIMARY KEY (id_fournisseurs),
    UNIQUE KEY fournisseur_nom_unique (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS demandes_achats (
    id_demandes_achats INT UNSIGNED NOT NULL AUTO_INCREMENT,
    demandeur_id INT UNSIGNED NOT NULL,
    libelle VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    montant_estime DECIMAL(10,2) DEFAULT NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'en_attente',
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_demandes_achats),
    KEY demande_achat_statut (statut, cree_le),
    CONSTRAINT demande_achat_demandeur_fk FOREIGN KEY (demandeur_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT demande_achat_statut_check CHECK (statut IN ('en_attente', 'approuvee', 'refusee'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stocks (
    id_stocks INT UNSIGNED NOT NULL AUTO_INCREMENT,
    article VARCHAR(180) NOT NULL,
    quantite DECIMAL(10,2) NOT NULL DEFAULT 0,
    seuil_alerte DECIMAL(10,2) NOT NULL DEFAULT 0,
    unite VARCHAR(30) NOT NULL,
    emplacement VARCHAR(120) DEFAULT NULL,
    modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_stocks),
    UNIQUE KEY stock_article_unique (article)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tournois (
    id_tournois INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organisateur_id INT UNSIGNED NOT NULL,
    nom VARCHAR(180) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    lieu VARCHAR(150) NOT NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'preparation',
    PRIMARY KEY (id_tournois),
    KEY tournoi_dates (date_debut, date_fin),
    CONSTRAINT tournoi_organisateur_fk FOREIGN KEY (organisateur_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT tournoi_dates_check CHECK (date_fin >= date_debut),
    CONSTRAINT tournoi_statut_check CHECK (statut IN ('preparation', 'ouvert', 'termine', 'annule'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tournoi_equipes (
    id_tournoi_equipes INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tournoi_id INT UNSIGNED NOT NULL,
    nom VARCHAR(150) NOT NULL,
    contact VARCHAR(120) DEFAULT NULL,
    email VARCHAR(190) DEFAULT NULL,
    telephone VARCHAR(30) DEFAULT NULL,
    PRIMARY KEY (id_tournoi_equipes),
    UNIQUE KEY tournoi_equipe_nom_unique (tournoi_id, nom),
    CONSTRAINT tournoi_equipe_tournoi_fk FOREIGN KEY (tournoi_id) REFERENCES tournois (id_tournois) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS terrains_tournoi (
    id_terrains_tournoi INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tournoi_id INT UNSIGNED DEFAULT NULL,
    nom VARCHAR(150) NOT NULL,
    emplacement VARCHAR(180) NOT NULL,
    surface VARCHAR(60) DEFAULT NULL,
    PRIMARY KEY (id_terrains_tournoi),
    KEY terrain_tournoi (tournoi_id),
    CONSTRAINT terrain_tournoi_fk FOREIGN KEY (tournoi_id) REFERENCES tournois (id_tournois) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS planning_tournois (
    id_planning_tournois INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tournoi_id INT UNSIGNED NOT NULL,
    terrain_id INT UNSIGNED DEFAULT NULL,
    equipe_domicile_id INT UNSIGNED NOT NULL,
    equipe_exterieur_id INT UNSIGNED NOT NULL,
    date_heure_debut DATETIME NOT NULL,
    date_heure_fin DATETIME NOT NULL,
    PRIMARY KEY (id_planning_tournois),
    KEY planning_tournoi_date (tournoi_id, date_heure_debut),
    CONSTRAINT planning_tournoi_fk FOREIGN KEY (tournoi_id) REFERENCES tournois (id_tournois) ON DELETE CASCADE,
    CONSTRAINT planning_terrain_fk FOREIGN KEY (terrain_id) REFERENCES terrains_tournoi (id_terrains_tournoi) ON DELETE SET NULL,
    CONSTRAINT planning_equipe_domicile_fk FOREIGN KEY (equipe_domicile_id) REFERENCES tournoi_equipes (id_tournoi_equipes) ON DELETE CASCADE,
    CONSTRAINT planning_equipe_exterieur_fk FOREIGN KEY (equipe_exterieur_id) REFERENCES tournoi_equipes (id_tournoi_equipes) ON DELETE CASCADE,
    CONSTRAINT planning_dates_check CHECK (date_heure_fin > date_heure_debut),
    CONSTRAINT planning_equipes_check CHECK (equipe_domicile_id <> equipe_exterieur_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS groupes_foot (
    id_groupes_foot INT UNSIGNED NOT NULL AUTO_INCREMENT,
    equipe_id INT UNSIGNED DEFAULT NULL,
    nom VARCHAR(120) NOT NULL,
    categorie_id SMALLINT UNSIGNED NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_groupes_foot),
    UNIQUE KEY groupe_equipe_unique (equipe_id),
    KEY groupe_categorie (categorie_id),
    CONSTRAINT groupe_equipe_fk FOREIGN KEY (equipe_id) REFERENCES equipes (id_equipes) ON DELETE SET NULL,
    CONSTRAINT groupe_categorie_fk FOREIGN KEY (categorie_id) REFERENCES categories (id_categories)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS groupes_animateurs (
    id_groupes_animateurs INT UNSIGNED NOT NULL AUTO_INCREMENT,
    groupe_id INT UNSIGNED NOT NULL,
    animateur_id INT UNSIGNED NOT NULL,
    fonction VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_groupes_animateurs),
    UNIQUE KEY animateur_groupe_unique (groupe_id, animateur_id),
    CONSTRAINT animateur_groupe_fk FOREIGN KEY (groupe_id) REFERENCES groupes_foot (id_groupes_foot) ON DELETE CASCADE,
    CONSTRAINT animateur_utilisateur_fk FOREIGN KEY (animateur_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plateaux_foot (
    id_plateaux_foot INT UNSIGNED NOT NULL AUTO_INCREMENT,
    groupe_id INT UNSIGNED NOT NULL,
    titre VARCHAR(180) NOT NULL,
    date_heure DATETIME NOT NULL,
    lieu VARCHAR(150) NOT NULL,
    PRIMARY KEY (id_plateaux_foot),
    KEY plateau_date (date_heure),
    CONSTRAINT plateau_groupe_fk FOREIGN KEY (groupe_id) REFERENCES groupes_foot (id_groupes_foot) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS presences_plateaux (
    id_presences_plateaux INT UNSIGNED NOT NULL AUTO_INCREMENT,
    plateau_id INT UNSIGNED NOT NULL,
    joueur_id INT UNSIGNED NOT NULL,
    statut VARCHAR(20) NOT NULL,
    modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_presences_plateaux),
    UNIQUE KEY plateau_joueur_unique (plateau_id, joueur_id),
    CONSTRAINT presence_plateau_fk FOREIGN KEY (plateau_id) REFERENCES plateaux_foot (id_plateaux_foot) ON DELETE CASCADE,
    CONSTRAINT presence_plateau_joueur_fk FOREIGN KEY (joueur_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT presence_plateau_statut_check CHECK (statut IN ('present', 'absent', 'retard', 'excuse'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    },
    '20261102_statistiques_joueurs' => static function (PDO $connexion) use ($executer): void {
        $executer($connexion, <<<'SQL'
CREATE TABLE IF NOT EXISTS statistiques_joueurs (
    id_statistiques INT UNSIGNED NOT NULL AUTO_INCREMENT,
    match_id INT UNSIGNED NOT NULL,
    joueur_id INT UNSIGNED NOT NULL,
    educateur_id INT UNSIGNED NOT NULL,
    buts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    passes_decisives TINYINT UNSIGNED NOT NULL DEFAULT 0,
    note DECIMAL(3,1) DEFAULT NULL,
    commentaire VARCHAR(500) DEFAULT NULL,
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_statistiques),
    UNIQUE KEY statistiques_match_joueur_unique (match_id, joueur_id),
    KEY statistiques_joueur_match (joueur_id, match_id),
    CONSTRAINT statistiques_match_fk FOREIGN KEY (match_id) REFERENCES matchs (id_matchs) ON DELETE CASCADE,
    CONSTRAINT statistiques_joueur_fk FOREIGN KEY (joueur_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT statistiques_educateur_fk FOREIGN KEY (educateur_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
    CONSTRAINT statistiques_note_check CHECK (note IS NULL OR (note >= 0 AND note <= 10))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    },
    '20261105_contenu_site_asnl' => static function (PDO $connexion) use ($executer): void {
        $executer($connexion, <<<'SQL'
CREATE TABLE IF NOT EXISTS site_club (
    id_site TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    nom VARCHAR(120) NOT NULL,
    sigle VARCHAR(12) NOT NULL,
    annee_fondation SMALLINT UNSIGNED NOT NULL,
    adresse VARCHAR(190) NOT NULL,
    ville VARCHAR(120) NOT NULL,
    telephone VARCHAR(30) DEFAULT NULL,
    email VARCHAR(190) DEFAULT NULL,
    permanence VARCHAR(190) DEFAULT NULL,
    inscriptions_ouvertes TINYINT(1) NOT NULL DEFAULT 1,
    date_limite_inscriptions DATE DEFAULT NULL,
    modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO site_club
    (id_site, nom, sigle, annee_fondation, adresse, ville, permanence)
VALUES (1, 'AS Nancy Lorraine', 'ASNL', 1967, 'Stade Marcel-Picot', 'Tomblaine, Nancy', NULL);

CREATE TABLE IF NOT EXISTS actualites (
    id_actualites INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre VARCHAR(150) NOT NULL,
    rubrique VARCHAR(40) NOT NULL,
    resume VARCHAR(700) NOT NULL,
    publie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    cree_par INT UNSIGNED DEFAULT NULL,
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_actualites),
    KEY actualite_publication (actif, publie_le),
    CONSTRAINT actualite_auteur_fk FOREIGN KEY (cree_par) REFERENCES utilisateurs (id_utilisateurs) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tarifs_inscriptions (
    id_tarifs_inscriptions INT UNSIGNED NOT NULL AUTO_INCREMENT,
    saison_id INT UNSIGNED NOT NULL,
    categorie_id SMALLINT UNSIGNED NOT NULL,
    tranche_age VARCHAR(40) DEFAULT NULL,
    montant DECIMAL(8,2) NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id_tarifs_inscriptions),
    UNIQUE KEY tarif_saison_categorie_unique (saison_id, categorie_id),
    CONSTRAINT tarif_saison_fk FOREIGN KEY (saison_id) REFERENCES saisons (id_saisons) ON DELETE CASCADE,
    CONSTRAINT tarif_categorie_fk FOREIGN KEY (categorie_id) REFERENCES categories (id_categories),
    CONSTRAINT tarif_montant_check CHECK (montant >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS demandes_preinscription (
    id_demandes_preinscription INT UNSIGNED NOT NULL AUTO_INCREMENT,
    saison_id INT UNSIGNED NOT NULL,
    categorie_id SMALLINT UNSIGNED NOT NULL,
    prenom VARCHAR(60) NOT NULL,
    nom VARCHAR(60) NOT NULL,
    email VARCHAR(190) NOT NULL,
    message VARCHAR(500) DEFAULT NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'en_attente',
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_demandes_preinscription),
    KEY preinscription_statut (statut, cree_le),
    CONSTRAINT preinscription_saison_fk FOREIGN KEY (saison_id) REFERENCES saisons (id_saisons) ON DELETE CASCADE,
    CONSTRAINT preinscription_categorie_fk FOREIGN KEY (categorie_id) REFERENCES categories (id_categories),
    CONSTRAINT preinscription_statut_check CHECK (statut IN ('en_attente', 'contactee', 'acceptee', 'refusee'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    },
];
