<?php
declare(strict_types=1);

require __DIR__ . '/app/start.php';
require __DIR__ . '/app/forum-daten.php';

if (istPost()) {
    verlangeMitglied($mitglied);
    pruefePost();
}

$themaId = positiveId($_GET, 'id');
$thema = holeThema($pdo, $themaId);
$themaLink = pfad('thema.php', ['id' => $themaId]);
$kategorieLink = pfad('forum.php', ['kategorie' => $thema['category_id']]);

$antwortZiel = null;
$formularLink = $themaLink;
if ($mitglied !== null && array_key_exists('antwort_auf', $_GET)) {
    $zielId = positiveId($_GET, 'antwort_auf');
    // Ein Antwortverweis darf nur auf einen Beitrag im selben Thema zeigen.
    $antwortZiel = abfrage($pdo, '
        SELECT p.id, p.body, u.username
        FROM posts p JOIN users u ON u.id = p.user_id
        WHERE p.id = ? AND p.topic_id = ?
    ', [$zielId, $themaId])->fetch();
    if ($antwortZiel === false) {
        fehlerSeite(404, 'Antwortziel nicht gefunden', 'Der ausgewählte Beitrag wurde gelöscht oder gehört zu einem anderen Thema.');
    }
    $formularLink = pfad('thema.php', ['id' => $themaId, 'antwort_auf' => $zielId]);
}

$fehler = [];
$inhalt = '';
if (istPost()) {
    $inhalt = trim(eingabe($_POST, 'inhalt'));
    if (!passtLaenge($inhalt, 1, 5000)) {
        $fehler[] = 'Deine Antwort braucht 1 bis 5.000 Zeichen.';
        http_response_code(422);
    } else {
        $zielId = $antwortZiel['id'] ?? null;
        // SQLite prüft das Antwortziel beim Speichern erneut über den Fremdschlüssel.
        try {
            abfrage($pdo, 'INSERT INTO posts (topic_id, user_id, reply_to_id, was_reply, body) VALUES (?, ?, ?, ?, ?)',
                [$themaId, $mitglied['id'], $zielId, $zielId === null ? 0 : 1, $inhalt]);
        } catch (PDOException $fehlerBeimSpeichern) {
            // Ein Thema oder Beitrag kann zwischen dem Laden und dem Absenden gelöscht werden.
            holeThema($pdo, $themaId);
            if ($zielId !== null) {
                holeBeitrag($pdo, (int) $zielId);
            }
            throw $fehlerBeimSpeichern;
        }
        $beitragId = (int) $pdo->lastInsertId();
        setzeMeldung('Deine Antwort wurde gespeichert.');
        weiterleiten($themaLink . '#beitrag-' . $beitragId);
    }
}
$beitraege = holeBeitraege($pdo, $themaId);

zeigeKopf($thema['title'], $mitglied);
?>
<div class="rahmen unterseite schmal">
    <nav class="pfad" aria-label="Aktueller Pfad">
        <a href="index.php">Forum</a><span aria-hidden="true">/</span>
        <a href="<?= e($kategorieLink) ?>"><?= e($thema['kategorie']) ?></a><span aria-hidden="true">/</span>
        <span aria-current="page">Thema</span>
    </nav>
    <div class="seitenkopf">
        <h1 class="thread-titel"><?= e($thema['title']) ?></h1>
        <p class="meta"><?= e($thema['kategorie']) ?> · <?= e(antwortzahl(count($beitraege))) ?></p>
    </div>

    <article class="startbeitrag" aria-labelledby="startbeitrag">
        <h2 id="startbeitrag">Startbeitrag</h2>
        <?php zeigeBeitragskopf($thema); ?>
        <p class="beitrag-text"><?= e($thema['body']) ?></p>
        <?php if ($mitglied !== null): ?>
            <div class="inhaltsaktionen">
                <a class="textlink" href="<?= e($themaLink) ?>#antworttext">Antworten</a>
                <?php if (darfAendern($mitglied, (int) $thema['user_id'])): ?>
                    <a class="textlink" href="<?= e(pfad('thema-bearbeiten.php', ['id' => $themaId])) ?>">Thema bearbeiten</a>
                    <a class="textlink loeschlink" href="<?= e(pfad('loeschen.php', ['typ' => 'thema', 'id' => $themaId])) ?>">Thema löschen</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </article>

    <section class="antworten" aria-labelledby="antworten">
        <h2 id="antworten">Antworten <span class="meta">(<?= e(count($beitraege)) ?>)</span></h2>
        <?php if ($beitraege === []): ?>
            <p class="meta">Für dieses Thema gibt es noch keine Antworten.</p>
        <?php endif; ?>
        <div class="antworten-liste">
        <?php foreach ($beitraege as $beitrag): ?>
            <?php $beitragId = (int) $beitrag['id']; ?>
            <article class="antwort" id="beitrag-<?= e($beitragId) ?>">
                <?php zeigeBeitragskopf($beitrag); ?>
                <?php if ($beitrag['antwort_auf_text'] !== null): ?>
                    <?php zeigeAntwortVorschau($beitrag['antwort_auf_name'], $beitrag['antwort_auf_text']); ?>
                <?php elseif ((int) $beitrag['was_reply'] === 1): ?>
                    <p class="bezug bezug-geloescht">Bezugsbeitrag gelöscht</p>
                <?php endif; ?>
                <p class="beitrag-text"><?= e($beitrag['body']) ?></p>
                <?php if ($mitglied !== null): ?>
                    <div class="inhaltsaktionen">
                        <a class="textlink" href="<?= e(pfad('thema.php', ['id' => $themaId, 'antwort_auf' => $beitragId])) ?>#antwortformular">Antworten</a>
                        <?php if (darfAendern($mitglied, (int) $beitrag['user_id'])): ?>
                            <a class="textlink" href="<?= e(pfad('beitrag-bearbeiten.php', ['id' => $beitragId])) ?>">Beitrag bearbeiten</a>
                            <a class="textlink loeschlink" href="<?= e(pfad('loeschen.php', ['typ' => 'beitrag', 'id' => $beitragId])) ?>">Beitrag löschen</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
    </section>

    <?php if ($mitglied !== null): ?>
        <section class="antwortformular" id="antwortformular" tabindex="-1" aria-labelledby="antworttitel">
            <h2 id="antworttitel">Antwort verfassen</h2>
            <?php if ($antwortZiel !== null): ?>
                <?php zeigeAntwortVorschau($antwortZiel['username'], $antwortZiel['body']); ?>
                <p class="bezug-entfernen"><a class="textlink" href="<?= e($themaLink) ?>#antwortformular">Bezug entfernen</a></p>
            <?php endif; ?>
            <?php zeigeFormularfehler($fehler); ?>
            <form class="editor" method="post" action="<?= e($formularLink) ?>#antwortformular">
                <?= csrfFeld() ?>
                <div class="feld">
                    <label for="antworttext">Deine Antwort</label>
                    <textarea id="antworttext" name="inhalt" rows="5" maxlength="5000" required><?= e($inhalt) ?></textarea>
                </div>
                <div class="aktionen"><button type="submit" class="knopf knopf-primaer">Antwort senden</button></div>
            </form>
        </section>
    <?php else: ?>
        <?php zeigeGasthinweis('mitzudiskutieren'); ?>
    <?php endif; ?>
</div>
<?php zeigeFuss();
