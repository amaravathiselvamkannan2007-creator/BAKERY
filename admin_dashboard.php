<?php
session_start();
include "db.php";

// =========================================================
// ADMIN LOGIN CHECK
// =========================================================

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$message = "";

// =========================================================
// DASHBOARD STATS
// =========================================================

// Total Users
$user_count_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
$total_users = 0;
if ($user_count_query) {
    $user_data = mysqli_fetch_assoc($user_count_query);
    $total_users = $user_data['total'];
}

// Total Products
$product_count_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products");
$total_products = 0;
if ($product_count_query) {
    $product_data = mysqli_fetch_assoc($product_count_query);
    $total_products = $product_data['total'];
}

// Total Orders
$order_count_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders");
$total_orders = 0;
if ($order_count_query) {
    $order_data = mysqli_fetch_assoc($order_count_query);
    $total_orders = $order_data['total'];
}

// =========================================================
// PAST 7 DAYS ORDERS DATA FOR CHART (%)
// =========================================================

$chart_labels = [];
$chart_percentages = [];
$raw_daily_counts = [];
$total_week_orders = 0;

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $display_label = date('D (d M)', strtotime("-$i days"));

    $daily_query = mysqli_query($conn, "SELECT COUNT(*) AS count FROM orders WHERE DATE(created_at) = '$date'");
    $count = 0;
    if ($daily_query) {
        $row = mysqli_fetch_assoc($daily_query);
        $count = (int)$row['count'];
    }

    $raw_daily_counts[$display_label] = $count;
    $total_week_orders += $count;
}

// =========================================================
// CALCULATE PERCENTAGE
// =========================================================

foreach ($raw_daily_counts as $label => $count) {
    $chart_labels[] = $label;

    if ($total_week_orders > 0) {
        $percentage = round(($count / $total_week_orders) * 100, 2);
    } else {
        $percentage = 0;
    }

    $chart_percentages[] = $percentage;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - She Bakes</title>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --primary-color: #5c3d2e;
            --secondary-color: #b85c38;
            --bg-color: #fffaf5;
            --sidebar-bg: #2d2424;
            --card-bg: #ffffff;
            --text-color: #333;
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
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            background-color: var(--sidebar-bg);
            color: white;
            padding: 20px;
            display: flex;
            flex-direction: column;
        }

        .sidebar h2 {
            color: #f7e7ce;
            text-align: center;
            margin-bottom: 30px;
            font-size: 1.5rem;
        }

        .sidebar a {
            color: #ddd;
            text-decoration: none;
            padding: 12px 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            display: block;
            transition: 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: var(--secondary-color);
            color: white;
        }

        .logout-btn {
            margin-top: auto;
            background-color: #c0392b;
            text-align: center;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        /* STATS */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            border-left: 5px solid var(--secondary-color);
            text-decoration: none;
            color: inherit;
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-card h3 {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 8px;
        }

        .stat-card p {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary-color);
        }

        /* CARD */
        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        .card h3 {
            color: var(--primary-color);
            margin-bottom: 20px;
            border-bottom: 2px solid #f0e4d7;
            padding-bottom: 8px;
        }

        /* CHART */
        .chart-container {
            position: relative;
            width: 100%;
            height: 400px;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            body {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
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
        <a href="admin_dashboard.php" class="active">Dashboard</a>
        <a href="user.php">Users</a>
        <a href="orde.php">Orders</a>
        <a href="add_category.php">Categories</a>
        <a href="add_product.php">Products</a>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="header">
            <h1>Welcome, Admin! 👋</h1>
        </div>

        <!-- STATISTICS -->
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Products</h3>
                <p><?php echo $total_products; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Orders</h3>
                <p><?php echo $total_orders; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Users</h3>
                <p><?php echo $total_users; ?></p>
            </div>
        </div>

        <!-- WEEKLY ORDERS CHART -->
        <div class="card">
            <h3>📊 Weekly Order Analytics (%)</h3>
            <div class="chart-container">
                <canvas id="weeklyOrdersChart"></canvas>
            </div>
        </div>
    </div>

    <!-- CHART SCRIPT -->
    <script>
        const ctx = document.getElementById('weeklyOrdersChart').getContext('2d');

        const labelsData = <?php echo json_encode($chart_labels); ?>;
        const percentageData = <?php echo json_encode($chart_percentages); ?>;

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labelsData,
                datasets: [{
                    label: 'Order Share (%)',
                    data: percentageData,
                    backgroundColor: '#b85c38',
                    borderColor: '#5c3d2e',
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        },
                        title: {
                            display: true,
                            text: 'Percentage of Total Weekly Orders (%)'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Past 7 Days'
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `Orders: ${context.raw}%`;
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>