<?php
/* /api/* の入口。.htaccess が全部ここへ回し、_r にパスが入る。
   URLの形はCloudflare版と同じにしてあるので、管理画面のJSは変更不要。 */

declare(strict_types=1);
$lib = __DIR__ . '/../private/lib';
require_once $lib . '/util.php';
require_once $lib . '/api_auth.php';
require_once $lib . '/api_posts.php';
require_once $lib . '/api_upload.php';
require_once $lib . '/api_contact.php';
require_once $lib . '/api_sync.php';

set_exception_handler(function (Throwable $e): void {
    error_log('[api] ' . $e->getMessage());
    json_err(500, 'サーバー側でエラーが発生しました');
});

$route  = trim((string)($_GET['_r'] ?? ''), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// /api/posts/123 のような可変部分を取り出す
if (preg_match('#^posts/(\d+)$#', $route, $m)) {
    match ($method) {
        'GET'    => api_post_get($m[1]),
        'PUT'    => api_post_update($m[1]),
        'DELETE' => api_post_delete($m[1]),
        default  => json_err(405, '許可されていないメソッドです'),
    };
}

match ("$method $route") {
    'POST login'        => api_login(),
    'POST logout'       => api_logout(),
    'GET me'            => api_me(),
    'GET setup'         => api_setup_get(),
    'POST setup'        => api_setup_post(),
    'GET posts'         => api_posts_list(),
    'POST posts'        => api_posts_create(),
    'POST upload'       => api_upload(),
    'GET public/posts'  => api_public_posts(),
    'POST contact'      => api_contact(),
    'POST sync'         => api_sync(),
    'GET sync'          => api_sync_check(),
    default             => json_err(404, '該当するAPIがありません'),
};
