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

/** 記事本文を描画する。素のテキストは段落に、`## ` などの印は見出し・箇条書きにする。
    ダッシュボードから投稿された素のテキストはこれまでどおり段落になる。 */
function render_body(string $body): string {
    $out   = '';
    $list  = null;                                   // 'ul' | 'ol' | null
    $para  = [];

    $flushPara = function () use (&$para, &$out): void {
        if ($para) {
            $out .= '<p>' . nl2br(esc(implode("\n", $para))) . "</p>\n";
            $para = [];
        }
    };
    $flushList = function () use (&$list, &$out): void {
        if ($list) { $out .= "</$list>\n"; $list = null; }
    };

    foreach (preg_split('/\R/u', $body) ?: [] as $raw) {
        $line = rtrim($raw);
        $t    = trim($line);

        if ($t === '') { $flushPara(); $flushList(); continue; }

        if (preg_match('/^(#{2,3})\s+(.+)$/u', $t, $m)) {          // ## 見出し / ### 小見出し
            $flushPara(); $flushList();
            $tag = strlen($m[1]) === 2 ? 'h2' : 'h3';
            $out .= "<$tag>" . esc(trim($m[2])) . "</$tag>\n";
            continue;
        }
        if ($t === '---' || $t === '***') {                        // 区切り線（箇条書きより先に判定する）
            $flushPara(); $flushList();
            $out .= "<div class=\"sep\"></div>\n";
            continue;
        }
        // 箇条書き。「- 」だけでなく「-」直後に文字が続く書き方、「・」始まりも拾う
        if (preg_match('/^[-*・]\s*(.+)$/u', $t, $m)) {
            $flushPara();
            if ($list !== 'ul') { $flushList(); $out .= "<ul>\n"; $list = 'ul'; }
            $out .= '<li>' . esc(trim($m[1])) . "</li>\n";
            continue;
        }
        if (preg_match('/^\d+[.)]\s+(.+)$/u', $t, $m)) {           // 1. 番号付き
            $flushPara();
            if ($list !== 'ol') { $flushList(); $out .= "<ol>\n"; $list = 'ol'; }
            $out .= '<li>' . esc(trim($m[1])) . "</li>\n";
            continue;
        }

        if ($list) $flushList();
        $para[] = $t;
    }
    $flushPara(); $flushList();
    return $out;
}
