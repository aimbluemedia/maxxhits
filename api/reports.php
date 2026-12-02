<?php
// ============================================================
//  api/reports.php — Daily reports
//  GET  action=overview&date=YYYY-MM-DD → channels + totals + posts
//  POST action=save_channel | delete_channel
//  POST action=save_day   (upsert channel totals for a date)
//  POST action=save_post  | delete_post
//  NULL metric = unavailable; 0 = a real zero. Unique keys make
//  (channel,date) totals and (channel,date,ref) posts idempotent.
// ============================================================

require_once __DIR__ . '/_init.php';

$action = $_GET['action'] ?? $body['action'] ?? 'overview';

const REPORT_METRICS = ['views', 'likes', 'comments', 'shares', 'clicks'];

/** Read metric fields from the body: '' → null, else nonnegative int. */
function report_metrics_from(array $body, array $extra = []): array {
    $out = [];
    foreach (array_merge(REPORT_METRICS, $extra) as $k) {
        $v = $body[$k] ?? '';
        if ($v === '' || $v === null) {
            $out[$k] = null;
        } else {
            if (!preg_match('/^\d{1,15}$/', (string)$v)) {
                json_error('Counts must be nonnegative whole numbers (' . $k . ').', 422);
            }
            $out[$k] = (int)$v;
        }
    }
    return $out;
}

function report_date_from($v): string {
    $d = (string)($v ?? '');
    if (!valid_date($d)) json_error('Invalid report date (expected YYYY-MM-DD).', 422);
    return $d;
}

try {
    switch ($action) {

        case 'overview':
            $date = report_date_from($_GET['date'] ?? date('Y-m-d'));
            [$bw, $bp] = brand_where('c.brand_id');
            $stmt = $pdo->prepare("
                SELECT c.*, b.name AS brand_name, b.color AS brand_color
                FROM report_channels c
                JOIN brands b ON b.id = c.brand_id
                WHERE 1=1 $bw
                ORDER BY b.name, c.title, c.account
            ");
            $stmt->execute($bp);
            $channels = $stmt->fetchAll();

            $totals = [];
            $posts  = [];
            if ($channels) {
                $ids = array_column($channels, 'id');
                $in  = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $pdo->prepare("SELECT * FROM report_channel_days WHERE report_date = ? AND channel_id IN ($in)");
                $stmt->execute(array_merge([$date], $ids));
                $totals = $stmt->fetchAll();
                $stmt = $pdo->prepare("SELECT * FROM report_posts WHERE report_date = ? AND channel_id IN ($in)");
                $stmt->execute(array_merge([$date], $ids));
                $posts = $stmt->fetchAll();
            }
            json_ok(['date' => $date, 'channels' => $channels, 'totals' => $totals, 'posts' => $posts]);
            break;

        case 'save_channel':
            $brandId = current_brand_id();
            if ($brandId === '') json_error('Select a brand workspace first (top right).', 422);
            $title   = trim($body['title'] ?? '');
            $account = trim($body['account'] ?? '');
            if (!$title || !$account) json_error('Channel name and account are required.', 422);

            $dupe = $pdo->prepare('SELECT id FROM report_channels WHERE brand_id = ? AND title = ? AND account = ?');
            $dupe->execute([$brandId, $title, $account]);
            if ($dupe->fetch()) json_error('That channel already exists for this brand.', 422);

            $id = uid();
            $pdo->prepare('INSERT INTO report_channels (id, brand_id, title, account) VALUES (?,?,?,?)')
                ->execute([$id, $brandId, $title, $account]);
            audit('report_channel_added', 'report_channel', $id, $title . ' · ' . $account);
            json_ok(['id' => $id]);
            break;

        case 'delete_channel':
            $id = $body['id'] ?? '';
            if (!$id) json_error('Missing id', 422);
            $pdo->prepare('DELETE FROM report_channels WHERE id = ?')->execute([$id]);
            audit('report_channel_deleted', 'report_channel', $id);
            json_ok(['deleted' => $id]);
            break;

        case 'save_day':
            $channelId = $body['channel_id'] ?? '';
            $date      = report_date_from($body['date'] ?? '');
            if (!$channelId) json_error('Missing channel_id', 422);
            $chk = $pdo->prepare('SELECT id FROM report_channels WHERE id = ?');
            $chk->execute([$channelId]);
            if (!$chk->fetch()) json_error('Channel not found', 404);

            $m = report_metrics_from($body, ['followers']);
            $pdo->prepare("
                INSERT INTO report_channel_days
                  (channel_id, report_date, views, likes, comments, shares, clicks, followers, source)
                VALUES (?,?,?,?,?,?,?,?, 'manual')
                ON DUPLICATE KEY UPDATE
                  views=VALUES(views), likes=VALUES(likes), comments=VALUES(comments),
                  shares=VALUES(shares), clicks=VALUES(clicks), followers=VALUES(followers),
                  source=VALUES(source)
            ")->execute([$channelId, $date, $m['views'], $m['likes'], $m['comments'], $m['shares'], $m['clicks'], $m['followers']]);
            json_ok(['saved' => true]);
            break;

        case 'save_post':
            $id        = $body['id'] ?: uid();
            $channelId = $body['channel_id'] ?? '';
            $date      = report_date_from($body['date'] ?? '');
            $title     = trim($body['title'] ?? '');
            $ref       = trim($body['ref'] ?? '');
            if (!$channelId || !$title || !$ref) json_error('Channel, post title and URL/ID are required.', 422);
            if (mb_strlen($ref) > 190) json_error('Post URL/ID must be 190 characters or fewer.', 422);
            $chk = $pdo->prepare('SELECT id FROM report_channels WHERE id = ?');
            $chk->execute([$channelId]);
            if (!$chk->fetch()) json_error('Channel not found', 404);

            $dupe = $pdo->prepare('SELECT id FROM report_posts WHERE channel_id = ? AND report_date = ? AND ref = ? AND id != ?');
            $dupe->execute([$channelId, $date, $ref, $id]);
            if ($dupe->fetch()) json_error('That post is already recorded for this date.', 422);

            $m = report_metrics_from($body);
            $pdo->prepare("
                INSERT INTO report_posts
                  (id, channel_id, report_date, title, ref, views, likes, comments, shares, clicks, source)
                VALUES (?,?,?,?,?,?,?,?,?,?, 'manual')
                ON DUPLICATE KEY UPDATE
                  channel_id=VALUES(channel_id), report_date=VALUES(report_date),
                  title=VALUES(title), ref=VALUES(ref),
                  views=VALUES(views), likes=VALUES(likes), comments=VALUES(comments),
                  shares=VALUES(shares), clicks=VALUES(clicks), source=VALUES(source)
            ")->execute([$id, $channelId, $date, $title, $ref, $m['views'], $m['likes'], $m['comments'], $m['shares'], $m['clicks']]);
            json_ok(['id' => $id]);
            break;

        case 'load_sample':
            // Illustrative demo rows (prototype's "Load example").
            // Everything is tagged source='Sample' so it is always
            // distinguishable from live analytics; existing entries
            // are preserved, never overwritten.
            $brandId = current_brand_id();
            if ($brandId === '') json_error('Select a brand workspace first (top right).', 422);
            $date = report_date_from($body['date'] ?? '');

            $samples = [
                // title, views, likes, comments, shares, clicks, followers
                ['Instagram', 12480, 620, 48,  82, 164, 18420],
                ['Facebook',   8650, 311, 32,  41, 105, 25300],
                ['YouTube',   21900, 940, 76, 110, 205,  7800],
            ];
            $postTitles = ['How online consultations work', 'Wellness questions answered', 'Meet our service team'];
            $ratios = [0.4, 0.25, 0.15];
            $added = 0;

            foreach ($samples as [$title, $views, $likes, $comments, $shares, $clicks, $followers]) {
                $stmt = $pdo->prepare('SELECT id FROM report_channels WHERE brand_id = ? AND title = ? AND account = ?');
                $stmt->execute([$brandId, $title, 'Demo account']);
                $chId = $stmt->fetchColumn();
                if (!$chId) {
                    $chId = uid();
                    $pdo->prepare('INSERT INTO report_channels (id, brand_id, title, account) VALUES (?,?,?,?)')
                        ->execute([$chId, $brandId, $title, 'Demo account']);
                }

                $pdo->prepare("
                    INSERT IGNORE INTO report_channel_days
                      (channel_id, report_date, views, likes, comments, shares, clicks, followers, source)
                    VALUES (?,?,?,?,?,?,?,?, 'Sample')
                ")->execute([$chId, $date, $views, $likes, $comments, $shares, $clicks, $followers]);

                $ins = $pdo->prepare("
                    INSERT IGNORE INTO report_posts
                      (id, channel_id, report_date, title, ref, views, likes, comments, shares, clicks, source)
                    VALUES (?,?,?,?,?,?,?,?,?,?, 'Sample')
                ");
                foreach ($postTitles as $i => $pt) {
                    $r = $ratios[$i];
                    $ins->execute([
                        uid(), $chId, $date, $pt, 'sample-' . ($i + 1),
                        (int)round($views * $r), (int)round($likes * $r), (int)round($comments * $r),
                        (int)round($shares * $r), (int)round($clicks * $r),
                    ]);
                    $added += $ins->rowCount();
                }
            }
            audit('report_sample_loaded', 'report', '', 'Sample data for ' . $date);
            json_ok(['loaded' => true, 'posts_added' => $added]);
            break;

        case 'delete_post':
            $id = $body['id'] ?? '';
            if (!$id) json_error('Missing id', 422);
            $pdo->prepare('DELETE FROM report_posts WHERE id = ?')->execute([$id]);
            json_ok(['deleted' => $id]);
            break;

        default:
            json_error('Unknown action: ' . $action, 404);
    }
} catch (PDOException $e) {
    json_error('Database error: ' . $e->getMessage(), 500);
}
