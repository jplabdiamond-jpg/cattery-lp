<?php
/* 初回セットアップ。テーブルを作り、管理ユーザーを1人登録する。
   ユーザーが1人でも登録済みなら動かない（二度目以降は何もしない）。
   使い終わったらこのファイルを削除すること。 */

declare(strict_types=1);
$lib = __DIR__ . '/private/lib';
require_once $lib . '/db.php';
require_once $lib . '/util.php';

$msg = '';
$done = null;

function users_exist(): bool {
    try { return (int)(db_one('SELECT COUNT(*) AS n FROM users')['n'] ?? 0) > 0; }
    catch (Throwable) { return false; }      // テーブルがまだ無い＝未セットアップ
}

$locked = users_exist();

if (!$locked && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $name  = trim((string)($_POST['name'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'メールアドレスの形式をご確認ください';
    } else {
        try {
            // 行まるごとのコメントを落としてから ; で分割する
            $lines = preg_split('/\R/u', (string)file_get_contents(__DIR__ . '/schema/mysql.sql')) ?: [];
            $lines = array_filter($lines, fn($l) => !str_starts_with(trim($l), '--'));
            foreach (explode(';', implode("\n", $lines)) as $stmt) {
                if (trim($stmt) !== '') db()->exec($stmt);
            }
            $token = bin2hex(random_bytes(24));
            db_run('INSERT INTO users (email, name, setup_token, setup_expires, created_at) VALUES (?,?,?,?,?)',
                [$email, $name, $token, gmdate('Y-m-d\TH:i:s\Z', time() + 14 * 86400), now_iso()]);
            $done = rtrim(cfg()['site_url'], '/') . '/admin/?token=' . $token;
        } catch (Throwable $e) {
            $msg = '失敗しました: ' . $e->getMessage();
        }
    }
}
?><!DOCTYPE html>
<html lang="ja"><head><meta charset="UTF-8"><meta name="robots" content="noindex">
<title>初回セットアップ</title>
<style>
body{font-family:system-ui,sans-serif;max-width:640px;margin:60px auto;padding:0 20px;line-height:1.9;color:#333}
h1{font-size:20px} label{display:block;margin:16px 0 4px;font-size:13px;color:#666}
input{width:100%;padding:10px;font-size:15px;border:1px solid #ccc;border-radius:4px}
button{margin-top:20px;padding:10px 24px;font-size:15px;border:0;border-radius:4px;background:#4f7a3c;color:#fff;cursor:pointer}
.box{background:#f4f7f1;border:1px solid #cfe0c4;padding:16px;border-radius:4px;word-break:break-all}
.err{background:#fdf2f1;border:1px solid #e9cbc7;padding:12px;border-radius:4px}
code{background:#eee;padding:2px 6px;border-radius:3px}
</style></head><body>
<h1>mememaru cattery — 初回セットアップ</h1>
<?php if ($locked): ?>
  <p class="err">セットアップは完了済みです。<strong>このファイル（install.php）を削除してください。</strong></p>
<?php elseif ($done): ?>
  <p>テーブルを作成し、管理ユーザーを登録しました。</p>
  <p>下のURLを金子様にお送りください。開いてご自身でパスワードを決めていただきます（有効期限14日）。</p>
  <p class="box"><?= esc($done) ?></p>
  <p class="err">続けて <strong>install.php を削除</strong> してください。</p>
<?php else: ?>
  <?php if ($msg): ?><p class="err"><?= esc($msg) ?></p><?php endif; ?>
  <p>管理ダッシュボードにログインする方のメールアドレスを登録します。パスワードはご本人が後から設定します。</p>
  <form method="post">
    <label for="email">メールアドレス</label>
    <input type="email" id="email" name="email" required>
    <label for="name">お名前（表示用・任意）</label>
    <input type="text" id="name" name="name" placeholder="金子様">
    <button type="submit">登録してURLを発行</button>
  </form>
<?php endif; ?>
</body></html>
