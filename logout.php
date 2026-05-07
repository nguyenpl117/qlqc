<?php
require_once 'session.php';
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $stmt = $pdo->prepare('UPDATE qlqc_users SET remember_token = NULL WHERE id = ?');
    $stmt->execute([$userId]);
}

// Clear cookie
setcookie('remember_me', '', time() - 3600, '/');

session_destroy();
header('Location: login.php');
exit;
