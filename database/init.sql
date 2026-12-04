-- CHRONOS 2046 — script d'initialisation PostgreSQL (généré par bin/build-init-sql.php).
-- À exécuter une seule fois sur une base vide. Les déploiements suivants utilisent : php bin/migrate.php

BEGIN;

CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(64) PRIMARY KEY, applied_at TIMESTAMPTZ NOT NULL DEFAULT now());

-- >>> 001_schema
-- CHRONOS 2046 — schéma PostgreSQL (Neon). Toutes les dates sont en UTC (TIMESTAMPTZ).
-- Données anonymes : un visiteur n'est connu que par l'empreinte SHA-256 de son jeton aléatoire.

CREATE TABLE museum_rooms (
    slug        VARCHAR(64)  PRIMARY KEY CHECK (slug ~ '^[a-z0-9-]{1,64}$'),
    name        VARCHAR(100) NOT NULL,
    position    SMALLINT     NOT NULL CHECK (position >= 1)
);

CREATE TABLE museum_archives (
    id          VARCHAR(100) PRIMARY KEY CHECK (id ~ '^[a-z0-9-]{1,100}$'),
    room_slug   VARCHAR(64)  NOT NULL REFERENCES museum_rooms(slug) ON UPDATE CASCADE ON DELETE RESTRICT,
    title       VARCHAR(200) NOT NULL,
    year        SMALLINT     NOT NULL CHECK (year BETWEEN 1900 AND 2100),
    status      VARCHAR(12)  NOT NULL CHECK (status IN ('historique', 'fiction'))
);

CREATE TABLE visitors (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    token_hash    CHAR(64)    NOT NULL UNIQUE CHECK (token_hash ~ '^[a-f0-9]{64}$'),
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now(),
    last_seen_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    expires_at    TIMESTAMPTZ NOT NULL
);
CREATE INDEX idx_visitors_expires_at ON visitors (expires_at);

CREATE TABLE restored_archives (
    visitor_id   BIGINT       NOT NULL REFERENCES visitors(id) ON DELETE CASCADE,
    archive_id   VARCHAR(100) NOT NULL REFERENCES museum_archives(id) ON DELETE RESTRICT,
    restored_at  TIMESTAMPTZ  NOT NULL DEFAULT now(),
    PRIMARY KEY (visitor_id, archive_id)
);
CREATE INDEX idx_restored_archives_archive ON restored_archives (archive_id);

CREATE TABLE challenge_results (
    visitor_id    BIGINT       NOT NULL REFERENCES visitors(id) ON DELETE CASCADE,
    challenge_id  VARCHAR(120) NOT NULL CHECK (challenge_id ~ '^[a-z0-9-]{1,120}$'),
    archive_id    VARCHAR(100) NOT NULL REFERENCES museum_archives(id) ON DELETE RESTRICT,
    attempts      INTEGER      NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    solved_at     TIMESTAMPTZ,
    updated_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
    PRIMARY KEY (visitor_id, challenge_id)
);

CREATE TABLE visited_rooms (
    visitor_id  BIGINT      NOT NULL REFERENCES visitors(id) ON DELETE CASCADE,
    room_slug   VARCHAR(64) NOT NULL REFERENCES museum_rooms(slug) ON DELETE RESTRICT,
    visited_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (visitor_id, room_slug)
);

CREATE TABLE viewed_exhibitions (
    visitor_id       BIGINT       NOT NULL REFERENCES visitors(id) ON DELETE CASCADE,
    archive_id       VARCHAR(100) NOT NULL REFERENCES museum_archives(id) ON DELETE RESTRICT,
    first_viewed_at  TIMESTAMPTZ  NOT NULL DEFAULT now(),
    last_viewed_at   TIMESTAMPTZ  NOT NULL DEFAULT now(),
    view_count       INTEGER      NOT NULL DEFAULT 1 CHECK (view_count >= 1),
    PRIMARY KEY (visitor_id, archive_id)
);
CREATE INDEX idx_viewed_exhibitions_archive ON viewed_exhibitions (archive_id);

CREATE TABLE missions (
    visitor_id    BIGINT      NOT NULL REFERENCES visitors(id) ON DELETE CASCADE,
    mission_id    VARCHAR(120) NOT NULL CHECK (mission_id ~ '^[a-z0-9:_-]{1,120}$'),
    completed_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (visitor_id, mission_id)
);

-- Dernière répartition du Future Lab et du plan Nouakchott (brouillons compris).
CREATE TABLE visitor_state (
    visitor_id  BIGINT      NOT NULL REFERENCES visitors(id) ON DELETE CASCADE,
    state_key   VARCHAR(40) NOT NULL CHECK (state_key IN ('lab', 'nouakchott')),
    value       JSONB       NOT NULL CHECK (jsonb_typeof(value) = 'object'),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (visitor_id, state_key)
);

-- Historique des simulations validées (budget de 100 entièrement réparti).
CREATE TABLE simulations (
    id               BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    visitor_id       BIGINT      NOT NULL REFERENCES visitors(id) ON DELETE CASCADE,
    simulation_type  VARCHAR(20) NOT NULL CHECK (simulation_type IN ('future_lab', 'nouakchott')),
    allocations      JSONB       NOT NULL,
    results          JSONB       NOT NULL,
    engine_version   VARCHAR(30) NOT NULL,
    created_at       TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX idx_simulations_visitor_created ON simulations (visitor_id, created_at DESC);

CREATE TABLE capsules (
    visitor_id  BIGINT      PRIMARY KEY REFERENCES visitors(id) ON DELETE CASCADE,
    problem     TEXT        NOT NULL CHECK (char_length(problem) BETWEEN 1 AND 500),
    innovation  TEXT        NOT NULL CHECK (char_length(innovation) BETWEEN 1 AND 500),
    action      TEXT        NOT NULL CHECK (char_length(action) BETWEEN 1 AND 300),
    signature   VARCHAR(40) NOT NULL CHECK (char_length(signature) BETWEEN 1 AND 40),
    sealed_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Engagements publics : jamais publiés sans modération ('seeded' = exemples éditoriaux fictifs).
CREATE TABLE contributions (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    visitor_id    BIGINT       REFERENCES visitors(id) ON DELETE CASCADE,
    pseudonym     VARCHAR(40)  NOT NULL CHECK (char_length(pseudonym) BETWEEN 1 AND 40),
    location      VARCHAR(60)  NOT NULL CHECK (char_length(location) BETWEEN 1 AND 60),
    dream         TEXT         NOT NULL CHECK (char_length(dream) BETWEEN 10 AND 400),
    action        TEXT         NOT NULL CHECK (char_length(action) BETWEEN 5 AND 240),
    status        VARCHAR(20)  NOT NULL DEFAULT 'pending' CHECK (status IN ('seeded', 'pending', 'approved', 'rejected')),
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
    moderated_at  TIMESTAMPTZ
);
CREATE INDEX idx_contributions_status_created ON contributions (status, created_at DESC);

-- Limitation de débit par « seau » anonyme (empreinte du visiteur ou de l'adresse IP).
CREATE TABLE rate_limits (
    bucket             CHAR(64)    NOT NULL,
    action_key         VARCHAR(40) NOT NULL,
    window_started_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    request_count      INTEGER     NOT NULL CHECK (request_count >= 1),
    PRIMARY KEY (bucket, action_key)
);
CREATE INDEX idx_rate_limits_window ON rate_limits (window_started_at);

-- Sessions PHP stockées en base : l'application peut tourner sur plusieurs instances sans disque partagé.
-- L'identifiant n'est jamais stocké en clair (empreinte SHA-256).
CREATE TABLE sessions (
    id_hash     CHAR(64)    PRIMARY KEY,
    payload     TEXT        NOT NULL,
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX idx_sessions_updated_at ON sessions (updated_at);
INSERT INTO schema_migrations (version) VALUES ('001_schema');

-- >>> 002_seed_contributions
-- Exemples éditoriaux fictifs, clairement étiquetés dans l'interface (« Capsule fictive »).
INSERT INTO contributions (visitor_id, pseudonym, location, dream, action, status, created_at) VALUES
    (NULL, 'Aminata', 'Nouakchott', 'Je veux rendre l’eau potable accessible sans épuiser les nappes.', 'Former un club scientifique dans mon lycée.', 'seeded', '2026-12-04T00:00:00Z'),
    (NULL, 'Léo', 'Lyon', 'Je veux des villes où respirer ne soit plus un privilège.', 'Planter et inventorier les arbres de mon quartier.', 'seeded', '2026-12-04T00:00:00Z'),
    (NULL, 'Mariam', 'Atar', 'Je veux que chaque enfant puisse apprendre dans sa langue.', 'Créer une ressource éducative libre.', 'seeded', '2026-12-04T00:00:00Z');
INSERT INTO schema_migrations (version) VALUES ('002_seed_contributions');

-- Catalogue de référence (généré depuis app/Data/museum.json)
INSERT INTO museum_rooms (slug, name, position) VALUES ('gaia', 'GAÏA', 1) ON CONFLICT (slug) DO UPDATE SET name = EXCLUDED.name, position = EXCLUDED.position;
INSERT INTO museum_rooms (slug, name, position) VALUES ('energia', 'ENERGIA', 2) ON CONFLICT (slug) DO UPDATE SET name = EXCLUDED.name, position = EXCLUDED.position;
INSERT INTO museum_rooms (slug, name, position) VALUES ('vita', 'VITA', 3) ON CONFLICT (slug) DO UPDATE SET name = EXCLUDED.name, position = EXCLUDED.position;
INSERT INTO museum_rooms (slug, name, position) VALUES ('nexus', 'NEXUS', 4) ON CONFLICT (slug) DO UPDATE SET name = EXCLUDED.name, position = EXCLUDED.position;
INSERT INTO museum_rooms (slug, name, position) VALUES ('humania', 'HUMANIA', 5) ON CONFLICT (slug) DO UPDATE SET name = EXCLUDED.name, position = EXCLUDED.position;
INSERT INTO museum_rooms (slug, name, position) VALUES ('aqua', 'AQUA', 6) ON CONFLICT (slug) DO UPDATE SET name = EXCLUDED.name, position = EXCLUDED.position;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('grande-muraille-verte', 'gaia', 'La Grande Muraille Verte', 2007, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('cadre-kunming-montreal', 'gaia', 'Le cadre mondial de Kunming-Montréal', 2022, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('canopee-sahelienne', 'gaia', 'La Canopée sahélienne', 2041, 'fiction') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('accord-de-paris', 'energia', 'L''Accord de Paris', 2015, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('ignition-fusion', 'energia', 'L''ignition de la fusion', 2022, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('hydrogene-nouakchott', 'energia', 'Le port d''hydrogène vert de Nouakchott', 2039, 'fiction') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('crispr', 'vita', 'Les ciseaux génétiques CRISPR-Cas9', 2012, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('vaccins-arnm', 'vita', 'Les vaccins à ARN messager', 2020, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('vaccin-paludisme', 'vita', 'Le premier vaccin contre le paludisme', 2021, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('diagnostic-universel', 'vita', 'Le diagnostic universel de poche', 2044, 'fiction') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('m-pesa', 'nexus', 'M-Pesa, l’argent dans le téléphone', 2007, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('rgpd', 'nexus', 'Le Règlement général sur la protection des données', 2016, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('cryptographie-post-quantique', 'nexus', 'Les standards de cryptographie post-quantique', 2024, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('bouclier-citoyen', 'nexus', 'Le Bouclier numérique citoyen', 2040, 'fiction') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('khan-academy', 'humania', 'L''école ouverte en ligne', 2008, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('odd-2030', 'humania', 'Les 17 Objectifs de développement durable', 2015, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('universite-sahel', 'humania', 'L''Université ouverte du Sahel', 2036, 'fiction') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('droit-eau', 'aqua', 'L''eau, un droit humain', 2010, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('day-zero', 'aqua', 'Le Cap évite le « Jour zéro »', 2018, 'historique') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;
INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES ('oasis-atmospheriques', 'aqua', 'Les oasis atmosphériques', 2043, 'fiction') ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;

COMMIT;
