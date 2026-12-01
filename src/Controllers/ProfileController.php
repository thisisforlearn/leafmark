<?php
declare(strict_types=1);

final class ProfileController {
    public static function me(): void {
        $user = require_login();
        Gamification::checkAndAward((int)$user['id']);
        $stats = Gamification::userStats((int)$user['id']);
        $badges = db()->prepare("SELECT b.*, ub.awarded_at FROM user_badges ub JOIN badges b ON b.id=ub.badge_id WHERE ub.user_id=? ORDER BY ub.awarded_at DESC");
        $badges->execute([$user['id']]);
        $allBadges = db()->query("SELECT * FROM badges ORDER BY points ASC")->fetchAll();
        $ownedIds = array_map(fn($r) => (int)$r['id'], $badges->fetchAll());
        // re-fetch
        $badges = db()->prepare("SELECT b.*, ub.awarded_at FROM user_badges ub JOIN badges b ON b.id=ub.badge_id WHERE ub.user_id=? ORDER BY ub.awarded_at DESC");
        $badges->execute([$user['id']]);
        $earned = $badges->fetchAll();
        $earnedIds = array_map(fn($r) => (int)$r['id'], $earned);
        $progress = db()->prepare("SELECT rp.*, b.title,b.author,b.format FROM reading_progress rp JOIN books b ON b.id=rp.book_id WHERE rp.user_id=? ORDER BY rp.updated_at DESC LIMIT 20");
        $progress->execute([$user['id']]);
        view('profile', ['title'=>'My profile','stats'=>$stats,'earned'=>$earned,'allBadges'=>$allBadges,'earnedIds'=>$earnedIds,'progress'=>$progress->fetchAll()]);
    }

    public static function leaderboard(): void {
        $rows = db()->query("SELECT u.id,u.username,u.avatar_color,u.role, COALESCE(SUM(p.points),0) as points,
            (SELECT COUNT(*) FROM user_badges ub WHERE ub.user_id=u.id) as badges,
            (SELECT COUNT(*) FROM reading_progress rp WHERE rp.user_id=u.id AND rp.finished_at IS NOT NULL) as finished
            FROM users u LEFT JOIN points_log p ON p.user_id=u.id WHERE u.is_active=1
            GROUP BY u.id ORDER BY points DESC, finished DESC LIMIT 50")->fetchAll();
        foreach ($rows as &$r) { $r['level'] = Gamification::levelForPoints((int)$r['points']); }
        view('leaderboard', ['title'=>'Leaderboard','rows'=>$rows]);
    }

    public static function changePassword(): void {
        $user = require_login();
        verify_csrf();
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $stmt = db()->prepare("SELECT password_hash FROM users WHERE id=?");
        $stmt->execute([$user['id']]);
        $hash = (string)$stmt->fetchColumn();
        if (!password_verify($current, $hash)) { flash('error','Current password is incorrect.'); redirect(base_url('/profile')); }
        if (strlen($new) < 8) { flash('error','New password must be at least 8 characters.'); redirect(base_url('/profile')); }
        if ($new !== $confirm) { flash('error','New passwords do not match.'); redirect(base_url('/profile')); }
        db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        flash('ok','Password updated.');
        redirect(base_url('/profile'));
    }
}
