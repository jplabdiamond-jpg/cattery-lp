<?php
require_once __DIR__ . '/auth.php';

function api_login(): void {
    $b = json_in();
    $email = strtolower(trim((string)($b['email'] ?? '')));
    $pass  = (string)($b['password'] ?? '');
    if ($email === '' || $pass === '') json_err(400, 'メールアドレスとパスワードを入力してください');

    $user = db_one('SELECT id, email, name, pass_hash FROM users WHERE email = ?', [$email]);
    // 存在しないメールでも必ずハッシュ計算を通し、応答時間でアカウントの有無が分からないようにする
    $hash = $user['pass_hash'] ?? '$2y$12$usuallyinvalidplaceholderhashvaluexxxxxxxxxxxxxxxxxxxxxxx';
    $ok = password_verify($pass, $hash);
    if (!$user || !$user['pass_hash'] || !$ok) json_err(401, 'メールアドレスまたはパスワードが違います');

    create_session((int)$user['id']);
    json_out(['user' => ['id' => (int)$user['id'], 'email' => $user['email'], 'name' => $user['name']]]);
}

function api_logout(): void {
    destroy_session();
    json_out(['ok' => true]);
}

function api_me(): void {
    json_out(['user' => current_user()]);
}

/** 初回パスワード設定用トークンの持ち主を返す。期限切れ・使用済みなら null。 */
function setup_user(string $token): ?array {
    if ($token === '') return null;
    $row = db_one('SELECT id, email, name, setup_expires FROM users WHERE setup_token = ?', [$token]);
    if (!$row) return null;
    if ($row['setup_expires'] && strtotime($row['setup_expires']) < time()) return null;
    return $row;
}

function api_setup_get(): void {
    $row = setup_user((string)($_GET['token'] ?? ''));
    if (!$row) json_err(404, 'このリンクは無効か、期限が切れています');
    json_out(['email' => $row['email'], 'name' => $row['name']]);
}

function api_setup_post(): void {
    $b = json_in();
    $row = setup_user((string)($b['token'] ?? ''));
    if (!$row) json_err(404, 'このリンクは無効か、期限が切れています');

    $pass = (string)($b['password'] ?? '');
    if (mb_strlen($pass) < 10) json_err(400, 'パスワードは10文字以上にしてください');

    db_run('UPDATE users SET pass_hash = ?, setup_token = NULL, setup_expires = NULL WHERE id = ?',
        [password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
    // 以前のセッションは無効化してから、設定した本人だけログイン状態にする
    db_run('DELETE FROM sessions WHERE user_id = ?', [$row['id']]);
    create_session((int)$row['id']);
    json_out(['ok' => true, 'email' => $row['email']]);
}
