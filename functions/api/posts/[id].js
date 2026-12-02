import { json, bad, currentUser, nowIso, makeExcerpt } from '../../_shared/util.js';

const CATEGORIES = ['子猫日記', 'お迎えガイド', 'お知らせ'];

export async function onRequestGet({ request, env, params }) {
  if (!(await currentUser(request, env))) return bad(401, 'ログインが必要です');
  const post = await env.DB.prepare('SELECT * FROM posts WHERE id = ?').bind(params.id).first();
  if (!post) return bad(404, '記事が見つかりません');
  return json({ post });
}

export async function onRequestPut({ request, env, params }) {
  if (!(await currentUser(request, env))) return bad(401, 'ログインが必要です');
  const post = await env.DB.prepare('SELECT * FROM posts WHERE id = ?').bind(params.id).first();
  if (!post) return bad(404, '記事が見つかりません');

  let b;
  try { b = await request.json(); } catch { return bad(400, 'リクエストの形式が正しくありません'); }
  const title = String(b.title ?? post.title).trim();
  if (!title) return bad(400, 'タイトルを入力してください');
  const status = b.status === 'published' ? 'published' : 'draft';
  const body = b.body ?? post.body;
  // 下書き→公開のときだけ公開日時を入れる。再編集で日付が動かないようにする
  const publishedAt = status === 'published' ? (post.published_at || b.published_at || nowIso()) : null;

  await env.DB.prepare(
    `UPDATE posts SET title=?, category=?, excerpt=?, body=?, cover=?, status=?, published_at=?, updated_at=?
       WHERE id=?`)
    .bind(title,
          CATEGORIES.includes(b.category) ? b.category : post.category,
          String(b.excerpt ?? '').trim() || makeExcerpt(body),
          body,
          b.cover === undefined ? post.cover : (b.cover || null),
          status, publishedAt, nowIso(), params.id).run();
  return json({ ok: true });
}

export async function onRequestDelete({ request, env, params }) {
  if (!(await currentUser(request, env))) return bad(401, 'ログインが必要です');
  const post = await env.DB.prepare('SELECT cover FROM posts WHERE id = ?').bind(params.id).first();
  if (!post) return bad(404, '記事が見つかりません');
  await env.DB.prepare('DELETE FROM posts WHERE id = ?').bind(params.id).run();
  if (post.cover) { try { await env.MEDIA.delete(post.cover); } catch { /* 画像が消せなくても記事の削除は成立させる */ } }
  return json({ ok: true });
}
