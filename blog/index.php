<?php
declare(strict_types=1);
$lib = __DIR__ . '/../private/lib';
require_once $lib . '/db.php';
require_once $lib . '/layout.php';

const PER_PAGE = 10;

$page  = max(1, (int)($_GET['p'] ?? 1));
// 予約公開。published_at が未来の記事は時刻が来るまで出さない（文字列比較で足りるISO8601・UTC）
$now = now_iso();
$total = (int)(db_one("SELECT COUNT(*) AS n FROM posts
                        WHERE status='published' AND published_at IS NOT NULL
                          AND published_at <= ?", [$now])['n'] ?? 0);
$offset = ($page - 1) * PER_PAGE;
$posts = db_all("SELECT slug, title, category, excerpt, cover, published_at FROM posts
                  WHERE status='published' AND published_at IS NOT NULL
                    AND published_at <= ?
                  ORDER BY published_at DESC LIMIT " . PER_PAGE . " OFFSET $offset", [$now]);
$last = max(1, (int)ceil($total / PER_PAGE));

ob_start(); ?>
<main class="wrap">
  <div class="phead"><span class="en">Blog &amp; News</span><h1>子猫たちの成長記録・お知らせ</h1>
    <p>日々の様子やお迎えのご案内をお届けしています。</p></div>
<?php if ($posts): ?>
  <div class="list">
<?php foreach ($posts as $p): ?>
    <a class="entry" href="/blog/<?= esc($p['slug']) ?>">
      <div class="thumb"><div class="in"><?php if ($p['cover']): ?><img src="/<?= esc($p['cover']) ?>" alt="" loading="lazy" decoding="async"><?php else: ?><span class="ph">photo</span><?php endif; ?></div></div>
      <div>
        <span class="date en"><?= esc(fmt_date($p['published_at'])) ?></span><span class="cat"><?= esc($p['category']) ?></span>
        <h2><?= esc($p['title']) ?></h2>
        <?php if ($p['excerpt']): ?><p><?= esc($p['excerpt']) ?></p><?php endif; ?>
      </div>
    </a>
<?php endforeach; ?>
  </div>
<?php if ($last > 1): ?>
  <nav class="pager">
<?php for ($n = 1; $n <= $last; $n++): ?>
<?php if ($n === $page): ?><span class="cur"><?= $n ?></span><?php else: ?><a href="/blog/<?= $n === 1 ? '' : '?p=' . $n ?>"><?= $n ?></a><?php endif; ?>
<?php endfor; ?>
  </nav>
<?php endif; ?>
<?php else: ?>
  <p class="empty">記事はまだありません。<br>最新の様子は<a href="https://www.instagram.com/mememarufamily/" target="_blank" rel="noopener">Instagram</a>でご覧いただけます。</p>
<?php endif; ?>
  <div class="foot-nav"><a class="thin-btn" href="/">トップページへ戻る</a></div>
</main>
<?php
render_page([
    'title'       => 'ブログ｜mememaru cattery',
    'description' => '子猫たちの成長記録、お迎えのご案内、猫舎からのお知らせ。',
    'canonical'   => site_url() . '/blog/' . ($page === 1 ? '' : '?p=' . $page),
    'body'        => ob_get_clean(),
]);
