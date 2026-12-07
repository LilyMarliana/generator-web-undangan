<?php
// Halaman publik (storage.php, i.php) dan pekerja CLI tidak boleh memulai sesi
if (
    session_status() === PHP_SESSION_NONE &&
    !in_array(basename($_SERVER['SCRIPT_FILENAME'] ?? ''), ['storage.php', 'i.php', 'generate_invitation.php'], true)
) {
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'wedding_gen_db');
define('BASE_URL', 'http://localhost');

// Konfigurasi Supabase
define('SUPABASE_URL', 'https://your-project.supabase.co');
define('SUPABASE_KEY', 'your-supabase-publishable-key');

$DB = null;

function getDB() {
    global $DB;
    if (!$DB) {
        try {
            $DB = new PDO(
                "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        } catch (PDOException $e) {
            die("DB connection failed: " . $e->getMessage());
        }
    }
    return $DB;
}

function redirect($to) {
    header("Location: " . $to);
    exit;
}

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function flash($key, $msg = null) {
    if ($msg === null) {
        return $_SESSION['flash'][$key] ?? null;
    }
    $_SESSION['flash'][$key] = $msg;
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check($token) {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

define('MIDTRANS_SERVER_KEY', 'ISI_SERVER_KEY_SANDBOX_DI_SINI');
define('MIDTRANS_IS_PRODUCTION', false);

// Opsional: Signature Secret Key dari dashboard Midtrans (dipakai webhook untuk memvalidasi notifikasi).
define('MIDTRANS_SIGNATURE_KEY', '');

// Fitur Premium: API key Gemini dari https://aistudio.google.com/apikey (jangan di-commit).
define('GEMINI_API_KEY', '');
