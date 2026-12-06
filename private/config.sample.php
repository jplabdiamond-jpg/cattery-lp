<?php
/* 接続設定。このファイルをコピーして private/config.php を作り、パスワードを記入する。
   config.php は Git に含めない（.gitignore 済み）。 */

return [
    // Xserver（サーバーID xs820407）で作成済みの値
    'db' => [
        'driver' => 'mysql',
        'host'   => 'localhost',          // サーバーパネル「MySQL情報」の表示どおり
        'name'   => 'xs820407_cattery',
        'user'   => 'xs820407_cattery',
        'pass'   => 'ここにMySQLユーザーのパスワードを記入',
    ],

    // 問い合わせフォームの送信先
    'contact_to'   => 'after@mememarufamily.jp',
    // 送信元。受信側と同じドメインのアドレスにする（なりすまし判定を避けるため）
    'contact_from' => 'info@mememarufamily.jp',

    // 記事ファイル（content/posts/*.md）の取り込み用トークン。
    // GitHub の Secret SYNC_TOKEN と同じ値にする。長い乱数にすること（例: openssl rand -hex 32）
    'sync_token' => '',

    'site_name' => 'mememaru cattery',
    'site_url'  => 'https://mememarufamily.jp',
];
