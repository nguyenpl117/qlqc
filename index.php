<?php
require_once 'session.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$page = $_GET['page'] ?? 'ads';
$userName = $_SESSION['user_name'] ?? 'User';
$userLevel = $_SESSION['user_level'] ?? 3;
$isAdmin = ($userLevel == 1);
$roleText = $isAdmin ? 'Quản trị viên' : ($userLevel == 2 ? 'Quản lý' : 'Nhân viên');
$startDateDefault = date('Y-m-d', strtotime(date('Y-m-d') . ' -30 days'));
$endDateDefault = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Quản Lý (PHP)</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="index.css?v=35">
    <style id="dynamic-status-colors"></style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://unpkg.com/morphdom@2.7.2/dist/morphdom-umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
    <script src="script.js?v=35"></script>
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
                        <?php if ($isAdmin): ?>
                        <li class="nav-item">
                            <a href="index.php?page=dashboard" class="nav-link <?= $page == 'dashboard' ? 'active' : '' ?>">
                                <i class="fa-solid fa-chart-line"></i> Tổng quan
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a href="index.php?page=ads" class="nav-link <?= $page == 'ads' ? 'active' : '' ?>">
                                <span>TKQC</span>
                            </a>
                        </li>
                        <?php if ($isAdmin): ?>
                        <li class="nav-item">
                            <a href="index.php?page=sellers" class="nav-link <?= $page == 'sellers' ? 'active' : '' ?>">
                                <i class="fa-solid fa-shop"></i> Sellers
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="history.php" class="nav-link">
                                <i class="fa-solid fa-clock-rotate-left"></i> Lịch sử
                            </a>
                        </li>
                        <?php if ($isAdmin): ?>
                        <li class="nav-item">
                            <a href="vias.php" class="nav-link">
                                <i class="fa-solid fa-user-check"></i> Quản lý Via Cầm
                            </a>
                        </li>
                        <?php endif; ?>

                        <li class="nav-item">
                            <a href="index.php?page=users" class="nav-link <?= $page == 'users' ? 'active' : '' ?>">
                                <i class="fa-solid fa-users"></i> Người dùng
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?page=settings" class="nav-link <?= $page == 'settings' ? 'active' : '' ?>">
                                <i class="fa-solid fa-gear"></i> Cấu hình
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
            
            <div class="header-right">
                <div class="user-nav">
                    <a href="index.php?page=profile" class="user-profile <?= $page == 'profile' ? 'active' : '' ?>">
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
            <!-- Content Wrapper -->
            <div class="content-wrapper">
            <div class="views-container">
                
                <!-- Dashboard View -->
                <div id="dashboard-view" class="view-section <?= $page == 'dashboard' ? 'active' : '' ?>">
                    <div class="view-header">
                        <h2>Tổng quan</h2>
                        <p>Xin chào, chúc bạn một ngày làm việc hiệu quả!</p>
                    </div>
                    
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon accounts-icon"><i class="fa-solid fa-layer-group"></i></div>
                            <div class="stat-details">
                                <h3>Tổng tài khoản</h3>
                                <div class="stat-value" id="dashboard-total-accounts">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: var(--status-new-bg); color: var(--status-new-color);"><i class="fa-solid fa-plus-circle"></i></div>
                            <div class="stat-details">
                                <h3>Tài khoản New</h3>
                                <div class="stat-value" id="dashboard-total-new">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: var(--status-using-bg); color: var(--status-using-color);"><i class="fa-solid fa-play-circle"></i></div>
                            <div class="stat-details">
                                <h3>Tài khoản Using</h3>
                                <div class="stat-value" id="dashboard-total-using">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: var(--status-live-bg); color: var(--status-live-color);"><i class="fa-solid fa-circle-check"></i></div>
                            <div class="stat-details">
                                <h3>Tài khoản Live</h3>
                                <div class="stat-value" id="dashboard-total-live">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: var(--status-die-bg); color: var(--status-die-color);"><i class="fa-solid fa-circle-xmark"></i></div>
                            <div class="stat-details">
                                <h3>Tài khoản Die</h3>
                                <div class="stat-value" id="dashboard-total-die">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: var(--status-hold-bg); color: var(--status-hold-color);"><i class="fa-solid fa-circle-pause"></i></div>
                            <div class="stat-details">
                                <h3>Tài khoản Hold</h3>
                                <div class="stat-value" id="dashboard-total-hold">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: var(--status-need-bg); color: var(--status-need-color);"><i class="fa-solid fa-circle-exclamation"></i></div>
                            <div class="stat-details">
                                <h3>Tài khoản Need</h3>
                                <div class="stat-value" id="dashboard-total-need">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: var(--status-backed-bg); color: var(--status-backed-color);"><i class="fa-solid fa-rotate-left"></i></div>
                            <div class="stat-details">
                                <h3>Tài khoản Backed</h3>
                                <div class="stat-value" id="dashboard-total-backed">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: var(--status-debt-bg); color: var(--status-debt-color);"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                            <div class="stat-details">
                                <h3>Tài khoản Nợ</h3>
                                <div class="stat-value" id="dashboard-total-debt">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon" style="background-color: rgba(67, 97, 238, 0.1); color: var(--primary);"><i class="fa-solid fa-gauge-high"></i></div>
                            <div class="stat-details">
                                <h3>Tổng ngưỡng</h3>
                                <div class="stat-value" id="dashboard-total-threshold">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon used-icon"><i class="fa-solid fa-circle-check"></i></div>
                            <div class="stat-details">
                                <h3>Tài khoản đã dùng</h3>
                                <div class="stat-value" id="dashboard-total-used">0</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon unused-icon"><i class="fa-solid fa-box-archive"></i></div>
                            <div class="stat-details">
                                <h3>Tài khoản chưa dùng</h3>
                                <div class="stat-value" id="dashboard-total-unused">0</div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($isAdmin): ?>
                <!-- Users Management View -->
                <div id="users-view" class="view-section <?= $page == 'users' ? 'active' : '' ?>">
                    <div class="view-header flex-between">
                        <div>
                            <h2>Quản Lý Người Dùng</h2>
                            <p>Xem và quản lý tài khoản người dùng hệ thống</p>
                        </div>
                        <button class="btn btn-primary" onclick="openUserModal()"><i class="fa-solid fa-plus"></i> Thêm người dùng</button>
                    </div>

                    <div class="card data-card">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">ID</th>
                                        <th>Người dùng</th>
                                        <th>BM</th>
                                        <th>Via</th>
                                        <th>Trạng Thái</th>
                                        <th>Ngày tham gia</th>
                                        <th style="text-align: center;">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="users-table-body">
                                    <tr><td colspan="6" style="text-align: center;">Đang tải...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Sellers Management View -->
                <div id="sellers-view" class="view-section <?= $page == 'sellers' ? 'active' : '' ?>">
                    <div class="view-header flex-between">
                        <div>
                            <h2>Quản Lý Sellers</h2>
                            <p>Xem và quản lý danh sách các nhà cung cấp (Sellers)</p>
                        </div>
                        <button class="btn btn-primary" onclick="openSellerModal()"><i class="fa-solid fa-plus"></i> Thêm Seller</button>
                    </div>

                    <div class="card data-card">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">ID</th>
                                        <th>Seller</th>
                                        <th>Tổng mua</th>
                                        <th>Tổng thanh toán</th>
                                        <th>Tổng nợ</th>
                                        <th style="width: 150px;">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="sellers-table-body">
                                    <tr><td colspan="6" style="text-align: center;">Đang tải...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php endif; ?>

                <!-- Ads Management View -->
                <div id="ads-view" class="view-section <?= $page == 'ads' ? 'active' : '' ?>">
                    <div class="view-header flex-between">
                        <div>
                            <h2>Quản Lý Quảng Cáo</h2>
                            <p>Theo dõi và điều chỉnh các chiến dịch quảng cáo</p>
                        </div>
                        <!-- <button class="btn btn-primary" onclick="createNewAdRow()"><i class="fa-solid fa-plus"></i> Tạo chiến dịch</button> -->
                    </div>

                    <div id="ads-statistics-board" class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px;">
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(67, 97, 238, 0.1); color: var(--primary); width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-cart-shopping"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-bought" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng TK mua</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: var(--status-new-bg); color: var(--status-new-color); width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-plus-circle"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-new" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng TK New</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: var(--status-using-bg); color: var(--status-using-color); width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-play-circle"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-using" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng TK Using</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(43, 147, 72, 0.1); color: #2b9348; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-heart-pulse"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-live" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng TK Live</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(239, 35, 60, 0.1); color: var(--danger); width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-skull"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-die" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng TK Die</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(255, 159, 28, 0.1); color: #ff9f1c; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-pause"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-hold" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng TK Hold</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(76, 201, 240, 0.1); color: #4cc9f0; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-need" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng TK Need</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(114, 9, 183, 0.1); color: #7209b7; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-rotate-left"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-backed" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng TK Backed</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(107, 114, 128, 0.1); color: var(--status-debt-color); width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-hand-holding-dollar"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-debt" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng TK Nợ</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(255, 190, 11, 0.1); color: #ffbe0b; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-box"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-unused" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Chưa sử dụng</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(6, 214, 160, 0.1); color: #06d6a0; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-check-double"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-used" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Đã sử dụng</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(67, 97, 238, 0.1); color: var(--primary); width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-money-bill-wave"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-spent" style="margin: 0; font-size: 18px;">0đ</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng chi tiêu</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(239, 35, 60, 0.1); color: var(--danger); width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-hand-holding-dollar"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-unpaid" style="margin: 0; font-size: 18px;">0đ</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Nợ Seller</p>
                            </div>
                        </div>
                        <div class="stat-card card" style="padding: 15px; display: flex; align-items: center; gap: 12px;">
                            <div style="background: rgba(67, 97, 238, 0.1); color: var(--primary); width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-gauge-high"></i>
                            </div>
                            <div>
                                <h3 id="stat-total-threshold" style="margin: 0; font-size: 18px;">0</h3>
                                <p style="margin: 0; font-size: 12px; color: var(--gray);">Tổng ngưỡng</p>
                            </div>
                        </div>
                    </div>
<div class="view-header flex-between">
                        <div>
                        </div>
                        <button class="btn btn-primary" onclick="createNewAdRow()"><i class="fa-solid fa-plus"></i> Tạo chiến dịch</button>
                    </div>
                    <div class="filter-bar card" style="padding: 16px; margin-bottom: 24px; display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end;">
                        <?php if ($isAdmin): ?>
                        <div class="form-group" style="padding: 0; min-width: 150px; flex: 1;">
                            <label>Nhân Viên</label>
                            <select id="filter-employee" class="form-control select2-filter">
                                <option></option>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="form-group" style="padding: 0; min-width: 150px; flex: 1;">
                            <label>BM</label>
                            <input type="text" id="filter-bm" class="form-control" list="bm-list" placeholder="Tìm kiếm hoặc chọn BM...">
                            <datalist id="bm-list"></datalist>
                        </div>
                        <div class="form-group" style="padding: 0; min-width: 150px; flex: 1;">
                            <label>IDTK</label>
                            <input type="text" id="filter-idtk" class="form-control" placeholder="Tất cả">
                        </div>
                        <div class="form-group" style="padding: 0; min-width: 150px; flex: 1;">
                            <label>Page</label>
                            <input type="text" id="filter-page" class="form-control" placeholder="Tất cả">
                        </div>
                        <div class="form-group" style="padding: 0; min-width: 150px; flex: 1;">
                            <label>Trạng Thái</label>
                            <select id="filter-status" class="form-control select2-filter">
                                <option></option>
                                <option value="new">New</option>
                                <option value="using">Using</option>
                                <option value="live">Live</option>
                                <option value="die">Die</option>
                                <option value="hold">Hold</option>
                                <option value="need">Need</option>
                                <option value="backed">Backed</option>
                                <option value="debt">Nợ</option>
                            </select>
                        </div>
                        <div class="form-group" style="padding: 0; min-width: 150px; flex: 1;">
                            <label>Seller</label>
                            <select id="filter-seller" class="form-control select2-filter">
                                <option></option>
                            </select>
                        </div>
                        <div class="form-group" style="padding: 0; min-width: 150px; flex: 1;">
                            <label>Từ ngày</label>
                            <input type="date" id="filter-start-date" class="form-control" value="<?= $startDateDefault ?>">
                        </div>
                        <div class="form-group" style="padding: 0; min-width: 150px; flex: 1;">
                            <label>Đến ngày</label>
                            <input type="date" id="filter-end-date" class="form-control" value="<?= $endDateDefault ?>">
                        </div>
                        <div style="display: flex; gap: 8px;">
                            <button class="btn btn-primary" onclick="applyAdFilters()"><i class="fa-solid fa-filter"></i> Lọc</button>
                            <button class="btn" style="background:var(--light); color:var(--text-main);" onclick="clearAdFilters()"><i class="fa-solid fa-eraser"></i> Xóa</button>
                        </div>
                    </div>
                    
                    <div class="card data-card">
                        <div class="table-responsive">
                            <table class="data-table table-compact">
                            <table class="data-table table-compact" id="ads-table">
                                <thead>
                                    <tr>
                                        <th class="sortable" onclick="sortBy('purchase_date')">Ngày Mua <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('bm')" style="min-width: 200px;">BM <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('idtk')" style="min-width: 150px;">IDTK <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('country_currency')">QG/Tiền Tệ <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('threshold')">Ngưỡng <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('limit')">Limit <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('billing_date')" title="Ngày lập hóa đơn">NL HĐ <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('last_bill')" title="Ngày thanh toán">Last Bill <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('seller')">Seller <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('price')">Giá <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('page_used')">Page <i class="fa-solid fa-sort"></i></th>
                                        <th style="min-width: 200px;">Note 1</th>
                                        <th style="min-width: 200px;">Note 2</th>
                                        <th class="sortable" onclick="sortBy('status')">Trạng Thái <i class="fa-solid fa-sort"></i></th>
                                        <th>Xác Nhận</th>
                                        <th>Via</th>
                                        <th>NV sử dụng</th>
                                        <?php if ($isAdmin): ?>
                                        <th class="sortable" onclick="sortBy('employee')">Nhân Viên <i class="fa-solid fa-sort"></i></th>
                                        <th class="sortable" onclick="sortBy('is_paid_seller')">Thanh toán <i class="fa-solid fa-sort"></i></th>
                                        <th>Thao tác</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody id="ads-table-body">
                                    <tr><td colspan="<?= $isAdmin ? 19 : 16 ?>" style="text-align: center;">Đang tải...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Profile View -->
                <div id="profile-view" class="view-section <?= $page == 'profile' ? 'active' : '' ?>">
                    <div class="view-header">
                        <h2>Hồ sơ của tôi</h2>
                        <p>Quản lý thông tin cá nhân và bảo mật tài khoản</p>
                    </div>

                    <div class="card" style="max-width: 600px; margin: 0 auto; margin-top: 20px;">
                        <div class="card-body">
                            <form id="profile-form" onsubmit="saveProfile(event)">
                                <div class="form-group">
                                    <label>Họ và tên</label>
                                    <input type="text" id="profile-name" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label>Email (Đăng nhập)</label>
                                    <input type="email" id="profile-email" class="form-control" disabled>
                                </div>
                                <div class="form-group">
                                    <label>Mật khẩu mới</label>
                                    <input type="password" id="profile-password" class="form-control" placeholder="Để trống nếu không muốn đổi">
                                </div>
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary" id="profile-submit-btn">Cập nhật hồ sơ</button>
                                </div>
                                <div id="profile-message" style="margin-top: 10px; font-weight: 500;"></div>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- Settings View -->
                <div id="settings-view" class="view-section <?= $page == 'settings' ? 'active' : '' ?>">
                    <div class="view-header">
                        <h2>Cấu hình màu sắc</h2>
                        <p>Tùy chỉnh màu nền cho các dòng theo trạng thái quảng cáo.</p>
                    </div>
                    
                    <div class="card" style="max-width: 600px; padding: 24px;">
                        <div id="status-colors-form">
                            <!-- Color pickers will be injected here by script.js -->
                            <div style="text-align: center; padding: 20px;">Đang tải cấu hình...</div>
                        </div>
                        <div style="margin-top: 24px; padding-top: 24px; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end;">
                            <button class="btn btn-primary" onclick="saveStatusColors()">
                                <i class="fa-solid fa-save"></i> Lưu cấu hình
                            </button>
            </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Seller Management Modal (Now only for ADDING/EDITING) -->
    <div class="modal-overlay" id="seller-modal">
        <div class="modal" style="max-width: 400px;">
            <div class="modal-header">
                <h3 id="seller-modal-title">Thêm Seller Mới</h3>
                <button class="close-btn" onclick="closeModal('seller-modal')"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body" style="padding: 20px;">
                <form id="seller-form" onsubmit="saveSeller(event)">
                    <input type="hidden" id="seller-id">
                    <div class="form-group">
                        <label>Tên Seller</label>
                        <input type="text" id="seller-name" class="form-control" placeholder="Nhập tên seller..." required>
                    </div>
                    <div class="modal-footer" style="padding: 0; margin-top: 20px; border: none;">
                        <button type="button" class="btn" style="background:var(--light); color:var(--dark);" onclick="closeModal('seller-modal')">Hủy</button>
                        <button type="submit" class="btn btn-primary">Lưu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- User Modal (Still keeping this as modal for now as user only requested Ad popup to be new page) -->
    <div class="modal-overlay" id="user-modal">
        <div class="modal">
            <div class="modal-header">
                <h3 id="user-modal-title">Thêm Người Dùng</h3>
                <button class="close-btn" onclick="closeModal('user-modal')"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="user-form" onsubmit="saveUser(event)">
                <input type="hidden" id="user-id">
                <div class="form-group">
                    <label>Họ và Tên</label>
                    <input type="text" id="user-name" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="user-email" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Mật khẩu</label>
                    <input type="password" id="user-password" class="form-control" placeholder="Để trống nếu không muốn đổi (khi sửa)">
                </div>
                <div class="form-group">
                    <label>Vai trò</label>
                    <select id="user-role" class="form-control">
                        <option value="3">Người dùng</option>
                        <!-- <option value="2">Quản lý</option> -->
                        <option value="1">Quản trị viên</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Trạng thái</label>
                    <select id="user-status" class="form-control">
                        <option value="active">Hoạt động</option>
                        <option value="inactive">Tạm khóa</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" style="background:var(--light); color:var(--dark);" onclick="closeModal('user-modal')">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu</button>
                </div>
            </form>
        </div>
    </div>

               
            </div> <!-- views-container -->
            </div> <!-- content-wrapper -->
        </main>
    </div> <!-- app-container -->

    <!-- Payment Modal -->
    <div class="modal-overlay" id="payment-modal">
        <div class="modal" style="max-width: 450px;">
            <div class="modal-header">
                <h3 id="payment-modal-title">Thanh toán cho Seller</h3>
                <button class="close-btn" onclick="closeModal('payment-modal')"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body" style="padding: 20px;">
                <form id="payment-form" onsubmit="savePayment(event)">
                    <input type="hidden" id="payment-seller-id">
                    <div class="form-group">
                        <label>Tên Seller</label>
                        <input type="text" id="payment-seller-name" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>Số tiền chuyển</label>
                        <input type="text" id="payment-amount" class="form-control" placeholder="Nhập số tiền..." required oninput="formatNumberInput(this)">
                    </div>
                    <div class="form-group">
                        <label>Ngày chuyển</label>
                        <input type="date" id="payment-date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Ghi chú</label>
                        <textarea id="payment-note" class="form-control" rows="3" placeholder="Ghi chú chuyển khoản..."></textarea>
                    </div>
                    <div class="modal-footer" style="padding: 0; margin-top: 20px; border: none;">
                        <button type="button" class="btn" style="background:var(--light); color:var(--dark);" onclick="closeModal('payment-modal')">Hủy</button>
                        <button type="submit" class="btn btn-primary">Xác nhận chuyển tiền</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="toast-container" class="toast-container"></div>
    


    <datalist id="currency-list"></datalist>
</body>
</html>
