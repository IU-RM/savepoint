-- Die IDs sind Primärschlüssel. Die Verweise zwischen Tabellen sind Fremdschlüssel.
CREATE TABLE users (
    id INTEGER PRIMARY KEY,
    username TEXT NOT NULL COLLATE NOCASE UNIQUE,
    email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'member' CHECK (role IN ('member', 'admin')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE,
    description TEXT NOT NULL,
    icon TEXT NOT NULL CHECK (icon IN ('nintendo', 'playstation', 'xbox', 'pc', 'retro'))
);

CREATE TABLE topics (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL REFERENCES categories(id),
    user_id INTEGER NOT NULL REFERENCES users(id),
    title TEXT NOT NULL,
    body TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT,
    moderated_at TEXT
);

-- Beim Löschen eines Themas entfernt SQLite auch die dazugehörigen Antworten.
CREATE TABLE posts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    topic_id INTEGER NOT NULL REFERENCES topics(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id),
    reply_to_id INTEGER REFERENCES posts(id) ON DELETE SET NULL,
    was_reply INTEGER NOT NULL DEFAULT 0 CHECK (was_reply IN (0, 1)),
    body TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT,
    moderated_at TEXT
);

CREATE INDEX topics_category ON topics(category_id);
CREATE INDEX posts_topic ON posts(topic_id);
CREATE INDEX posts_reply ON posts(reply_to_id);
