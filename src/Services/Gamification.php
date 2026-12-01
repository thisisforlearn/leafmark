<?php
declare(strict_types=1);

final class Gamification {
    public static function awardPoints(int $userId, int $points, string $reason): void {
        if ($points === 0) return;
        $stmt = db()->prepare("INSERT INTO points_log(user_id,points,reason,created_at) VALUES(?,?,?,?)");
        $stmt->execute([$userId, $points, $reason, now_iso()]);
    }

    public static function totalPoints(int $userId): int {
        $stmt = db()->prepare("SELECT COALESCE(SUM(points),0) FROM points_log WHERE user_id=?");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public static function levelForPoints(int $points): array {
        // Simple level curve: level n needs n*100 cumulative threshold
        $level = 1;
        $need = 100;
        $remaining = $points;
        while ($remaining >= $need && $level < 100) {
            $remaining -= $need;
            $level++;
            $need = $level * 100;
        }
        $progress = $need > 0 ? min(1, $remaining / $need) : 1;
        return ['level' => $level, 'current_into_level' => $remaining, 'next_level_need' => $need, 'progress' => $progress];
    }

    public static function userStats(int $userId): array {
        $points = self::totalPoints($userId);
        $level = self::levelForPoints($points);
        $finished = (int)db()->query("SELECT COUNT(*) FROM reading_progress WHERE user_id=".(int)$userId." AND finished_at IS NOT NULL")->fetchColumn();
        $uploads = (int)db()->query("SELECT COUNT(*) FROM books WHERE uploader_id=".(int)$userId)->fetchColumn();
        $minutes = (int)floor(((int)db()->query("SELECT COALESCE(SUM(total_seconds),0) FROM reading_progress WHERE user_id=".(int)$userId)->fetchColumn()) / 60);
        $streak = self::streak($userId);
        $badges = (int)db()->query("SELECT COUNT(*) FROM user_badges WHERE user_id=".(int)$userId)->fetchColumn();
        return compact('points','level','finished','uploads','minutes','streak','badges');
    }

    public static function streak(int $userId): int {
        $stmt = db()->prepare("SELECT DISTINCT date(started_at) d FROM reading_sessions WHERE user_id=? ORDER BY d DESC LIMIT 60");
        $stmt->execute([$userId]);
        $days = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!$days) return 0;
        $streak = 0;
        $expected = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        // allow today or yesterday as start
        $first = new DateTimeImmutable($days[0], new DateTimeZone('UTC'));
        $diff = (int)$expected->diff($first)->format('%r%a');
        if ($diff < -1) return 0;
        $cursor = $first;
        foreach ($days as $d) {
            $dt = new DateTimeImmutable($d, new DateTimeZone('UTC'));
            if ($dt->format('Y-m-d') === $cursor->format('Y-m-d')) {
                $streak++;
                $cursor = $cursor->modify('-1 day');
            } elseif ($dt < $cursor) {
                break;
            }
        }
        return $streak;
    }

    public static function checkAndAward(int $userId): array {
        $awarded = [];
        $stats = self::userStats($userId);
        $notes = (int)db()->query("SELECT COUNT(*) FROM notes WHERE user_id=".(int)$userId)->fetchColumn();
        $badges = db()->query("SELECT * FROM badges")->fetchAll();
        $ownedStmt = db()->prepare("SELECT badge_id FROM user_badges WHERE user_id=?");
        $ownedStmt->execute([$userId]);
        $owned = array_map('intval', $ownedStmt->fetchAll(PDO::FETCH_COLUMN));
        foreach ($badges as $b) {
            if (in_array((int)$b['id'], $owned, true)) continue;
            $ok = match ($b['criteria_type']) {
                'read_books' => ($stats['finished'] + (int)db()->query("SELECT COUNT(*) FROM reading_progress WHERE user_id=".(int)$userId)->fetchColumn()) >= (int)$b['criteria_value'], // opened at least
                'finished_books' => $stats['finished'] >= (int)$b['criteria_value'],
                'uploads' => $stats['uploads'] >= (int)$b['criteria_value'],
                'streak' => $stats['streak'] >= (int)$b['criteria_value'],
                'minutes_read' => $stats['minutes'] >= (int)$b['criteria_value'],
                'notes' => $notes >= (int)$b['criteria_value'],
                'special' => false,
                default => false,
            };
            if ($ok) {
                $awarded[] = self::grantBadge($userId, $b);
            }
        }
        self::checkChallenges($userId);
        return array_filter($awarded);
    }

    private static function grantBadge(int $userId, array $badge): ?array {
        $stmt = db()->prepare("INSERT OR IGNORE INTO user_badges(user_id,badge_id,awarded_at) VALUES(?,?,?)");
        $stmt->execute([$userId, $badge['id'], now_iso()]);
        if ($stmt->rowCount() > 0) {
            self::awardPoints($userId, (int)$badge['points'], 'Badge: ' . $badge['name']);
            return $badge;
        }
        return null;
    }

    public static function awardSpecial(int $userId, string $slug): ?array {
        $stmt = db()->prepare("SELECT * FROM badges WHERE slug=?");
        $stmt->execute([$slug]);
        $b = $stmt->fetch();
        if (!$b) return null;
        $owned = db()->prepare("SELECT 1 FROM user_badges WHERE user_id=? AND badge_id=?");
        $owned->execute([$userId, $b['id']]);
        if ($owned->fetch()) return null;
        return self::grantBadge($userId, $b);
    }

    public static function checkChallenges(int $userId): void {
        $challenges = db()->query("SELECT * FROM challenges")->fetchAll();
        $ownedStmt = db()->prepare("SELECT challenge_id FROM user_challenges WHERE user_id=?");
        $ownedStmt->execute([$userId]);
        $owned = array_map('intval', $ownedStmt->fetchAll(PDO::FETCH_COLUMN));
        foreach ($challenges as $c) {
            if (in_array((int)$c['id'], $owned, true)) continue;
            $ok = match ($c['criteria_type']) {
                'minutes_week' => self::minutesInLastDays($userId, 7) >= (int)$c['criteria_value'],
                'distinct_books' => self::distinctBooksInLastDays($userId, 30) >= (int)$c['criteria_value'],
                'special' => false,
                default => false,
            };
            if ($ok) {
                db()->prepare("INSERT OR IGNORE INTO user_challenges(user_id,challenge_id,completed_at) VALUES(?,?,?)")
                  ->execute([$userId, $c['id'], now_iso()]);
                self::awardPoints($userId, (int)$c['reward_points'], 'Challenge: ' . $c['name']);
            }
        }
    }

    private static function minutesInLastDays(int $userId, int $days): int {
        $stmt = db()->prepare("SELECT COALESCE(SUM(seconds),0) FROM reading_sessions WHERE user_id=? AND started_at >= datetime('now', ?)");
        $stmt->execute([$userId, "-$days days"]);
        return (int)floor(((int)$stmt->fetchColumn()) / 60);
    }

    private static function distinctBooksInLastDays(int $userId, int $days): int {
        $stmt = db()->prepare("SELECT COUNT(DISTINCT book_id) FROM reading_sessions WHERE user_id=? AND started_at >= datetime('now', ?)");
        $stmt->execute([$userId, "-$days days"]);
        return (int)$stmt->fetchColumn();
    }
}
