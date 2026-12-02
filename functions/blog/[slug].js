import { esc, fmtDate } from '../_shared/util.js';
import { page } from '../_shared/layout.js';

export async function onRequestGet({ request, env, params }) {
  const url = new URL(request.url);
  const post = await env.DB.prepare(
    `SELECT * FROM posts WHERE slug = ? AND status='published' AND published_at IS NOT NULL`)
    .bind(params.slug).first();

  if (!post) {
    return page({
      status: 404, noindex: true, title: '記事が見つかりません｜mememaru cattery',
      body: `<main class="wrap"><div class="phead"><span class="en">Not Found</span>
        <h1>記事が見つかりませんでした</h1><p>削除されたか、URLが変わっている可能性があります。</p></div>
        <div class="foot-nav"><a class="thin-btn" href="/blog">ブログ一覧へ</a><a class="thin-btn" href="/">トップページへ</a></div></main>`,
    });
  }

  const prev = await env.DB.prepare(
    `SELECT slug, title FROM posts WHERE status='published' AND published_at < ?
      ORDER BY published_at DESC LIMIT 1`).bind(post.published_at).first();
  const next = await env.DB.prepare(
    `SELECT slug, title FROM posts WHERE status='published' AND published_at > ?
      ORDER BY published_at ASC LIMIT 1`).bind(post.published_at).first();

  const paras = String(post.body || '').split(/\n{2,}/).map((s) => s.trim()).filter(Boolean);
  const ld = {
    '@context': 'https://schema.org', '@type': 'BlogPosting',
    headline: post.title, datePublished: post.published_at, dateModified: post.updated_at,
    mainEntityOfPage: `${url.origin}/blog/${post.slug}`,
    author: { '@type': 'Organization', name: 'mememaru cattery' },
    ...(post.cover ? { image: `${url.origin}/media/${post.cover}` } : {}),
  };

  return page({
    title: `${post.title}｜mememaru cattery`,
    description: post.excerpt,
    canonical: `${url.origin}/blog/${post.slug}`,
    head: `<script type="application/ld+json">${JSON.stringify(ld).replace(/</g, '\\u003c')}</script>`,
    body: `<main class="wrap"><article>
  <div class="meta"><span class="date en">${esc(fmtDate(post.published_at))}</span><span class="cat">${esc(post.category)}</span></div>
  <h1>${esc(post.title)}</h1>
  ${post.cover ? `<div class="cover"><img src="/media/${esc(post.cover)}" alt="${esc(post.title)}"></div>` : ''}
  <div class="body">${paras.map((p) => `<p>${esc(p).replace(/\n/g, '<br>')}</p>`).join('')}</div>
  <div class="sep"></div>
  <div class="foot-nav">
    ${next ? `<a class="thin-btn" href="/blog/${esc(next.slug)}">← 新しい記事</a>` : ''}
    <a class="thin-btn" href="/blog">ブログ一覧</a>
    ${prev ? `<a class="thin-btn" href="/blog/${esc(prev.slug)}">古い記事 →</a>` : ''}
  </div>
</article></main>`,
  });
}
