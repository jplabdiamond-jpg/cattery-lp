<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/util.php';

/* ログインとセッション。パスワードは password_hash() のハッシュだけを保存し、
   平文はどこにも残さない。制作側もクライアントのパスワードを知らない。 */

const SESSION_DAYS = 30;
const COOKIE_NAME  = 'cattery_session';

function random_token(int $bytes = 32): string {
    return bin2hex(random_bytes($bytes));
}

function session_cookie(string $token, int $maxAge): void {
    setcookie(COOKIE_NAME, $token, [
        'expires'  => $maxAge > 0 ? time() + $maxAge : 1,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),   // 本番は常にhttpsなのでSecureが付く
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function create_session(int $userId): void {
    $token = random_token();
    db_run('INSERT INTO sessions (token, user_id, expires_at, created_at) VALUES (?,?,?,?)',
        [$token, $userId, gmdate('Y-m-d\TH:i:s\Z', time() + SESSION_DAYS * 86400), now_iso()]);
    session_cookie($token, SESSION_DAYS * 86400);
}

function destroy_session(): void {
    $token = $_COOKIE[COOKIE_NAME] ?? '';
    if ($token !== '') db_run('DELETE FROM sessions WHERE token = ?', [$token]);
    session_cookie('', 0);
}

function current_user(): ?array {
    $token = $_COOKIE[COOKIE_NAME] ?? '';
    if ($token === '') return null;
    $row = db_one(
        'SELECT u.id, u.email, u.name, s.expires_at
           FROM sessions s JOIN users u ON u.id = s.user_id
          WHERE s.token = ?', [$token]);
    if (!$row) return null;
    if (strtotime($row['expires_at']) < time()) {      // 期限切れは掃除して未ログイン扱い
        db_run('DELETE FROM sessions WHERE token = ?', [$token]);
        return null;
    }
    return ['id' => (int)$row['id'], 'email' => $row['email'], 'name' => $row['name']];
}

/** ログイン必須のAPIの先頭で呼ぶ。 */
function require_user(): array {
    $u = current_user();
    if (!$u) json_err(401, 'ログインが必要です');
    return $u;
}
