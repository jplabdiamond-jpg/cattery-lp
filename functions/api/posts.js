import { json, bad, currentUser, nowIso, makeSlug, makeExcerpt } from '../_shared/util.js';

const CATEGORIES = ['子猫日記', 'お迎えガイド', 'お知らせ'];

export async function onRequestGet({ request, env }) {
  if (!(await currentUser(request, env))) return bad(401, 'ログインが必要です');
  const { results } = await env.DB.prepare(
    `SELECT id, slug, title, category, excerpt, cover, status, published_at, updated_at
       FROM posts ORDER BY COALESCE(published_at, updated_at) DESC`).all();
  return json({ posts: results });
}

export async function onRequestPost({ request, env }) {
  if (!(await currentUser(request, env))) return bad(401, 'ログインが必要です');
  let b;
  try { b = await request.json(); } catch { return bad(400, 'リクエストの形式が正しくありません'); }

  const title = String(b.title || '').trim();
  if (!title) return bad(400, 'タイトルを入力してください');
  const category = CATEGORIES.includes(b.category) ? b.category : 'お知らせ';
  const status = b.status === 'published' ? 'published' : 'draft';
  const body = String(b.body || '');
  const now = nowIso();
  const publishedAt = status === 'published' ? (b.published_at || now) : null;
  const slug = makeSlug(title, publishedAt || now);

  try {
    const r = await env.DB.prepare(
      `INSERT INTO posts (slug, title, category, excerpt, body, cover, status, published_at, created_at, updated_at)
       VALUES (?,?,?,?,?,?,?,?,?,?)`)
      .bind(slug, title, category, String(b.excerpt || '').trim() || makeExcerpt(body),
            body, b.cover || null, status, publishedAt, now, now).run();
    return json({ id: r.meta.last_row_id, slug }, { status: 201 });
  } catch (e) {
    return bad(500, `保存できませんでした: ${e.message}`);
  }
}
