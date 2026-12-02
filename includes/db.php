<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,   // vraies requêtes préparées
                ]
            );
        } catch (PDOException $e) {
            error_log('DB error: ' . $e->getMessage());
            http_response_code(500);
            exit('Erreur de connexion à la base de données. Vérifiez config/config.php et que MySQL est démarré.');
        }
    }
    return $pdo;
}
