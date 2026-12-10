# フィギュアレビュー帳（見本）

フィギュアごとに「Amazon アフィリエイトリンク」「YouTube の紹介動画」「ブログからの引用」「ユーザーレビュー」を1ページにまとめるサイトの見本です。PHP 8 + SQLite、フレームワークなし。

## 動かし方

```sh
php -S localhost:8000 -t public
```

ブラウザで http://localhost:8000 を開きます。初回アクセスで `data/site.sqlite` が作られ、見本データが入ります。データを初期化したいときはこのファイルを消してください。

## 構成

```
public/            公開ディレクトリ（ドキュメントルート）
  index.php        フィギュア一覧
  figure.php       詳細ページ（動画・ブログ引用・レビュー一覧・投稿フォーム）
  assets/style.css
src/
  config.php       サイト名、Amazon アソシエイトタグ（環境変数 AMAZON_TAG）、DB パス
  db.php           PDO 接続、テーブル作成、見本データ
  helpers.php      エスケープ、Amazon URL 生成、取得系の関数、共通レイアウト
data/              SQLite ファイル（公開しない）
```

## テーブル

- `figures` 商品。`asin` から Amazon のリンクを作る
- `sources` 引用する外部レビュー。`kind` が `youtube`（`youtube_id` で埋め込み）か `blog`（`excerpt` と `url`）
- `reviews` 利用者のレビュー。総合・造形・塗装・再現度の5段階

## 見本データについて

- 商品3点は Amazon.co.jp に実在する公式品（グッドスマイルカンパニー、アニプレックス）の ASIN です。
- 動画・ブログ・レビューは見た目確認用のサンプルで、`is_sample = 1` が付いています。画面にも「サンプル」と表示されます。公開前に削除してください。
- 商品画像と価格は、Amazon の規約上 PA-API（Product Advertising API）から取得して表示する想定です。

## 今後の作業の候補

- Amazon PA-API で画像・価格を取得してキャッシュ
- YouTube Data API で商品名から動画を探し、管理画面で承認して `sources` に登録
- 管理画面（引用の追加、レビューの非表示）、スパム対策（reCAPTCHA など）、ログイン
- MySQL への移行（`src/db.php` の DSN とスキーマの型を変更）
