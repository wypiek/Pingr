CREATE TABLE users (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    username        TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash   TEXT NOT NULL,
    recovery_hash   TEXT NOT NULL,
    totp_secret     TEXT,                          -- encrypted with data/secret.key
    totp_last_step  INTEGER NOT NULL DEFAULT 0,    -- stops a code being used twice
    is_admin        INTEGER NOT NULL DEFAULT 0,
    banned_at       INTEGER,
    created_at      INTEGER NOT NULL,
    last_login_at   INTEGER,
    last_seen_at    INTEGER NOT NULL DEFAULT 0,
    comments_seen_at INTEGER NOT NULL DEFAULT 0,

    visibility      TEXT NOT NULL DEFAULT 'members' CHECK (visibility IN ('public', 'members', 'friends')),
    pm_friends_only INTEGER NOT NULL DEFAULT 0,

    display_name    TEXT NOT NULL,
    headline        TEXT NOT NULL DEFAULT '',
    mood            TEXT NOT NULL DEFAULT '',
    location        TEXT NOT NULL DEFAULT '',
    relationship    TEXT NOT NULL DEFAULT '',
    here_for        TEXT NOT NULL DEFAULT '',
    about           TEXT NOT NULL DEFAULT '',
    meet            TEXT NOT NULL DEFAULT '',
    likes_general   TEXT NOT NULL DEFAULT '',
    likes_music     TEXT NOT NULL DEFAULT '',
    likes_movies    TEXT NOT NULL DEFAULT '',
    likes_books     TEXT NOT NULL DEFAULT '',
    likes_heroes    TEXT NOT NULL DEFAULT '',
    profile_views   INTEGER NOT NULL DEFAULT 0,
    avatar_photo_id INTEGER REFERENCES photos(id) ON DELETE SET NULL,

    theme           TEXT NOT NULL DEFAULT ''       -- JSON of validated #rrggbb colours
) STRICT;

CREATE TABLE sessions (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    token_hash   TEXT NOT NULL UNIQUE,             -- the token itself only lives in the cookie
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    pending_2fa  INTEGER NOT NULL DEFAULT 0,
    user_agent   TEXT NOT NULL DEFAULT '',
    flash        TEXT NOT NULL DEFAULT '',
    created_at   INTEGER NOT NULL,
    last_seen_at INTEGER NOT NULL,
    sudo_until   INTEGER NOT NULL DEFAULT 0
) STRICT;
CREATE INDEX sessions_user ON sessions(user_id);

CREATE TABLE invites (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    code       TEXT NOT NULL UNIQUE,
    created_by INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at INTEGER NOT NULL,
    expires_at INTEGER NOT NULL
) STRICT;
CREATE INDEX invites_creator ON invites(created_by);

-- A friendship is stored as two rows, one per direction. top_rank is that person's Top 8 slot.
CREATE TABLE friends (
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    friend_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    top_rank   INTEGER CHECK (top_rank BETWEEN 1 AND 8),
    created_at INTEGER NOT NULL,
    PRIMARY KEY (user_id, friend_id)
) STRICT, WITHOUT ROWID;
CREATE INDEX friends_reverse ON friends(friend_id);

CREATE TABLE friend_requests (
    from_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    to_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at INTEGER NOT NULL,
    PRIMARY KEY (from_id, to_id)
) STRICT, WITHOUT ROWID;
CREATE INDEX friend_requests_to ON friend_requests(to_id);

CREATE TABLE pings (
    from_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    to_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at INTEGER NOT NULL,
    PRIMARY KEY (from_id, to_id)
) STRICT, WITHOUT ROWID;
CREATE INDEX pings_to ON pings(to_id);

CREATE TABLE blocks (
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    blocked_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at INTEGER NOT NULL,
    PRIMARY KEY (user_id, blocked_id)
) STRICT, WITHOUT ROWID;
CREATE INDEX blocks_reverse ON blocks(blocked_id);

CREATE TABLE messages (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    sender_id         INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    recipient_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    subject           TEXT NOT NULL,
    body              TEXT NOT NULL,
    created_at        INTEGER NOT NULL,
    read_at           INTEGER,
    sender_deleted    INTEGER NOT NULL DEFAULT 0,
    recipient_deleted INTEGER NOT NULL DEFAULT 0
) STRICT;
CREATE INDEX messages_inbox ON messages(recipient_id, recipient_deleted, id);
CREATE INDEX messages_sent ON messages(sender_id, sender_deleted, id);

CREATE TABLE bulletins (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    subject    TEXT NOT NULL,
    body       TEXT NOT NULL,
    created_at INTEGER NOT NULL
) STRICT;
CREATE INDEX bulletins_user ON bulletins(user_id, id);

CREATE TABLE posts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title      TEXT NOT NULL,
    body       TEXT NOT NULL,
    mood       TEXT NOT NULL DEFAULT '',
    listening  TEXT NOT NULL DEFAULT '',
    created_at INTEGER NOT NULL,
    updated_at INTEGER
) STRICT;
CREATE INDEX posts_user ON posts(user_id, id);

CREATE TABLE post_comments (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id    INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
    author_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    body       TEXT NOT NULL,
    created_at INTEGER NOT NULL
) STRICT;
CREATE INDEX post_comments_post ON post_comments(post_id, id);
CREATE INDEX post_comments_author ON post_comments(author_id);

CREATE TABLE kudos (
    post_id INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    PRIMARY KEY (post_id, user_id)
) STRICT, WITHOUT ROWID;
CREATE INDEX kudos_user ON kudos(user_id);

CREATE TABLE profile_comments (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    profile_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    author_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    body       TEXT NOT NULL,
    created_at INTEGER NOT NULL
) STRICT;
CREATE INDEX profile_comments_profile ON profile_comments(profile_id, id);
CREATE INDEX profile_comments_author ON profile_comments(author_id);

CREATE TABLE photos (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    file       TEXT NOT NULL UNIQUE,
    caption    TEXT NOT NULL DEFAULT '',
    created_at INTEGER NOT NULL
) STRICT;
CREATE INDEX photos_user ON photos(user_id, id);
CREATE INDEX users_avatar ON users(avatar_photo_id);

CREATE TABLE reports (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    reporter_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
    target_user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    kind           TEXT NOT NULL,
    target_id      INTEGER NOT NULL,
    excerpt        TEXT NOT NULL,
    reason         TEXT NOT NULL,
    created_at     INTEGER NOT NULL,
    resolved_at    INTEGER
) STRICT;
CREATE INDEX reports_open ON reports(resolved_at, id);
CREATE INDEX reports_reporter ON reports(reporter_id);
CREATE INDEX reports_target ON reports(target_user_id);

CREATE TABLE rate_limits (
    bucket   TEXT PRIMARY KEY,
    hits     INTEGER NOT NULL,
    reset_at INTEGER NOT NULL
) STRICT, WITHOUT ROWID;
CREATE INDEX rate_limits_reset ON rate_limits(reset_at);

CREATE TABLE audit_log (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
    event      TEXT NOT NULL,
    detail     TEXT NOT NULL DEFAULT '',
    ip         TEXT NOT NULL DEFAULT '',
    created_at INTEGER NOT NULL
) STRICT;
CREATE INDEX audit_log_user ON audit_log(user_id, id);
CREATE INDEX audit_log_created ON audit_log(created_at);

CREATE TABLE settings (
    name  TEXT PRIMARY KEY,
    value TEXT NOT NULL
) STRICT, WITHOUT ROWID;
