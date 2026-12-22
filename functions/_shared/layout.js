import { esc } from './util.js';

const FONTS = 'https://fonts.googleapis.com/css2?family=Shippori+Mincho:wght@400;500;600;700&family=Zen+Old+Mincho:wght@400;500;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&display=swap';

export const NAV = [
  ['/#about', 'わたしたち'],
  ['/#kittens', '子猫'],
  ['/#voices', 'お客様の声'],
  ['/blog', 'ブログ'],
  ['/#ig', 'Instagram'],
];

/** ブログ各ページの外枠。LPと同じトークン（assets/tokens.css）を読む。 */
export function page({ title, description = '', canonical = '', body = '', head = '', status = 200, noindex = false }) {
  const html = `<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>${esc(title)}</title>
${description ? `<meta name="description" content="${esc(description)}">` : ''}
${canonical ? `<link rel="canonical" href="${esc(canonical)}">` : ''}
${noindex ? '<meta name="robots" content="noindex">' : ''}
<meta property="og:type" content="article">
<meta property="og:title" content="${esc(title)}">
${description ? `<meta property="og:description" content="${esc(description)}">` : ''}
<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="${FONTS}" rel="stylesheet">
<link rel="stylesheet" href="/assets/tokens.css">
<link rel="stylesheet" href="/assets/blog.css?v=20261223">
${head}
</head>
<body>
<header>
  <div class="bar">
    <a href="/" aria-label="mememaru cattery トップへ"><img class="blogo" src="/logo.webp" alt="MemeMaru Family" width="920" height="100"></a>
    <nav>${NAV.map(([h, t]) => `<a href="${h}">${esc(t)}</a>`).join('')}</nav>
  </div>
</header>
${body}
<footer>
  <img class="flogo" src="/logo.webp" alt="MemeMaru Family" width="920" height="100">
  <div>一頭一頭と、ていねいに。</div>
  <div class="cp en">© 2026 mememaru cattery</div>
</footer>
</body>
</html>`;
  return new Response(html, {
    status,
    headers: { 'content-type': 'text/html; charset=utf-8', 'cache-control': 'public, max-age=60' },
  });
}
