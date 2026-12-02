import { json, bad, hashPassword, createSession, sessionCookie, nowIso } from '../_shared/util.js';

/** 初回パスワード設定。トークンの持ち主だけがパスワードを決められる。
    管理者（制作側）はパスワードを知らないまま運用できる。 */

async function findByToken(env, token) {
  if (!token) return null;
  const row = await env.DB.prepare(
    'SELECT id, email, name, setup_expires FROM users WHERE setup_token = ?').bind(token).first();
  if (!row) return null;
  if (row.setup_expires && new Date(row.setup_expires) < new Date()) return null;
  return row;
}

export async function onRequestGet({ request, env }) {
  const token = new URL(request.url).searchParams.get('token');
  const row = await findByToken(env, token);
  if (!row) return bad(404, 'このリンクは無効か、期限が切れています');
  return json({ email: row.email, name: row.name });
}

export async function onRequestPost({ request, env }) {
  let body;
  try { body = await request.json(); } catch { return bad(400, 'リクエストの形式が正しくありません'); }
  const row = await findByToken(env, String(body.token || ''));
  if (!row) return bad(404, 'このリンクは無効か、期限が切れています');

  const password = String(body.password || '');
  if (password.length < 10) return bad(400, 'パスワードは10文字以上にしてください');

  const hash = await hashPassword(password);
  await env.DB.prepare(
    'UPDATE users SET pass_hash = ?, setup_token = NULL, setup_expires = NULL WHERE id = ?')
    .bind(hash, row.id).run();
  // 以前のセッションは無効化してから、設定した本人だけログイン状態にする
  await env.DB.prepare('DELETE FROM sessions WHERE user_id = ?').bind(row.id).run();
  const { token, maxAge } = await createSession(env, row.id);
  return json({ ok: true, email: row.email },
    { headers: { 'set-cookie': sessionCookie(token, maxAge) } });
}
