<?php
/* 記事ファイル（content/posts/*.md）をMySQLへ取り込む。
   GitHub Actions が配送のあとに POST /api/sync を叩く。

   - 認証はトークン1本（private/config.php の sync_token）。ログインCookieは使わない
   - slug は「ファイル名」で決まる。同じファイルを何度取り込んでも結果は同じ（冪等）
   - 公開日時が未来の記事も入れる。表示側が published_at <= 現在時刻 で絞るため、
     時刻が来たら自動的にサイトへ出る（1日3記事などの予約公開はこれで足りる）
   - ファイルに無いslugの記事は触らない。クライアントがダッシュボードから
     投稿した記事を、この取り込みが消したり書き換えたりしないようにしている */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/util.php';
require_once __DIR__ . '/api_posts.php';          // CATEGORIES

const SYNC_DIR  = __DIR__ . '/../../content/posts';
const SYNC_ZONE = 'Asia/Tokyo';                   // 記事ファイルの publish はJSTで書く

/** 取り込み用トークン。配送のたびにActionsが置く private/sync_token.txt を優先し、
    無ければ private/config.php の sync_token を使う（手で設定したい場合の受け皿）。 */
function sync_token_want(): string {
    $f = __DIR__ . '/../sync_token.txt';
    if (is_file($f)) {
        $v = trim((string)file_get_contents($f));
        if ($v !== '') return $v;
    }
    return trim((string)(cfg()['sync_token'] ?? ''));
}

function sync_token_ok(): bool {
    $want = sync_token_want();
    if ($want === '') return false;

    // XserverはPHPがCGI実行のため Authorization がPHPへ渡らないことがある。
    // .htaccess で REDIRECT_HTTP_AUTHORIZATION に写しているが、
    // 確実な X-Sync-Token ヘッダーも受け取れるようにしておく。
    $got = trim((string)($_SERVER['HTTP_X_SYNC_TOKEN'] ?? ''));
    if ($got === '') {
        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $k) {
            if (preg_match('/^Bearer\s+(.+)$/i', trim((string)($_SERVER[$k] ?? '')), $m)) {
                $got = trim($m[1]);
                break;
            }
        }
    }

    return $got !== '' && hash_equals($want, $got);
}

/** `publish: 2026-12-08 09:00`（JST）→ `2026-12-08T00:00:00Z` */
function sync_to_utc(string $v): ?string {
    $v = trim($v);
    if ($v === '') return null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $v .= ' 09:00';   // 時刻省略時は朝9時
    try {
        $d = new DateTimeImmutable($v, new DateTimeZone(SYNC_ZONE));
    } catch (Throwable) {
        return null;
    }
    return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
}

/** フロントマター付きのテキストを分解する。 */
function sync_parse(string $raw): array {
    $raw  = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;     // BOM
    $meta = [];
    $body = $raw;

    if (preg_match('/^---\R(.*?)\R---\R?(.*)$/su', $raw, $m)) {
        foreach (preg_split('/\R/u', $m[1]) ?: [] as $line) {
            if (!preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*:\s*(.*)$/u', $line, $kv)) continue;
            $val = trim($kv[2]);
            $val = preg_replace('/^["\'](.*)["\']$/u', '$1', $val) ?? $val;
            $meta[strtolower($kv[1])] = $val;
        }
        $body = $m[2];
    }
    return [$meta, trim($body)];
}

/** 取り込みがなぜ通らないかを切り分けるための確認用。トークンの値は返さない。 */
function api_sync_check(): void {
    $f = __DIR__ . '/../sync_token.txt';
    $cfgTok = '';
    try { $cfgTok = trim((string)(cfg()['sync_token'] ?? '')); } catch (Throwable) {}
    $raw = is_readable($f) ? (string)file_get_contents($f) : null;

    json_out([
        'token_file' => [
            'path'     => 'private/sync_token.txt',
            'exists'   => file_exists($f),
            'readable' => is_readable($f),
            'bytes'    => $raw === null ? null : strlen($raw),
            'length'   => $raw === null ? null : strlen(trim($raw)),
        ],
        'config_sync_token' => ['set' => $cfgTok !== '', 'length' => strlen($cfgTok)],
        'source'   => sync_token_want() === '' ? 'none' : ($raw !== null && trim($raw) !== '' ? 'file' : 'config'),
        // どのヘッダーがPHPまで届いたか（値は返さない）
        'headers' => [
            'x_sync_token'                 => isset($_SERVER['HTTP_X_SYNC_TOKEN']),
            'authorization'                => isset($_SERVER['HTTP_AUTHORIZATION']),
            'redirect_authorization'       => isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION']),
        ],
        'articles' => count(glob(SYNC_DIR . '/*.md') ?: []),
        'now'      => now_iso(),
    ]);
}

function api_sync(): void {
    if (!sync_token_ok()) json_err(401, '取り込み用トークンが一致しません');

    $files = glob(SYNC_DIR . '/*.md') ?: [];
    sort($files);
    if (!$files) json_out(['ok' => true, 'total' => 0, 'note' => 'content/posts に記事ファイルがありません']);

    $dry = ($_GET['dry'] ?? '') === '1';
    $res = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => [], 'protected' => [], 'posts' => []];

    foreach ($files as $file) {
        $name = basename($file, '.md');
        [$meta, $body] = sync_parse((string)file_get_contents($file));

        $slug  = preg_replace('/[^A-Za-z0-9._-]/', '', (string)($meta['slug'] ?? $name)) ?? '';
        $title = trim((string)($meta['title'] ?? ''));
        $pub   = sync_to_utc((string)($meta['publish'] ?? $meta['published_at'] ?? ''));

        if ($slug === '' || $title === '' || $body === '' || $pub === null) {
            $res['skipped'][] = ['file' => basename($file), 'reason' => 'title / publish / 本文のいずれかが足りません'];
            continue;
        }

        $cat     = in_array($meta['category'] ?? '', CATEGORIES, true) ? $meta['category'] : 'お知らせ';
        $excerpt = mb_substr(trim((string)($meta['excerpt'] ?? '')) ?: make_excerpt($body), 0, 120, 'UTF-8');
        $cover   = trim((string)($meta['cover'] ?? '')) ?: null;
        $now     = now_iso();

        $cur = db_one('SELECT id, title, category, excerpt, body, cover, status, published_at
                         FROM posts WHERE slug = ?', [$slug]);

        if ($cur === null) {
            if (!$dry) {
                db_run('INSERT INTO posts (slug, title, category, excerpt, body, cover, status,
                                           published_at, created_at, updated_at)
                        VALUES (?,?,?,?,?,?,?,?,?,?)',
                    [$slug, $title, $cat, $excerpt, $body, $cover, 'published', $pub, $now, $now]);
            }
            $res['created']++;
            $res['posts'][] = ['slug' => $slug, 'publish' => $pub, 'action' => 'created'];
            continue;
        }

        $same = $cur['title'] === $title && $cur['category'] === $cat && $cur['excerpt'] === $excerpt
             && $cur['body'] === $body && (string)$cur['cover'] === (string)$cover
             && $cur['status'] === 'published' && $cur['published_at'] === $pub;

        if ($same) { $res['unchanged']++; continue; }

        // 公開済みの記事はダッシュボードでの編集（タイトル・写真の差し替えなど）が
        // 入っている可能性が高いので、ファイル側で上書きしない。
        // どうしてもファイルを正にしたいときだけ、フロントマターに force: true を書く。
        $forceVal = strtolower(trim((string)($meta['force'] ?? '')));
        $force    = in_array($forceVal, ['1', 'true', 'yes'], true);

        if (!$force && (string)$cur['published_at'] <= $now) {
            // force: cover だけはサムネイルの差し替えを許す。
            // タイトル・本文・抜粋には触れないので、ダッシュボードでの編集は残る
            if ($forceVal === 'cover' && (string)$cur['cover'] !== (string)$cover) {
                db_run('UPDATE posts SET cover=?, updated_at=? WHERE slug=?', [$cover, $now, $slug]);
                $res['updated']++;
                $res['posts'][] = ['slug' => $slug, 'action' => 'cover-updated'];
                continue;
            }
            $res['protected'][] = ['slug' => $slug, 'reason' => '公開済みのため上書きしません（ダッシュボード側を正とします）'];
            continue;
        }

        if (!$dry) {
            db_run('UPDATE posts SET title=?, category=?, excerpt=?, body=?, cover=?,
                                     status=?, published_at=?, updated_at=? WHERE slug=?',
                [$title, $cat, $excerpt, $body, $cover, 'published', $pub, $now, $slug]);
        }
        $res['updated']++;
        $res['posts'][] = ['slug' => $slug, 'publish' => $pub, 'action' => 'updated'];
    }

    $res['total'] = count($files);
    $res['dry']   = $dry;
    $res['ok']    = true;
    json_out($res);
}
