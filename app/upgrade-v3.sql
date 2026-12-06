-- Bereits vorhandene Bezüge markieren. Schon entfernte Bezüge bleiben unbekannt.
ALTER TABLE posts ADD COLUMN was_reply INTEGER NOT NULL DEFAULT 0 CHECK (was_reply IN (0, 1));
UPDATE posts SET was_reply = 1 WHERE reply_to_id IS NOT NULL;

-- Der Zeitpunkt gehört zu einer Bearbeitung durch den Admin an fremdem Inhalt.
ALTER TABLE topics ADD COLUMN moderated_at TEXT;
ALTER TABLE posts ADD COLUMN moderated_at TEXT;
