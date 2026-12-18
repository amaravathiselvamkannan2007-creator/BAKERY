<?php
session_start();
include "db.php"; // Database Connection File

$message = "";

// ==========================================
// 1. ORDER PLACEMENT HANDLER (Selected Status)
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && (isset($_POST['place_order']) || isset($_POST['checkout']))) {
    $user_id      = $_SESSION['user_id'] ?? 0;
    $items        = trim($_POST['items'] ?? $_POST['product_name'] ?? 'Custom Cake Order');
    $total_amount = floatval($_POST['total_amount'] ?? $_POST['total'] ?? 0);
    // Default-aa 'pending' illama user/form select panra status-a edukkurom
    $status       = trim($_POST['status'] ?? $_POST['order_status'] ?? '');

    if ($status !== '') {
        $sql = "INSERT INTO orders (user_id, items, total_amount, status, created_at) VALUES (?, ?, ?, ?, NOW())";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isds", $user_id, $items, $total_amount, $status);
            if (mysqli_stmt_execute($stmt)) {
                $order_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                $admin_whatsapp = "917339092171";
                $whatsapp_msg = "Hello Admin, New Order Received!%0aOrder ID: #$order_id%0aTotal: ₹$total_amount%0aItems: $items%0aStatus: $status%0aPlease review this order.";

                header("Location: https://wa.me/$admin_whatsapp?text=" . urlencode($whatsapp_msg));
                exit();
            }
        }
    } else {
        // Status select pannalana database default value-a use panra query
        $sql = "INSERT INTO orders (user_id, items, total_amount, created_at) VALUES (?, ?, ?, NOW())";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isd", $user_id, $items, $total_amount);
            if (mysqli_stmt_execute($stmt)) {
                $order_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                $admin_whatsapp = "917339092171";
                $whatsapp_msg = "Hello Admin, New Order Received!%0aOrder ID: #$order_id%0aTotal: ₹$total_amount%0aItems: $items%0aPlease review this order.";

                header("Location: https://wa.me/$admin_whatsapp?text=" . urlencode($whatsapp_msg));
                exit();
            }
        }
    }
}

// ==========================================
// 2. STATUS UPDATE HANDLER (Dropdown / Action)
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status']) && isset($_POST['order_id'])) {
    $order_id   = intval($_POST['order_id']);
    $new_status = trim($_POST['status'] ?? '');

    if ($new_status !== '') {
        $update_sql = "UPDATE orders SET status = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "si", $new_status, $order_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    header("Location: orde.php");
    exit();
}

if (isset($_GET['action']) && $_GET['action'] == 'confirm' && isset($_GET['id'])) {
    $order_id = intval($_GET['id']);
    $update_sql = "UPDATE orders SET status = 'confirmed' WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header("Location: orde.php");
    exit();
}

// ==========================================
// 3. FETCH ORDERS QUERY
// ==========================================
$sql = "SELECT orders.*, users.name AS user_name, users.email AS user_email 
        FROM orders 
        LEFT JOIN users ON orders.user_id = users.id 
        ORDER BY orders.id DESC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="ta">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders List - Admin Panel</title>

    <style>
        :root {
            --primary-color: #5c3d2e;
            --secondary-color: #b85c38;
            --bg-color: #fffaf5;
            --sidebar-bg: #2d2424;
            --card-bg: #ffffff;
            --text-color: #334155;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            display: flex;
            background-color: var(--bg-color);
            min-height: 100vh;
            color: var(--text-color);
        }

        /* SIDEBAR STYLING */
        .sidebar {
            width: 250px;
            background-color: var(--sidebar-bg);
            color: white;
            padding: 20px;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
        }

        .sidebar h2 {
            color: #f7e7ce;
            text-align: center;
            margin-bottom: 30px;
            font-size: 1.4rem;
        }

        .sidebar a {
            color: #ddd;
            text-decoration: none;
            padding: 12px 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            display: block;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: var(--secondary-color);
            color: white;
            transform: translateX(3px);
        }

        .logout-btn {
            margin-top: auto;
            background-color: #c0392b;
            text-align: center;
        }

        /* MAIN CONTENT AREA */
        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }

        /* CARD CONTAINER */
        .card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #f0e4d7;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0e4d7;
        }

        .header h2 {
            color: var(--primary-color);
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .order-badge {
            background: #fbeee0;
            color: var(--secondary-color);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            border: 1px solid #f0d0b7;
        }

        /* TABLE DESIGN */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th, td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
        }

        th {
            background-color: #f8f1e9;
            color: var(--primary-color);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
        }

        tr {
            transition: background-color 0.2s ease;
        }

        tr:hover {
            background-color: #fffaf5;
        }

        .order-id {
            color: var(--secondary-color);
            font-weight: bold;
        }

        /* STATUS BADGES */
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            display: inline-block;
            text-transform: uppercase;
        }

        .badge-delivered { background-color: #d4edda; color: #155724; }
        .badge-shipped { background-color: #cce5ff; color: #004085; }
        .badge-processing { background-color: #fff3cd; color: #856404; }
        .badge-confirmed { background-color: #d1ecf1; color: #0c5460; }
        .badge-pending { background-color: #f8d7da; color: #721c24; }
        .badge-cancelled { background-color: #e2e8f0; color: #475569; }
        .badge-none { background-color: #f1f5f9; color: #64748b; }

        .status-form {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 6px;
        }

        .status-select {
            padding: 4px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 12px;
            background: #fff;
        }

        .confirm-btn {
            padding: 4px 10px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            text-decoration: none;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            cursor: pointer;
        }

        .confirm-btn:hover {
            background-color: #8c3f20;
        }

        .empty-msg {
            text-align: center;
            color: #94a3b8;
            padding: 30px;
            font-style: italic;
        }

        /* RESPONSIVE DESIGN */
        @media (max-width: 768px) {
            body {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                height: auto;
                position: static;
            }
            .main-content {
                padding: 15px;
            }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h2>🍰 Admin Dashboard</h2>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="user.php">Users</a>
        <a href="orde.php" class="active">Orders</a>
        <a href="add_category.php">Categories</a>
        <a href="add_product.php">Products</a>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="card">
            <div class="header">
                <h2>📦 Customer Orders List</h2>
                <span class="order-badge">
                    Total Orders: <?php echo ($result) ? mysqli_num_rows($result) : 0; ?>
                </span>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer Name</th>
                            <th>Items / Products</th>
                            <th>Total Amount</th>
                            <th>Order Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && mysqli_num_rows($result) > 0) { ?>
                            <?php while ($order = mysqli_fetch_assoc($result)) { ?>
                                <?php
                                    $rawStatus = trim($order['status'] ?? '');
                                    $statusLower = strtolower($rawStatus);
                                    $badgeClass = 'badge-none';
                                    if ($statusLower == 'delivered') $badgeClass = 'badge-delivered';
                                    elseif ($statusLower == 'shipped') $badgeClass = 'badge-shipped';
                                    elseif ($statusLower == 'processing') $badgeClass = 'badge-processing';
                                    elseif ($statusLower == 'confirmed') $badgeClass = 'badge-confirmed';
                                    elseif ($statusLower == 'pending') $badgeClass = 'badge-pending';
                                    elseif ($statusLower == 'cancelled') $badgeClass = 'badge-cancelled';
                                ?>
                                <tr>
                                    <td class="order-id">#<?php echo htmlspecialchars($order['id'] ?? $order['order_id'] ?? '1'); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($order['user_name'] ?? 'Guest User'); ?></strong><br>
                                        <small style="color: #64748b;"><?php echo htmlspecialchars($order['user_email'] ?? ''); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($order['items'] ?? $order['product_name'] ?? $order['product'] ?? 'Cake Order'); ?></td>
                                    <td><strong>₹<?php echo number_format((float)($order['total_amount'] ?? $order['total'] ?? $order['amount'] ?? 0), 2); ?></strong></td>
                                    <td><?php echo isset($order['created_at']) ? date("d M Y, h:i A", strtotime($order['created_at'])) : 'N/A'; ?></td>
                                    <td>
                                        <span class="badge <?php echo $badgeClass; ?>">
                                            <?php echo $rawStatus !== '' ? htmlspecialchars(ucfirst($rawStatus)) : 'Not Selected'; ?>
                                        </span>

                                        <form method="POST" action="orde.php" class="status-form">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id'] ?? $order['order_id']; ?>">
                                            <select name="status" class="status-select" required>
                                                <option value="" <?php echo $statusLower == '' ? 'selected' : ''; ?>>Select Status</option>
                                                <option value="pending" <?php echo $statusLower == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="confirmed" <?php echo $statusLower == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                <option value="processing" <?php echo $statusLower == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                                <option value="shipped" <?php echo $statusLower == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                                <option value="delivered" <?php echo $statusLower == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                                <option value="cancelled" <?php echo $statusLower == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                            <button type="submit" name="update_status" class="confirm-btn">Update</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="6" class="empty-msg">Database-il endha order-um illai.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>