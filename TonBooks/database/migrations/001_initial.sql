-- TonBooks — Schema inicial
-- Executar via: php bin/migrate.php

-- ── Usuários (identificados pelo endereço TON) ────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    wallet_address TEXT        NOT NULL UNIQUE,
    email          TEXT,
    created_at     INTEGER     NOT NULL DEFAULT (strftime('%s','now')),
    last_seen_at   INTEGER     NOT NULL DEFAULT (strftime('%s','now'))
);

-- ── Pedidos ───────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id        INTEGER     NOT NULL REFERENCES users(id),
    total_ton      REAL        NOT NULL,
    total_usd      REAL        NOT NULL,
    status         TEXT        NOT NULL DEFAULT 'PENDING',
    comment_key    TEXT        NOT NULL UNIQUE,
    tx_hash        TEXT,
    buyer_ip       TEXT,
    buyer_email    TEXT,
    created_at     INTEGER     NOT NULL DEFAULT (strftime('%s','now')),
    paid_at        INTEGER,
    expires_at     INTEGER     NOT NULL
);

-- ── Itens do pedido ───────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS order_items (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id       INTEGER     NOT NULL REFERENCES orders(id),
    book_id        TEXT        NOT NULL,
    price_ton      REAL        NOT NULL,
    price_usd      REAL        NOT NULL
);

-- ── Biblioteca do usuário ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS user_library (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id        INTEGER     NOT NULL REFERENCES users(id),
    book_id        TEXT        NOT NULL,
    order_id       INTEGER     NOT NULL REFERENCES orders(id),
    unlocked_at    INTEGER     NOT NULL DEFAULT (strftime('%s','now')),
    UNIQUE(user_id, book_id)
);

-- ── Tokens de download ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS download_tokens (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id        INTEGER     NOT NULL REFERENCES users(id),
    order_id       INTEGER     NOT NULL REFERENCES orders(id),
    book_id        TEXT        NOT NULL,
    token          TEXT        NOT NULL UNIQUE,
    download_count INTEGER     NOT NULL DEFAULT 0,
    max_downloads  INTEGER     NOT NULL DEFAULT 3,
    created_at     INTEGER     NOT NULL DEFAULT (strftime('%s','now')),
    expires_at     INTEGER     NOT NULL
);

-- ── Log de polling de pagamento ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS payment_checks (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id       INTEGER     NOT NULL REFERENCES orders(id),
    checked_at     INTEGER     NOT NULL DEFAULT (strftime('%s','now')),
    txs_found      INTEGER     NOT NULL DEFAULT 0,
    matched        INTEGER     NOT NULL DEFAULT 0
);

-- ── Sessões do admin ──────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admin_sessions (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    token          TEXT        NOT NULL UNIQUE,
    created_at     INTEGER     NOT NULL DEFAULT (strftime('%s','now')),
    expires_at     INTEGER     NOT NULL
);

-- ── Índices ───────────────────────────────────────────────────────────────
CREATE INDEX IF NOT EXISTS idx_users_wallet      ON users(wallet_address);
CREATE INDEX IF NOT EXISTS idx_orders_user       ON orders(user_id);
CREATE INDEX IF NOT EXISTS idx_orders_status     ON orders(status);
CREATE INDEX IF NOT EXISTS idx_orders_comment    ON orders(comment_key);
CREATE INDEX IF NOT EXISTS idx_items_order       ON order_items(order_id);
CREATE INDEX IF NOT EXISTS idx_library_user      ON user_library(user_id);
CREATE INDEX IF NOT EXISTS idx_tokens_token      ON download_tokens(token);
CREATE INDEX IF NOT EXISTS idx_tokens_user_book  ON download_tokens(user_id, book_id);
CREATE INDEX IF NOT EXISTS idx_admin_sessions_tk ON admin_sessions(token);
