<?php
session_start();

// === CONFIGURACIÓN DE BASE DE DATOS ===
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'districascos');

// Conexión PDO
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    // Si la DB no existe, ofrecer crearla
    if ($e->getCode() == 1049) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS);
            $pdo->exec('CREATE DATABASE IF NOT EXISTS ' . DB_NAME . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo->exec('USE ' . DB_NAME);
            include __DIR__ . '/setup_db.php';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } catch (PDOException $e2) {
            die('Error creando la base de datos: ' . $e2->getMessage());
        }
    }
    die('Error de conexión: ' . $e->getMessage());
}

// === HELPER: formatear precio ===
function fmtPrice($n) {
    return '$' . number_format($n, 0, ',', '.');
}

// === HELPER: redirect ===
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// === HELPER: autenticación admin ===
function requireAuth() {
    if (empty($_SESSION['user_id'])) {
        redirect('admin.php?view=login');
    }
}

function isAdmin() {
    return !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin';
}

// === HELPER: subir imagen ===
function uploadImage($file, $dir = 'img') {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed)) return null;
    if (!is_dir(__DIR__ . '/' . $dir)) mkdir(__DIR__ . '/' . $dir, 0777, true);
    $name = uniqid('prod_') . '.' . $ext;
    move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $dir . '/' . $name);
    return $dir . '/' . $name;
}

// === HELPER: CSRF token ===
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
