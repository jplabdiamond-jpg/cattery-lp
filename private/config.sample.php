<?php
/* 接続設定のひな形。これをコピーして private/config.php を作る。
   config.php は Git に含めない（.gitignore 済み）。 */

return [
    // Xserverのサーバーパネル「MySQL設定」で作成した値を入れる
    'db' => [
        'driver' => 'mysql',
        'host'   => 'mysqlXXXX.xserver.jp',   // MySQL情報タブに表示されるホスト名
        'name'   => 'xs820407_xxxx',
        'user'   => 'xs820407_xxxx',
        'pass'   => '',                        // 作成時に決めたパスワード
    ],

    // 問い合わせフォームの送信先
    'contact_to'   => 'after@mememarufamily.jp',
    // 送信元。受信側と同じドメインのアドレスにする（なりすまし判定を避けるため）
    'contact_from' => 'info@mememarufamily.jp',

    'site_name' => 'mememaru cattery',
    'site_url'  => 'https://mememarufamily.jp',
];
