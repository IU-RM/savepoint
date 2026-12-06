<?php
declare(strict_types=1);

require __DIR__ . '/app/start.php';
require __DIR__ . '/app/forum-daten.php';

$mitglied = verlangeMitglied($mitglied);
if (istPost()) {
    pruefePost();
}

$typ = eingabe($_GET, 'typ');
$id = positiveId($_GET, 'id');

if ($typ === 'thema') {
    $thema = holeThema($pdo, $id);
    verlangeBearbeitungsrecht($mitglied, (int) $thema['user_id']);
    $titel = 'Thema löschen';
    $hinweis = 'Wenn du dieses Thema löschst, werden auch alle Antworten darauf dauerhaft gelöscht.';
    $zurueck = pfad('thema.php', ['id' => $id]);
    $ziel = pfad('forum.php', ['kategorie' => $thema['category_id']]);
    if (istPost()) {
        abfrage($pdo, 'DELETE FROM topics WHERE id = ?', [$id]);
        setzeMeldung('Das Thema wurde gelöscht.');
        weiterleiten($ziel);
    }
} elseif ($typ === 'beitrag') {
    $beitrag = holeBeitrag($pdo, $id);
    verlangeBearbeitungsrecht($mitglied, (int) $beitrag['user_id']);
    $thema = holeThema($pdo, (int) $beitrag['topic_id']);
    $titel = 'Beitrag löschen';
    $hinweis = 'Möchtest du diesen Beitrag dauerhaft löschen?';
    $zurueck = pfad('thema.php', ['id' => $thema['id']]) . '#beitrag-' . $id;
    if (istPost()) {
        abfrage($pdo, 'DELETE FROM posts WHERE id = ?', [$id]);
        setzeMeldung('Der Beitrag wurde gelöscht.');
        weiterleiten(pfad('thema.php', ['id' => $thema['id']]));
    }
} else {
    fehlerSeite(400, 'Ungültige Adresse', 'Wähle ein Thema oder einen Beitrag aus.');
}

zeigeKopf($titel, $mitglied);
?>
<div class="rahmen unterseite schmal">
    <div class="seitenkopf">
        <h1><?= e($titel) ?></h1>
        <p class="einleitung"><?= e($thema['title']) ?></p>
    </div>
    <?php if ($typ === 'beitrag'): ?>
        <article class="antwort">
            <h2>Ausgewählter Beitrag</h2>
            <p class="beitrag-text abstand"><?= e($beitrag['body']) ?></p>
        </article>
    <?php endif; ?>
    <p class="hinweis"><?= e($hinweis) ?></p>
    <form class="aktionen abstand" action="<?= e(pfad('loeschen.php', ['typ' => $typ, 'id' => $id])) ?>" method="post">
        <?= csrfFeld() ?>
        <button type="submit" class="knopf knopf-loeschen">Endgültig löschen</button>
        <a class="knopf" href="<?= e($zurueck) ?>">Abbrechen</a>
    </form>
</div>
<?php zeigeFuss();
