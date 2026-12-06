<?php
require_once __DIR__ . '/auth.php';

const CATEGORIES = ['子猫日記', 'お迎えガイド', 'お知らせ'];

function api_posts_list(): void {
    require_user();
    json_out(['posts' => db_all(
        'SELECT id, slug, title, category, excerpt, cover, status, published_at, updated_at
           FROM posts ORDER BY COALESCE(published_at, updated_at) DESC')]);
}

function api_posts_create(): void {
    require_user();
    $b = json_in();
    $title = trim((string)($b['title'] ?? ''));
    if ($title === '') json_err(400, 'タイトルを入力してください');

    $status = ($b['status'] ?? '') === 'published' ? 'published' : 'draft';
    $body   = (string)($b['body'] ?? '');
    $now    = now_iso();
    $pub    = $status === 'published' ? ($b['published_at'] ?? $now) : null;
    $excerpt = trim((string)($b['excerpt'] ?? '')) ?: make_excerpt($body);

    db_run('INSERT INTO posts (slug, title, category, excerpt, body, cover, status, published_at, created_at, updated_at)
            VALUES (?,?,?,?,?,?,?,?,?,?)', [
        make_slug($title, $pub ?: $now), $title,
        in_array($b['category'] ?? '', CATEGORIES, true) ? $b['category'] : 'お知らせ',
        $excerpt, $body, $b['cover'] ?: null, $status, $pub, $now, $now,
    ]);
    json_out(['id' => (int)db()->lastInsertId()], 201);
}

function api_post_get(string $id): void {
    require_user();
    $post = db_one('SELECT * FROM posts WHERE id = ?', [$id]);
    if (!$post) json_err(404, '記事が見つかりません');
    json_out(['post' => $post]);
}

function api_post_update(string $id): void {
    require_user();
    $post = db_one('SELECT * FROM posts WHERE id = ?', [$id]);
    if (!$post) json_err(404, '記事が見つかりません');

    $b = json_in();
    $title = trim((string)($b['title'] ?? $post['title']));
    if ($title === '') json_err(400, 'タイトルを入力してください');

    $status = ($b['status'] ?? '') === 'published' ? 'published' : 'draft';
    $body   = $b['body'] ?? $post['body'];
    // 下書き→公開のときだけ公開日時を入れる。再編集で日付が動かないようにする
    $pub    = $status === 'published' ? ($post['published_at'] ?: ($b['published_at'] ?? now_iso())) : null;

    db_run('UPDATE posts SET title=?, category=?, excerpt=?, body=?, cover=?, status=?, published_at=?, updated_at=?
             WHERE id=?', [
        $title,
        in_array($b['category'] ?? '', CATEGORIES, true) ? $b['category'] : $post['category'],
        trim((string)($b['excerpt'] ?? '')) ?: make_excerpt($body),
        $body,
        array_key_exists('cover', $b) ? ($b['cover'] ?: null) : $post['cover'],
        $status, $pub, now_iso(), $id,
    ]);
    json_out(['ok' => true]);
}

function api_post_delete(string $id): void {
    require_user();
    $post = db_one('SELECT cover FROM posts WHERE id = ?', [$id]);
    if (!$post) json_err(404, '記事が見つかりません');
    db_run('DELETE FROM posts WHERE id = ?', [$id]);
    if ($post['cover']) {                      // 画像が消せなくても記事の削除は成立させる
        $f = __DIR__ . '/../../' . $post['cover'];
        if (is_file($f) && str_starts_with(realpath($f) ?: '', realpath(__DIR__ . '/../../uploads') ?: "\0")) {
            @unlink($f);
        }
    }
    json_out(['ok' => true]);
}

/** 公開済み記事。トップページの最新3件もこれを読む。認証なし。 */
function api_public_posts(): void {
    $limit = min((int)($_GET['limit'] ?? 3) ?: 3, 50);
    $rows = db_all(
        "SELECT slug, title, category, excerpt, cover, published_at
           FROM posts WHERE status = 'published' AND published_at IS NOT NULL
             AND published_at <= ?
          ORDER BY published_at DESC LIMIT $limit", [now_iso()]);   // $limit は上で整数に丸めている
    json_out(['posts' => $rows], 200, ['Cache-Control' => 'public, max-age=60']);
}
