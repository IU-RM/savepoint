<?php
declare(strict_types=1);

require __DIR__ . '/app/start.php';

if ($mitglied !== null) {
    weiterleiten('forum.php');
}

$fehler = [];
$name = '';
$email = '';

if (istPost()) {
    pruefePost();
    $name = trim(eingabe($_POST, 'benutzername'));
    $email = strtolower(trim(eingabe($_POST, 'email')));
    $passwort = eingabe($_POST, 'passwort');
    $passwortBestaetigung = eingabe($_POST, 'passwort_bestaetigen');

    if (!preg_match('/\A[a-zA-Z0-9._-]{3,24}\z/', $name)) {
        $fehler[] = 'Der Benutzername braucht 3 bis 24 Zeichen. Verwende Buchstaben von A bis Z, Zahlen, Punkt, Unterstrich oder Bindestrich.';
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fehler[] = 'Gib eine gültige E-Mail-Adresse ein.';
    }
    // Die Byte-Grenze schützt vor stillschweigender Kürzung durch bcrypt.
    if (strlen($passwort) > 72) {
        $fehler[] = 'Das Passwort ist zu lang. Bitte verwende ein kürzeres Passwort.';
    } elseif (!passtLaenge($passwort, 10, 72)) {
        $fehler[] = 'Gib ein gültiges Passwort mit mindestens 10 Zeichen ein.';
    }
    if ($passwort !== $passwortBestaetigung) {
        $fehler[] = 'Die beiden Passwörter stimmen nicht überein.';
    }

    if ($fehler === []) {
        try {
            abfrage($pdo, 'INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)',
                [$name, $email, password_hash($passwort, PASSWORD_DEFAULT)]);
            setzeMeldung('Dein Konto wurde erstellt. Du kannst dich jetzt anmelden.');
            weiterleiten('anmelden.php');
        } catch (PDOException $fehlerBeimSpeichern) {
            // Der Eindeutigkeitscheck in SQLite gilt auch bei gleichzeitiger Registrierung.
            if ($fehlerBeimSpeichern->getCode() !== '23000') {
                throw $fehlerBeimSpeichern;
            }
            $fehler[] = 'Dieser Benutzername oder diese E-Mail-Adresse wird bereits verwendet.';
        }
    }

    http_response_code(422);
}

zeigeKopf('Registrierung', $mitglied);
?>
<div class="rahmen unterseite">
    <section class="konto" aria-labelledby="kontotitel">
        <h1 id="kontotitel">Konto erstellen</h1>
        <p class="leise">Erstelle ein Konto, um eigene Themen und Beiträge zu verfassen.</p>
        <?php zeigeFormularfehler($fehler); ?>

        <form action="registrieren.php" method="post">
            <?= csrfFeld() ?>
            <div class="feld">
                <label for="benutzername">Benutzername</label>
                <input id="benutzername" name="benutzername" type="text" autocomplete="username"
                    value="<?= e($name) ?>" minlength="3" maxlength="24" pattern="[A-Za-z0-9._\-]{3,24}"
                    title="3 bis 24 Zeichen aus A–Z, Zahlen, Punkt, Unterstrich oder Bindestrich"
                    aria-describedby="name-hinweis" required>
                <small id="name-hinweis" class="leise">3–24 Zeichen. Buchstaben A–Z, Zahlen, Punkt, Unterstrich oder Bindestrich.</small>
            </div>
            <div class="feld">
                <label for="email">E-Mail-Adresse</label>
                <input id="email" name="email" type="email" autocomplete="email" value="<?= e($email) ?>" maxlength="254" required>
            </div>
            <div class="feld">
                <label for="passwort">Passwort</label>
                <input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="10"
                    maxlength="72" aria-describedby="passwort-hinweis" required>
                <small id="passwort-hinweis" class="leise">Verwende mindestens 10 Zeichen.</small>
            </div>
            <div class="feld">
                <label for="passwort-bestaetigen">Passwort bestätigen</label>
                <input id="passwort-bestaetigen" name="passwort_bestaetigen" type="password"
                    autocomplete="new-password" maxlength="72" required>
            </div>
            <button class="knopf knopf-primaer" type="submit">Registrieren</button>
        </form>
        <p class="konto-wechsel">Schon ein Konto? <a class="textlink" href="anmelden.php">Zur Anmeldung</a></p>
    </section>
</div>
<?php zeigeFuss();
