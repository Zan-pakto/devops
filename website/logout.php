<?php
require_once __DIR__ . '/auth.php';

$role = $_SESSION['user']['role'] ?? 'student';
$next = $_GET['next'] ?? $role;

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();

if ($next === 'admin') {
    header('Location: admin_login.php');
} else {
    header('Location: index.php');
}
exit;
