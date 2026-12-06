<?php
declare(strict_types=1);

require __DIR__ . '/datenbank.php';
require __DIR__ . '/hilfe.php';
require __DIR__ . '/ansicht.php';

ini_set('display_errors', '0');
set_exception_handler(function (Throwable $fehler): void {
    error_log((string) $fehler);
    fehlerSeite(500, 'Ein Fehler ist aufgetreten', 'Bitte versuche es später erneut.');
});

header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');

session_name('SavepointSession');
$sitzungGestartet = session_start([
    'use_strict_mode' => 1,
    'use_only_cookies' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_path' => str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])),
]);
if (!$sitzungGestartet) {
    throw new RuntimeException('Die Sitzung konnte nicht gestartet werden.');
}

if (!is_file(datenbankPfad())) {
    fehlerSeite(503, 'Savepoint einrichten', 'Führe zuerst das Setup aus. Die Schritte stehen in der README.');
}

$pdo = verbindeDatenbank();
if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() !== SCHEMA_VERSION) {
    fehlerSeite(503, 'Datenbank aktualisieren', 'Führe das Savepoint-Setup aus. Die Schritte stehen in der README.');
}
$mitglied = null;
if (isset($_SESSION['user_id'])) {
    // Die Rolle kommt bei jeder Anfrage aus der Datenbank.
    $mitglied = abfrage($pdo, 'SELECT id, username, role FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
    if ($mitglied === false) {
        unset($_SESSION['user_id']);
        $mitglied = null;
    }
}
