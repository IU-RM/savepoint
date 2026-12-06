<?php
declare(strict_types=1);

function zeigeKopf(string $titel, ?array $mitglied): void
{
    ?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Savepoint ist ein Forum für Spiele auf Nintendo, PlayStation, Xbox, PC und Retro-Konsolen.">
    <title>Savepoint – <?= e($titel) ?></title>
    <link rel="icon" href="assets/lagerfeuer.png">
    <link rel="stylesheet" href="assets/stil.css">
</head>
<body>
    <a class="sprung" href="#inhalt">Zum Inhalt springen</a>
    <header class="kopf">
        <nav class="rahmen kopf-innen" aria-label="Hauptnavigation">
            <?php zeigeMarke(); ?>
            <div class="konto-nav">
                <?php if ($mitglied === null): ?>
                    <a class="knopf" href="anmelden.php">Anmelden</a>
                    <a class="knopf knopf-primaer" href="registrieren.php">Registrieren</a>
                <?php else: ?>
                    <span class="kontoname meta"><?= e($mitglied['username']) ?><?= $mitglied['role'] === 'admin' ? ' · Admin' : '' ?></span>
                    <form action="abmelden.php" method="post">
                        <?= csrfFeld() ?>
                        <button class="knopf" type="submit">Abmelden</button>
                    </form>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    <main id="inhalt" tabindex="-1">
        <?php if (isset($_SESSION['meldung'])): ?>
            <div class="rahmen"><p class="hinweis erfolg" role="status"><?= e($_SESSION['meldung']) ?></p></div>
            <?php unset($_SESSION['meldung']); ?>
        <?php endif; ?>
    <?php
}

function zeigeMarke(): void
{
    ?>
    <a class="marke" href="index.php">
        <img src="assets/lagerfeuer.png" width="40" height="40" alt="">
        <span>Savepoint</span>
    </a>
    <?php
}

function zeigeFuss(): void
{
    ?>
    </main>
    <footer class="fuss">
        <div class="rahmen fuss-innen">
            <?php zeigeMarke(); ?>
        </div>
    </footer>
</body>
</html>
    <?php
}

function fehlerSeite(int $status, string $titel, string $hinweis): void
{
    http_response_code($status);
    zeigeKopf($titel, null);
    ?>
        <div class="rahmen unterseite">
            <h1><?= e($titel) ?></h1>
            <p class="hinweis"><?= e($hinweis) ?></p>
            <p class="abstand"><a class="textlink" href="index.php">Zum Forum</a></p>
        </div>
    <?php
    zeigeFuss();
    exit;
}

function zeigeFormularfehler(array $fehler): void
{
    if ($fehler === []) {
        return;
    }
    ?>
    <ul class="hinweis formularfehler" role="alert">
        <?php foreach ($fehler as $meldung): ?>
            <li><?= e($meldung) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php
}

function antwortzahl(int $zahl): string
{
    return $zahl . ($zahl === 1 ? ' Antwort' : ' Antworten');
}

function zeigeGasthinweis(string $aktion): void
{
    ?>
    <aside class="hinweis gast-hinweis" aria-label="Teilnahme am Forum">
        Als Gast kannst du mitlesen.
        <a class="textlink" href="anmelden.php">Anmelden</a>
        oder <a class="textlink" href="registrieren.php">registrieren</a>, um <?= e($aktion) ?>.
    </aside>
    <?php
}

function zeigeAntwortVorschau(string $name, string $text): void
{
    // Der Auszug wird aus dem aktuellen Beitrag erzeugt und nicht als Kopie gespeichert.
    $auszug = preg_replace('/\s+/u', ' ', trim($text)) ?? $text;
    if (preg_match('/\A(.{160})./us', $auszug, $teile) === 1) {
        $auszug = rtrim($teile[1]) . '…';
    }
    ?>
    <blockquote class="bezug">
        <p class="bezug-titel">Antwort auf <?= e($name) ?></p>
        <p><?= e($auszug) ?></p>
    </blockquote>
    <?php
}

function zeigeSymbol(string $symbol): void
{
    ?>
    <span class="symbol <?= e($symbol) ?>">
        <img src="assets/<?= e($symbol) ?>.png" width="26" height="26" alt="">
    </span>
    <?php
}

function zeigeKategorien(array $kategorien): void
{
    ?>
    <div class="kategorien">
        <?php foreach ($kategorien as $kategorie): ?>
            <a class="kategorie <?= e($kategorie['icon']) ?>" href="<?= e(pfad('forum.php', ['kategorie' => $kategorie['id']])) ?>">
                <?php zeigeSymbol($kategorie['icon']); ?>
                <h3><?= e($kategorie['name']) ?></h3>
                <p class="meta"><?= e($kategorie['description']) ?></p>
                <span class="meta"><?= e($kategorie['anzahl']) ?> <?= (int) $kategorie['anzahl'] === 1 ? 'Thema' : 'Themen' ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
}

function zeigeThemen(array $themen, bool $mitKategorie = true): void
{
    if ($themen === []) {
        echo '<p class="hinweis">Hier gibt es noch keine Themen.</p>';
        return;
    }
    ?>
    <div class="themen">
        <div class="themen-kopf" aria-hidden="true">
            <span>Thema</span><span>Antworten</span><span>Letzte Aktivität</span>
        </div>
        <ul class="themen-liste">
        <?php foreach ($themen as $thema): ?>
            <?php $anzahl = (int) $thema['antworten']; ?>
            <li>
                <a class="themen-zeile" href="<?= e(pfad('thema.php', ['id' => $thema['id']])) ?>">
                    <span class="thema-haupt">
                        <?php zeigeSymbol($thema['icon']); ?>
                        <span class="thema-uebersicht">
                            <span class="thema-titel"><?= e($thema['title']) ?></span>
                            <span class="meta"><?= $mitKategorie ? e($thema['kategorie']) . ' · ' : '' ?><?= e($thema['username']) ?></span>
                        </span>
                    </span>
                    <span class="thema-antworten"><?= e($anzahl) ?><span class="mobil"> <?= $anzahl === 1 ? 'Antwort' : 'Antworten' ?></span></span>
                    <time datetime="<?= e(str_replace(' ', 'T', $thema['aktivitaet'])) ?>Z"><?= e(datumsanzeige($thema['aktivitaet'], 'd.m.')) ?></time>
                </a>
            </li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

function zeigeBeitragskopf(array $beitrag): void
{
    ?>
    <header class="beitragskopf">
        <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($beitrag['username'], 0, 2))) ?></span>
        <div>
            <p class="nutzer"><?= e($beitrag['username']) ?></p>
            <p class="meta"><?= e(datumsanzeige($beitrag['created_at'])) ?><?= $beitrag['updated_at'] !== null ? ' · Bearbeitet' : '' ?></p>
            <?php if ($beitrag['moderated_at'] !== null): ?>
                <p class="moderation">Vom Admin moderiert · <?= e(datumsanzeige($beitrag['moderated_at'])) ?></p>
            <?php endif; ?>
        </div>
    </header>
    <?php
}
