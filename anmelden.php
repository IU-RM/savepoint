<?php
declare(strict_types=1);

require __DIR__ . '/app/start.php';

if ($mitglied !== null) {
    weiterleiten('forum.php');
}

$fehler = [];
$email = '';
if (istPost()) {
    pruefePost();
    $email = strtolower(trim(eingabe($_POST, 'email')));
    $passwort = eingabe($_POST, 'passwort');

    if (strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($passwort) <= 72) {
        $konto = abfrage($pdo, 'SELECT id, password_hash FROM users WHERE email = ?', [$email])->fetch();
        if ($konto !== false && password_verify($passwort, $konto['password_hash'])) {
            // Die alte Sitzungs-ID und der bisherige Formularschutz gelten nach dem Login nicht mehr.
            if (!session_regenerate_id(true)) {
                throw new RuntimeException('Die Sitzungs-ID konnte nicht erneuert werden.');
            }
            $_SESSION = ['user_id' => (int) $konto['id']];
            setzeMeldung('Du bist jetzt angemeldet.');
            weiterleiten('forum.php');
        }
    }

    $fehler[] = 'Die E-Mail-Adresse oder das Passwort stimmt nicht.';
    http_response_code(422);
}

zeigeKopf('Anmeldung', $mitglied);
?>
<div class="rahmen unterseite">
    <section class="konto" aria-labelledby="kontotitel">
        <h1 id="kontotitel">Anmelden</h1>
        <p class="leise">Melde dich mit deinem Savepoint-Konto an.</p>
        <?php zeigeFormularfehler($fehler); ?>

        <form action="anmelden.php" method="post">
            <?= csrfFeld() ?>
            <div class="feld">
                <label for="email">E-Mail-Adresse</label>
                <input id="email" name="email" type="email" autocomplete="username" value="<?= e($email) ?>" maxlength="254" required>
            </div>
            <div class="feld">
                <label for="passwort">Passwort</label>
                <input id="passwort" name="passwort" type="password" autocomplete="current-password" maxlength="72" required>
            </div>
            <button class="knopf knopf-primaer" type="submit">Anmelden</button>
        </form>
        <p class="konto-wechsel">Neu bei Savepoint? <a class="textlink" href="registrieren.php">Zur Registrierung</a></p>
    </section>
</div>
<?php zeigeFuss();
