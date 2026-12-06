<?php
declare(strict_types=1);

require __DIR__ . '/app/start.php';
require __DIR__ . '/app/forum-daten.php';

$kategorie = null;
if (array_key_exists('kategorie', $_GET)) {
    $kategorie = holeKategorie($pdo, positiveId($_GET, 'kategorie'));
}

if ($kategorie === null) {
    $kategorien = holeKategorien($pdo);
    $themen = holeThemen($pdo);
    zeigeKopf('Forum', $mitglied);
    ?>
    <div class="rahmen">
        <div class="einstieg">
            <h1>Willkommen am Savepoint</h1>
            <p>Dein Treffpunkt zwischen zwei Spielrunden. Hier am Leuchtfeuer kannst du Fragen stellen, Tipps teilen und über neue Spiele oder Retro-Klassiker diskutieren.</p>
            <?php if ($mitglied === null): ?>
                <?php zeigeGasthinweis('eigene Themen zu starten und zu antworten'); ?>
            <?php endif; ?>
        </div>
        <section class="abschnitt" aria-labelledby="bereiche">
            <div class="abschnitt-kopf"><h2 id="bereiche">Forenbereiche</h2></div>
            <?php zeigeKategorien($kategorien); ?>
        </section>
        <section class="abschnitt" aria-labelledby="aktuell">
            <div class="abschnitt-kopf"><h2 id="aktuell">Aktuelle Diskussionen</h2></div>
            <?php zeigeThemen($themen); ?>
        </section>
    </div>
    <?php
} else {
    $themen = holeThemen($pdo, (int) $kategorie['id']);
    zeigeKopf($kategorie['name'], $mitglied);
    ?>
    <div class="rahmen unterseite">
        <nav class="pfad" aria-label="Aktueller Pfad">
            <a href="index.php">Forum</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($kategorie['name']) ?></span>
        </nav>
        <div class="seitenkopf">
            <div class="kategorie-kopf">
                <?php zeigeSymbol($kategorie['icon']); ?>
                <h1><?= e($kategorie['name']) ?></h1>
            </div>
            <p><?= e($kategorie['description']) ?></p>
            <?php if ($mitglied === null): ?>
                <?php zeigeGasthinweis('ein Thema zu starten oder zu antworten'); ?>
            <?php endif; ?>
        </div>
        <section class="abschnitt" aria-labelledby="themen">
            <div class="abschnitt-kopf">
                <h2 id="themen">Themen</h2>
                <?php if ($mitglied !== null): ?>
                    <a class="knopf knopf-primaer" href="<?= e(pfad('thema-bearbeiten.php', ['kategorie' => $kategorie['id']])) ?>">Neues Thema</a>
                <?php endif; ?>
            </div>
            <?php zeigeThemen($themen, false); ?>
        </section>
    </div>
    <?php
}
zeigeFuss();
