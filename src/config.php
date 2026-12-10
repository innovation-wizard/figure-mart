<?php
declare(strict_types=1);

// サイト全体の設定。本番では環境変数から読み込む想定。
return [
    'site_name'  => 'フィギュアレビュー帳',
    // Amazon アソシエイトのトラッキングID。取得したら環境変数 AMAZON_TAG に入れる。
    'amazon_tag' => getenv('AMAZON_TAG') ?: 'yourtag-22',
    'db_path'    => __DIR__ . '/../data/site.sqlite',
];
