-- Die Kategorie-IDs und damit die Verweise auf ältere Daten bleiben bei der Umstellung nutzbar.
CREATE TABLE categories_neu (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE,
    description TEXT NOT NULL,
    icon TEXT NOT NULL CHECK (icon IN ('nintendo', 'playstation', 'xbox', 'pc', 'retro'))
);
INSERT INTO categories_neu (id, name, description, icon)
    SELECT id, name, description, 'retro' FROM categories;
DROP TABLE categories;
ALTER TABLE categories_neu RENAME TO categories;

-- Die drei bisherigen Retro-Bereiche werden im Bereich Retro-Gaming zusammengeführt.
UPDATE categories
SET name = 'Retro-Gaming', description = 'Klassiker, Retro-Konsolen und Arcade'
WHERE name = 'Retro-Konsolen';

UPDATE topics
SET category_id = (SELECT id FROM categories WHERE name = 'Retro-Gaming')
WHERE category_id IN (SELECT id FROM categories WHERE name IN ('Arcade', 'Klassische PC-Spiele'));

-- Die neuen Bereiche erhalten neue IDs, bevor alte Kategorien entfallen.
INSERT INTO categories (name, description, icon) VALUES
    ('Nintendo', 'Switch, Handhelds und Nintendo-Spiele', 'nintendo'),
    ('PlayStation', 'PS5, Spiele und Trophäen', 'playstation'),
    ('Xbox', 'Konsolen, Game Pass und Multiplayer', 'xbox'),
    ('PC', 'PC-Spiele, Technik und Einstellungen', 'pc');

DELETE FROM categories WHERE name IN ('Arcade', 'Klassische PC-Spiele');

ALTER TABLE posts ADD COLUMN reply_to_id INTEGER REFERENCES posts(id) ON DELETE SET NULL;
CREATE INDEX posts_reply ON posts(reply_to_id);
