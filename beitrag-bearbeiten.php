<?php
declare(strict_types=1);

require __DIR__ . '/app/start.php';
require __DIR__ . '/app/forum-daten.php';

$mitglied = verlangeMitglied($mitglied);
if (istPost()) {
    pruefePost();
}

// Alte Links zum Antwortformular führen zum Formular im Thema.
if (!array_key_exists('id', $_GET)) {
    $themaId = positiveId($_GET, 'thema');
    holeThema($pdo, $themaId);
    header('Location: ' . pfad('thema.php', ['id' => $themaId]) . '#antwortformular', true, istPost() ? 307 : 303);
    exit;
}

$beitragId = positiveId($_GET, 'id');
$beitrag = holeBeitrag($pdo, $beitragId);
verlangeBearbeitungsrecht($mitglied, (int) $beitrag['user_id']);

$thema = holeThema($pdo, (int) $beitrag['topic_id']);
$formularLink = pfad('beitrag-bearbeiten.php', ['id' => $beitragId]);
$zurueck = pfad('thema.php', ['id' => $thema['id']]) . '#beitrag-' . $beitragId;
$fehler = [];
$inhalt = $beitrag['body'];

if (istPost()) {
    $inhalt = str_replace("\r\n", "\n", trim(eingabe($_POST, 'inhalt')));
    if (!passtLaenge($inhalt, 1, 5000)) {
        $fehler[] = 'Dein Beitrag braucht 1 bis 5.000 Zeichen.';
        http_response_code(422);
    } else {
        $moderiertAm = (int) $mitglied['id'] !== (int) $beitrag['user_id'] ? gmdate('Y-m-d H:i:s') : null;
        // Unterschiedliche Zeilenumbrüche allein lösen keinen Bearbeitungsvermerk aus.
        $aenderung = abfrage($pdo, '
            UPDATE posts SET body = :inhalt, updated_at = CURRENT_TIMESTAMP,
                moderated_at = COALESCE(:moderiert_am, moderated_at)
            WHERE id = :id AND REPLACE(body, char(13) || char(10), char(10)) IS NOT :inhalt
        ', ['inhalt' => $inhalt, 'moderiert_am' => $moderiertAm, 'id' => $beitragId]);
        setzeMeldung($aenderung->rowCount() > 0 ? 'Der Beitrag wurde gespeichert.' : 'Es wurde nichts geändert.');
        weiterleiten($zurueck);
    }
}

zeigeKopf('Beitrag bearbeiten', $mitglied);
?>
<div class="rahmen unterseite schmal">
    <div class="seitenkopf">
        <a class="textlink" href="<?= e($zurueck) ?>">Zum Thema</a>
        <h1>Beitrag bearbeiten</h1>
        <p><?= e($thema['title']) ?></p>
    </div>
    <?php zeigeFormularfehler($fehler); ?>

    <form class="editor" action="<?= e($formularLink) ?>" method="post">
        <?= csrfFeld() ?>
        <div class="feld">
            <label for="beitragstext">Beitrag</label>
            <textarea id="beitragstext" name="inhalt" rows="8" maxlength="5000" required><?= e($inhalt) ?></textarea>
        </div>
        <div class="aktionen">
            <button type="submit" class="knopf knopf-primaer">Änderungen speichern</button>
            <a class="knopf" href="<?= e($zurueck) ?>">Abbrechen</a>
        </div>
    </form>
</div>
<?php zeigeFuss();
