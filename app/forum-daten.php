<?php
declare(strict_types=1);

function holeKategorien(PDO $pdo): array
{
    return abfrage($pdo, "
        SELECT c.*, (SELECT COUNT(*) FROM topics t WHERE t.category_id = c.id) AS anzahl
        FROM categories c
        ORDER BY CASE c.icon
            WHEN 'nintendo' THEN 1 WHEN 'playstation' THEN 2 WHEN 'xbox' THEN 3
            WHEN 'pc' THEN 4 WHEN 'retro' THEN 5
        END, c.id
    ")->fetchAll();
}

function holeKategorie(PDO $pdo, int $id): array
{
    $kategorie = abfrage($pdo, 'SELECT * FROM categories WHERE id = ?', [$id])->fetch();
    if ($kategorie === false) {
        fehlerSeite(404, 'Kategorie nicht gefunden', 'Die angeforderte Kategorie existiert nicht.');
    }
    return $kategorie;
}

function holeThemen(PDO $pdo, ?int $kategorieId = null): array
{
    // Die letzte Aktivität ist der Themenstart oder die jeweils jüngste Antwort.
    $sql = '
        SELECT t.id, t.title, u.username, c.name AS kategorie, c.icon,
            (SELECT COUNT(*) FROM posts p WHERE p.topic_id = t.id) AS antworten,
            COALESCE((SELECT MAX(p.created_at) FROM posts p WHERE p.topic_id = t.id), t.created_at) AS aktivitaet
        FROM topics t
        JOIN users u ON u.id = t.user_id
        JOIN categories c ON c.id = t.category_id
    ';
    $sortieren = ' ORDER BY aktivitaet DESC, t.id DESC';

    if ($kategorieId === null) {
        return abfrage($pdo, $sql . $sortieren . ' LIMIT 8')->fetchAll();
    }
    return abfrage($pdo, $sql . ' WHERE c.id = ?' . $sortieren, [$kategorieId])->fetchAll();
}

function holeThema(PDO $pdo, int $id): array
{
    $thema = abfrage($pdo, '
        SELECT t.*, u.username, c.name AS kategorie
        FROM topics t
        JOIN users u ON u.id = t.user_id
        JOIN categories c ON c.id = t.category_id
        WHERE t.id = ?
    ', [$id])->fetch();

    if ($thema === false) {
        fehlerSeite(404, 'Thema nicht gefunden', 'Das Thema existiert nicht oder wurde gelöscht.');
    }
    return $thema;
}

function holeBeitraege(PDO $pdo, int $themaId): array
{
    return abfrage($pdo, '
        SELECT p.*, u.username, autor.username AS antwort_auf_name, ziel.body AS antwort_auf_text
        FROM posts p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN posts ziel ON ziel.id = p.reply_to_id
        LEFT JOIN users autor ON autor.id = ziel.user_id
        WHERE p.topic_id = ?
        ORDER BY p.id
    ', [$themaId])->fetchAll();
}

function holeBeitrag(PDO $pdo, int $id): array
{
    $beitrag = abfrage($pdo, 'SELECT * FROM posts WHERE id = ?', [$id])->fetch();
    if ($beitrag === false) {
        fehlerSeite(404, 'Beitrag nicht gefunden', 'Der Beitrag existiert nicht oder wurde gelöscht.');
    }
    return $beitrag;
}
