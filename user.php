<?php
session_start();
include "db.php"; // Database Connection File

// Database Query
$sql = "SELECT * FROM users ORDER BY id DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="ta">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users List - Admin Panel</title>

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

        .user-badge {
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

        .user-id {
            color: var(--secondary-color);
            font-weight: bold;
        }

        .user-name {
            color: #0f172a;
            font-weight: 600;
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
        <a href="user.php" class="active">Users</a>
        <a href="orde.php">Orders</a>
        <a href="add_category.php">Categories</a>
        <a href="add_product.php">Products</a>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="card">
            <div class="header">
                <h2>👥 Registered Users</h2>
                <span class="user-badge">
                    Total Users: <?php echo ($result) ? mysqli_num_rows($result) : 0; ?>
                </span>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Phone Number</th>
                            <th>Joined Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && mysqli_num_rows($result) > 0) { ?>
                            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                                <tr>
                                    <td class="user-id">#<?php echo htmlspecialchars($row['id']); ?></td>
                                    <td class="user-name"><?php echo htmlspecialchars($row['name'] ?? $row['username'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['email'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['phone'] ?? $row['mobile'] ?? $row['phone_number'] ?? $row['contact'] ?? $row['telephone'] ?? 'N/A'); ?></td>
                                    <td><?php echo isset($row['created_at']) ? date("d M Y, h:i A", strtotime($row['created_at'])) : (isset($row['date']) ? date("d M Y", strtotime($row['date'])) : 'N/A'); ?></td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="5" class="empty-msg">Database-il endha user-um illai.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>