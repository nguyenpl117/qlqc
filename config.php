<?php
// Cấu hình kết nối cơ sở dữ liệu MySQL
$host = '127.0.0.1';
$port = '3306';
$dbname = 'qlqc'; // Thay thế bằng tên DB của bạn
$user = 'root';     // Thay thế bằng user MySQL của bạn
$password = ''; // Thay thế bằng mật khẩu của bạn

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    // Nếu kết nối lỗi, API sẽ trả về lỗi JSON để không làm hỏng cú pháp frontend
    die(json_encode([
        'success' => false, 
        'error' => 'Database connection failed. Vui lòng cập nhật cấu hình trong config.php: ' . $e->getMessage()
    ]));
}
