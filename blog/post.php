<?php
declare(strict_types=1);
$lib = __DIR__ . '/../private/lib';
require_once $lib . '/db.php';
require_once $lib . '/layout.php';

$slug = (string)($_GET['slug'] ?? '');
$now  = now_iso();                       // 予約公開。時刻が来ていない記事は404にする
$post = db_one("SELECT * FROM posts
                 WHERE slug = ? AND status='published' AND published_at IS NOT NULL
                   AND published_at <= ?", [$slug, $now]);

if (!$post) {
    ob_start(); ?>
<main class="wrap"><div class="phead"><span class="en">Not Found</span>
  <h1>記事が見つかりませんでした</h1><p>削除されたか、URLが変わっている可能性があります。</p></div>
  <div class="foot-nav"><a class="thin-btn" href="/blog/">ブログ一覧へ</a><a class="thin-btn" href="/">トップページへ</a></div></main>
<?php
    render_page([
        'status' => 404, 'noindex' => true,
        'title'  => '記事が見つかりません｜mememaru cattery',
        'body'   => ob_get_clean(),
    ]);
    exit;
}

$prev = db_one("SELECT slug, title FROM posts WHERE status='published' AND published_at < ?
                 ORDER BY published_at DESC LIMIT 1", [$post['published_at']]);
$next = db_one("SELECT slug, title FROM posts WHERE status='published' AND published_at > ?
                   AND published_at <= ?
                 ORDER BY published_at ASC LIMIT 1", [$post['published_at'], $now]);

$ld = [
    '@context' => 'https://schema.org', '@type' => 'BlogPosting',
    'headline' => $post['title'],
    'datePublished' => $post['published_at'], 'dateModified' => $post['updated_at'],
    'mainEntityOfPage' => site_url() . '/blog/' . $post['slug'],
    'author' => ['@type' => 'Organization', 'name' => 'mememaru cattery'],
];
if ($post['cover']) $ld['image'] = site_url() . '/' . $post['cover'];

ob_start(); ?>
<main class="wrap"><article>
  <div class="meta"><span class="date en"><?= esc(fmt_date($post['published_at'])) ?></span><span class="cat"><?= esc($post['category']) ?></span></div>
  <h1><?= esc($post['title']) ?></h1>
<?php if ($post['cover']): ?>
  <div class="cover"><img src="/<?= esc($post['cover']) ?>" alt="<?= esc($post['title']) ?>"></div>
<?php endif; ?>
  <div class="body"><?= render_body((string)$post['body']) ?></div>

  <!-- 全記事の末尾に入る掲載サイトへのリンク -->
  <aside class="listing-links">
    <p class="ll-lead">子猫のご紹介は、掲載中の各サイトでもご覧いただけます。</p>
    <ul>
      <li><a href="https://www.koneko-navi.jp/breeder/1335" target="_blank" rel="noopener">子猫ブリーダーナビ<span>金子円ブリーダーのページ</span></a></li>
      <li><a href="https://www.koneko-breeder.com/breeder_z289159.html" target="_blank" rel="noopener">みんなの子猫ブリーダー<span>金子円ブリーダーのページ</span></a></li>
    </ul>
  </aside>

  <div class="sep"></div>
  <div class="foot-nav">
<?php if ($next): ?><a class="thin-btn" href="/blog/<?= esc($next['slug']) ?>">← 新しい記事</a><?php endif; ?>
    <a class="thin-btn" href="/blog/">ブログ一覧</a>
<?php if ($prev): ?><a class="thin-btn" href="/blog/<?= esc($prev['slug']) ?>">古い記事 →</a><?php endif; ?>
  </div>
</article></main>
<?php
render_page([
    'title'       => $post['title'] . '｜mememaru cattery',
    'description' => $post['excerpt'],
    'canonical'   => site_url() . '/blog/' . $post['slug'],
    'head'        => '<script type="application/ld+json">'
                     . str_replace('<', '\\u003c', json_encode($ld, JSON_UNESCAPED_UNICODE)) . '</script>',
    'body'        => ob_get_clean(),
]);
