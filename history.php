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
    <title>Lịch Sử Thanh Toán - Admin Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="index.css?v=17">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="script.js?v=17"></script>
    <script>
        window.isAdmin = <?= json_encode($isAdmin) ?>;
    </script>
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
                            <a href="vias.php" class="nav-link">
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
                    <!-- Payment History View -->
                    <div id="history-view" class="view-section active">
                        <div class="view-header flex-between">
                            <div>
                                <h2>Lịch Sử Chuyển Tiền</h2>
                                <p>Theo dõi lịch sử thanh toán cho các Sellers</p>
                            </div>
                        </div>

                        <div class="filter-bar card" style="padding: 16px; margin-bottom: 24px; display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end;">
                            <div class="form-group" style="padding: 0; min-width: 200px; flex: 1;">
                                <label>Seller</label>
                                <select id="filter-history-seller" class="form-control select2-filter">
                                    <option></option>
                                </select>
                            </div>
                            <div class="form-group" style="padding: 0; min-width: 150px; flex: 1;">
                                <label>Từ ngày</label>
                                <input type="date" id="filter-history-start-date" class="form-control"  value="<?= date('Y-m-01') ?>">
                            </div>
                            <div class="form-group" style="padding: 0; min-width: 150px; flex: 1;">
                                <label>Đến ngày</label>
                                <input type="date" id="filter-history-end-date" class="form-control" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <button class="btn btn-primary" onclick="historyCurrentPage=1; fetchPaymentsHistory()"><i class="fa-solid fa-filter"></i> Lọc</button>
                                <button class="btn" style="background:var(--light); color:var(--text-main);" onclick="clearHistoryFilters()"><i class="fa-solid fa-eraser"></i> Xóa</button>
                            </div>
                        </div>

                        <div class="card data-card">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">ID</th>
                                            <th>Tên Seller</th>
                                            <th>Số tiền</th>
                                            <th>Ngày chuyển</th>
                                            <th>Ghi chú</th>
                                            <th>Thời gian ghi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="history-table-body">
                                        <tr><td colspan="6" style="text-align: center;">Đang tải...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div id="history-pagination" class="pagination" style="display: flex; justify-content: center; align-items: center; gap: 8px; padding: 20px; border-top: 1px solid var(--border-color);"></div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="toast-container" class="toast-container"></div>
</body>
</html>
