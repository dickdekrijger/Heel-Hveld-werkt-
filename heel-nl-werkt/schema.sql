-- Inzendingen van de formulieren (nieuwsbrief, werkgever, kennismaking, stem, feedback).
CREATE TABLE IF NOT EXISTS submissions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  type TEXT NOT NULL,
  email TEXT,
  gemeente TEXT,
  data TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS submissions_type ON submissions (type, created_at);

-- Aantal bedrijven en vacatures per lokale vacaturebank, elk uur ververst door de Worker.
CREATE TABLE IF NOT EXISTS stats (
  domain TEXT PRIMARY KEY,
  companies INTEGER,
  vacancies INTEGER,
  checked_at TEXT NOT NULL
);
