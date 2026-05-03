<?php
define('DB_PATH', __DIR__ . '/../db/polling.db');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA journal_mode=WAL');
        initDB($pdo);
    }
    return $pdo;
}

function initDB(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS polls (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            uuid TEXT UNIQUE NOT NULL,
            access_code TEXT NOT NULL,
            title TEXT NOT NULL,
            description TEXT,
            type TEXT NOT NULL DEFAULT 'single', -- single, multiple, rating
            status TEXT NOT NULL DEFAULT 'active', -- active, closed, draft
            show_results TEXT NOT NULL DEFAULT 'after_vote', -- always, after_vote, after_close, never
            allow_comment INTEGER NOT NULL DEFAULT 0,
            end_at DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS poll_options (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            poll_id INTEGER NOT NULL,
            option_text TEXT NOT NULL,
            color TEXT,
            sort_order INTEGER DEFAULT 0,
            FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS votes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            poll_id INTEGER NOT NULL,
            option_id INTEGER NOT NULL,
            voter_token TEXT NOT NULL,
            rating INTEGER,
            comment TEXT,
            ip_address TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE,
            FOREIGN KEY (option_id) REFERENCES poll_options(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS reactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            poll_id INTEGER NOT NULL,
            voter_token TEXT NOT NULL,
            reaction TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE,
            UNIQUE(poll_id, voter_token)
        );
    ");
}

function generateUUID(): string {
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

function generateAccessCode(): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

function getVoterToken(): string {
    if (!isset($_COOKIE['voter_token'])) {
        $token = bin2hex(random_bytes(16));
        setcookie('voter_token', $token, time() + (86400 * 365), '/');
        $_COOKIE['voter_token'] = $token;
    }
    return $_COOKIE['voter_token'];
}

function getPoll(string $uuid): ?array {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM polls WHERE uuid = ?');
    $stmt->execute([$uuid]);
    return $stmt->fetch() ?: null;
}

function getPollOptions(int $pollId): array {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM poll_options WHERE poll_id = ? ORDER BY sort_order, id');
    $stmt->execute([$pollId]);
    return $stmt->fetchAll();
}

function getVoteCount(int $pollId): array {
    $db = getDB();
    $stmt = $db->prepare('
        SELECT po.id, po.option_text, po.color, COUNT(v.id) as votes
        FROM poll_options po
        LEFT JOIN votes v ON v.option_id = po.id
        WHERE po.poll_id = ?
        GROUP BY po.id
        ORDER BY po.sort_order, po.id
    ');
    $stmt->execute([$pollId]);
    return $stmt->fetchAll();
}

function getTotalVotes(int $pollId): int {
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(DISTINCT voter_token) FROM votes WHERE poll_id = ?');
    $stmt->execute([$pollId]);
    return (int)$stmt->fetchColumn();
}

function hasVoted(int $pollId, string $voterToken): bool {
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) FROM votes WHERE poll_id = ? AND voter_token = ?');
    $stmt->execute([$pollId, $voterToken]);
    return (int)$stmt->fetchColumn() > 0;
}

function getComments(int $pollId): array {
    $db = getDB();
    $stmt = $db->prepare('
        SELECT v.comment, v.created_at, po.option_text 
        FROM votes v 
        JOIN poll_options po ON v.option_id = po.id
        WHERE v.poll_id = ? AND v.comment IS NOT NULL AND v.comment != ""
        ORDER BY v.created_at DESC
        LIMIT 50
    ');
    $stmt->execute([$pollId]);
    return $stmt->fetchAll();
}

function isPollExpired(array $poll): bool {
    if (empty($poll['end_at'])) return false;
    return strtotime($poll['end_at']) < time();
}

function getReactionCounts(int $pollId): array {
    $db = getDB();
    $stmt = $db->prepare('SELECT reaction, COUNT(*) as count FROM reactions WHERE poll_id = ? GROUP BY reaction');
    $stmt->execute([$pollId]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

function getUserReaction(int $pollId, string $voterToken): ?string {
    $db = getDB();
    $stmt = $db->prepare('SELECT reaction FROM reactions WHERE poll_id = ? AND voter_token = ?');
    $stmt->execute([$pollId, $voterToken]);
    return $stmt->fetchColumn() ?: null;
}
