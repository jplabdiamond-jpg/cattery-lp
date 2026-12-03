<?php
require_once __DIR__ . '/auth.php';

const UPLOAD_TYPES = ['image/webp' => 'webp', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
const UPLOAD_MAX   = 8 * 1024 * 1024;

function api_upload(): void {
    require_user();

    $f = $_FILES['file'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        json_err(400, '画像が選択されていません');
    }
    if ($f['size'] > UPLOAD_MAX) json_err(413, '画像は8MBまでです');

    // ブラウザ申告のtypeは信用せず、中身から判定する
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    $ext  = UPLOAD_TYPES[$mime] ?? null;
    if (!$ext) json_err(415, 'JPEG・PNG・WebPのいずれかを選んでください');

    $dir = __DIR__ . '/../../uploads/posts/' . gmdate('Y-m');
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) json_err(500, '保存先を作成できませんでした');

    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) json_err(500, '画像を保存できませんでした');
    @chmod("$dir/$name", 0644);

    $key = 'uploads/posts/' . gmdate('Y-m') . '/' . $name;
    json_out(['key' => $key, 'url' => '/' . $key], 201);
}
