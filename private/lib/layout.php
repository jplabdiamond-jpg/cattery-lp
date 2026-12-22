<?php
require_once __DIR__ . '/util.php';

const FONTS_HREF = 'https://fonts.googleapis.com/css2?family=Shippori+Mincho:wght@400;500;600;700&family=Zen+Old+Mincho:wght@400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&display=swap';

const NAV = [
    ['/#about',   'わたしたち'],
    ['/#kittens', '子猫'],
    ['/#voices',  'お客様の声'],
    ['/blog/',    'ブログ'],
    ['/#ig',      'Instagram'],
];

/** ブログ各ページの外枠。トップページと同じトークン（assets/tokens.css）を読む。 */
function render_page(array $o): void {
    $title       = $o['title'];
    $description = $o['description'] ?? '';
    $canonical   = $o['canonical'] ?? '';
    $head        = $o['head'] ?? '';
    $body        = $o['body'] ?? '';
    if (!empty($o['status'])) http_response_code($o['status']);
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($title) ?></title>
<?php if ($description): ?><meta name="description" content="<?= esc($description) ?>">
<?php endif; ?>
<?php if ($canonical): ?><link rel="canonical" href="<?= esc($canonical) ?>">
<?php endif; ?>
<?php if (!empty($o['noindex'])): ?><meta name="robots" content="noindex">
<?php endif; ?>
<meta property="og:type" content="article">
<meta property="og:title" content="<?= esc($title) ?>">
<?php if ($description): ?><meta property="og:description" content="<?= esc($description) ?>">
<?php endif; ?>
<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="<?= FONTS_HREF ?>" rel="stylesheet">
<link rel="stylesheet" href="/assets/tokens.css">
<link rel="stylesheet" href="/assets/blog.css?v=20261223">
<?= $head ?>
</head>
<body>
<header>
  <div class="bar">
    <a href="/" aria-label="mememaru cattery トップへ"><img class="blogo" src="/logo.webp" alt="MemeMaru Family" width="920" height="100"></a>
    <nav><?php foreach (NAV as [$h, $t]): ?><a href="<?= esc($h) ?>"><?= esc($t) ?></a><?php endforeach; ?></nav>
  </div>
</header>
<?= $body ?>
<footer>
  <img class="flogo" src="/logo.webp" alt="MemeMaru Family" width="920" height="100">
  <div>一頭一頭と、ていねいに。</div>
  <div class="cp en">© <?= date('Y') ?> mememaru cattery</div>
</footer>
</body>
</html>
<?php
}

function site_url(): string {
    return rtrim(cfg()['site_url'] ?? '', '/');
}
