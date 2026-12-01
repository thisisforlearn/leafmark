<?php
declare(strict_types=1);

final class Database {
    private static ?PDO $pdo = null;

    public static function conn(): PDO {
        if (self::$pdo) return self::$pdo;
        $dbPath = cfg('db_path');
        $dir = dirname($dbPath);
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $needsInit = !file_exists($dbPath);
        self::$pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        self::$pdo->exec('PRAGMA journal_mode=WAL');
        self::$pdo->exec('PRAGMA foreign_keys=ON');
        self::$pdo->exec('PRAGMA synchronous=NORMAL');
        self::$pdo->exec('PRAGMA busy_timeout=5000');
        if ($needsInit) {
            self::init();
        } else {
            self::migrate();
        }
        return self::$pdo;
    }

    private static function init(): void {
        $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
        self::$pdo->exec($schema);
        self::ensureIndexes();
        self::seed();
    }

    private static function migrate(): void {
        self::$pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (id INTEGER PRIMARY KEY, name TEXT UNIQUE, applied_at TEXT)");
        $applied = self::$pdo->query("SELECT name FROM schema_migrations")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $migrations = [];
        foreach ($migrations as $name => $sql) {
            if (in_array($name, $applied, true)) continue;
            self::$pdo->exec($sql);
            $stmt = self::$pdo->prepare("INSERT INTO schema_migrations(name,applied_at) VALUES(?,?)");
            $stmt->execute([$name, now_iso()]);
        }
        self::ensureIndexes();
        self::seedBadges();
    }

    private static function ensureIndexes(): void {
        $stmts = [
            "CREATE INDEX IF NOT EXISTS idx_books_uploader ON books(uploader_id)",
            "CREATE INDEX IF NOT EXISTS idx_progress_user ON reading_progress(user_id)",
            "CREATE INDEX IF NOT EXISTS idx_progress_book ON reading_progress(book_id)",
            "CREATE INDEX IF NOT EXISTS idx_sessions_user_started ON reading_sessions(user_id, started_at DESC)",
            "CREATE INDEX IF NOT EXISTS idx_notes_user_book ON notes(user_id, book_id)",
            "CREATE INDEX IF NOT EXISTS idx_points_user ON points_log(user_id)",
            "CREATE INDEX IF NOT EXISTS idx_user_badges_user ON user_badges(user_id)",
        ];
        foreach ($stmts as $sql) { self::$pdo->exec($sql); }
    }

    private static function seed(): void {
        self::seedAdmin();
        self::seedBadges();
        self::seedChallenges();
    }

    private static function seedAdmin(): void {
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM users WHERE role='admin'");
        $stmt->execute();
        if ((int)$stmt->fetchColumn() > 0) return;
        $pw = password_hash('thisisforbooks1234db', PASSWORD_DEFAULT);
        $stmt = self::$pdo->prepare("INSERT INTO users(username,email,password_hash,role,created_at) VALUES(?,?,?,?,?)");
        $stmt->execute(['vaibhav', 'vaibhav@leafmark.local', $pw, 'admin', now_iso()]);
    }

    public static function seedBadges(): void {
        $badges = [
            ['first_steps','First Steps','Open your first book.', 'I', 10, 'read_books', 1],
            ['bookworm','Bookworm','Finish 5 books.', 'II', 50, 'finished_books', 5],
            ['library_builder','Library Builder','Upload 5 books.', 'III', 40, 'uploads', 5],
            ['streak_3','On a Roll','Read 3 days in a row.', 'IV', 30, 'streak', 3],
            ['streak_7','Week Warrior','Read 7 days in a row.', 'V', 70, 'streak', 7],
            ['marathon','Marathon Reader','Read for 300 minutes total.', 'VI', 60, 'minutes_read', 300],
            ['collector','Collector','Upload 20 books.', 'VII', 100, 'uploads', 20],
            ['centurion','Centurion','Finish 20 books.', 'VIII', 150, 'finished_books', 20],
            ['night_owl','Night Owl','Read after midnight.', 'IX', 20, 'special', 1],
            ['critic','Critic','Leave 10 notes/highlights.', 'X', 40, 'notes', 10],
        ];
        $stmt = self::$pdo->prepare("INSERT OR IGNORE INTO badges(slug,name,description,icon,points,criteria_type,criteria_value) VALUES(?,?,?,?,?,?,?)");
        foreach ($badges as $b) $stmt->execute($b);
    }

    public static function seedChallenges(): void {
        $ch = [
            ['weekend_reader','Weekend Reader','Read on Saturday or Sunday.', 'special', 1, 25],
            ['deep_dive','Deep Dive','Read for 60 minutes in a week.', 'minutes_week', 60, 40],
            ['explorer','Explorer','Read 3 different books.', 'distinct_books', 3, 35],
        ];
        $stmt = self::$pdo->prepare("INSERT OR IGNORE INTO challenges(slug,name,description,criteria_type,criteria_value,reward_points) VALUES(?,?,?,?,?,?)");
        foreach ($ch as $c) $stmt->execute($c);
    }
}
