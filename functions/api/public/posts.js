import { json } from '../../_shared/util.js';

/** 公開済み記事の一覧。LPの「最新3件」もここから取る。認証なし。 */
export async function onRequestGet({ request, env }) {
  const limit = Math.min(Number(new URL(request.url).searchParams.get('limit') || 3) || 3, 50);
  const { results } = await env.DB.prepare(
    `SELECT slug, title, category, excerpt, cover, published_at
       FROM posts WHERE status = 'published' AND published_at IS NOT NULL
       ORDER BY published_at DESC LIMIT ?`).bind(limit).all();
  return json({ posts: results }, { headers: { 'cache-control': 'public, max-age=60' } });
}
