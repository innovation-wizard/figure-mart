<?php
declare(strict_types=1);
require __DIR__ . '/../src/helpers.php';

$figures = all_figures();
layout_head(config('site_name'));
?>
<section class="hero">
  <h1>その着せ替え人形は恋をする のフィギュア</h1>
  <p>みんなのレビュー、YouTube の紹介動画、ブログ記事を1ページにまとめています。</p>
</section>

<ul class="cards">
<?php foreach ($figures as $f): ?>
  <li class="card">
    <a class="card-img" href="/figure.php?slug=<?= h($f['slug']) ?>" aria-label="<?= h($f['title']) ?>">
      <span><?= h($f['type']) ?></span>
    </a>
    <div class="card-body">
      <p class="maker"><?= h($f['maker']) ?></p>
      <h2><a href="/figure.php?slug=<?= h($f['slug']) ?>"><?= h($f['title']) ?></a></h2>
      <p class="score">
        <?php if ($f['review_count'] > 0): ?>
          <span class="stars"><?= stars((float) $f['avg_rating']) ?></span>
          <?= number_format((float) $f['avg_rating'], 1) ?>
          <small>（<?= (int) $f['review_count'] ?>件）</small>
        <?php else: ?>
          <small>レビューはまだありません</small>
        <?php endif; ?>
      </p>
      <a class="btn-amazon" href="<?= h(amazon_url($f['asin'])) ?>" target="_blank" rel="sponsored noopener">Amazonで見る</a>
    </div>
  </li>
<?php endforeach; ?>
</ul>
<?php layout_foot();
