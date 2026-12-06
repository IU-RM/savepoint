<?php
declare(strict_types=1);

const SCHEMA_VERSION = 3;

function datenbankPfad(): string
{
    // app liegt im Projektordner unter htdocs. Drei Ebenen höher liegt XAMPP.
    $eigenerPfad = getenv('SAVEPOINT_DB');
    if ($eigenerPfad !== false && $eigenerPfad !== '') {
        return $eigenerPfad;
    }
    return dirname(__DIR__, 3) . '/savepoint-daten/savepoint.sqlite';
}

function verbindeDatenbank(): PDO
{
    $pdo = new PDO('sqlite:' . datenbankPfad(), null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    // SQLite benötigt diese Einstellung für jede Verbindung.
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    return $pdo;
}

function abfrage(PDO $pdo, string $sql, array $werte = []): PDOStatement
{
    // Werte aus Formularen werden separat übergeben. Sie werden nie Teil des SQL-Befehls.
    $anweisung = $pdo->prepare($sql);
    $anweisung->execute($werte);
    return $anweisung;
}
