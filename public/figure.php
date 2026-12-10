<?php
declare(strict_types=1);
require __DIR__ . '/../src/helpers.php';

$fig = find_figure((string) ($_GET['slug'] ?? ''));
if (!$fig) {
    http_response_code(404);
    layout_head('見つかりません');
    echo '<p class="empty">フィギュアが見つかりません。<a href="/">一覧へ戻る</a></p>';
    layout_foot();
    exit;
}

// レビュー投稿（POST → 保存 → リダイレクト）
$errors = [];
$old = ['nickname' => '', 'body' => '', 'rating' => 5, 'sculpt' => 5, 'paint' => 5, 'likeness' => 5];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = array_merge($old, array_map(fn($v) => is_string($v) ? trim($v) : '', $_POST));
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'もう一度送信してください。';
    }
    if ($old['nickname'] === '' || mb_strlen($old['nickname']) > 30) {
        $errors[] = 'ニックネームは1〜30文字で入力してください。';
    }
    if (mb_strlen($old['body']) < 10 || mb_strlen($old['body']) > 2000) {
        $errors[] = 'レビュー本文は10〜2000文字で入力してください。';
    }
    foreach (['rating', 'sculpt', 'paint', 'likeness'] as $k) {
        $old[$k] = (int) $old[$k];
        if ($old[$k] < 1 || $old[$k] > 5) {
            $errors[] = '評価は1〜5で選んでください。';
            break;
        }
    }
    if (!$errors) {
        db()->prepare('INSERT INTO reviews (figure_id,nickname,rating,sculpt,paint,likeness,body) VALUES (?,?,?,?,?,?,?)')
            ->execute([$fig['id'], $old['nickname'], $old['rating'], $old['sculpt'], $old['paint'], $old['likeness'], $old['body']]);
        header('Location: /figure.php?slug=' . rawurlencode($fig['slug']) . '&posted=1#reviews');
        exit;
    }
}

$sum     = review_summary((int) $fig['id']);
$videos  = figure_sources((int) $fig['id'], 'youtube');
$blogs   = figure_sources((int) $fig['id'], 'blog');
$reviews = figure_reviews((int) $fig['id']);
$amazon  = amazon_url($fig['asin']);
$axes    = ['sculpt' => '造形', 'paint' => '塗装', 'likeness' => '再現度'];

layout_head($fig['title']);
?>
<p class="crumb"><a href="/">一覧</a> › <?= h($fig['series']) ?></p>

<section class="product">
  <div class="product-img"><span><?= h($fig['type']) ?></span><small>商品画像は Amazon PA-API から取得予定</small></div>
  <div class="product-info">
    <p class="maker"><?= h($fig['maker']) ?> / <?= h($fig['series']) ?></p>
    <h1><?= h($fig['title']) ?></h1>
    <div class="summary">
      <?php if ($sum['n'] > 0): ?>
        <div class="big"><?= number_format((float) $sum['rating'], 1) ?></div>
        <div>
          <div class="stars"><?= stars((float) $sum['rating']) ?></div>
          <small><?= (int) $sum['n'] ?>件のレビュー</small>
        </div>
      <?php else: ?>
        <small>レビューはまだありません</small>
      <?php endif; ?>
    </div>
    <?php if ($sum['n'] > 0): ?>
    <dl class="bars">
      <?php foreach ($axes as $k => $label): ?>
        <dt><?= $label ?></dt>
        <dd><span style="width:<?= round((float) $sum[$k] / 5 * 100) ?>%"></span><b><?= number_format((float) $sum[$k], 1) ?></b></dd>
      <?php endforeach; ?>
    </dl>
    <?php endif; ?>
    <p><?= h($fig['description']) ?></p>
    <table class="spec">
      <tr><th>メーカー</th><td><?= h($fig['maker']) ?></td></tr>
      <tr><th>種類</th><td><?= h($fig['type']) ?></td></tr>
      <tr><th>参考価格</th><td><?= yen($fig['ref_price'] !== null ? (int) $fig['ref_price'] : null) ?>（メーカー発表・税込）</td></tr>
    </table>
    <a class="btn-amazon big-btn" href="<?= h($amazon) ?>" target="_blank" rel="sponsored noopener">Amazonで価格と在庫を見る</a>
  </div>
</section>

<section class="block">
  <h2>YouTube のレビュー動画</h2>
  <div class="videos">
  <?php foreach ($videos as $v): ?>
    <figure class="video">
      <?php if ($v['youtube_id']): ?>
        <iframe src="https://www.youtube-nocookie.com/embed/<?= h($v['youtube_id']) ?>" title="<?= h($v['title']) ?>"
                loading="lazy" allowfullscreen></iframe>
      <?php else: ?>
        <div class="video-ph">▶<small>ここに YouTube の公式埋め込みが入ります</small></div>
      <?php endif; ?>
      <figcaption><?= h($v['title']) ?><small><?= h($v['author']) ?></small></figcaption>
    </figure>
  <?php endforeach; ?>
  </div>
</section>

<section class="block">
  <h2>ブログでの紹介</h2>
  <?php foreach ($blogs as $b): ?>
    <blockquote class="quote">
      <p><?= h($b['excerpt']) ?></p>
      <footer>出典：<?= $b['url'] ? '<a href="' . h($b['url']) . '" target="_blank" rel="noopener">' . h($b['title']) . '</a>' : h($b['title']) ?>
        （<?= h($b['author']) ?>）<?= $b['is_sample'] ? '<span class="sample">サンプル</span>' : '' ?></footer>
    </blockquote>
  <?php endforeach; ?>
</section>

<section class="block" id="reviews">
  <h2>みんなのレビュー</h2>
  <?php if (isset($_GET['posted'])): ?><p class="notice">レビューを投稿しました。ありがとうございます。</p><?php endif; ?>
  <?php foreach ($reviews as $r): ?>
    <article class="review">
      <header>
        <span class="stars"><?= stars((float) $r['rating']) ?></span>
        <b><?= h($r['nickname']) ?></b>
        <time><?= h(substr($r['created_at'], 0, 10)) ?></time>
        <?= $r['is_sample'] ? '<span class="sample">サンプル</span>' : '' ?>
      </header>
      <p class="sub">造形 <?= (int) $r['sculpt'] ?> ・ 塗装 <?= (int) $r['paint'] ?> ・ 再現度 <?= (int) $r['likeness'] ?></p>
      <p><?= nl2br(h($r['body'])) ?></p>
    </article>
  <?php endforeach; ?>

  <form class="post" method="post" action="#reviews">
    <h3>レビューを書く</h3>
    <?php foreach ($errors as $e): ?><p class="error"><?= h($e) ?></p><?php endforeach; ?>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label>ニックネーム<input name="nickname" maxlength="30" required value="<?= h((string) $old['nickname']) ?>"></label>
    <div class="selects">
      <?php foreach (['rating' => '総合'] + $axes as $k => $label): ?>
        <label><?= $label ?>
          <select name="<?= $k ?>">
            <?php for ($i = 5; $i >= 1; $i--): ?>
              <option value="<?= $i ?>" <?= (int) $old[$k] === $i ? 'selected' : '' ?>><?= str_repeat('★', $i) ?></option>
            <?php endfor; ?>
          </select>
        </label>
      <?php endforeach; ?>
    </div>
    <label>レビュー<textarea name="body" rows="5" minlength="10" maxlength="2000" required
      placeholder="造形や塗装、サイズ感など、実物を見て感じたことを書いてください"><?= h((string) $old['body']) ?></textarea></label>
    <button type="submit">投稿する</button>
  </form>
</section>

<aside class="sticky-buy">
  <span><?= h($fig['title']) ?></span>
  <a class="btn-amazon" href="<?= h($amazon) ?>" target="_blank" rel="sponsored noopener">Amazonで見る</a>
</aside>
<?php layout_foot();
