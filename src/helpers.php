<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

// CSRF トークン用。出力より前に開始する。
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function config(string $key): mixed
{
    static $cfg = null;
    $cfg ??= require __DIR__ . '/config.php';
    return $cfg[$key] ?? null;
}

/** HTML エスケープ */
function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** アソシエイトタグ付きの Amazon 商品URL */
function amazon_url(string $asin): string
{
    return 'https://www.amazon.co.jp/dp/' . rawurlencode($asin) . '/?tag=' . rawurlencode(config('amazon_tag'));
}

function yen(?int $n): string
{
    return $n === null ? '—' : '¥' . number_format($n);
}

function stars(float $n): string
{
    $full = (int) round($n);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_check(?string $token): bool
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

/** 一覧用：フィギュアと平均評価 */
function all_figures(): array
{
    return db()->query(
        'SELECT f.*, COUNT(r.id) AS review_count, AVG(r.rating) AS avg_rating
           FROM figures f LEFT JOIN reviews r ON r.figure_id = f.id
          GROUP BY f.id ORDER BY f.id'
    )->fetchAll();
}

function find_figure(string $slug): ?array
{
    $st = db()->prepare('SELECT * FROM figures WHERE slug = ?');
    $st->execute([$slug]);
    return $st->fetch() ?: null;
}

function figure_sources(int $id, string $kind): array
{
    $st = db()->prepare('SELECT * FROM sources WHERE figure_id = ? AND kind = ? ORDER BY id');
    $st->execute([$id, $kind]);
    return $st->fetchAll();
}

function figure_reviews(int $id): array
{
    $st = db()->prepare('SELECT * FROM reviews WHERE figure_id = ? ORDER BY created_at DESC');
    $st->execute([$id]);
    return $st->fetchAll();
}

function review_summary(int $id): array
{
    $st = db()->prepare('SELECT COUNT(*) AS n, AVG(rating) AS rating, AVG(sculpt) AS sculpt,
                                AVG(paint) AS paint, AVG(likeness) AS likeness
                           FROM reviews WHERE figure_id = ?');
    $st->execute([$id]);
    return $st->fetch();
}

/** 共通ヘッダー */
function layout_head(string $title): void
{
    $site = config('site_name');
    echo '<!DOCTYPE html><html lang="ja"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . h($title === $site ? $site : "$title | $site") . '</title>'
       . '<link rel="stylesheet" href="/assets/style.css"></head><body>'
       . '<header class="top"><div class="wrap"><a class="logo" href="/">' . h($site) . '</a>'
       . '<span class="tag">フィギュアの口コミと動画レビューをまとめて読める</span></div></header>'
       . '<main class="wrap">';
}

function layout_foot(): void
{
    echo '</main><footer class="foot"><div class="wrap">'
       . '<p>当サイトは Amazon.co.jp を宣伝しリンクすることによって紹介料を獲得できる手段を提供することを目的に設定された'
       . 'アフィリエイトプログラムである、Amazon アソシエイト・プログラムの参加者です。</p>'
       . '<p>動画・ブログは各著作者のものです。引用元へのリンクを掲載しています。</p>'
       . '</div></footer></body></html>';
}
