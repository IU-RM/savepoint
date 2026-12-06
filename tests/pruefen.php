<?php
declare(strict_types=1);

// Startet eine eigene Savepoint-Instanz mit Wegwerfdaten auf dem lokalen Rechner.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/datenbank.php';
require __DIR__ . '/../app/beispieldaten.php';

function pruefe(bool $bedingung, string $meldung): void
{
    if (!$bedingung) {
        throw new RuntimeException($meldung);
    }
}

function anfrage(string $pfad, array &$cookies, int $erwarteterStatus = 200, ?array $formular = null): string
{
    $anfrageHeader = ['Connection: close'];
    if ($cookies !== []) {
        $anfrageHeader[] = 'Cookie: ' . implode('; ', $cookies);
    }
    if ($formular !== null) {
        $anfrageHeader[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    $kontext = stream_context_create(['http' => [
        'method' => $formular === null ? 'GET' : 'POST',
        'header' => $anfrageHeader,
        'content' => $formular === null ? '' : http_build_query($formular),
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 5,
    ]]);

    $html = @file_get_contents(TEST_URL . $pfad, false, $kontext);
    $antwortHeader = function_exists('http_get_last_response_headers')
        ? http_get_last_response_headers() : ($http_response_header ?? []);
    $status = (int) (explode(' ', $antwortHeader[0] ?? '')[1] ?? 0);
    pruefe($html !== false && $status === $erwarteterStatus,
        "$pfad: HTTP $erwarteterStatus erwartet, erhalten $status.");

    // Jedes Cookie-Array stellt die Sitzung einer anderen Person dar.
    foreach ($antwortHeader as $zeile) {
        if (preg_match('/^Set-Cookie: ([^=]+)=[^;]*/i', $zeile, $treffer)) {
            $cookies[$treffer[1]] = substr($treffer[0], strlen('Set-Cookie: '));
        }
    }
    return $html;
}

function csrfToken(string $html): string
{
    pruefe(preg_match('/name="csrf" value="([a-f0-9]{64})"/', $html, $treffer) === 1,
        'Im Formular fehlt der CSRF-Token.');
    return $treffer[1];
}

function anmelden(string $email, string $passwort): array
{
    $cookies = [];
    $token = csrfToken(anfrage('anmelden.php', $cookies));
    anfrage('anmelden.php', $cookies, 303, ['email' => $email, 'passwort' => $passwort, 'csrf' => $token]);
    return $cookies;
}

function pruefeSicherheit(PDO $pdo, string $passwort): void
{
    foreach (['PruefMitgliedA', 'PruefMitgliedB'] as $name) {
        abfrage($pdo, 'INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)',
            [$name, strtolower($name) . '@example.invalid', password_hash($passwort, PASSWORD_DEFAULT)]);
    }
    $autor = (int) abfrage($pdo, 'SELECT id FROM users WHERE username = ?', ['PruefMitgliedA'])->fetchColumn();
    $kategorie = (int) $pdo->query('SELECT MIN(id) FROM categories')->fetchColumn();
    $themenText = "Eine Startzeile.\nEine zweite Startzeile.";
    $beitragsText = "Eine Testantwort.\r\nEine zweite Zeile.";
    abfrage($pdo, 'INSERT INTO topics (category_id, user_id, title, body) VALUES (?, ?, ?, ?)',
        [$kategorie, $autor, 'Prüfthema', $themenText]);
    $thema = (int) $pdo->lastInsertId();
    abfrage($pdo, 'INSERT INTO posts (topic_id, user_id, body) VALUES (?, ?, ?)', [$thema, $autor, $beitragsText]);
    $beitrag = (int) $pdo->lastInsertId();

    $ansicht = "thema.php?id=$thema";
    $themenFormular = "thema-bearbeiten.php?id=$thema";
    $beitragsFormular = "beitrag-bearbeiten.php?id=$beitrag";
    $gast = [];
    pruefe(str_contains(anfrage($ansicht, $gast), 'Eine Testantwort.'), 'Der Gast sieht die Antwort nicht.');
    anfrage($beitragsFormular, $gast, 403);
    $gastToken = csrfToken(anfrage('anmelden.php', $gast));
    anfrage($beitragsFormular, $gast, 403, ['csrf' => $gastToken, 'inhalt' => 'Änderung als Gast']);
    echo "OK  Gast kann lesen. Bearbeitungsformular und direkter Schreibzugriff sind gesperrt.\n";

    $mitgliedB = anmelden('pruefmitgliedb@example.invalid', $passwort);
    $tokenB = csrfToken(anfrage($ansicht, $mitgliedB));
    anfrage($beitragsFormular, $mitgliedB, 403, ['csrf' => $tokenB, 'inhalt' => 'Änderung von Mitglied B']);
    echo "OK  Mitglied B darf die Antwort von Mitglied A trotz gültigem Formular-Token nicht ändern.\n";

    $mitgliedA = anmelden('pruefmitglieda@example.invalid', $passwort);
    anfrage($beitragsFormular, $mitgliedA, 403, ['csrf' => 'ungueltig', 'inhalt' => 'Änderung ohne gültigen Token']);
    $gespeichert = abfrage($pdo, 'SELECT body, updated_at, moderated_at FROM posts WHERE id = ?', [$beitrag])->fetch();
    pruefe($gespeichert['body'] === $beitragsText && $gespeichert['updated_at'] === null,
        'Ein abgewiesener Versuch hat den Beitrag verändert.');
    echo "OK  Falscher Formular-Token wird auch beim eigenen Beitrag abgewiesen.\n";

    $admin = anmelden('admin@example.invalid', $passwort);
    $tokenAdmin = csrfToken(anfrage($beitragsFormular, $admin));
    anfrage($beitragsFormular, $admin, 303, ['csrf' => $tokenAdmin, 'inhalt' => "Eine Testantwort.\nEine zweite Zeile."]);
    $meldung = anfrage($ansicht, $admin);
    $nachSpeichern = abfrage($pdo, 'SELECT body, updated_at, moderated_at FROM posts WHERE id = ?', [$beitrag])->fetch();
    pruefe($nachSpeichern === $gespeichert && str_contains($meldung, 'Es wurde nichts geändert.'),
        'Unveränderte Antwort hat einen Bearbeitungsvermerk erhalten.');

    $tokenA = csrfToken(anfrage($themenFormular, $mitgliedA));
    $neueZeilen = str_replace("\n", "\r\n", $themenText);
    anfrage($themenFormular, $mitgliedA, 303, ['csrf' => $tokenA, 'titel' => 'Prüfthema', 'inhalt' => $neueZeilen]);
    $nachSpeichern = abfrage($pdo, 'SELECT body, updated_at, moderated_at FROM topics WHERE id = ?', [$thema])->fetch();
    pruefe($nachSpeichern === ['body' => $themenText, 'updated_at' => null, 'moderated_at' => null],
        'Unverändertes Thema hat einen Bearbeitungsvermerk erhalten.');
    echo "OK  Unverändertes Thema und unveränderte Antwort behalten ihren Status bei LF und CRLF.\n";

    anfrage($themenFormular, $mitgliedA, 303, ['csrf' => $tokenA, 'titel' => 'Bearbeitetes Prüfthema', 'inhalt' => $themenText]);
    $nachSpeichern = abfrage($pdo, 'SELECT title, updated_at, moderated_at FROM topics WHERE id = ?', [$thema])->fetch();
    pruefe($nachSpeichern['title'] === 'Bearbeitetes Prüfthema' && $nachSpeichern['updated_at'] !== null
        && $nachSpeichern['moderated_at'] === null, 'Eine Änderung nur am Titel muss als bearbeitet gelten.');
    echo "OK  Eine Änderung nur am Titel setzt den Bearbeitungsvermerk.\n";

    anfrage($beitragsFormular, $admin, 303, ['csrf' => $tokenAdmin, 'inhalt' => 'Moderierte Testantwort']);
    $nachModeration = abfrage($pdo, 'SELECT body, updated_at, moderated_at FROM posts WHERE id = ?', [$beitrag])->fetch();
    $html = anfrage($ansicht, $admin);
    pruefe($nachModeration['body'] === 'Moderierte Testantwort' && $nachModeration['updated_at'] !== null
        && $nachModeration['moderated_at'] !== null && str_contains($html, 'Vom Admin moderiert'),
        'Bei einer echten Änderung durch den Admin fehlt der Moderationsvermerk.');
    echo "OK  Der Admin kann dieselbe fremde Antwort ändern. Der Vermerk ist sichtbar.\n";
}

function messeSeiten(PDO $pdo): void
{
    $kategorie = (int) $pdo->query('SELECT MIN(id) FROM categories')->fetchColumn();
    $thema = (int) $pdo->query('SELECT MIN(id) FROM topics')->fetchColumn();
    $seiten = [
        ['Forumübersicht', 'forum.php', 'Aktuelle Diskussionen'],
        ['Kategorie', "forum.php?kategorie=$kategorie", 'Welches Koop-Spiel'],
        ['Beispielthread', "thema.php?id=$thema", 'Welches Koop-Spiel'],
    ];
    $themen = $pdo->query('SELECT COUNT(*) FROM topics')->fetchColumn();
    $beitraege = $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
    $antworten = abfrage($pdo, 'SELECT COUNT(*) FROM posts WHERE topic_id = ?', [$thema])->fetchColumn();
    echo "\n$themen Themen, $beitraege Antworten. Beispielthread mit $antworten Antworten.\n";
    foreach ($seiten as [$name, $pfad, $text]) {
        $cookies = [];
        $zeiten = [];
        // Fünf Aufwärmaufrufe und danach 40 Messungen pro Ansicht.
        for ($i = 0; $i < 45; $i++) {
            $start = hrtime(true);
            $html = anfrage($pfad, $cookies);
            $dauer = (hrtime(true) - $start) / 1_000_000;
            pruefe(str_contains($html, $text), 'Die erwartete Seite fehlt: ' . $name);
            if ($i >= 5) {
                $zeiten[] = $dauer;
            }
        }
        sort($zeiten);
        printf("%-18s Median %6.2f ms | P95 %6.2f ms | Max. %6.2f ms | %6d Byte HTML\n",
            $name, ($zeiten[19] + $zeiten[20]) / 2, $zeiten[37], $zeiten[39], strlen($html));
    }
}

function pruefeLeistung(PDO $pdo): void
{
    echo 'PHP ' . PHP_VERSION . ', SQLite ' . $pdo->query('SELECT sqlite_version()')->fetchColumn() . "\n";
    messeSeiten($pdo);

    $kategorien = $pdo->query('SELECT id FROM categories ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    $autor = (int) $pdo->query("SELECT MIN(id) FROM users WHERE role = 'member'")->fetchColumn();
    $thema = (int) $pdo->query('SELECT MIN(id) FROM topics')->fetchColumn();
    $inhalt = 'Synthetische Antwort zum Vergleich der Antwortzeiten. ';
    $pdo->beginTransaction();
    for ($i = 0; $i < 500; $i++) {
        abfrage($pdo, 'INSERT INTO topics (category_id, user_id, title, body) VALUES (?, ?, ?, ?)',
            [$kategorien[$i % count($kategorien)], $autor, 'Synthetisches Testthema ' . ($i + 1), $inhalt]);
        $neueId = (int) $pdo->lastInsertId();
        for ($j = 0; $j < 5; $j++) {
            abfrage($pdo, 'INSERT INTO posts (topic_id, user_id, body) VALUES (?, ?, ?)', [$neueId, $autor, $inhalt]);
        }
    }
    for ($i = 0; $i < 97; $i++) {
        abfrage($pdo, 'INSERT INTO posts (topic_id, user_id, body) VALUES (?, ?, ?)', [$thema, $autor, str_repeat($inhalt, 3)]);
    }
    $pdo->commit();
    messeSeiten($pdo);
}

$modus = $argv[1] ?? 'sicherheit';
if (!in_array($modus, ['sicherheit', 'leistung'], true) || $argc > 2) {
    fwrite(STDERR, "Aufruf: php tests/pruefen.php [sicherheit|leistung]\n");
    exit(2);
}

$testordner = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'savepoint-test-' . bin2hex(random_bytes(8));
$server = null;
$pdo = null;
$ordnerErstellt = false;
$exitCode = 0;
try {
    pruefe(in_array('sqlite', PDO::getAvailableDrivers(), true), 'Aktiviere pdo_sqlite in der PHP-Konfiguration.');
    pruefe(ini_get('allow_url_fopen') && function_exists('proc_open'), 'Der Test benötigt allow_url_fopen und proc_open.');
    $ordnerErstellt = mkdir($testordner, 0700);
    pruefe($ordnerErstellt, 'Der temporäre Testordner konnte nicht angelegt werden.');
    pruefe(putenv('SAVEPOINT_DB=' . $testordner . DIRECTORY_SEPARATOR . 'pruefung.sqlite'),
        'Die separate Testdatenbank konnte nicht konfiguriert werden.');
    $pdo = verbindeDatenbank();
    $pdo->exec(file_get_contents(__DIR__ . '/../app/schema.sql'));
    $pdo->exec('PRAGMA user_version = ' . SCHEMA_VERSION);
    $passwort = bin2hex(random_bytes(12));
    beispieldatenAnlegen($pdo, $passwort);

    // Port 0 lässt das Betriebssystem einen freien lokalen Port wählen.
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    pruefe(is_resource($socket), 'Es konnte kein lokaler Port geöffnet werden.');
    $adresse = stream_socket_get_name($socket, false);
    fclose($socket);
    define('TEST_URL', "http://$adresse/");
    // PHP soll den Verzeichnispfad direkt setzen, damit Windows-Pfade mit Sonderzeichen funktionieren.
    $router = $testordner . DIRECTORY_SEPARATOR . 'testserver.php';
    $routerCode = <<<'PHP'
<?php
session_save_path(__DIR__);
return false; // Die angeforderte Savepoint-Seite ganz normal ausliefern.
PHP;
    pruefe(file_put_contents($router, $routerCode) === strlen($routerCode),
        'Die Startdatei für den PHP-Testserver konnte nicht geschrieben werden.');
    $server = proc_open([PHP_BINARY, '-S', $adresse, '-t', dirname(__DIR__), $router], [
        0 => ['pipe', 'r'],
        1 => ['file', $testordner . '/server.log', 'a'],
        2 => ['file', $testordner . '/fehler.log', 'a'],
    ], $pipes);
    pruefe(is_resource($server), 'Der PHP-Testserver konnte nicht gestartet werden.');
    fclose($pipes[0]);
    for ($i = 0; $i < 50; $i++) {
        $verbindung = @stream_socket_client('tcp://' . $adresse, $fehlernummer, $fehlertext, 0.1);
        if (is_resource($verbindung)) {
            fclose($verbindung);
            break;
        }
        usleep(100_000);
    }
    pruefe($verbindung !== false && proc_get_status($server)['running'], 'Der lokale PHP-Testserver antwortet nicht.');

    if ($modus === 'sicherheit') {
        pruefeSicherheit($pdo, $passwort);
    } else {
        pruefeLeistung($pdo);
    }
} catch (Throwable $fehler) {
    fwrite(STDERR, 'Prüfung fehlgeschlagen: ' . $fehler->getMessage() . PHP_EOL);
    if ($ordnerErstellt && is_file($testordner . '/fehler.log')) {
        fwrite(STDERR, implode('', array_slice(file($testordner . '/fehler.log'), -8)));
    }
    // Ein Fehler kann über seinen Stacktrace noch eine offene Datenbank referenzieren.
    unset($fehler);
    $exitCode = 1;
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    $pdo = null;
    if ($ordnerErstellt) {
        foreach (new FilesystemIterator($testordner) as $datei) {
            // Unter Windows kann das Schließen von Dateizugriffen kurz nachlaufen.
            for ($versuch = 0; $versuch < 5; $versuch++) {
                if (@unlink($datei->getPathname())) {
                    break;
                }
                usleep(100_000);
            }
        }
        if (!@rmdir($testordner)) {
            fwrite(STDERR, 'Der temporäre Testordner konnte nicht gelöscht werden: ' . $testordner . PHP_EOL);
            $exitCode = 1;
        }
    }
}
exit($exitCode);
