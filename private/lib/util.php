<?php
/* 共通の小物。 */

function esc(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_out($data, int $status = 200, array $headers = []): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    foreach ($headers as $k => $v) header("$k: $v");
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_err(int $status, string $message): void {
    json_out(['error' => $message], $status);
}

/** POSTのJSON本文を配列で受け取る。 */
function json_in(): array {
    $raw = file_get_contents('php://input');
    $d = json_decode($raw ?: '', true);
    return is_array($d) ? $d : [];
}

function now_iso(): string {
    return gmdate('Y-m-d\TH:i:s\Z');
}

/** 日本語タイトルはスラッグにしづらいので、英数字だけ拾って足りなければ日付＋乱数で補う。 */
function make_slug(string $title, ?string $dateIso = null): string {
    $ascii = strtolower($title);
    $ascii = preg_replace('/[^a-z0-9]+/', '-', $ascii) ?? '';
    $ascii = trim($ascii, '-');
    $d = substr($dateIso ?: now_iso(), 0, 10);
    $d = str_replace('-', '', $d);
    return strlen($ascii) >= 3
        ? substr($d . '-' . $ascii, 0, 80)
        : $d . '-' . bin2hex(random_bytes(3));
}

/** 本文から一覧用の抜粋を作る。 */
function make_excerpt(string $body, int $n = 90): string {
    $s = trim(preg_replace('/\s+/u', ' ', $body) ?? '');
    return mb_substr($s, 0, $n, 'UTF-8');
}

function fmt_date(?string $iso): string {
    if (!$iso) return '';
    $t = strtotime($iso);
    return $t ? date('Y.m.d', $t) : '';
}

/** 記事本文を段落に割る（空行区切り）。 */
function to_paragraphs(string $body): array {
    $parts = preg_split('/\R{2,}/u', $body) ?: [];
    return array_values(array_filter(array_map('trim', $parts), fn($s) => $s !== ''));
}
