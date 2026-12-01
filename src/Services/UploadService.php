<?php
declare(strict_types=1);

final class UploadService {
    public static function handle(array $file, int $userId, array $meta): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $code = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
            $msg = match ($code) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File is too large for the server upload limit.',
                UPLOAD_ERR_PARTIAL => 'Upload was interrupted. Please try again.',
                UPLOAD_ERR_NO_FILE => 'No file selected.',
                default => 'Upload failed (error code ' . $code . ').',
            };
            return [false, $msg, null];
        }
        $maxBytes = (int)cfg('max_upload_mb', 100) * 1024 * 1024;
        if ((int)$file['size'] > $maxBytes) return [false, 'File too large. Max ' . cfg('max_upload_mb') . 'MB.', null];
        $orig = sanitize_filename((string)$file['name']);
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $allowed = array_map('strtolower', (array)cfg('allowed_formats', []));
        if (!in_array($ext, $allowed, true)) return [false, 'Format not allowed: .' . $ext, null];
        $mime = 'application/octet-stream';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detected = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') $mime = $detected;
            }
        }
        if (!self::mimeAllowed($ext, $mime)) {
            return [false, 'File content does not match extension.', null];
        }

        $uploadDir = (string)cfg('upload_dir');
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
        $stored = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '_' . slugify(pathinfo($orig, PATHINFO_FILENAME)) . '.' . $ext;
        $dest = $uploadDir . DIRECTORY_SEPARATOR . $stored;
        $moved = @move_uploaded_file($file['tmp_name'], $dest);
        if (!$moved) {
            // Fallback for non-HTTP test contexts; never allow arbitrary path in web requests.
            $tmp = (string)$file['tmp_name'];
            if (PHP_SAPI === 'cli' && is_file($tmp) && @copy($tmp, $dest)) {
                $moved = true;
            }
        }
        if (!$moved) return [false, 'Could not store uploaded file.', null];

        $title = trim((string)($meta['title'] ?? ''));
        if ($title === '') $title = pathinfo($orig, PATHINFO_FILENAME);
        $author = trim((string)($meta['author'] ?? 'Unknown'));
        $desc = trim((string)($meta['description'] ?? ''));
        $stmt = db()->prepare("INSERT INTO books(title,author,description,format,file_path,cover_path,file_size,uploader_id,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?)");
        $now = now_iso();
        $stmt->execute([$title, $author ?: 'Unknown', $desc, $ext, $stored, null, (int)$file['size'], $userId, $now, $now]);
        $id = (int)db()->lastInsertId();
        Gamification::awardPoints($userId, 15, 'Uploaded: ' . $title);
        Gamification::checkAndAward($userId);
        return [true, 'Book uploaded.', $id];
    }

    private static function mimeAllowed(string $ext, string $mime): bool {
        $map = [
            'pdf' => ['application/pdf'],
            'epub' => ['application/epub+zip', 'application/zip', 'application/octet-stream'],
            'txt' => ['text/plain', 'application/octet-stream'],
            'html' => ['text/html', 'text/plain', 'application/octet-stream'],
            'htm' => ['text/html', 'text/plain', 'application/octet-stream'],
            'cbz' => ['application/zip', 'application/x-cbz', 'application/vnd.comicbook+zip', 'application/octet-stream'],
        ];
        $allowed = $map[$ext] ?? [];
        return $allowed === [] || in_array($mime, $allowed, true);
    }
}
