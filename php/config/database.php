<?php
/**
 * Configuration de la base de données + fonctions utilitaires communes
 * ---------------------------------------------------------------------
 * Valeurs par défaut prévues pour XAMPP / WAMP (utilisateur "root", sans mot de passe).
 * Pour d'autres identifiants, copiez "database.local.example.php" en
 * "database.local.php" et modifiez-le (ce fichier n'est pas envoyé sur Git).
 */

declare(strict_types=1);

$config = [
    'dsn'            => 'mysql:host=127.0.0.1;port=3306;dbname=quiz_tunisie;charset=utf8mb4',
    'user'           => 'root',
    'password'       => '',
    'admin_password' => 'admin123', // À changer !
];

// Surcharge locale facultative (non versionnée)
if (is_file(__DIR__ . '/database.local.php')) {
    $local = require __DIR__ . '/database.local.php';
    if (is_array($local)) {
        $config = array_merge($config, $local);
    }
}

define('DB_DSN', $config['dsn']);
define('DB_USER', $config['user']);
define('DB_PASSWORD', $config['password']);
define('ADMIN_PASSWORD', $config['admin_password']);
unset($config, $local);

/**
 * Points et temps par difficulté (identiques à js/script.js).
 * Le serveur s'en sert pour calculer lui-même le score.
 */
const DIFFICULTES = [
    'facile'    => ['niveau' => 1, 'temps' => 20, 'points' => 100],
    'moyen'     => ['niveau' => 2, 'temps' => 15, 'points' => 150],
    'difficile' => ['niveau' => 3, 'temps' => 10, 'points' => 250],
];

/**
 * Connexion PDO unique (réutilisée pendant la requête).
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASSWORD, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/**
 * Envoie une réponse JSON et arrête le script.
 */
function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Refuse toute requête qui n'est pas en POST.
 */
function requirePost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Allow: POST');
        jsonResponse(['error' => 'Méthode non autorisée (POST attendu)'], 405);
    }
}

/**
 * Lit le corps JSON de la requête.
 */
function getJsonInput(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        jsonResponse(['error' => 'JSON invalide'], 400);
    }
    return $data;
}

/**
 * Nettoie une chaîne reçue du client (types inattendus acceptés).
 */
function cleanString(mixed $value, int $maxLength = 255): string
{
    if (!is_scalar($value)) {
        return '';
    }
    $s = trim(strip_tags((string)$value));
    $s = preg_replace('/[\x00-\x1F\x7F]/u', '', $s) ?? '';
    return mb_substr($s, 0, $maxLength);
}

/**
 * Lit un paramètre GET sous forme de chaîne (évite les tableaux ?x[]=...).
 */
function getParam(string $name, string $default = ''): string
{
    $v = $_GET[$name] ?? $default;
    return is_string($v) ? $v : $default;
}

/**
 * Démarre la session PHP (utilisée pour mémoriser la partie en cours).
 */
function startSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
        ]);
    }
}
