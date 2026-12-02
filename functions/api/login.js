import { json, bad, verifyPassword, createSession, sessionCookie } from '../_shared/util.js';

export async function onRequestPost({ request, env }) {
  let body;
  try { body = await request.json(); } catch { return bad(400, 'リクエストの形式が正しくありません'); }
  const email = String(body.email || '').trim().toLowerCase();
  const password = String(body.password || '');
  if (!email || !password) return bad(400, 'メールアドレスとパスワードを入力してください');

  const user = await env.DB.prepare('SELECT id, email, name, pass_hash FROM users WHERE email = ?')
    .bind(email).first();
  // 存在しないメールでも必ずハッシュ計算を通し、応答時間でアカウントの有無が分からないようにする
  const ok = await verifyPassword(password, user?.pass_hash || 'pbkdf2$150000$AAAAAAAAAAAAAAAAAAAAAA==$AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
  if (!user || !user.pass_hash || !ok) return bad(401, 'メールアドレスまたはパスワードが違います');

  const { token, maxAge } = await createSession(env, user.id);
  return json({ user: { id: user.id, email: user.email, name: user.name } },
    { headers: { 'set-cookie': sessionCookie(token, maxAge) } });
}
