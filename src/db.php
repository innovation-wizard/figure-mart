<?php
declare(strict_types=1);

/**
 * SQLite への接続を返す。初回はテーブルを作り、見本データを入れる。
 * MySQL などに移すときは DSN とスキーマの型だけ直せばよい。
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $cfg = require __DIR__ . '/config.php';
    $isNew = !file_exists($cfg['db_path']);

    $pdo = new PDO('sqlite:' . $cfg['db_path'], null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($isNew) {
        migrate($pdo);
        seed($pdo);
    }
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE figures (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        slug        TEXT NOT NULL UNIQUE,
        title       TEXT NOT NULL,
        series      TEXT NOT NULL,
        character   TEXT NOT NULL,
        maker       TEXT NOT NULL,
        type        TEXT NOT NULL,          -- スケール / ねんどろいど など
        ref_price   INTEGER,                -- メーカー参考価格（税込）。Amazon の価格ではない
        release     TEXT,
        asin        TEXT NOT NULL,          -- Amazon の商品ID
        description TEXT NOT NULL
    );
    CREATE TABLE sources (                  -- 引用する外部レビュー（YouTube / ブログ）
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        figure_id   INTEGER NOT NULL REFERENCES figures(id) ON DELETE CASCADE,
        kind        TEXT NOT NULL CHECK (kind IN ('youtube','blog')),
        title       TEXT NOT NULL,
        author      TEXT NOT NULL,
        url         TEXT,
        youtube_id  TEXT,                   -- 埋め込み用の動画ID
        excerpt     TEXT,                   -- ブログからの短い引用
        is_sample   INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE reviews (                  -- サイト利用者のレビュー
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        figure_id   INTEGER NOT NULL REFERENCES figures(id) ON DELETE CASCADE,
        nickname    TEXT NOT NULL,
        rating      INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
        sculpt      INTEGER NOT NULL CHECK (sculpt BETWEEN 1 AND 5),
        paint       INTEGER NOT NULL CHECK (paint BETWEEN 1 AND 5),
        likeness    INTEGER NOT NULL CHECK (likeness BETWEEN 1 AND 5),
        body        TEXT NOT NULL,
        is_sample   INTEGER NOT NULL DEFAULT 0,
        created_at  TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    CREATE INDEX idx_reviews_figure ON reviews(figure_id);
    CREATE INDEX idx_sources_figure ON sources(figure_id);
    SQL);
}

function seed(PDO $pdo): void
{
    // 商品は Amazon.co.jp に実在する公式品。価格は Amazon で変わるので載せず、メーカー参考価格のみ。
    $figures = [
        ['nendoroid-marin', 'ねんどろいど 喜多川海夢', 'その着せ替え人形は恋をする', '喜多川海夢',
         'グッドスマイルカンパニー', 'ねんどろいど（ノンスケール可動）', 6500, null, 'B0B8NG5H6B',
         'デフォルメされた海夢が、表情パーツの差し替えと可動でいろいろなポーズを取れるねんどろいど。'],
        ['aniplex-marin-1-7', '喜多川海夢 1/7スケールフィギュア', 'その着せ替え人形は恋をする', '喜多川海夢',
         'アニプレックス', '1/7スケール', null, null, 'B0BVRBLB6L',
         '制服姿の海夢を立体化した 1/7 スケールフィギュア。全高約 213mm。'],
        ['aniplex-marin-swimsuit', '喜多川海夢 水着Ver. 1/7スケールフィギュア', 'その着せ替え人形は恋をする', '喜多川海夢',
         'アニプレックス', '1/7スケール', 22000, null, 'B0BXT9RV1X',
         '水着姿の海夢を立体化した 1/7 スケールフィギュア。ANIPLEX+ で予約販売されたモデル。'],
    ];
    $st = $pdo->prepare('INSERT INTO figures (slug,title,series,character,maker,type,ref_price,release,asin,description)
                         VALUES (?,?,?,?,?,?,?,?,?,?)');
    foreach ($figures as $f) {
        $st->execute($f);
    }

    // ここから下は見た目確認用のサンプル。実在の投稿者・記事ではない。
    $src = $pdo->prepare('INSERT INTO sources (figure_id,kind,title,author,url,youtube_id,excerpt,is_sample)
                          VALUES (?,?,?,?,?,?,?,1)');
    foreach ([1, 2, 3] as $fid) {
        $src->execute([$fid, 'youtube', '開封レビュー動画（サンプル枠）', 'サンプルチャンネル', null, null, null]);
        $src->execute([$fid, 'youtube', '360度ぐるっと紹介（サンプル枠）', 'サンプルチャンネル2', null, null, null]);
        $src->execute([$fid, 'blog', '届いたので写真多めでレビュー（サンプル）', 'サンプルブログ', null, null,
            '顔の塗りがとても丁寧で、写真で見るより実物の方がかわいいと感じました。台座もしっかりしています。']);
    }

    $rv = $pdo->prepare('INSERT INTO reviews (figure_id,nickname,rating,sculpt,paint,likeness,body,is_sample,created_at)
                         VALUES (?,?,?,?,?,?,?,1,?)');
    $rv->execute([1, 'サンプル太郎', 5, 5, 4, 5, '表情パーツが多くて遊べます。机に置くとちょうどいい大きさ。', '2026-11-28 21:10:00']);
    $rv->execute([1, 'サンプル花子', 4, 4, 4, 5, '髪のグラデーションがきれい。ただ前髪パーツの付け替えに少しコツがいります。', '2026-12-02 19:45:00']);
    $rv->execute([2, 'サンプル次郎', 5, 5, 5, 5, '制服のしわまで作り込まれていて満足。箱も大きいので置き場所は考えた方がいいです。', '2026-12-05 22:30:00']);
    $rv->execute([3, 'サンプル三郎', 4, 5, 4, 4, '肌の塗装がなめらか。値段なりの満足感があります。', '2026-12-07 20:05:00']);
}
