<?php
declare(strict_types=1);

require __DIR__ . '/app/start.php';
require __DIR__ . '/app/forum-daten.php';

$mitglied = verlangeMitglied($mitglied);
if (istPost()) {
    pruefePost();
}

$thema = null;
if (array_key_exists('id', $_GET)) {
    $thema = holeThema($pdo, positiveId($_GET, 'id'));
    verlangeBearbeitungsrecht($mitglied, (int) $thema['user_id']);
    $kategorie = holeKategorie($pdo, (int) $thema['category_id']);
    $formularLink = pfad('thema-bearbeiten.php', ['id' => $thema['id']]);
    $zurueck = pfad('thema.php', ['id' => $thema['id']]);
    $seitentitel = 'Thema bearbeiten';
} else {
    $kategorie = holeKategorie($pdo, positiveId($_GET, 'kategorie'));
    $formularLink = pfad('thema-bearbeiten.php', ['kategorie' => $kategorie['id']]);
    $zurueck = pfad('forum.php', ['kategorie' => $kategorie['id']]);
    $seitentitel = 'Neues Thema';
}

$fehler = [];
$titel = $thema['title'] ?? '';
$inhalt = $thema['body'] ?? '';
if (istPost()) {
    $titel = trim(eingabe($_POST, 'titel'));
    $inhalt = str_replace("\r\n", "\n", trim(eingabe($_POST, 'inhalt')));

    if (!passtLaenge($titel, 1, 120)) {
        $fehler[] = 'Der Titel braucht 1 bis 120 Zeichen.';
    }
    if (!passtLaenge($inhalt, 1, 5000)) {
        $fehler[] = 'Der Themenstart braucht 1 bis 5.000 Zeichen.';
    }

    if ($fehler === []) {
        if ($thema === null) {
            abfrage($pdo, 'INSERT INTO topics (category_id, user_id, title, body) VALUES (?, ?, ?, ?)',
                [$kategorie['id'], $mitglied['id'], $titel, $inhalt]);
            $themaId = (int) $pdo->lastInsertId();
            setzeMeldung('Dein Thema wurde erstellt.');
        } else {
            $themaId = (int) $thema['id'];
            // Nur die Bearbeitung fremder Inhalte zählt hier als Moderation.
            $moderiertAm = (int) $mitglied['id'] !== (int) $thema['user_id'] ? gmdate('Y-m-d H:i:s') : null;
            // Bei älteren Texten können Zeilenumbrüche unter Windows als CRLF gespeichert sein.
            $aenderung = abfrage($pdo, '
                UPDATE topics SET title = :titel, body = :inhalt, updated_at = CURRENT_TIMESTAMP,
                    moderated_at = COALESCE(:moderiert_am, moderated_at)
                WHERE id = :id AND (
                    title IS NOT :titel OR REPLACE(body, char(13) || char(10), char(10)) IS NOT :inhalt
                )
            ', ['titel' => $titel, 'inhalt' => $inhalt, 'moderiert_am' => $moderiertAm, 'id' => $themaId]);
            setzeMeldung($aenderung->rowCount() > 0 ? 'Das Thema wurde gespeichert.' : 'Es wurde nichts geändert.');
        }
        weiterleiten(pfad('thema.php', ['id' => $themaId]));
    }

    http_response_code(422);
}

zeigeKopf($seitentitel, $mitglied);
?>
<div class="rahmen unterseite schmal">
    <div class="seitenkopf">
        <a class="textlink" href="<?= e($zurueck) ?>">Zurück</a>
        <h1><?= e($seitentitel) ?></h1>
        <p class="einleitung"><?= e($kategorie['name']) ?></p>
    </div>
    <?php zeigeFormularfehler($fehler); ?>

    <form class="editor" action="<?= e($formularLink) ?>" method="post">
        <?= csrfFeld() ?>
        <div class="feld">
            <label for="titel">Titel</label>
            <input id="titel" name="titel" type="text" maxlength="120" value="<?= e($titel) ?>" required>
        </div>
        <div class="feld">
            <label for="themenstart">Themenstart</label>
            <textarea id="themenstart" name="inhalt" rows="8" maxlength="5000" required><?= e($inhalt) ?></textarea>
        </div>
        <div class="aktionen">
            <button type="submit" class="knopf knopf-primaer"><?= $thema === null ? 'Thema erstellen' : 'Änderungen speichern' ?></button>
            <a class="knopf" href="<?= e($zurueck) ?>">Abbrechen</a>
        </div>
    </form>
</div>
<?php zeigeFuss();
