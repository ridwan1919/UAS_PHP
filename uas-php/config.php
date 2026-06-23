<?php
// ============================================================
// KONFIGURASI DATABASE
// ============================================================

session_start();

$host = 'localhost';
$db   = 'belajar_php';
$user = 'root';
$pass = '';

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

// ============================================================
// FUNGSI: Koneksi PDO (Singleton)
// ============================================================

function getPDO(): PDO
{
    global $dsn, $user, $pass;
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    return $pdo;
}

// ============================================================
// FUNGSI: Flash Message (Session-based)
// ============================================================

function setFlash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $msg];
}

function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// ============================================================
// FUNGSI: Redirect
// ============================================================

function redirect(string $url): never
{
    header("Location: $url");
    exit;
}

// ============================================================
// FUNGSI: XSS Protection
// ============================================================

function esc(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
