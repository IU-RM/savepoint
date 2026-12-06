<?php
declare(strict_types=1);

require __DIR__ . '/app/start.php';

pruefePost();
verlangeMitglied($mitglied);

$_SESSION = [];
$cookie = session_get_cookie_params();
// Das Cookie wird mit denselben Pfad- und Sicherheitsattributen aus dem Browser entfernt.
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $cookie['path'],
    'domain' => $cookie['domain'],
    'secure' => $cookie['secure'],
    'httponly' => $cookie['httponly'],
    'samesite' => $cookie['samesite'],
]);
session_destroy();

weiterleiten('index.php');
