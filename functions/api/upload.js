import { json, bad, currentUser, randomToken } from '../_shared/util.js';

const TYPES = { 'image/webp': 'webp', 'image/jpeg': 'jpg', 'image/png': 'png' };
const MAX = 8 * 1024 * 1024;

export async function onRequestPost({ request, env }) {
  if (!(await currentUser(request, env))) return bad(401, 'ログインが必要です');

  let form;
  try { form = await request.formData(); } catch { return bad(400, 'アップロードの形式が正しくありません'); }
  const file = form.get('file');
  if (!file || typeof file === 'string') return bad(400, '画像が選択されていません');

  const ext = TYPES[file.type];
  if (!ext) return bad(415, 'JPEG・PNG・WebPのいずれかを選んでください');
  if (file.size > MAX) return bad(413, '画像は8MBまでです');

  const key = `posts/${new Date().toISOString().slice(0, 7)}/${randomToken(8)}.${ext}`;
  await env.MEDIA.put(key, file.stream(), {
    httpMetadata: { contentType: file.type, cacheControl: 'public, max-age=31536000, immutable' },
  });
  return json({ key, url: `/media/${key}` }, { status: 201 });
}
