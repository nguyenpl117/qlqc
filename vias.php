<?php
require_once 'session.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userName = $_SESSION['user_name'] ?? 'User';
$userLevel = $_SESSION['user_level'] ?? 3;
$isAdmin = ($userLevel == 1);
$roleText = $isAdmin ? 'Quản trị viên' : ($userLevel == 2 ? 'Quản lý' : 'Nhân viên');

if (!$isAdmin) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Via - Admin Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="index.css?v=21">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="script.js?v=21"></script>
    <script>
        window.isAdmin = <?= json_encode($isAdmin) ?>;
    </script>
    <style>
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Top Header & Navigation -->
        <header class="top-header">
            <div class="header-left">
                <div class="logo">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Admin Pro</span>
                </div>
                <nav class="top-nav">
                    <ul class="nav-list">
                        <li class="nav-item">
                            <a href="index.php?page=dashboard" class="nav-link">
                                <i class="fa-solid fa-chart-line"></i> Tổng quan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?page=ads" class="nav-link">
                                <span>Quảng cáo</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?page=sellers" class="nav-link">
                                <i class="fa-solid fa-shop"></i> Sellers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="history.php" class="nav-link">
                                <i class="fa-solid fa-clock-rotate-left"></i> Lịch sử
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="vias.php" class="nav-link active">
                                <i class="fa-solid fa-user-check"></i> Quản lý Via
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?page=users" class="nav-link">
                                <i class="fa-solid fa-users"></i> Người dùng
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?page=settings" class="nav-link">
                                <i class="fa-solid fa-gear"></i> Cấu hình
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
            
            <div class="header-right">
                <div class="user-nav">
                    <a href="index.php?page=profile" class="user-profile">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($userName); ?>&background=random" alt="User" class="avatar">
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($roleText); ?></span>
                        </div>
                    </a>
                    <a href="logout.php" class="logout-link" title="Đăng xuất">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-wrapper">
                <div class="views-container">
                    <div id="vias-view" class="view-section active">
                        <div class="view-header flex-between">
                            <div>
                                <h2>Quản Lý Via</h2>
                                <p>Danh sách các tài khoản Facebook (Via)</p>
                            </div>
                            <button class="btn btn-primary" onclick="openViaModal()">
                                <i class="fa-solid fa-plus"></i> Thêm Via
                            </button>
                        </div>

                        <div class="card data-card">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 80px;">ID</th>
                                            <th>Tên Via</th>
                                            <th>Trạng Thái</th>
                                            <th style="width: 250px; text-align: right;">Hành động</th>
                                        </tr>
                                    </thead>
                                    <tbody id="vias-table-body">
                                        <tr><td colspan="5" style="text-align: center;">Đang tải...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Via Modal -->
    <div class="modal-overlay" id="via-modal">
        <div class="modal" style="max-width: 450px;">
            <div class="modal-header">
                <h3 id="via-modal-title">Thêm Via Mới</h3>
                <span class="close" onclick="closeModal('via-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="via-form">
                    <input type="hidden" id="via-id">
                    <div class="form-group">
                        <label for="via-name">Tên Via</label>
                        <input type="text" id="via-name" class="form-control" placeholder="Nhập tên via..." required>
                    </div>
                    <div class="form-group">
                        <label for="via-status">Trạng thái</label>
                        <select id="via-status" class="form-control">
                            <option value="active">Hoạt động</option>
                            <option value="inactive">Tạm dừng</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn" onclick="closeModal('via-modal')">Hủy</button>
                <button class="btn btn-primary" onclick="saveVia()">Lưu lại</button>
            </div>
        </div>
    </div>

    <div id="toast-container" class="toast-container"></div>
</body>
</html>
