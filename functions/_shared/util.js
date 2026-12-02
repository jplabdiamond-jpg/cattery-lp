/* Pages Functions 共通ユーティリティ。
   このディレクトリは先頭が _ なのでルートにならず、_routes.json でも除外している。 */

const te = new TextEncoder();

export const json = (data, init = {}) =>
  new Response(JSON.stringify(data), {
    ...init,
    headers: { 'content-type': 'application/json; charset=utf-8', 'cache-control': 'no-store', ...(init.headers || {}) },
  });

export const bad = (status, message) => json({ error: message }, { status });

export const nowIso = () => new Date().toISOString();

/* ===== パスワード ===== */

const b64 = (buf) => btoa(String.fromCharCode(...new Uint8Array(buf)));
const unb64 = (s) => Uint8Array.from(atob(s), (c) => c.charCodeAt(0));
const ITER = 150000;

export async function hashPassword(password, salt) {
  const s = salt ? unb64(salt) : crypto.getRandomValues(new Uint8Array(16));
  const key = await crypto.subtle.importKey('raw', te.encode(password), 'PBKDF2', false, ['deriveBits']);
  const bits = await crypto.subtle.deriveBits({ name: 'PBKDF2', salt: s, iterations: ITER, hash: 'SHA-256' }, key, 256);
  return `pbkdf2$${ITER}$${b64(s)}$${b64(bits)}`;
}

export async function verifyPassword(password, stored) {
  if (!stored) return false;
  const [scheme, iter, salt, digest] = stored.split('$');
  if (scheme !== 'pbkdf2') return false;
  const key = await crypto.subtle.importKey('raw', te.encode(password), 'PBKDF2', false, ['deriveBits']);
  const bits = await crypto.subtle.deriveBits(
    { name: 'PBKDF2', salt: unb64(salt), iterations: Number(iter), hash: 'SHA-256' }, key, 256);
  const a = new Uint8Array(bits), bb = unb64(digest);
  if (a.length !== bb.length) return false;
  let diff = 0;                                   // 長さが同じなら必ず全バイト比較する
  for (let i = 0; i < a.length; i++) diff |= a[i] ^ bb[i];
  return diff === 0;
}

export const randomToken = (bytes = 32) =>
  [...crypto.getRandomValues(new Uint8Array(bytes))].map((b) => b.toString(16).padStart(2, '0')).join('');

/* ===== セッション ===== */

const COOKIE = 'cattery_session';
const SESSION_DAYS = 30;

export function sessionCookie(token, maxAge) {
  const parts = [`${COOKIE}=${token}`, 'Path=/', 'HttpOnly', 'Secure', 'SameSite=Lax', `Max-Age=${maxAge}`];
  return parts.join('; ');
}

export const clearCookie = () => sessionCookie('', 0);

export async function createSession(env, userId) {
  const token = randomToken();
  const expires = new Date(Date.now() + SESSION_DAYS * 864e5).toISOString();
  await env.DB.prepare('INSERT INTO sessions (token, user_id, expires_at, created_at) VALUES (?,?,?,?)')
    .bind(token, userId, expires, nowIso()).run();
  return { token, maxAge: SESSION_DAYS * 86400 };
}

export async function currentUser(request, env) {
  const raw = request.headers.get('cookie') || '';
  const hit = raw.split(';').map((s) => s.trim()).find((s) => s.startsWith(`${COOKIE}=`));
  if (!hit) return null;
  const token = hit.slice(COOKIE.length + 1);
  if (!token) return null;
  const row = await env.DB.prepare(
    `SELECT u.id, u.email, u.name, s.expires_at FROM sessions s
       JOIN users u ON u.id = s.user_id WHERE s.token = ?`).bind(token).first();
  if (!row) return null;
  if (new Date(row.expires_at) < new Date()) {        // 期限切れは掃除して未ログイン扱い
    await env.DB.prepare('DELETE FROM sessions WHERE token = ?').bind(token).run();
    return null;
  }
  return { id: row.id, email: row.email, name: row.name };
}

export async function requireUser(request, env) {
  const user = await currentUser(request, env);
  return user || null;
}

/* ===== テキスト ===== */

export const esc = (s) => String(s ?? '')
  .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
  .replace(/"/g, '&quot;').replace(/'/g, '&#39;');

/** 日本語タイトルはスラッグにしづらいので、英数字だけ拾って足りなければ日付＋乱数で補う。 */
export function makeSlug(title, dateIso) {
  const ascii = String(title || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  const d = (dateIso || nowIso()).slice(0, 10).replace(/-/g, '');
  return ascii.length >= 3 ? `${d}-${ascii}`.slice(0, 80) : `${d}-${randomToken(3)}`;
}

/** 本文プレーンテキストから抜粋を作る。 */
export const makeExcerpt = (body, n = 90) =>
  String(body || '').replace(/\s+/g, ' ').trim().slice(0, n);

export const fmtDate = (iso) => {
  if (!iso) return '';
  const d = new Date(iso);
  return `${d.getFullYear()}.${String(d.getMonth() + 1).padStart(2, '0')}.${String(d.getDate()).padStart(2, '0')}`;
};
