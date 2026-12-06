<?php
declare(strict_types=1);

function e(string|int|null $wert): string
{
    // Sonderzeichen werden für HTML maskiert, damit Texte als Text angezeigt werden.
    return htmlspecialchars((string) $wert, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pfad(string $datei, array $werte = []): string
{
    if ($werte === []) {
        return $datei;
    }
    return $datei . '?' . http_build_query($werte);
}

function weiterleiten(string $ziel): void
{
    // Nach einem POST lädt der Browser das Ziel mit GET. Neuladen sendet den POST nicht erneut.
    header('Location: ' . $ziel, true, 303);
    exit;
}

function eingabe(array $quelle, string $feld): string
{
    $wert = $quelle[$feld] ?? '';
    return is_string($wert) ? $wert : '';
}

function positiveId(array $quelle, string $feld): int
{
    $id = filter_var(eingabe($quelle, $feld), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        fehlerSeite(400, 'Ungültige Adresse', 'Überprüfe den Link und versuche es erneut.');
    }
    return $id;
}

function passtLaenge(string $text, int $min, int $max): bool
{
    // Im UTF-8-Text kann ein Zeichen aus mehreren Bytes bestehen.
    if (str_contains($text, "\0") || strlen($text) > 4 * $max) {
        return false;
    }
    $anzahl = preg_match_all('/./us', $text);
    return $anzahl !== false && $anzahl >= $min && $anzahl <= $max;
}

function istPost(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function csrfFeld(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function pruefePost(): void
{
    if (!istPost()) {
        header('Allow: POST');
        fehlerSeite(405, 'Nicht verfügbar', 'Verwende das Formular, um diese Aktion auszuführen.');
    }

    $token = $_SESSION['csrf'] ?? '';
    if ($token === '' || !hash_equals($token, eingabe($_POST, 'csrf'))) {
        fehlerSeite(403, 'Formular abgelaufen', 'Öffne die Seite erneut und sende das Formular noch einmal.');
    }
}

function verlangeMitglied(?array $mitglied): array
{
    if ($mitglied === null) {
        fehlerSeite(403, 'Anmeldung erforderlich', 'Melde dich an, um diese Aktion auszuführen.');
    }
    return $mitglied;
}

function darfAendern(?array $mitglied, int $autorId): bool
{
    return $mitglied !== null && ($mitglied['role'] === 'admin' || (int) $mitglied['id'] === $autorId);
}

function verlangeBearbeitungsrecht(?array $mitglied, int $autorId): void
{
    verlangeMitglied($mitglied);
    if (!darfAendern($mitglied, $autorId)) {
        fehlerSeite(403, 'Kein Bearbeitungsrecht', 'Als Mitglied kannst du nur eigene Inhalte bearbeiten oder löschen.');
    }
}

function setzeMeldung(string $meldung): void
{
    $_SESSION['meldung'] = $meldung;
}

function datumsanzeige(string $wert, string $format = 'd.m.Y · H:i'): string
{
    // SQLite speichert UTC. Für die Forenansicht wird die Zeit nach Berlin umgerechnet.
    $datum = new DateTimeImmutable($wert, new DateTimeZone('UTC'));
    return $datum->setTimezone(new DateTimeZone('Europe/Berlin'))->format($format);
}
