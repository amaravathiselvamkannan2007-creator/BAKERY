<?php
session_start();

// Database connection
$host = "localhost";
$dbUser = "root";
$dbPass = "";
$dbName = "she_bakes";

$conn = mysqli_connect($host, $dbUser, $dbPass, $dbName);
if (!$conn) {
    die("Database connection failed: " . htmlspecialchars(mysqli_connect_error()));
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$update_msg = "";
$selfUrl = htmlspecialchars($_SERVER['PHP_SELF'] ?? 'user_dashboard.php', ENT_QUOTES, 'UTF-8');

// Get column names so the dashboard can match the existing database structure.
function getTableColumns($conn, $table) {
    $columns = [];
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `$table`");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $columns[] = $row['Field'];
        }
    }
    return $columns;
}

function firstExistingColumn($columns, $choices) {
    foreach ($choices as $choice) {
        if (in_array($choice, $columns, true)) {
            return $choice;
        }
    }
    return null;
}

function safeValue($row, $key, $default = '') {
    return ($key !== null && isset($row[$key])) ? $row[$key] : $default;
}

function moneyValue($value) {
    return number_format((float)$value, 2);
}

// Resolve the product image path stored in the database.
// Supports images/file.jpg, uploads/file.jpg, and just file.jpg.
function resolveOrderImage($imgFile) {
    $imgFile = trim((string)$imgFile);

    // If the database stores a complete URL, use it directly.
    if ($imgFile !== '' && (preg_match('#^https?://#i', $imgFile) || strpos($imgFile, 'data:image/') === 0)) {
        return $imgFile;
    }

    if ($imgFile !== '') {
        $cleanPath = str_replace('\\', '/', $imgFile);
        $cleanPath = ltrim($cleanPath, '/');
        $baseName = basename($cleanPath);

        $candidates = [
            $cleanPath,
            'images/' . $baseName,
            'uploads/' . $baseName,
            $baseName
        ];

        foreach (array_unique($candidates) as $candidate) {
            if ($candidate !== '' && is_file(__DIR__ . '/' . $candidate)) {
                return $candidate;
            }
        }
    }

    // Show this fallback only when the database image file cannot be found.
    if (is_file(__DIR__ . '/images/no-image.png')) {
        return 'images/no-image.png';
    }

    return 'images/no-image.png';
}

$usersColumns = getTableColumns($conn, "users");
$ordersColumns = getTableColumns($conn, "orders");
$productsColumns = getTableColumns($conn, "products");

$orderStatusColumn = firstExistingColumn($ordersColumns, ['status', 'order_status']);

// User Cancel Order handler:
// Updates order status to 'cancelled' so admin dashboard queries excluding 'cancelled' hide it automatically.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $cancelOrderId = (int)($_POST['order_id'] ?? 0);
    $update_msg = "Unable to cancel this order.";

    if ($cancelOrderId > 0 && $orderStatusColumn && in_array('user_id', $ordersColumns, true)) {
        $cancelSql = "UPDATE orders
                      SET `$orderStatusColumn` = 'cancelled'
                      WHERE id = ? AND user_id = ?
                      AND LOWER(`$orderStatusColumn`) NOT IN ('cancelled', 'delivered')";
        $stmt = mysqli_prepare($conn, $cancelSql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ii", $cancelOrderId, $user_id);
            if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
                $update_msg = "Order #ORD-" . $cancelOrderId . " has been cancelled.";
            } else {
                $update_msg = "Order #ORD-" . $cancelOrderId . " cannot be cancelled now.";
            }
            mysqli_stmt_close($stmt);
        }
    }

    $redirectTarget = $_SERVER['PHP_SELF'] ?? 'user_dashboard.php';
    header("Location: " . $redirectTarget . "?tab=orders&msg=" . urlencode($update_msg));
    exit();
}

if (!empty($_GET['msg'])) {
    $update_msg = trim((string)$_GET['msg']);
}

// Profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $nameColumn = firstExistingColumn($usersColumns, ['name', 'full_name', 'username']);
    $emailColumn = firstExistingColumn($usersColumns, ['email']);
    $phoneColumn = firstExistingColumn($usersColumns, ['phone', 'mobile', 'mobile_number']);
    $addressColumn = firstExistingColumn($usersColumns, ['address', 'delivery_address']);

    $updates = [];
    $values = [];
    $types = '';

    $profileFields = [
        [$nameColumn, trim($_POST['full_name'] ?? '')],
        [$emailColumn, trim($_POST['email'] ?? '')],
        [$phoneColumn, trim($_POST['phone'] ?? '')],
        [$addressColumn, trim($_POST['address'] ?? '')]
    ];

    foreach ($profileFields as [$column, $value]) {
        if ($column !== null) {
            $updates[] = "`$column` = ?";
            $values[] = $value;
            $types .= 's';
        }
    }

    if ($updates && in_array('id', $usersColumns, true)) {
        $values[] = $user_id;
        $types .= 'i';
        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $types, ...$values);
            if (mysqli_stmt_execute($stmt)) {
                $update_msg = "Profile updated successfully!";
            } else {
                $update_msg = "Profile update failed: " . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Fetch logged-in user
$user = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? (mysqli_fetch_assoc($result) ?: []) : [];
    mysqli_stmt_close($stmt);
}

$userName = safeValue($user, firstExistingColumn($usersColumns, ['name', 'full_name', 'username']), 'User');
$userEmail = safeValue($user, 'email');
$userPhone = safeValue($user, firstExistingColumn($usersColumns, ['phone', 'mobile', 'mobile_number']));
$userAddress = safeValue($user, firstExistingColumn($usersColumns, ['address', 'delivery_address']));
$avatarChar = strtoupper(substr((string)$userName, 0, 1));
if ($avatarChar === '') $avatarChar = 'U';

// Detect order and product fields available in this database.
$orderAmountColumn = firstExistingColumn($ordersColumns, ['total_amount', 'total', 'amount', 'grand_total', 'price']);
$orderProductColumn = firstExistingColumn($ordersColumns, ['product_name', 'item_name', 'items']);
$orderDateColumn = firstExistingColumn($ordersColumns, ['created_at', 'order_date', 'date']);
$orderQuantityColumn = firstExistingColumn($ordersColumns, ['quantity', 'qty']);
$orderPaymentColumn = firstExistingColumn($ordersColumns, ['payment_method', 'payment_type']);
$orderProductIdColumn = firstExistingColumn($ordersColumns, ['product_id', 'product']);
$orderImageColumn = firstExistingColumn($ordersColumns, ['image', 'product_image', 'item_image', 'image_url', 'photo', 'picture']);
$productImageColumn = firstExistingColumn($productsColumns, ['image', 'product_image', 'img', 'image_url', 'photo', 'picture']);
$productNameColumn = firstExistingColumn($productsColumns, ['name', 'product_name', 'title']);

$hasUserId = in_array('user_id', $ordersColumns, true);
if (!$hasUserId) {
    die("Your orders table does not contain a user_id column. Please check the orders table structure.");
}

// Exclude cancelled orders from active spend/order counts while keeping them visible in user order history
$notCancelledClause = $orderStatusColumn ? " AND LOWER(`$orderStatusColumn`) <> 'cancelled'" : "";
$amountExpression = $orderAmountColumn ? "COALESCE(SUM(`$orderAmountColumn`), 0)" : "0";
$statsSql = "SELECT COUNT(*) AS total_orders, $amountExpression AS total_spent FROM orders WHERE user_id = ?$notCancelledClause";
$stmt = mysqli_prepare($conn, $statsSql);
$totalOrders = 0;
$totalSpent = 0;
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $statsResult = mysqli_stmt_get_result($stmt);
    $stats = $statsResult ? mysqli_fetch_assoc($statsResult) : [];
    $totalOrders = (int)safeValue($stats, 'total_orders', 0);
    $totalSpent = (float)safeValue($stats, 'total_spent', 0);
    mysqli_stmt_close($stmt);
}

// Total Orders always includes the user's complete order history,
// including cancelled orders, so the top card never drops to zero just because an order was cancelled.
$countAllSql = "SELECT COUNT(*) AS all_orders FROM orders WHERE user_id = ?";
$countStmt = mysqli_prepare($conn, $countAllSql);
if ($countStmt) {
    mysqli_stmt_bind_param($countStmt, "i", $user_id);
    mysqli_stmt_execute($countStmt);
    $countResult = mysqli_stmt_get_result($countStmt);
    $countData = $countResult ? mysqli_fetch_assoc($countResult) : [];
    $totalOrders = (int)safeValue($countData, 'all_orders', 0);
    mysqli_stmt_close($countStmt);
}

// Active items: count ordered product quantity for every status except cancelled.
// If the orders table has no quantity column, count each order row as one item.
$pendingOrders = 0;
$activeItemExpression = $orderQuantityColumn
    ? "COALESCE(SUM(CASE WHEN `$orderQuantityColumn` > 0 THEN `$orderQuantityColumn` ELSE 1 END), 0)"
    : "COUNT(*)";
$activeSql = "SELECT $activeItemExpression AS active_items FROM orders WHERE user_id = ?";
if ($orderStatusColumn) {
    $activeSql .= " AND LOWER(TRIM(COALESCE(`$orderStatusColumn`, ''))) <> 'cancelled'";
}
$stmt = mysqli_prepare($conn, $activeSql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $activeResult = mysqli_stmt_get_result($stmt);
    $activeData = $activeResult ? mysqli_fetch_assoc($activeResult) : [];
    $pendingOrders = (int)safeValue($activeData, 'active_items', 0);
    mysqli_stmt_close($stmt);
}

// Favourites count (supports either spelling used in projects).
$favCount = 0;
$favTable = null;
foreach (['favourites', 'favorites'] as $candidate) {
    $check = mysqli_query($conn, "SHOW TABLES LIKE '$candidate'");
    if ($check && mysqli_num_rows($check) > 0) {
        $favTable = $candidate;
        break;
    }
}
if ($favTable) {
    $favColumns = getTableColumns($conn, $favTable);
    if (in_array('user_id', $favColumns, true)) {
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS fav_count FROM `$favTable` WHERE user_id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $favResult = mysqli_stmt_get_result($stmt);
            $favData = $favResult ? mysqli_fetch_assoc($favResult) : [];
            $favCount = (int)safeValue($favData, 'fav_count', 0);
            mysqli_stmt_close($stmt);
        }
    }
}

// Build order SELECT with product image & name fallbacks from database
$joinSql = "";
if ($orderProductIdColumn && in_array('id', $productsColumns, true)) {
    $joinSql = " LEFT JOIN products p ON p.id = o.`$orderProductIdColumn`";
} elseif ($orderProductColumn && $productNameColumn) {
    $joinSql = " LEFT JOIN products p ON TRIM(LOWER(p.`$productNameColumn`)) = TRIM(LOWER(o.`$orderProductColumn`))";
}

$productExpr = "'Order item'";
if ($orderProductColumn && $joinSql && $productNameColumn) {
    $productExpr = "COALESCE(NULLIF(TRIM(o.`$orderProductColumn`), ''), p.`$productNameColumn`)";
} elseif ($orderProductColumn) {
    $productExpr = "o.`$orderProductColumn`";
} elseif ($joinSql && $productNameColumn) {
    $productExpr = "p.`$productNameColumn`";
}

$imageExpr = "''";
if ($orderImageColumn && $joinSql && $productImageColumn) {
    $imageExpr = "COALESCE(NULLIF(TRIM(o.`$orderImageColumn`), ''), NULLIF(TRIM(p.`$productImageColumn`), ''), '')";
} elseif ($orderImageColumn) {
    $imageExpr = "COALESCE(NULLIF(TRIM(o.`$orderImageColumn`), ''), '')";
} elseif ($joinSql && $productImageColumn) {
    $imageExpr = "COALESCE(NULLIF(TRIM(p.`$productImageColumn`), ''), '')";
}

$selectParts = [
    "o.id AS order_id",
    "$productExpr AS display_product",
    "$imageExpr AS display_image",
    $orderQuantityColumn ? "o.`$orderQuantityColumn` AS display_quantity" : "1 AS display_quantity",
    $orderAmountColumn ? "o.`$orderAmountColumn` AS display_amount" : "0 AS display_amount",
    $orderStatusColumn ? "o.`$orderStatusColumn` AS display_status" : "'Pending' AS display_status",
    $orderDateColumn ? "o.`$orderDateColumn` AS display_date" : "NULL AS display_date",
    $orderPaymentColumn ? "o.`$orderPaymentColumn` AS display_payment" : "'-' AS display_payment"
];

$orderBy = $orderDateColumn ? "o.`$orderDateColumn` DESC" : "o.id DESC";
$orderSql = "SELECT " . implode(', ', $selectParts) . " FROM orders o$joinSql WHERE o.user_id = ? ORDER BY $orderBy";
$stmt = mysqli_prepare($conn, $orderSql);
$allOrdersRows = [];
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $ordersResult = mysqli_stmt_get_result($stmt);
    if ($ordersResult) {
        while ($orderRow = mysqli_fetch_assoc($ordersResult)) {
            $allOrdersRows[] = $orderRow;
        }
    }
    mysqli_stmt_close($stmt);
}
$recentOrdersRows = array_slice($allOrdersRows, 0, 5);
$activeTab = in_array($_GET['tab'] ?? '', ['overview', 'orders', 'profile'], true) ? $_GET['tab'] : 'overview';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>User Dashboard</title>
  <style>
    :root {
      --primary: #f97316;
      --primary-dark: #c2410c;
      --bg-light: #fff1e6;
      --sidebar-bg: #7c2d12;
      --card-bg: #ffffff;
      --text-dark: #431407;
      --text-muted: #9a3412;
      --border: #fed7aa;
      --success: #10b981;
      --warning: #f59e0b;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background-color: var(--bg-light);
      color: var(--text-dark);
      display: flex;
      min-height: 100vh;
    }

    /* Sidebar */
    .sidebar {
      width: 250px;
      background-color: var(--sidebar-bg);
      color: #fff;
      display: flex;
      flex-direction: column;
      padding: 24px 16px;
      transition: 0.3s;
    }

    .brand {
      font-size: 22px;
      font-weight: 700;
      margin-bottom: 32px;
      padding-left: 12px;
      display: flex;
      align-items: center;
      gap: 10px;
      color: #ffedd5;
    }

    .nav-links {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 8px;
      flex: 1;
    }

    .nav-links li button {
      width: 100%;
      background: transparent;
      border: none;
      color: #cbd5e1;
      padding: 12px 16px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      gap: 12px;
      font-size: 15px;
      cursor: pointer;
      transition: 0.2s;
      text-align: left;
    }

    .nav-links li button:hover,
    .nav-links li button.active {
      background-color: rgba(249, 115, 22, 0.22);
      color: #ffffff;
      font-weight: 600;
    }

    .logout-btn {
      background: rgba(239, 68, 68, 0.15);
      color: #fca5a5;
      border: none;
      padding: 12px 16px;
      border-radius: 10px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 12px;
      font-size: 15px;
      transition: 0.2s;
      text-decoration: none;
    }

    .logout-btn:hover {
      background: #ef4444;
      color: #fff;
    }

    /* Main Content */
    .main-content {
      flex: 1;
      padding: 28px 36px;
      overflow-y: auto;
    }

    /* Top Header */
    .topbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 28px;
    }

    .topbar h1 {
      font-size: 24px;
      font-weight: 700;
    }

    .topbar p {
      color: var(--text-muted);
      font-size: 14px;
      margin-top: 4px;
    }

    .user-profile {
      display: flex;
      align-items: center;
      gap: 12px;
      background: var(--card-bg);
      padding: 8px 16px;
      border-radius: 50px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .avatar {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
    }

    /* Stats Cards */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .stat-card {
      background: var(--card-bg);
      padding: 22px;
      border-radius: 14px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
      border: 1px solid var(--border);
    }

    .stat-card span {
      color: var(--text-muted);
      font-size: 14px;
    }

    .stat-card h2 {
      font-size: 28px;
      margin-top: 8px;
      color: var(--text-dark);
    }

    /* Sections */
    .section {
      display: none;
    }

    .section.active {
      display: block;
    }

    .card {
      background: var(--card-bg);
      padding: 24px;
      border-radius: 14px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
      border: 1px solid var(--border);
    }

    .card h3 {
      margin-bottom: 18px;
      font-size: 18px;
    }

    /* Table */
    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      padding: 14px 12px;
      text-align: left;
      border-bottom: 1px solid var(--border);
      font-size: 14px;
      vertical-align: middle;
    }

    th {
      color: var(--text-muted);
      font-weight: 600;
    }

    .order-item-cell {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .order-thumb {
      width: 48px;
      height: 48px;
      object-fit: cover;
      border-radius: 8px;
      border: 1px solid var(--border);
      background: #ffedd5;
      flex-shrink: 0;
    }

    .badge {
      padding: 5px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
      display: inline-block;
    }

    .badge.delivered {
      background: #d1fae5;
      color: #065f46;
    }

    .badge.pending {
      background: #fef3c7;
      color: #92400e;
    }

    .badge.cancelled {
      background: #fee2e2;
      color: #991b1b;
    }

    .btn-cancel {
      margin-top: 6px;
      background: #ef4444;
      color: #ffffff;
      border: none;
      padding: 5px 11px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
    }

    .btn-cancel:hover {
      background: #dc2626;
    }

    /* Profile Form */
    .form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }

    .form-group {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .form-group label {
      font-size: 13px;
      font-weight: 600;
      color: var(--text-muted);
    }

    .form-group input {
      padding: 10px 14px;
      border: 1px solid var(--border);
      border-radius: 8px;
      font-size: 14px;
    }

    .btn-save {
      margin-top: 18px;
      background: var(--primary);
      color: white;
      border: none;
      padding: 10px 22px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
    }

    .btn-save:hover {
      background: var(--primary-dark);
    }

    .alert-success {
      background: #d1fae5;
      color: #065f46;
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-size: 14px;
      font-weight: 500;
    }

    @media (max-width: 768px) {
      body { flex-direction: column; }
      .sidebar { width: 100%; }
      .form-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="brand">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <rect x="3" y="3" width="7" height="7" rx="1"></rect>
        <rect x="14" y="3" width="7" height="7" rx="1"></rect>
        <rect x="14" y="14" width="7" height="7" rx="1"></rect>
        <rect x="3" y="14" width="7" height="7" rx="1"></rect>
      </svg>
      MyDashboard
    </div>

    <ul class="nav-links">
      <li>
        <button class="<?php echo $activeTab === 'overview' ? 'active' : ''; ?>" onclick="showTab('overview', this)">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
          Overview
        </button>
      </li>
      <li>
        <button class="<?php echo $activeTab === 'orders' ? 'active' : ''; ?>" onclick="showTab('orders', this)">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
          My Orders
        </button>
      </li>
      <li>
        <button class="<?php echo $activeTab === 'profile' ? 'active' : ''; ?>" onclick="showTab('profile', this)">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
          Profile Settings
        </button>
      </li>
    </ul>

    <a href="logout.php" class="logout-btn">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
      Logout
    </a>
  </aside>

  <!-- Main Content -->
  <main class="main-content">
    <div class="topbar">
      <div>
        <h1>Welcome back, <?php echo htmlspecialchars($userName); ?>!</h1>
        <p>Here is what’s happening with your account today.</p>
      </div>
      <div class="user-profile">
        <div class="avatar"><?php echo $avatarChar; ?></div>
        <div>
          <strong style="font-size:14px;"><?php echo htmlspecialchars($userName); ?></strong>
          <div style="font-size:12px; color:#64748b;"><?php echo htmlspecialchars($userEmail); ?></div>
        </div>
      </div>
    </div>

    <?php if ($update_msg !== ""): ?>
      <div class="alert-success"><?php echo htmlspecialchars($update_msg); ?></div>
    <?php endif; ?>

    <!-- Overview Tab -->
    <div id="overview" class="section <?php echo $activeTab === 'overview' ? 'active' : ''; ?>">
      <div class="stats-grid">
        <div class="stat-card">
          <span>Total Orders</span>
          <h2><?php echo $totalOrders; ?></h2>
        </div>
        <div class="stat-card">
          <span>Active Items</span>
          <h2><?php echo $pendingOrders > 0 ? $pendingOrders : 'No Orders'; ?></h2>
        </div>
        <div class="stat-card">
          <span>Saved Favourites</span>
          <h2><?php echo $favCount; ?></h2>
        </div>
        <div class="stat-card">
          <span>Total Spent</span>
          <h2>₹<?php echo number_format($totalSpent, 2); ?></h2>
        </div>
      </div>

      <div class="card">
        <h3>Recent Activity</h3>
        <table>
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Item</th>
              <th>Date</th>
              <th>Amount</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($recentOrdersRows) > 0): ?>
              <?php foreach ($recentOrdersRows as $row): ?>
                <?php
                  $orderId = (int)($row['order_id'] ?? 0);
                  $productLabel = (string)($row['display_product'] ?? 'Order item');
                  $imgSrc = resolveOrderImage($row['display_image'] ?? '');
                  $status = (string)($row['display_status'] ?? 'Pending');
                  $statusLower = strtolower($status);
                  $badgeClass = 'pending';
                  if ($statusLower === 'delivered') $badgeClass = 'delivered';
                  elseif ($statusLower === 'cancelled') $badgeClass = 'cancelled';
                ?>
                <tr>
                  <td>#ORD-<?php echo $orderId; ?></td>
                  <td>
                    <div class="order-item-cell">
                      <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($productLabel); ?>" class="order-thumb" />
                      <span><?php echo htmlspecialchars($productLabel); ?> (<?php echo htmlspecialchars((string)($row['display_quantity'] ?? 1)); ?>)</span>
                    </div>
                  </td>
                  <td><?php echo !empty($row['display_date']) ? date('d M Y', strtotime($row['display_date'])) : '-'; ?></td>
                  <td>₹<?php echo moneyValue($row['display_amount'] ?? 0); ?></td>
                  <td>
                    <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars(ucfirst($status)); ?></span>
                    <?php if (!in_array($statusLower, ['cancelled', 'delivered'], true)): ?>
                      <form method="POST" action="<?php echo $selfUrl; ?>" onsubmit="return confirm('Cancel Order #ORD-<?php echo $orderId; ?>?');">
                        <input type="hidden" name="order_id" value="<?php echo $orderId; ?>" />
                        <button type="submit" name="cancel_order" class="btn-cancel">Cancel Order</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="5" style="text-align:center; color:#64748b;">No recent orders found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Orders Tab -->
    <div id="orders" class="section <?php echo $activeTab === 'orders' ? 'active' : ''; ?>">
      <div class="card">
        <h3>All My Orders</h3>
        <table>
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Product Details</th>
              <th>Payment</th>
              <th>Total</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($allOrdersRows) > 0): ?>
              <?php foreach ($allOrdersRows as $row): ?>
                <?php
                  $orderId = (int)($row['order_id'] ?? 0);
                  $productLabel = (string)($row['display_product'] ?? 'Order item');
                  $imgSrc = resolveOrderImage($row['display_image'] ?? '');
                  $status = (string)($row['display_status'] ?? 'Pending');
                  $statusLower = strtolower($status);
                  $badgeClass = 'pending';
                  if ($statusLower === 'delivered') $badgeClass = 'delivered';
                  elseif ($statusLower === 'cancelled') $badgeClass = 'cancelled';
                ?>
                <tr>
                  <td>#ORD-<?php echo $orderId; ?></td>
                  <td>
                    <div class="order-item-cell">
                      <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($productLabel); ?>" class="order-thumb" />
                      <span><?php echo htmlspecialchars($productLabel); ?> (<?php echo htmlspecialchars((string)($row['display_quantity'] ?? 1)); ?>)</span>
                    </div>
                  </td>
                  <td><?php echo htmlspecialchars((string)($row['display_payment'] ?? '-')); ?></td>
                  <td>₹<?php echo moneyValue($row['display_amount'] ?? 0); ?></td>
                  <td>
                    <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars(ucfirst($status)); ?></span>
                    <?php if (!in_array($statusLower, ['cancelled', 'delivered'], true)): ?>
                      <form method="POST" action="<?php echo $selfUrl; ?>" onsubmit="return confirm('Cancel Order #ORD-<?php echo $orderId; ?>?');">
                        <input type="hidden" name="order_id" value="<?php echo $orderId; ?>" />
                        <button type="submit" name="cancel_order" class="btn-cancel">Cancel Order</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="5" style="text-align:center; color:#64748b;">You haven't placed any orders yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Profile Tab -->
    <div id="profile" class="section <?php echo $activeTab === 'profile' ? 'active' : ''; ?>">
      <div class="card">
        <h3>Edit Profile</h3>
        <form method="POST" action="<?php echo $selfUrl; ?>">
          <div class="form-grid">
            <div class="form-group">
              <label>Full Name</label>
              <input type="text" name="full_name" value="<?php echo htmlspecialchars($userName); ?>" required />
            </div>
            <div class="form-group">
              <label>Email Address</label>
              <input type="email" name="email" value="<?php echo htmlspecialchars($userEmail); ?>" required />
            </div>
            <div class="form-group">
              <label>Phone Number</label>
              <input type="text" name="phone" value="<?php echo htmlspecialchars($userPhone); ?>" />
            </div>
            <div class="form-group">
              <label>Delivery Address</label>
              <input type="text" name="address" value="<?php echo htmlspecialchars($userAddress); ?>" />
            </div>
          </div>
          <button type="submit" name="update_profile" class="btn-save">Save Changes</button>
        </form>
      </div>
    </div>
  </main>

  <script>
    function showTab(tabId, btn) {
      document.querySelectorAll('.section').forEach(sec => sec.classList.remove('active'));
      document.getElementById(tabId).classList.add('active');

      document.querySelectorAll('.nav-links button').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
    }
  </script>
</body>
</html>