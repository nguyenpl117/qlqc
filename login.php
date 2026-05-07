<?php
require_once 'session.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Quản lý Quảng Cáo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background: var(--light);
            margin: 0;
            font-family: 'Inter', sans-serif;
        }
        .login-box {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 380px;
            text-align: center;
        }
        .login-box h2 {
            margin-top: 0;
            margin-bottom: 24px;
            color: var(--dark);
            font-size: 24px;
        }
        .form-group {
            text-align: left;
            margin-bottom: 16px;
        }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
            outline: none;
            transition: border-color 0.2s;
        }
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.15);
        }
        .btn-primary {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            margin-top: 10px;
            border-radius: 6px;
        }
        #error-message {
            color: var(--danger);
            background: rgba(239, 35, 60, 0.1);
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 16px;
            display: none;
            font-size: 14px;
        }
        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: var(--gray);
            cursor: pointer;
            margin-top: 8px;
        }
        .remember-me input {
            cursor: pointer;
        }
    </style>
</head>
<body>

<div class="login-box">
    <h2><i class="fa-solid fa-right-to-bracket" style="color:var(--primary); margin-right:8px;"></i> Đăng nhập</h2>
    <div id="error-message"></div>
    <form id="login-form">
        <div class="form-group">
            <label>Email</label>
            <input type="email" id="email" value="nguyen@gmail.com" class="form-control" required placeholder="Nhập địa chỉ email...">
        </div>
        <div class="form-group">
            <label>Mật khẩu</label>
            <input type="password" id="password" value="123456" class="form-control" required placeholder="Nhập mật khẩu...">
        </div>
        <button type="submit" class="btn btn-primary">Đăng nhập</button>
    </form>
</div>

<script>
document.getElementById('login-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.querySelector('button');
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';
    btn.disabled = true;

    try {
        const response = await fetch('api.php?action=login', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                email: document.getElementById('email').value,
                password: document.getElementById('password').value,
                remember_me: true
            })
        });
        const res = await response.json();
        if (res.success) {
            window.location.href = 'index.php';
        } else {
            const err = document.getElementById('error-message');
            err.textContent = res.error || 'Đăng nhập thất bại';
            err.style.display = 'block';
            btn.textContent = 'Đăng nhập';
            btn.disabled = false;
        }
    } catch(err) {
        console.error(err);
        const errEl = document.getElementById('error-message');
        errEl.textContent = 'Lỗi kết nối máy chủ.';
        errEl.style.display = 'block';
        btn.textContent = 'Đăng nhập';
        btn.disabled = false;
    }
});
</script>

</body>
</html>
