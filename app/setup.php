<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/datenbank.php';
require __DIR__ . '/beispieldaten.php';

try {
    if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('Aktiviere pdo_sqlite in der php.ini und starte das Setup erneut.');
    }

    $datenordner = dirname(datenbankPfad());
    if (!is_dir($datenordner) && !mkdir($datenordner, 0700, true) && !is_dir($datenordner)) {
        throw new RuntimeException('Der Datenordner konnte nicht angelegt werden.');
    }

    $pdo = verbindeDatenbank();
    // Beim Umbau der Kategorietabelle bleiben die alten Verweise vorübergehend stehen.
    // Vor dem Speichern kontrolliert dieses Setup alle Fremdschlüssel.
    $pdo->exec('PRAGMA foreign_keys = OFF');
    $pdo->exec('BEGIN IMMEDIATE');

    $adminPasswort = null;
    try {
        $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
        if ($version === SCHEMA_VERSION) {
            $pdo->exec('COMMIT');
            echo "Die Datenbank ist bereits eingerichtet.\n";
            exit;
        }
        $dateien = match ($version) {
            0 => ['schema.sql'],
            1 => ['upgrade-v2.sql', 'upgrade-v3.sql'],
            2 => ['upgrade-v3.sql'],
            default => throw new RuntimeException('Diese Datenbankversion wird vom Setup nicht unterstützt.'),
        };
        foreach ($dateien as $datei) {
            $sql = file_get_contents(__DIR__ . '/' . $datei);
            if ($sql === false) {
                throw new RuntimeException('Die SQL-Datei für das Setup fehlt.');
            }
            $pdo->exec($sql);
        }

        if ($version === 0) {
            $adminPasswort = bin2hex(random_bytes(12));
            beispieldatenAnlegen($pdo, $adminPasswort);
        }
        if ($pdo->query('PRAGMA foreign_key_check')->fetch() !== false) {
            throw new RuntimeException('Die Fremdschlüsselprüfung ist fehlgeschlagen.');
        }
        $pdo->exec('PRAGMA user_version = ' . SCHEMA_VERSION);
        $pdo->exec('COMMIT');
    } catch (Throwable $fehler) {
        $pdo->exec('ROLLBACK');
        throw $fehler;
    }

    if ($adminPasswort === null) {
        echo "Die vorhandene Datenbank wurde auf Savepoint aktualisiert. Deine Zugangsdaten gelten weiter.\n";
    } else {
        echo "Savepoint wurde eingerichtet. Admin-Zugang für den lokalen Test:\n";
        echo "E-Mail: admin@example.invalid\n";
        echo "Passwort: $adminPasswort\n";
        echo "Bitte bewahre das einmalig angezeigte Passwort auf.\n";
    }
} catch (Throwable $fehler) {
    fwrite(STDERR, 'Einrichtung fehlgeschlagen: ' . $fehler->getMessage() . PHP_EOL);
    exit(1);
}
