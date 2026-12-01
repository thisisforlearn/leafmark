<?php
declare(strict_types=1);

final class AdminController {
    public static function index(): void {
        $admin = require_admin();
        $users = db()->query("SELECT id,username,email,role,created_at,last_login_at,is_active FROM users ORDER BY created_at DESC")->fetchAll();
        $books = db()->query("SELECT b.id,b.title,b.author,b.format,b.file_size,b.created_at,u.username uploader_name FROM books b LEFT JOIN users u ON u.id=b.uploader_id ORDER BY b.created_at DESC LIMIT 100")->fetchAll();
        $stats = [
            'users' => count($users),
            'books' => (int)db()->query("SELECT COUNT(*) FROM books")->fetchColumn(),
            'storage' => (int)db()->query("SELECT COALESCE(SUM(file_size),0) FROM books")->fetchColumn(),
            'reads' => (int)db()->query("SELECT COUNT(*) FROM reading_progress")->fetchColumn(),
        ];
        view('admin', ['title'=>'Admin','users'=>$users,'books'=>$books,'stats'=>$stats]);
    }

    public static function setRole(int $id): void {
        $admin = require_admin();
        verify_csrf();
        $role = ((string)($_POST['role'] ?? 'user')) === 'admin' ? 'admin' : 'user';
        if ($id === (int)$admin['id']) { flash('error','Cannot change your own role.'); redirect(base_url('/admin')); }
        db()->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role, $id]);
        flash('ok','Role updated.');
        redirect(base_url('/admin'));
    }

    public static function toggleUser(int $id): void {
        $admin = require_admin();
        verify_csrf();
        if ($id === (int)$admin['id']) { flash('error','Cannot disable yourself.'); redirect(base_url('/admin')); }
        db()->prepare("UPDATE users SET is_active = CASE WHEN is_active=1 THEN 0 ELSE 1 END WHERE id=?")->execute([$id]);
        flash('ok','User status updated.');
        redirect(base_url('/admin'));
    }
}
