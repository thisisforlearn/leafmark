<?php
declare(strict_types=1);

final class ApiController {
    public static function progress(): void {
        $user = require_login();
        verify_csrf();
        $bookId = (int)($_POST['book_id'] ?? 0);
        $book = self::readableBook($bookId, (int)$user['id'], (string)($user['role'] ?? 'user'));
        if (!$book) json_response(['ok' => false, 'error' => 'Book not found'], 404);
        $progress = max(0, min(1, (float)($_POST['progress'] ?? 0)));
        $location = substr((string)($_POST['location'] ?? ''), 0, 2000);
        $seconds = max(0, min(120, (int)($_POST['seconds'] ?? 0)));
        $finished = $progress >= 0.995 ? now_iso() : null;
        $stmt = db()->prepare("INSERT INTO reading_progress(user_id,book_id,progress,location,total_seconds,finished_at,updated_at)
            VALUES(?,?,?,?,?,?,?)
            ON CONFLICT(user_id,book_id) DO UPDATE SET progress=excluded.progress, location=excluded.location,
            total_seconds=reading_progress.total_seconds+excluded.total_seconds,
            finished_at=COALESCE(reading_progress.finished_at, excluded.finished_at), updated_at=excluded.updated_at");
        $stmt->execute([$user['id'], $bookId, $progress, $location, $seconds, $finished, now_iso()]);
        if ($seconds > 0) {
            db()->prepare("INSERT INTO reading_sessions(user_id,book_id,started_at,ended_at,seconds) VALUES(?,?,?,?,?)")
              ->execute([$user['id'], $bookId, now_iso(), now_iso(), $seconds]);
            Gamification::awardPoints((int)$user['id'], min(2, intdiv($seconds, 60)), 'Reading time');
        }
        if ($finished) Gamification::awardPoints((int)$user['id'], 25, 'Finished a book');
        $hour = (int)gmdate('G');
        if ($hour >= 0 && $hour <= 4) Gamification::awardSpecial((int)$user['id'], 'night_owl');
        $awarded = Gamification::checkAndAward((int)$user['id']);
        json_response(['ok'=>true,'awarded'=>$awarded,'stats'=>Gamification::userStats((int)$user['id'])]);
    }

    private static function readableBook(int $bookId, int $userId, string $role): ?array {
        $stmt = db()->prepare("SELECT id,is_public,uploader_id FROM books WHERE id=?");
        $stmt->execute([$bookId]);
        $book = $stmt->fetch();
        if (!$book) return null;
        if ((int)$book['is_public'] === 1) return $book;
        if ($role === 'admin') return $book;
        if ((int)$book['uploader_id'] === $userId) return $book;
        return null;
    }

    public static function sessionPing(): void {
        self::progress();
    }

    public static function addNote(): void {
        $user = require_login();
        verify_csrf();
        $bookId = (int)($_POST['book_id'] ?? 0);
        $book = self::readableBook($bookId, (int)$user['id'], (string)($user['role'] ?? 'user'));
        if (!$book) json_response(['ok' => false, 'error' => 'Book not found'], 404);
        $content = trim((string)($_POST['content'] ?? ''));
        $location = substr((string)($_POST['location'] ?? ''), 0, 500);
        if ($content === '') json_response(['ok'=>false,'error'=>'Empty note'], 422);
        db()->prepare("INSERT INTO notes(user_id,book_id,location,content,created_at) VALUES(?,?,?,?,?)")
          ->execute([$user['id'], $bookId, $location, $content, now_iso()]);
        Gamification::awardPoints((int)$user['id'], 2, 'Note added');
        Gamification::checkAndAward((int)$user['id']);
        json_response(['ok'=>true]);
    }

    public static function notes(int $bookId): void {
        $user = require_login();
        $stmt = db()->prepare("SELECT * FROM notes WHERE user_id=? AND book_id=? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([$user['id'], $bookId]);
        json_response(['ok'=>true,'notes'=>$stmt->fetchAll()]);
    }
}
