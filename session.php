<?php

date_default_timezone_set('Asia/Ho_Chi_Minh');
session_start();

// Auto-login functionality
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    require_once 'config.php';
    
    $cookieData = explode(':', $_COOKIE['remember_me']);
    if (count($cookieData) === 2) {
        $token = $cookieData[0];
        $userId = $cookieData[1];

        try {
            $stmt = $pdo->prepare('SELECT * FROM qlqc_users WHERE id = ?');
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if ($user && $user['remember_token'] && password_verify($token, $user['remember_token'])) {
                if ($user['status'] === 'active') {
                    // Log the user in
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_level'] = (int)$user['level'];
                    $_SESSION['user_name'] = $user['name'];

                    // Refresh token for security (Token Rotation)
                    $newToken = bin2hex(random_bytes(32));
                    $hashedToken = password_hash($newToken, PASSWORD_DEFAULT);
                    $updateStmt = $pdo->prepare('UPDATE qlqc_users SET remember_token = ? WHERE id = ?');
                    $updateStmt->execute([$hashedToken, $user['id']]);

                    setcookie('remember_me', $newToken . ':' . $user['id'], time() + (30 * 24 * 60 * 60), '/', '', false, true);
                }
            }
        } catch (PDOException $e) {
            // Ignore DB errors in session start
        }
    }
}
