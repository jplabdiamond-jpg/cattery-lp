<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/util.php';

/** 問い合わせフォーム。内容をDBに残したうえで、クライアントのアドレスへ送る。
    メールが届かなかった場合でも問い合わせが消えないようにしてある。 */
function api_contact(): void {
    $b = json_in();
    $name    = trim((string)($b['name'] ?? ''));
    $email   = trim((string)($b['email'] ?? ''));
    $message = trim((string)($b['message'] ?? ''));
    $hp      = trim((string)($b['website'] ?? ''));   // 人には見えない囮の入力欄

    if ($hp !== '') json_out(['ok' => true]);          // 自動投稿。成功を装って捨てる
    if ($name === '' || $email === '' || $message === '') json_err(400, 'すべての項目をご入力ください');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))      json_err(400, 'メールアドレスの形式をご確認ください');
    if (mb_strlen($message) > 4000)                      json_err(400, 'お問い合わせ内容が長すぎます');
    // ヘッダーインジェクション対策。改行を含む名前やアドレスは受け付けない
    if (preg_match('/[\r\n]/', $name . $email))          json_err(400, '入力内容をご確認ください');

    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $recent = db_one('SELECT COUNT(*) AS n FROM inquiries WHERE ip = ? AND created_at > ?',
        [$ip, gmdate('Y-m-d\TH:i:s\Z', time() - 600)]);
    if (($recent['n'] ?? 0) >= 5) json_err(429, '送信が集中しています。しばらく置いてからお試しください');

    db_run('INSERT INTO inquiries (name, email, message, ip, created_at) VALUES (?,?,?,?,?)',
        [$name, $email, $message, $ip, now_iso()]);

    $c = cfg();
    $subject = 'サイトからお問い合わせ: ' . mb_substr($name, 0, 30, 'UTF-8') . ' 様';
    $body = "サイトのお問い合わせフォームから届きました。\n\n"
          . "お名前: {$name}\n"
          . "メール: {$email}\n"
          . "受信日時: " . date('Y-m-d H:i') . "\n\n"
          . "――― お問い合わせ内容 ―――\n{$message}\n";

    $headers = [
        'From'         => mb_encode_mimeheader($c['site_name'], 'UTF-8') . ' <' . $c['contact_from'] . '>',
        'Reply-To'     => $email,
        'Content-Type' => 'text/plain; charset=UTF-8',
    ];
    $sent = @mail($c['contact_to'], mb_encode_mimeheader($subject, 'UTF-8'), $body, $headers);

    // 送信に失敗してもDBには残っているので、利用者にはエラーを見せない
    json_out(['ok' => true, 'mailed' => (bool)$sent]);
}
