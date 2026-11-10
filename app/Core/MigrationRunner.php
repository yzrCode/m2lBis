<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class MigrationRunner
{
    public static function appliquer(PDO $connexion): array
    {
        $verrou = $connexion->query("SELECT GET_LOCK('m2l_football_migrations', 30)")->fetchColumn();
        if ((string) $verrou !== '1') {
            throw new RuntimeException('Impossible de verrouiller les migrations de la base.');
        }

        try {
            $connexion->exec(
                'CREATE TABLE IF NOT EXISTS schema_migrations (
                    migration VARCHAR(120) NOT NULL PRIMARY KEY,
                    appliquee_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $migrations = require BASE_PATH . '/database/migrations.php';
            $verifier = $connexion->prepare(
                'SELECT 1 FROM schema_migrations WHERE migration = :migration'
            );
            $enregistrer = $connexion->prepare(
                'INSERT INTO schema_migrations (migration) VALUES (:migration)'
            );
            $appliquees = [];

            foreach ($migrations as $identifiant => $migration) {
                if (!is_callable($migration)) {
                    throw new RuntimeException('Migration invalide : ' . $identifiant);
                }

                $verifier->execute(['migration' => $identifiant]);
                if ($verifier->fetchColumn() !== false) {
                    continue;
                }

                $migration($connexion);
                $enregistrer->execute(['migration' => $identifiant]);
                $appliquees[] = $identifiant;
            }

            return $appliquees;
        } finally {
            $connexion->query("SELECT RELEASE_LOCK('m2l_football_migrations')");
        }
    }
}
