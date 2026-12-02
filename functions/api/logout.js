import { json, clearCookie } from '../_shared/util.js';

export async function onRequestPost({ request, env }) {
  const raw = request.headers.get('cookie') || '';
  const hit = raw.split(';').map((s) => s.trim()).find((s) => s.startsWith('cattery_session='));
  if (hit) {
    const token = hit.slice('cattery_session='.length);
    if (token) await env.DB.prepare('DELETE FROM sessions WHERE token = ?').bind(token).run();
  }
  return json({ ok: true }, { headers: { 'set-cookie': clearCookie() } });
}
