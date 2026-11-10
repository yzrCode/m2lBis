<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Config\BaseDeDonnees;
use App\Core\MigrationRunner;
try {
    $appliquees = MigrationRunner::appliquer((new BaseDeDonnees())->obtenirConnexion());
    if ($appliquees === []) {
        echo "La base est déjà à jour.\n";
        exit(0);
    }
    foreach ($appliquees as $migration) {
        echo 'Migration appliquée : ' . $migration . PHP_EOL;
    }
} catch (\Throwable $erreur) {
    fwrite(STDERR, 'Échec des migrations : ' . $erreur->getMessage() . PHP_EOL);
    exit(1);
}
