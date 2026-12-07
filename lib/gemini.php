<?php
/**
 * Klien Gemini untuk fitur Premium INVITIA.
 * Model utama + model cadangan, retry untuk error sementara (429/5xx).
 */
require_once '/etc/invitia/config.php';

function gemini_generate(string $prompt, ?string &$modelUsed = null, ?string &$error = null): ?string {
    $modelUsed = null;
    $error = null;
    if (!defined('GEMINI_API_KEY') || GEMINI_API_KEY === '') {
        $error = 'API key Gemini belum diatur';
        return null;
    }
    $models = ['gemini-3.8-flash', 'gemini-3.5-flash-lite'];
    $lastCode = 0;
    foreach ($models as $model) {
        for ($try = 1; $try <= 3; $try++) {
            $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 180,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . GEMINI_API_KEY],
                CURLOPT_POSTFIELDS => json_encode([
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['maxOutputTokens' => 30000, 'temperature' => 0.8],
                ]),
            ]);
            $res = curl_exec($ch);
            $lastCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($lastCode === 200 && $res !== false) {
                $j = json_decode($res, true);
                $text = '';
                foreach (($j['candidates'][0]['content']['parts'] ?? []) as $p) {
                    if (isset($p['text'])) { $text .= $p['text']; }
                }
                if (trim($text) !== '') {
                    $modelUsed = $model;
                    return $text;
                }
                break; // balasan kosong: coba model berikutnya
            }
            if (in_array($lastCode, [0, 429, 500, 502, 503, 504], true)) {
                sleep($try * 4);
                continue;
            }
            break; // error permanen (mis. 400/403/404): ganti model
        }
    }
    $error = 'Layanan AI tidak tersedia (kode ' . $lastCode . ')';
    error_log('INVITIA gemini gagal, kode terakhir ' . $lastCode);
    return null;
}

function invitation_html_prompt(string $userPrompt): string {
    return "Kamu adalah desainer web undangan pernikahan. Hasilkan SATU file HTML lengkap "
        . "(<!DOCTYPE html> sampai </html>) dengan CSS dan JavaScript inline, responsif untuk HP. "
        . "Jangan memakai form yang mengirim data, jangan memakai iframe, dan jangan memuat skrip dari luar "
        . "selain cdnjs.cloudflare.com atau cdn.jsdelivr.net. Boleh memakai Google Fonts. "
. "Jika permintaan memuat URL musik (.mp3), pasang pemutar audio latar dengan tombol putar/jeda yang jelas; browser memblokir putar otomatis, jadi mulai musik setelah pengguna menekan tombol seperti Buka Undangan atau tombol musik. Gunakan URL musik persis seperti yang diberikan. "
        . "Keluarkan HANYA kode HTML tanpa penjelasan dan tanpa blok markdown.\n\n"
        . "=== PERMINTAAN UNDANGAN ===\n" . $userPrompt;
}

function invitation_extract_html(string $text): ?string {
    if (preg_match('/```(?:html)?\s*(.*?)```/is', $text, $m)) { $text = $m[1]; }
    $text = trim($text);
    $pos = stripos($text, '<!doctype');
    if ($pos === false) { $pos = stripos($text, '<html'); }
    if ($pos === false) { return null; }
    $text = substr($text, $pos);
    if (stripos($text, '</html>') === false) { return null; }
    return $text;
}

/** Ganti alamat server lama (IP + http) menjadi alamat resmi (HTTPS) pada prompt atau HTML. */
function invitation_fix_urls(string $text): string {
    $base = rtrim(BASE_URL, '/');
    return preg_replace('~https?://(?:13\.211\.81\.120|54\.253\.8\.164)(?::\d+)?~i', $base, $text) ?? $text;
}
