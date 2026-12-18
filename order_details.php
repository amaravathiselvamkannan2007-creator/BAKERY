<?php
// Database Connection
$host = "localhost";
$user = "root";
$password = "";
$dbname = "she_bakes";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// SQL Query
$sql = "SELECT 
            o.id AS order_id,
            o.customer_name,
            o.total AS total_amount,
            o.status,
            p.name AS product_name,
            p.image AS product_image,
            oi.quantity,
            oi.price,
            oi.extra_addons
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        ORDER BY o.id DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Database Error: " . $conn->error);
}

// Grouping orders by Order ID
$orders = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $orders[$row['order_id']]['customer_name'] = $row['customer_name'] ?? 'Guest';
        $orders[$row['order_id']]['total_amount'] = $row['total_amount'] ?? 0;
        $orders[$row['order_id']]['status'] = $row['status'] ?? 'Pending';
        
        if (!empty($row['product_name'])) {
            $orders[$row['order_id']]['items'][] = [
                'name' => $row['product_name'],
                'image' => $row['product_image'],
                'quantity' => $row['quantity'],
                'price' => $row['price'],
                'extra' => $row['extra_addons']
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ta">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>She Bakes - Orders Dashboard</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f8f9fa;
            color: #333;
            padding: 30px 15px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
        }

        .page-header h2 {
            color: #d63384;
            font-size: 24px;
        }

        .order-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            overflow: hidden;
            border: 1px solid #eef2f5;
        }

        .order-header {
            background-color: #fff;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #f1f1f1;
        }

        .order-id-customer h3 {
            font-size: 16px;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .customer-name {
            color: #6c757d;
            font-size: 14px;
        }

        .order-meta {
            text-align: right;
        }

        .total-price {
            font-size: 18px;
            font-weight: 700;
            color: #2d3436;
            margin-bottom: 4px;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            background-color: #d1e7dd;
            color: #0f5132;
        }

        .order-body {
            padding: 20px;
        }

        .section-title {
            font-size: 14px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }

        .item-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .item-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 12px;
            background: #fdfdfd;
            border: 1px solid #f0f0f0;
            border-radius: 8px;
        }

        .item-details {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .item-row img {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .item-info h4 {
            font-size: 15px;
            color: #333;
            margin-bottom: 4px;
        }

        .item-qty {
            font-size: 13px;
            color: #6c757d;
        }

        .extra-badge {
            display: inline-block;
            margin-top: 5px;
            background-color: #fff3cd;
            color: #664d03;
            border: 1px solid #ffecb5;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
        }

        .item-price {
            font-size: 15px;
            font-weight: 600;
            color: #333;
        }

        .no-items {
            color: #999;
            font-size: 14px;
            font-style: italic;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="page-header">
        <h2>🧁 She Bakes - All Orders</h2>
    </div>

    <?php if (!empty($orders)): ?>
        <?php foreach ($orders as $order_id => $order): ?>
            <div class="order-card">
                <!-- Header: Order ID, Customer, Price & Status -->
                <div class="order-header">
                    <div class="order-id-customer">
                        <h3>Order #<?php echo $order_id; ?></h3>
                        <span class="customer-name">👤 <?php echo htmlspecialchars($order['customer_name']); ?></span>
                    </div>
                    <div class="order-meta">
                        <div class="total-price">₹<?php echo number_format($order['total_amount'], 2); ?></div>
                        <span class="status-badge"><?php echo htmlspecialchars($order['status']); ?></span>
                    </div>
                </div>

                <!-- Body: Order Items & Extra details -->
                <div class="order-body">
                    <div class="section-title">Ordered Items</div>
                    <div class="item-list">
                        <?php if (!empty($order['items'])): ?>
                            <?php foreach ($order['items'] as $item): ?>
                                <div class="item-row">
                                    <div class="item-details">
                                        <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" 
                                             onerror="this.onerror=null; this.src='https://via.placeholder.com/60?text=Cake';" 
                                             alt="<?php echo htmlspecialchars($item['name']); ?>">
                                        <div class="item-info">
                                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                            <span class="item-qty">Quantity: <?php echo $item['quantity']; ?></span>
                                            <?php if (!empty($item['extra'])): ?>
                                                <br>
                                                <span class="extra-badge">✨ Extra: <?php echo htmlspecialchars($item['extra']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="item-price">
                                        ₹<?php echo number_format($item['price'], 2); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-items">No item details available for this order.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="text-align: center; color: #777;">No orders found.</p>
    <?php endif; ?>
</div>

</body>
</html>