<?php
/* 手元の検証用ルーター（php -S 用）。本番では .htaccess が同じ役割をする。
   デプロイ対象には含めない。 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';

if (preg_match('#^/api/(.*)$#', $path, $m)) {
    $_GET['_r'] = $m[1];
    require __DIR__ . '/../api/index.php';
    return true;
}
if (preg_match('#^/blog/?$#', $path)) { require __DIR__ . '/../blog/index.php'; return true; }
if (preg_match('#^/blog/([A-Za-z0-9._-]+)/?$#', $path, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/../blog/post.php';
    return true;
}
if ($path === '/') { require __DIR__ . '/../index.html'; return true; }
if ($path === '/admin' || $path === '/admin/') { require __DIR__ . '/../admin/index.html'; return true; }
return false;                                   // それ以外は静的ファイルとして配信
