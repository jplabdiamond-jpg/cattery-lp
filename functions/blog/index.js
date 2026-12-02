import { esc, fmtDate } from '../_shared/util.js';
import { page } from '../_shared/layout.js';

const PER = 10;

const card = (p) => `
  <a class="entry" href="/blog/${esc(p.slug)}">
    <div class="thumb"><div class="in">${
      p.cover ? `<img src="/media/${esc(p.cover)}" alt="" loading="lazy" decoding="async">`
              : '<span class="ph">photo</span>'}</div></div>
    <div>
      <span class="date en">${esc(fmtDate(p.published_at))}</span><span class="cat">${esc(p.category)}</span>
      <h2>${esc(p.title)}</h2>
      ${p.excerpt ? `<p>${esc(p.excerpt)}</p>` : ''}
    </div>
  </a>`;

export async function onRequestGet({ request, env }) {
  const url = new URL(request.url);
  const pageNo = Math.max(1, Number(url.searchParams.get('p') || 1) || 1);

  const { total } = await env.DB.prepare(
    `SELECT COUNT(*) AS total FROM posts WHERE status='published' AND published_at IS NOT NULL`).first();
  const { results } = await env.DB.prepare(
    `SELECT slug, title, category, excerpt, cover, published_at FROM posts
      WHERE status='published' AND published_at IS NOT NULL
      ORDER BY published_at DESC LIMIT ? OFFSET ?`).bind(PER, (pageNo - 1) * PER).all();

  const last = Math.max(1, Math.ceil(total / PER));
  const pager = last > 1 ? `<nav class="pager">${
    Array.from({ length: last }, (_, i) => i + 1).map((n) =>
      n === pageNo ? `<span class="cur">${n}</span>` : `<a href="/blog${n === 1 ? '' : `?p=${n}`}">${n}</a>`).join('')
  }</nav>` : '';

  return page({
    title: 'ブログ｜mememaru cattery',
    description: '子猫たちの成長記録、お迎えのご案内、猫舎からのお知らせ。',
    canonical: `${url.origin}/blog${pageNo === 1 ? '' : `?p=${pageNo}`}`,
    body: `<main class="wrap">
  <div class="phead"><span class="en">Blog &amp; News</span><h1>子猫たちの成長記録・お知らせ</h1>
    <p>日々の様子やお迎えのご案内をお届けしています。</p></div>
  ${results.length
      ? `<div class="list">${results.map(card).join('')}</div>${pager}`
      : `<p class="empty">記事はまだありません。<br>最新の様子は<a href="https://www.instagram.com/mememarufamily/" target="_blank" rel="noopener">Instagram</a>でご覧いただけます。</p>`}
  <div class="foot-nav"><a class="thin-btn" href="/">トップページへ戻る</a></div>
</main>`,
  });
}
