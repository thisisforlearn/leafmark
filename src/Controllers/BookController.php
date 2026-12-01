<?php
declare(strict_types=1);

final class BookController {
    public static function home(): void {
        $q = trim((string)($_GET['q'] ?? ''));
        $books = self::queryBooks($q, 12);
        $stats = ['books' => (int)db()->query("SELECT COUNT(*) FROM books")->fetchColumn(),
                  'users' => (int)db()->query("SELECT COUNT(*) FROM users")->fetchColumn(),
                  'reads' => (int)db()->query("SELECT COUNT(*) FROM reading_progress")->fetchColumn()];
        view('home', ['title' => 'Leafmark', 'books' => $books, 'q' => $q, 'stats' => $stats]);
    }

    public static function index(): void {
        $q = trim((string)($_GET['q'] ?? ''));
        $books = self::queryBooks($q, 60);
        view('library', ['title' => 'Library', 'books' => $books, 'q' => $q]);
    }

    private static function queryBooks(string $q, int $limit): array {
        if ($q !== '') {
            $stmt = db()->prepare("SELECT b.*, u.username as uploader_name FROM books b LEFT JOIN users u ON u.id=b.uploader_id WHERE b.is_public=1 AND (b.title LIKE ? OR b.author LIKE ? OR b.description LIKE ?) ORDER BY b.created_at DESC LIMIT ?");
            $like = '%' . $q . '%';
            $stmt->execute([$like, $like, $like, $limit]);
        } else {
            $stmt = db()->prepare("SELECT b.*, u.username as uploader_name FROM books b LEFT JOIN users u ON u.id=b.uploader_id WHERE b.is_public=1 ORDER BY b.created_at DESC LIMIT ?");
            $stmt->execute([$limit]);
        }
        return $stmt->fetchAll();
    }

    public static function show(int $id): void {
        $book = self::findReadable($id);
        if (!$book) { http_response_code(404); view('404', ['title' => 'Not found']); return; }
        $progress = null;
        $u = current_user();
        if ($u) {
            $stmt = db()->prepare("SELECT * FROM reading_progress WHERE user_id=? AND book_id=?");
            $stmt->execute([$u['id'], $id]);
            $progress = $stmt->fetch() ?: null;
        }
        view('book', ['title' => $book['title'], 'book' => $book, 'progress' => $progress]);
    }

    public static function read(int $id): void {
        $user = require_login();
        $book = self::findReadable($id);
        if (!$book) { http_response_code(404); view('404', ['title' => 'Not found']); return; }
        db()->prepare("UPDATE books SET view_count=view_count+1 WHERE id=?")->execute([$id]);
        $stmt = db()->prepare("SELECT * FROM reading_progress WHERE user_id=? AND book_id=?");
        $stmt->execute([$user['id'], $id]);
        $progress = $stmt->fetch() ?: null;
        if (!$progress) {
            db()->prepare("INSERT OR IGNORE INTO reading_progress(user_id,book_id,progress,location,total_seconds,updated_at) VALUES(?,?,?,?,?,?)")
              ->execute([$user['id'], $id, 0, '', 0, now_iso()]);
            Gamification::awardPoints((int)$user['id'], 1, 'Opened: ' . $book['title']);
        }
        Gamification::checkAndAward((int)$user['id']);
        view('reader', ['title' => 'Read: ' . $book['title'], 'book' => $book, 'progress' => $progress]);
    }

    public static function uploadForm(): void {
        require_login();
        view('upload', ['title' => 'Upload book']);
    }

    public static function upload(): void {
        $user = require_login();
        verify_csrf();
        if (empty($_FILES) && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash('error', 'Upload too large for server limits. Reduce file size or increase PHP upload limits.');
            redirect(base_url('/upload'));
        }
        $file = $_FILES['book'] ?? null;
        if (!$file) { flash('error', 'No file selected.'); redirect(base_url('/upload')); }
        [$ok, $msg, $id] = array_pad(UploadService::handle($file, (int)$user['id'], $_POST), 3, null);
        flash($ok ? 'ok' : 'error', $msg);
        redirect(base_url($ok && $id ? '/books/' . (int)$id : '/upload'));
    }

    public static function download(int $id): void {
        $book = self::findReadable($id);
        if (!$book) { http_response_code(404); exit('Not found'); }
        db()->prepare("UPDATE books SET download_count=download_count+1 WHERE id=?")->execute([$id]);
        $path = self::filePath($book);
        if (!is_file($path)) { http_response_code(404); exit('File missing'); }
        $name = sanitize_filename($book['title']) . '.' . $book['format'];
        header('Content-Type: application/octet-stream');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        readfile($path);
        exit;
    }

    public static function file(int $id): void {
        $book = self::findReadable($id);
        if (!$book) { http_response_code(404); exit('Not found'); }
        $path = self::filePath($book);
        if (!is_file($path)) { http_response_code(404); exit('File missing'); }
        $format = strtolower((string)$book['format']);
        $mime = self::mimeFor($format);
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        if (in_array($format, ['html', 'htm', 'txt'], true)) {
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data: blob: https: http:; font-src data:; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'");
        } else {
            header("Content-Security-Policy: default-src 'none'; object-src 'none'; frame-ancestors 'self'");
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public static function delete(int $id): void {
        $user = require_login();
        verify_csrf();
        $book = self::find($id);
        if (!$book) { flash('error', 'Book not found.'); redirect(base_url('/books')); }
        $isOwner = (int)$book['uploader_id'] === (int)$user['id'];
        $isAdmin = ($user['role'] ?? '') === 'admin';
        if (!$isOwner && !$isAdmin) { http_response_code(403); exit('Forbidden'); }
        $path = self::filePath($book);
        if (is_file($path)) @unlink($path);
        db()->prepare("DELETE FROM books WHERE id=?")->execute([$id]);
        flash('ok', 'Book deleted.');
        redirect(base_url('/books'));
    }

    private static function find(int $id): ?array {
        $stmt = db()->prepare("SELECT b.*, u.username as uploader_name FROM books b LEFT JOIN users u ON u.id=b.uploader_id WHERE b.id=?");
        $stmt->execute([$id]);
        $b = $stmt->fetch();
        return $b ?: null;
    }

    private static function findReadable(int $id): ?array {
        $book = self::find($id);
        if (!$book) return null;
        if ((int)$book['is_public'] === 1) return $book;
        $u = current_user();
        if (!$u) return null;
        if (($u['role'] ?? '') === 'admin') return $book;
        if ((int)$book['uploader_id'] === (int)$u['id']) return $book;
        return null;
    }

    private static function filePath(array $book): string {
        return rtrim((string)cfg('upload_dir'), '/\\') . DIRECTORY_SEPARATOR . basename((string)$book['file_path']);
    }

    private static function mimeFor(string $format): string {
        return match (strtolower($format)) {
            'pdf' => 'application/pdf',
            'epub' => 'application/epub+zip',
            'txt' => 'text/plain; charset=utf-8',
            'html', 'htm' => 'text/html; charset=utf-8',
            'cbz' => 'application/zip',
            default => 'application/octet-stream',
        };
    }
}
