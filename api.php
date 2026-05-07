<?php
header('Content-Type: application/json');

require_once 'config.php';
require_once 'session.php'; // Adds session_start()

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$requestData = json_decode(file_get_contents('php://input'), true);

if (!isset($_SESSION['user_id']) && $action !== 'login') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

function sendMessage($msg) {
    $supabase_url = 'https://izgcldbedsjclzeiqkwa.supabase.co/realtime/v1/api/broadcast';
    $supabase_token = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Iml6Z2NsZGJlZHNqY2x6ZWlxa3dhIiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc3MzE3NDI1NiwiZXhwIjoyMDg4NzUwMjU2fQ.geA7LNetuFSuP1Ke3NHNRSKvcGsKo2H5CwbEAYZ25nA'; // Nên dùng Service Key ở Backend để có toàn quyền

    $channel_name = 'room-chat'; // Phải trùng với tên channel bên JavaScript

    $data = [
        "messages" => [
            [
                "topic" => $channel_name,
                "event" => "shout", // Phải trùng với event bên JS lắng nghe
                "payload" => $msg,
                "type" => "broadcast",
            ]
        ]
    ];

    $payload = json_encode($data);

    // 3. Khởi tạo và cấu hình cURL
    $ch = curl_init($supabase_url);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'apikey: ' . $supabase_token,
        'Authorization: Bearer ' . $supabase_token,
        'Content-Type: application/json',
        'Content-Length: ' . strlen($payload)
    ]);

    // 4. Thực thi và kiểm tra lỗi
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    // if (curl_errno($ch)) {
    //     echo 'Lỗi cURL: ' . curl_error($ch);
    // } else {
    //     echo "HTTP Status Code: " . $http_code . "\n";
    //     echo "Phản hồi: " . $response;
    // }

    // 5. Đóng kết nối
    curl_close($ch);
}

if ($action === 'login' && $method === 'POST') {
    $email = $requestData['email'] ?? '';
    $password = $requestData['password'] ?? '';
    $rememberMe = $requestData['remember_me'] ?? true;

    try {
        $stmt = $pdo->prepare('SELECT * FROM qlqc_users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                echo json_encode(['success' => false, 'error' => 'Tài khoản của bạn đã bị khóa']);
                exit;
            }
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_level'] = (int)$user['level'];
            $_SESSION['user_name'] = $user['name'];

            if ($rememberMe) {
                $token = bin2hex(random_bytes(32));
                $hashedToken = password_hash($token, PASSWORD_DEFAULT);
                
                $updateStmt = $pdo->prepare('UPDATE qlqc_users SET remember_token = ? WHERE id = ?');
                $updateStmt->execute([$hashedToken, $user['id']]);
                
                // Set cookie for 30 days
                setcookie('remember_me', $token . ':' . $user['id'], time() + (30 * 24 * 60 * 60), '/', '', false, true);
            }

            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Email hoặc mật khẩu không đúng']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_data' && $method === 'GET') {
    $isAdmin = ($_SESSION['user_level'] ?? 3) == 1;
    $myId = $_SESSION['user_id'];
    
    try {
        // Lấy users từ DB
        $users = [];
        $userSql = "SELECT * FROM qlqc_users WHERE id = $myId ORDER BY created_at DESC";
        
        if ($isAdmin) {
           $userSql = 'SELECT * FROM qlqc_users ORDER BY created_at DESC';
        }

        $stmt_users = $pdo->query($userSql);
        $users_db = $stmt_users->fetchAll();
        foreach ($users_db as $u) {
            $users[] = [
                'id' => $u['id'],
                'name' => $u['name'],
                'email' => $u['email'],
                'role' => (int)$u['level'],
                'status' => $u['status'],
                'date' => substr($u['created_at'], 0, 10)
            ];
        }

        // Lấy danh sách Sellers với công nợ
        $stmt_sellers = $pdo->query("
            SELECT 
                s.id, 
                s.name,
                (SELECT COALESCE(SUM(CAST(price AS DECIMAL(15,2))), 0) FROM qlqc_ads WHERE seller = s.name) as total_purchase,
                (SELECT COALESCE(SUM(amount), 0) FROM qlqc_seller_payments WHERE seller_id = s.id) as total_paid
            FROM qlqc_sellers s
            ORDER BY s.name ASC
        ");
        $sellers_db = $stmt_sellers->fetchAll();
        $sellers = [];
        foreach ($sellers_db as $s) {
            $sellers[] = [
                'id' => $s['id'],
                'name' => $s['name'],
                'total_purchase' => (float)$s['total_purchase'],
                'total_paid' => (float)$s['total_paid'],
                'total_debt' => (float)$s['total_purchase'] - (float)$s['total_paid']
            ];
        }

        // Lấy danh sách Tiền tệ duy nhất từ bảng qlqc_ads
        $stmt_currencies = $pdo->query('SELECT country_currency FROM qlqc_ads WHERE country_currency IS NOT NULL AND country_currency != "" GROUP BY country_currency ORDER BY country_currency ASC');
        $currencies = $stmt_currencies->fetchAll(PDO::FETCH_COLUMN);

        // Lấy danh sách BM duy nhất
        $stmt_bms = $pdo->query('SELECT bm FROM qlqc_ads WHERE bm IS NOT NULL AND bm != "" GROUP BY bm ORDER BY bm ASC');
        $bms = $stmt_bms->fetchAll(PDO::FETCH_COLUMN);

        // Lấy danh sách Vias
        $stmt_vias = $pdo->query('SELECT * FROM qlqc_vias ORDER BY id ASC');
        $vias = $stmt_vias->fetchAll();

        echo json_encode([
            'success' => true,
            'users' => $users,
            'sellers' => $sellers,
            'currencies' => $currencies,
            'pages' => [],
            'bms' => $bms,
            'vias' => $vias
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_ads' && $method === 'GET') {
    $isAdmin = ($_SESSION['user_level'] ?? 3) == 1;
    $myId = $_SESSION['user_id'];
    
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(1, (int)($_GET['limit'] ?? 20));
    $offset = ($page - 1) * $limit;
    
    $emp = $_GET['emp'] ?? '';
    $bm = $_GET['bm'] ?? '';
    $idtk = $_GET['idtk'] ?? '';
    $status = $_GET['status'] ?? '';
    $pf = $_GET['page_filter'] ?? '';
    $seller = $_GET['seller'] ?? '';
    $start_date = $_GET['start_date'] ?? '';
    $end_date = $_GET['end_date'] ?? '';
    $sortBy = $_GET['sort_by'] ?? null;
    $sortOrder = strtoupper($_GET['sort_order'] ?? '');

    // Mapping fields to columns
    $sortColumns = [
        'id' => 'id',
        'purchase_date' => 'purchase_date',
        'bm' => 'bm',
        'idtk' => 'idtk',
        'country_currency' => 'country_currency',
        'threshold' => 'threshold',
        'limit' => 'limit',
        'billing_date' => 'billing_date',
        'last_bill' => 'last_bill',
        'seller' => 'seller',
        'price' => 'price',
        'page_used' => 'page_used',
        'status' => 'status',
        'employee' => 'user_id',
        'via' => 'via'
    ];
    $orderBy = 'id';
    if(!$sortBy && !$sortOrder) {
        $orderBy = "CASE status
        WHEN 'using' THEN 1
    WHEN 'new' THEN 2
    WHEN 'live' THEN 3
    WHEN 'debt' THEN 4
    WHEN 'die' THEN 5
    WHEN 'hold' THEN 6
    WHEN 'need' THEN 7
    WHEN 'backed' THEN 8
    ELSE 999
  END ";
        $sortOrder = 'ASC';
    }

    if (isset($sortColumns[$sortBy])) {
        $orderBy = $sortColumns[$sortBy];
    }
    if (!in_array($sortOrder, ['ASC', 'DESC'])) {
        $sortOrder = 'DESC';
    }

    $where = ["id > ?"];
    $params = [1];

    if (!$isAdmin) {
        $where[] = "(user_id = ? OR user_using_id = ?)";
        $params[] = $myId;
        $params[] = $myId;
    } elseif ($emp !== '') {
        // Tìm kiếm theo name từ bảng qlqc_users hoặc theo chính ID nếu nó là số
        $where[] = "(user_id = ? OR user_id IN (SELECT id FROM qlqc_users WHERE name LIKE ?))";
        $params[] = $emp;
        $params[] = "%$emp%";
    }
    
    if ($bm !== '') {
        $where[] = "bm LIKE ?";
        $params[] = "%$bm%";
    }
    if ($idtk !== '') {
        $where[] = "idtk LIKE ?";
        $params[] = "%$idtk%";
    }
    if ($status !== '') {
        $where[] = "status = ?";
        $params[] = $status;
    }
    if ($pf !== '') {
        $where[] = "page_used LIKE ?";
        $params[] = "%$pf%";
    }
    if ($seller !== '') {
        $where[] = "seller = ?";
        $params[] = $seller;
    }
    if ($start_date !== '') {
        $where[] = "purchase_date >= ?";
        $params[] = $start_date;
    }
    if ($end_date !== '') {
        $where[] = "purchase_date <= ?";
        $params[] = $end_date;
    }

    $whereSql = implode(' AND ', $where);

    try {
        $stmtCount = $pdo->prepare("SELECT count(*) FROM qlqc_ads WHERE $whereSql");
        $stmtCount->execute($params);
        $total_rows = (int)$stmtCount->fetchColumn();

        $stmtAds = $pdo->prepare("SELECT * FROM qlqc_ads WHERE $whereSql ORDER BY $orderBy $sortOrder, id DESC LIMIT $limit OFFSET $offset");
        $stmtAds->execute($params);
        $ads_db = $stmtAds->fetchAll();

        $ads = [];
        foreach ($ads_db as $ad) {
            $ads[] = [
                'id' => $ad['code'],
                'purchase_date' => $ad['purchase_date'],
                'bm' => $ad['bm'],
                'status' => $ad['status'],
                'confirm_status' => $ad['confirm_status'] ?? 'pending',
                'idtk' => $ad['idtk'],
                'country_currency' => $ad['country_currency'],
                'threshold' => $ad['threshold'],
                'limit' => $ad['limit'],
                'billing_date' => $ad['billing_date'],
                'last_bill' => $ad['last_bill'],
                'seller' => $ad['seller'],
                'price' => (int)$ad['price'],
                'page_used' => $ad['page_used'],
                'is_paid_seller' => (int)$ad['is_paid_seller'],
                'employee' => $ad['user_id'],
                'user_using_id' => $ad['user_using_id'],
                'via' => $ad['via'],
                'note1' => $ad['note1'],
                'note2' => $ad['note2'],
                'note3' => $ad['note3']
            ];
        }

        echo json_encode([
            'success' => true,
            'data' => $ads,
            'total_rows' => $total_rows,
            // 'total_budget' => $total_budget
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'save_seller' && $method === 'POST') {
    $id = $requestData['id'] ?? null;
    $name = $requestData['name'] ?? '';

    if (empty($name)) {
        echo json_encode(['success' => false, 'error' => 'Tên seller không được để trống']);
        exit;
    }

    try {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE qlqc_sellers SET name = ? WHERE id = ?");
            $stmt->execute([$name, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO qlqc_sellers (name) VALUES (?)");
            $stmt->execute([$name]);
        }
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_seller' && $method === 'POST') {
    $id = $requestData['id'] ?? null;
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'Thiếu ID seller']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM qlqc_sellers WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_payments' && $method === 'GET') {
    $seller_id = $_GET['seller_id'] ?? '';
    $start_date = $_GET['start_date'] ?? '';
    $end_date = $_GET['end_date'] ?? '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $offset = ($page - 1) * $limit;

    $where = ["1=1"];
    $params = [];

    if ($seller_id !== '') {
        $where[] = "p.seller_id = ?";
        $params[] = $seller_id;
    }
    if ($start_date !== '') {
        $where[] = "p.payment_date >= ?";
        $params[] = $start_date;
    }
    if ($end_date !== '') {
        $where[] = "p.payment_date <= ?";
        $params[] = $end_date;
    }

    $whereSql = implode(' AND ', $where);

    try {
        // Count total for pagination
        $countSql = "SELECT COUNT(*) FROM qlqc_seller_payments p WHERE $whereSql";
        $stmt_count = $pdo->prepare($countSql);
        $stmt_count->execute($params);
        $total_rows = (int)$stmt_count->fetchColumn();

        // Fetch data with limit/offset
        $sql = "SELECT p.*, s.name as seller_name FROM qlqc_seller_payments p 
                JOIN qlqc_sellers s ON p.seller_id = s.id 
                WHERE $whereSql 
                ORDER BY p.payment_date DESC, p.id DESC
                LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $payments = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true, 
            'data' => $payments,
            'total_rows' => $total_rows,
            'page' => $page,
            'limit' => $limit
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'save_seller_payment' && $method === 'POST') {
    $seller_id = $requestData['seller_id'] ?? null;
    $amount = (float)($requestData['amount'] ?? 0);
    $payment_date = $requestData['payment_date'] ?? date('Y-m-d');
    $note = $requestData['note'] ?? '';

    if (!$seller_id || $amount <= 0) {
        echo json_encode(['success' => false, 'error' => 'Dữ liệu không hợp lệ']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO qlqc_seller_payments (seller_id, amount, payment_date, note) VALUES (?, ?, ?, ?)");
        $stmt->execute([$seller_id, $amount, $payment_date, $note]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_seller_payments' && $method === 'GET') {
    $seller_id = $_GET['seller_id'] ?? null;
    if (!$seller_id) {
        echo json_encode(['success' => false, 'error' => 'Thiếu ID seller']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM qlqc_seller_payments WHERE seller_id = ? ORDER BY payment_date DESC, id DESC");
        $stmt->execute([$seller_id]);
        $payments = $stmt->fetchAll();
        echo json_encode(['success' => true, 'payments' => $payments]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

function generate_uuidV4() {
    $data = random_bytes(16);

    // Thiết lập các bit cho phiên bản 4 (v4)
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    // Thiết lập các bit cho variant (RFC 4122)
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}


// REST CRUD cho Ads (tương tác với PostgreSQL)
if ($action === 'save_ad' && $method === 'POST') {
    $code = $requestData['id'] ?? null;
    if (!$code) {
        $code = 'CMP-' . generate_uuidV4();
    }

    try {
        $stmt_check = $pdo->prepare('SELECT id FROM qlqc_ads WHERE code = ?');
        $stmt_check->execute([$code]);
        $exists = $stmt_check->fetch();

        // Chuẩn bị dữ liệu chung
        $purchase_date = $requestData['purchase_date'] ?? null;
        $bm = $requestData['bm'] ?? null;
        $status = $requestData['status'] ?? 'new';
        $confirm_status = $requestData['confirm_status'] ?? 'pending';
        // Validate confirm_status
        if (!in_array($confirm_status, ['pending', 'approved', 'cancel'])) {
            $confirm_status = 'pending';
        }
        $idtk = empty($requestData['idtk']) ? null : $requestData['idtk'];
        $country_currency = $requestData['country_currency'] ?? null;
        $threshold = $requestData['threshold'] ?? null;
        $limit = $requestData['limit'] ?? null;
        $billing_date = $requestData['billing_date'] ?? null;
        $last_bill = $requestData['last_bill'] ?? null;
        $seller = $requestData['seller'] ?? null;
        $price = isset($requestData['price']) ? (string)$requestData['price'] : '0';
        $page_used = $requestData['page_used'] ?? null;
        $user_using_id = $requestData['user_using_id'] ?? null;
        $is_paid_seller = ($requestData['is_paid_seller'] ?? 0) ? 1 : 0;
        $note1 = $requestData['note1'] ?? null;
        $note2 = $requestData['note2'] ?? null;
        $note3 = $requestData['note3'] ?? null;
        $via = $requestData['via'] ?? null;
        
        $myId = $_SESSION['user_id'];
        $isAdmin = ($_SESSION['user_level'] ?? 3) == 1;
        // Chỉ admin mới được chọn chỉ định user_id khác
        $user_id = $isAdmin ? (empty($requestData['employee']) ? $myId : $requestData['employee']) : $myId;
        $user_using_id = $user_using_id ? $user_using_id : $myId;

        // Check for duplicate IDTK (if provided)
        $is_duplicate = false;
        if (!empty($idtk)) {
            $stmt_dup = $pdo->prepare('SELECT COUNT(*) FROM qlqc_ads WHERE idtk = ? AND code != ?');
            $stmt_dup->execute([$idtk, $code]);
            if ($stmt_dup->fetchColumn() > 0) {
                $is_duplicate = true;
            }
        }
        if($is_duplicate) {
            echo json_encode(['success' => false, 'error' => "IDTK '$idtk' này đã tồn tại"]);
            exit;
        }

        $data = [
            'purchase_date' => $purchase_date,
            'bm' => $bm,
            'status' => $status,
            'confirm_status' => $confirm_status,
            'idtk' => $idtk,
            'country_currency' => $country_currency,
            'threshold' => $threshold,
            'limit' => $limit,
            'billing_date' => $billing_date,
            'last_bill' => $last_bill,
            'seller' => $seller,
            'price' => $price,
            'page_used' => $page_used,
            'is_paid_seller' => $is_paid_seller,
            'note1' => $note1,
            'note2' => $note2,
            'note3' => $note3,
            'user_id' => $user_id,
            'employee' => $user_id,
            'user_using_id' => $user_using_id,
            'via' => $via,
            'code' => $code,
            'id' => $code
        ];

        if ($exists) {
            // Verify ownership for non-admins
            if (!$isAdmin) {
                $stmt_check_owner = $pdo->prepare('SELECT user_id, user_using_id FROM qlqc_ads WHERE code = ?');
                $stmt_check_owner->execute([$code]);
                $owner = $stmt_check_owner->fetch();
                if ($owner['user_id'] != $myId && $owner['user_using_id'] != $myId) {
                    echo json_encode(['success' => false, 'error' => 'Bạn không được phép sửa quảng cáo này']);
                    exit;
                }
            }
            // Update
                    $sql = 'UPDATE qlqc_ads SET 
                        purchase_date = ?, bm = ?, status = ?, confirm_status = ?, idtk = ?, country_currency = ?, 
                        threshold = ?, `limit` = ?, billing_date = ?, last_bill = ?, seller = ?, 
                        price = ?, page_used = ?, user_using_id = ?, is_paid_seller = ?, note1 = ?, note2 = ?, note3 = ?, user_id = ?, via = ?
                    WHERE code = ?';
            $stmt = $pdo->prepare($sql);
            
            $stmt->execute([
                $purchase_date, $bm, $status, $confirm_status, $idtk, $country_currency, $threshold, $limit, 
                $billing_date, $last_bill, $seller, $price, $page_used, $user_using_id, $is_paid_seller, $note1, $note2, $note3, $user_id, $via, $code
            ]);
        } else {
            // Insert
            $sql = 'INSERT INTO qlqc_ads (
                        code, purchase_date, bm, status, confirm_status, idtk, country_currency, 
                        threshold, `limit`, billing_date, last_bill, seller, 
                        price, page_used, user_using_id, is_paid_seller, note1, note2, note3, user_id, via
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $code, $purchase_date, $bm, $status, $confirm_status, $idtk, $country_currency, $threshold, $limit, 
                $billing_date, $last_bill, $seller, $price, $page_used, $user_using_id, $is_paid_seller, $note1, $note2, $note3, $user_id, $via
            ]);
        }

        sendMessage($data);

        echo json_encode(['success' => true, 'is_duplicate' => $is_duplicate]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Database Error: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_ad' && $method === 'POST') {
    $code = $requestData['id'] ?? null;
    if ($code) {
        try {
            $myId = $_SESSION['user_id'];
            $isAdmin = ($_SESSION['user_level'] ?? 3) == 1;
            
            if ($isAdmin) {
                $stmt = $pdo->prepare('DELETE FROM qlqc_ads WHERE code = ?');
                $stmt->execute([$code]);
            } else {
                // Chỉ được xóa nếu đúng user_id
                $stmt = $pdo->prepare('DELETE FROM qlqc_ads WHERE code = ? AND user_id = ?');
                $stmt->execute([$code, $myId]);
            }
            
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Missing ID']);
    }
    exit;
}

if ($action === 'get_ad' && $method === 'GET') {
    $code = $_GET['id'] ?? null;
    if ($code) {
        try {
            $stmt = $pdo->prepare('SELECT * FROM qlqc_ads WHERE code = ?');
            $stmt->execute([$code]);
            $ad = $stmt->fetch();
            if ($ad) {
                // Map lại cho API Client
                $clientAd = [
                    'id' => $ad['code'],
                    'purchase_date' => $ad['purchase_date'],
                    'bm' => $ad['bm'],
                    'status' => $ad['status'],
                    'confirm_status' => $ad['confirm_status'] ?? 'pending',
                    'idtk' => $ad['idtk'],
                    'country_currency' => $ad['country_currency'],
                    'threshold' => $ad['threshold'],
                    'limit' => $ad['limit'],
                    'billing_date' => $ad['billing_date'],
                    'last_bill' => $ad['last_bill'],
                    'seller' => $ad['seller'],
                    'price' => (int)$ad['price'],
                    'page_used' => $ad['page_used'],
                    'employee' => $ad['user_id'],
                    'user_using_id' => $ad['user_using_id'],
                    'via' => $ad['via'],
                    'note1' => $ad['note1'],
                    'note2' => $ad['note2'],
                    'note3' => $ad['note3']
                ];
                echo json_encode(['success' => true, 'ad' => $clientAd]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Not found']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}


// REST CRUD cho Users (Tương tác PostgreSQL)
if ($action === 'get_profile' && $method === 'GET') {
    $myId = $_SESSION['user_id'];
    try {
        $stmt = $pdo->prepare('SELECT name, email FROM qlqc_users WHERE id = ?');
        $stmt->execute([$myId]);
        $user = $stmt->fetch();
        echo json_encode(['success' => true, 'data' => $user]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'save_profile' && $method === 'POST') {
    $myId = $_SESSION['user_id'];
    $name = $requestData['name'] ?? '';
    $password = $requestData['password'] ?? '';
    try {
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE qlqc_users SET name = ?, password = ? WHERE id = ?');
            $stmt->execute([$name, $hash, $myId]);
        } else {
            $stmt = $pdo->prepare('UPDATE qlqc_users SET name = ? WHERE id = ?');
            $stmt->execute([$name, $myId]);
        }
        $_SESSION['user_name'] = $name;
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'save_user' && $method === 'POST') {
    // RBAC logic required for Users
    if (($_SESSION['user_level'] ?? 3) != 1) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        exit;
    }

    $id = $requestData['id'] ?? null;
    $name = $requestData['name'] ?? '';
    $email = $requestData['email'] ?? '';
    $password = $requestData['password'] ?? '';
    $level = (int)($requestData['role'] ?? 3); // Role từ frontend (1, 2, 3) map sang level
    $status = $requestData['status'] ?? 'live';

    try {
        if ($id) {
            // Update
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $sql = 'UPDATE qlqc_users SET name = ?, email = ?, password = ?, level = ?, status = ? WHERE id = ?';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $email, $hash, $level, $status, $id]);
            } else {
                $sql = 'UPDATE qlqc_users SET name = ?, email = ?, level = ?, status = ? WHERE id = ?';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $email, $level, $status, $id]);
            }
        } else {
            // Insert
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = 'INSERT INTO qlqc_users (name, email, password, level, status) VALUES (?, ?, ?, ?, ?)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $email, $hash, $level, $status]);
        }
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_user' && $method === 'POST') {
    if (($_SESSION['user_level'] ?? 3) != 1) {
        echo json_encode(['success' => false, 'error' => 'Permission denied']);
        exit;
    }

    $id = $requestData['id'] ?? null;
    if ($id) {
        try {
            $stmt = $pdo->prepare('DELETE FROM qlqc_users WHERE id = ?');
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Missing ID']);
    }
    exit;
}

// REST CRUD cho Dictionary (Currencies, Pages)
if ($action === 'save_dict' && $method === 'POST') {
    $type = $requestData['type'] ?? '';
    $id = $requestData['id'] ?? null;
    $name = $requestData['name'] ?? '';

    if (!in_array($type, ['currency', 'page']) || empty($name)) {
        echo json_encode(['success' => false, 'error' => 'Dữ liệu không hợp lệ']);
        exit;
    }

    $table = $type === 'currency' ? 'qlqc_currencies' : 'qlqc_pages';

    try {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE $table SET name = ? WHERE id = ?");
            $stmt->execute([$name, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO $table (name) VALUES (?)");
            $stmt->execute([$name]);
        }
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_dict' && $method === 'POST') {
    $type = $requestData['type'] ?? '';
    $id = $requestData['id'] ?? null;

    if (!in_array($type, ['currency', 'page']) || empty($id)) {
        echo json_encode(['success' => false, 'error' => 'Dữ liệu không hợp lệ']);
        exit;
    }

    $table = $type === 'currency' ? 'qlqc_currencies' : 'qlqc_pages';

    try {
        $stmt = $pdo->prepare("DELETE FROM $table WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_statistics' && $method === 'GET') {
    $start_date = $_GET['start_date'] ?? '';
    $end_date = $_GET['end_date'] ?? '';
    $emp = $_GET['emp'] ?? '';
    $seller = $_GET['seller'] ?? '';
    $myId = $_SESSION['user_id'];
    $isAdmin = ($_SESSION['user_level'] ?? 3) == 1;

    $idtk = $_GET['idtk'] ?? '';
    $status = $_GET['status'] ?? '';
    $pf = $_GET['page_filter'] ?? '';
    $bm = $_GET['bm'] ?? '';

    $where = ["1=1"];
    $params = [];

    if (!$isAdmin) {
        $where[] = "user_id = ?";
        $params[] = $myId;
    } elseif ($emp !== '') {
        // Tìm kiếm theo name từ bảng qlqc_users hoặc theo chính ID nếu nó là số
        $where[] = "(user_id = ? OR user_id IN (SELECT id FROM qlqc_users WHERE name LIKE ?))";
        $params[] = $emp;
        $params[] = "%$emp%";
    }
    
    if ($bm !== '') {
        $where[] = "bm LIKE ?";
        $params[] = "%$bm%";
    }
    if ($idtk !== '') {
        $where[] = "idtk LIKE ?";
        $params[] = "%$idtk%";
    }
    if ($status !== '') {
        $where[] = "status = ?";
        $params[] = $status;
    }
    if ($pf !== '') {
        $where[] = "page_used LIKE ?";
        $params[] = "%$pf%";
    }
    if ($seller !== '') {
        $where[] = "seller = ?";
        $params[] = $seller;
    }
    if ($start_date !== '') {
        $where[] = "purchase_date >= ?";
        $params[] = $start_date;
    }
    if ($end_date !== '') {
        $where[] = "purchase_date <= ?";
        $params[] = $end_date;
    }

    $whereSql = implode(' AND ', $where);

    try {
        $sql = "SELECT 
                    COUNT(*) as total_accounts,
                    SUM(CASE WHEN status = 'live' THEN 1 ELSE 0 END) as total_live,
                    SUM(CASE WHEN status = 'die' THEN 1 ELSE 0 END) as total_die,
                    SUM(CASE WHEN status = 'hold' THEN 1 ELSE 0 END) as total_hold,
                    SUM(CASE WHEN status = 'need' THEN 1 ELSE 0 END) as total_need,
                    SUM(CASE WHEN status = 'backed' THEN 1 ELSE 0 END) as total_backed,
                    SUM(CASE WHEN status = 'debt' THEN 1 ELSE 0 END) as total_debt,
                    SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as total_new,
                    SUM(CASE WHEN status = 'using' THEN 1 ELSE 0 END) as total_using,
                    SUM(CASE WHEN (status = 'new') THEN 1 ELSE 0 END) as total_unused,
                    SUM(CASE WHEN (status != 'new') THEN 1 ELSE 0 END) as total_used,
                    SUM(CAST(price AS DECIMAL(15,2))) as total_spent,
                    SUM(CASE WHEN is_paid_seller = 0 THEN CAST(price AS DECIMAL(15,2)) ELSE 0 END) as total_unpaid_seller,
                    SUM(CAST(NULLIF(threshold, '') AS DECIMAL(15,2))) as total_threshold
                FROM qlqc_ads 
                WHERE $whereSql";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $stats = $stmt->fetch();

        // Convert nulls to 0
        foreach ($stats as $key => $val) {
            $stats[$key] = $val ?: 0;
        }

        echo json_encode(['success' => true, 'data' => $stats]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_status_colors' && $method === 'GET') {
    $file = 'status_colors.json';
    $defaultColors = [
        'live' => '#10b981',
        'die' => '#ef4444',
        'hold' => '#f59e0b',
        'need' => '#3b82f6',
        'backed' => '#6366f1',
        'debt' => '#6b7280',
        'new' => '#4361ee',
        'using' => '#3f37c9'
    ];
    
    if (file_exists($file)) {
        $colors = json_decode(file_get_contents($file), true);
        echo json_encode(['success' => true, 'colors' => $colors]);
    } else {
        echo json_encode(['success' => true, 'colors' => $defaultColors]);
    }
    exit;
}

if ($action === 'save_status_colors' && $method === 'POST') {
    if (($_SESSION['user_level'] ?? 3) != 1) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
    
    $file = 'status_colors.json';
    file_put_contents($file, json_encode($requestData, JSON_PRETTY_PRINT));
    echo json_encode(['success' => true]);
    exit;
}
if ($action === 'get_vias' && $method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM qlqc_vias ORDER BY id ASC");
        $vias = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $vias]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'save_via' && $method === 'POST') {
    $id = $requestData['id'] ?? null;
    $name = $requestData['name'] ?? '';
    $status = $requestData['status'] ?? 'active';

    if (empty($name)) {
        echo json_encode(['success' => false, 'error' => 'Tên via không được để trống']);
        exit;
    }

    try {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE qlqc_vias SET name = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $status, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO qlqc_vias (name, status) VALUES (?, ?)");
            $stmt->execute([$name, $status]);
        }
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_via' && $method === 'POST') {
    $id = $requestData['id'] ?? null;
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'Thiếu ID via']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM qlqc_vias WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}


?>
