<?php
// =====================================================
// SESSION
// =====================================================
session_start();

// =====================================================
// DATABASE CONNECTION
// =====================================================
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "she_bakes";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// =====================================================
// GET CATEGORIES AND PRODUCT COUNTS FROM DATABASE
// =====================================================
$categories = [];
$category_sql = "SELECT c.*, COUNT(p.id) AS product_count 
                 FROM categories c 
                 LEFT JOIN products p ON c.id = p.category_id 
                 GROUP BY c.id 
                 ORDER BY c.id ASC";

$category_result = $conn->query($category_sql);

if ($category_result) {
    while ($row = $category_result->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>She Bakes | Bakery & Cafe</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary-color: #5c3d2e;
            --secondary-color: #b85c38;
            --accent-color: #e0c097;
            --bg-color: #fffaf5;
            --text-color: #2d2424;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            line-height: 1.6;
        }

        /* =================================================
           NAVIGATION & HEADER
        ================================================= */
        header {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem 5%;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        /* 3-Line Hamburger Icon Styling */
        .toggle-btn {
            font-size: 1.8rem;
            cursor: pointer;
            color: var(--accent-color);
            line-height: 1;
            user-select: none;
            transition: color 0.3s;
        }

        .toggle-btn:hover {
            color: white;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--accent-color);
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 20px;
            align-items: center;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        nav a:hover {
            color: var(--accent-color);
        }

        .nav-btn-login, .nav-btn-register {
            border: 1px solid var(--accent-color);
            padding: 6px 16px;
            border-radius: 20px;
            color: var(--accent-color) !important;
        }

        .nav-btn-logout {
            background-color: #c0392b;
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: bold;
        }

        .user-welcome {
            color: var(--accent-color);
            font-weight: bold;
            font-size: 0.95rem;
        }

        /* =================================================
           SIDEBAR STYLING
        ================================================= */
        .sidebar {
            height: 100%;
            width: 0;
            position: fixed;
            z-index: 2000;
            top: 0;
            left: 0;
            background-color: var(--primary-color);
            overflow-x: hidden;
            transition: 0.3s ease-in-out;
            padding-top: 60px;
            box-shadow: 2px 0 10px rgba(0,0,0,0.3);
        }

        .sidebar .close-btn {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 32px;
            color: var(--accent-color);
            text-decoration: none;
            cursor: pointer;
        }

        .sidebar-header {
            color: var(--accent-color);
            padding: 0 25px 15px 25px;
            border-bottom: 1px solid rgba(224, 192, 151, 0.2);
            margin-bottom: 15px;
            font-size: 1.3rem;
            font-weight: bold;
        }

        .sidebar a {
            padding: 14px 25px;
            text-decoration: none;
            font-size: 1.1rem;
            color: white;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: 0.2s;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .sidebar a:hover {
            color: var(--accent-color);
            background-color: rgba(0, 0, 0, 0.2);
            padding-left: 32px;
        }

        /* Background Overlay when Sidebar is open */
        .overlay {
            position: fixed;
            display: none;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0,0,0,0.5);
            z-index: 1500;
            cursor: pointer;
        }

        /* =================================================
           COMMON SECTION
        ================================================= */
        section {
            padding: 60px 8%;
            min-height: 80vh;
        }

        .title {
            text-align: center;
            font-size: 2.2rem;
            color: var(--primary-color);
            margin-bottom: 30px;
            position: relative;
        }

        .title::after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background: var(--secondary-color);
            margin: 8px auto 0;
        }

        /* =================================================
           HOME
        ================================================= */
        #home {
            min-height: 90vh;
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('images/home.png') no-repeat center center / cover;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        #home h1 {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--accent-color);
            text-shadow: 2px 2px 4px rgba(0,0,0,0.6);
        }

        #home p {
            font-size: 1.3rem;
            max-width: 600px;
            margin-bottom: 25px;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.6);
        }

        /* =================================================
           BUTTONS
        ================================================= */
        .btn {
            background-color: transparent;
            border: 2px solid var(--secondary-color);
            color: white;
            padding: 12px 28px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-block;
            margin: 5px;
        }

        .btn:hover {
            background: var(--secondary-color);
        }

        .btn-outline {
            background-color: transparent;
            border: 2px solid var(--secondary-color);
            color: var(--secondary-color);
            padding: 8px 18px;
            border-radius: 20px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 10px;
            transition: all 0.3s;
            display: inline-block;
            text-decoration: none;
        }

        .btn-outline:hover {
            background-color: var(--secondary-color);
            color: white;
        }

        /* =================================================
           ABOUT
        ================================================= */
        .about-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            align-items: center;
            justify-content: center;
            margin-bottom: 40px;
        }

        .about-text {
            flex: 1;
            min-width: 300px;
            max-width: 500px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border-left: 5px solid var(--secondary-color);
        }

        .about-text h3 {
            color: var(--primary-color);
            font-size: 1.6rem;
            margin-bottom: 15px;
        }

        .about-features {
            flex: 1;
            min-width: 300px;
            max-width: 500px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .feature-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 8px rgba(0,0,0,0.05);
            border: 1px solid #f0e4d7;
        }

        .feature-icon {
            font-size: 2rem;
            display: block;
            margin-bottom: 8px;
        }

        .feature-box h4 {
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .feature-box p {
            font-size: 0.9rem;
            color: #666;
        }

        /* =================================================
           MENU / CATEGORY GRID
        ================================================= */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .menu-item {
            background: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            border: 1px solid #f0e4d7;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .menu-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }

        .menu-img {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 12px;
        }

        .menu-item h3 {
            color: var(--primary-color);
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .category-count {
            color: #777;
            font-size: 14px;
            margin-top: 5px;
        }

        /* =================================================
           CONTACT
        ================================================= */
        .contact-card {
            background: white;
            max-width: 600px;
            margin: 0 auto;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            text-align: center;
        }

        .contact-info-list {
            margin: 25px 0;
            text-align: left;
            display: inline-block;
        }

        .contact-info-list p {
            font-size: 1.1rem;
            margin-bottom: 12px;
        }

        .contact-btns {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        /* =================================================
           FOOTER
        ================================================= */
        footer {
            background-color: var(--primary-color);
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }

        html {
            scroll-behavior: smooth;
        }

        /* =================================================
           RESPONSIVE
        ================================================= */
        @media (max-width: 900px) {
            .menu-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            header {
                flex-direction: row;
                justify-content: space-between;
            }

            nav ul {
                display: none; /* Mobile view-la top nav hide aagum, sidebar dhanya use aagum */
            }

            .menu-grid {
                grid-template-columns: 1fr;
            }

            #home h1 {
                font-size: 2.2rem;
            }
        }
    </style>
</head>
<body>

<!-- Dark Overlay for Sidebar -->
<div id="overlay" class="overlay" onclick="closeNav()"></div>

<!-- =====================================================
     LEFT SIDEBAR MENU
===================================================== -->
<div id="mySidebar" class="sidebar">
    <span class="close-btn" onclick="closeNav()">&times;</span>
    <div class="sidebar-header">🍰 She Bakes</div>
    
    <a href="#home" onclick="closeNav()">🏠 Home</a>
    <a href="about.php" onclick="closeNav()">ℹ️ About</a>
    <a href="#menu" onclick="closeNav()">🧁 Menu / Categories</a>
    <a href="favourites.php">❤️ Favourites</a>
    <a href="contact.php" onclick="closeNav()">📞 Contact</a>
    <a href="user_dash.php">👤user dashboard</a>

    <?php if (isset($_SESSION['user_name'])): ?>
        <a href="logout.php" style="color: #ff6b6b; margin-top: 20px;">🚪 Logout (<?php echo htmlspecialchars($_SESSION['user_name']); ?>)</a>
    <?php else: ?>
        <a href="login.php" style="color: var(--accent-color); margin-top: 20px;">🔑 Login / Register</a>
    <?php endif; ?>
</div>

<!-- =====================================================
     HEADER
===================================================== -->
<header>
    <div class="header-left">
        <!-- 3 LINE HAMBURGER MENU BUTTON -->
        <span class="toggle-btn" onclick="openNav()">&#9776;</span>
        <div class="logo">🍰 She Bakes</div>
    </div>

    <!-- Right Header Navigation -->
    <nav>
        <ul>
            <li><a href="#home">Home</a></li>
            <li><a href="about.php">About</a></li>
            <li><a href="#menu">Menu</a></li>
            <li><a href="favourites.php">Favourites</a></li>
            <li><a href="contact.php">Contact</a></li>

            <?php if (isset($_SESSION['user_name'])): ?>
                <li>
                    <span class="user-welcome">👋 Hello, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                </li>
                <li>
                    <a href="logout.php" class="nav-btn-logout">Logout</a>
                </li>
            <?php else: ?>
                <li>
                    <a href="login.php" class="nav-btn-login">Login</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<!-- =====================================================
     HOME
===================================================== -->
<section id="home">
    <h1>Welcome to She Bakes</h1>
    <p>Freshly baked cakes, pastries, breads and delicious treats made with love every day!</p>
    <div>
        <?php if (!isset($_SESSION['user_name'])): ?>
            <a href="register.php" class="btn">Get Started</a>
        <?php else: ?>
            <a href="#menu" class="btn">Explore Menu</a>
        <?php endif; ?>
    </div>
</section>

<!-- =====================================================
     ABOUT
===================================================== -->
<section id="about">
    <h2 class="title">About Us</h2>
    <div class="about-wrapper">
        <div class="about-text">
            <h3>Baking Happiness Daily</h3>
            <p>We prepare fresh cakes, pastries, and cookies using pure, high-quality ingredients. We also offer custom cake designs to make your special celebrations even more memorable. Hygienic baking processes, authentic homemade taste, and uncompromised quality are our core identity</p>
            <br>
            <p>Freshly baked cakes, pastries & cookies made with pure, premium ingredients! 🎂✨

Custom cake designs to make your special celebrations unforgettable.

Hygienic baking, authentic homemade taste, and top quality—that's who we are</p>
        </div>

        <div class="about-features">
            <div class="feature-box">
                <span class="feature-icon">🎂</span>
                <h4>Custom Cakes</h4>
                <p>Unique designs for your theme.</p>
            </div>
            <div class="feature-box">
                <span class="feature-icon">🌾</span>
                <h4>100% Fresh</h4>
                <p>Daily fresh baking with premium items.</p>
            </div>
            <div class="feature-box">
                <span class="feature-icon">🧹</span>
                <h4>Hygienic Kitchen</h4>
                <p>Strict safety & clean standards.</p>
            </div>
            <div class="feature-box">
                <span class="feature-icon">🛵</span>
                <h4>Fast Pickup</h4>
                <p>Quick order processing & pickup.</p>
            </div>
        </div>
    </div>
</section>

<!-- =====================================================
     MENU / CATEGORIES
===================================================== -->
<section id="menu">
    <h2 class="title">Our Menu</h2>
    <div class="menu-grid">
        <?php if (!empty($categories)): ?>
            <?php foreach ($categories as $category): ?>
                <?php
                $category_id    = intval($category['id']);
                $product_count  = intval($category['product_count']);
                $cat_name       = $category['category_name'] ?? $category['name'] ?? 'Category';
                
                // Column name fallback (image or category_image or img)
                $db_image_name  = $category['image'] ?? $category['category_image'] ?? $category['img'] ?? '';

                // Folder Location Check
                if (!empty($db_image_name) && file_exists("uploads/" . $db_image_name)) {
                    $img_src = "uploads/" . $db_image_name;
                } else if (!empty($db_image_name) && file_exists("images/" . $db_image_name)) {
                    $img_src = "images/" . $db_image_name;
                } else if (!empty($db_image_name) && file_exists($db_image_name)) {
                    $img_src = $db_image_name;
                } else {
                    $img_src = "https://via.placeholder.com/300x300?text=No+Image";
                }
                ?>

                <div class="menu-item">
                    <!-- CATEGORY IMAGE -->
                    <img src="<?php echo htmlspecialchars($img_src); ?>" 
                         alt="<?php echo htmlspecialchars($cat_name); ?>" 
                         class="menu-img" 
                         onerror="this.onerror=null; this.src='https://via.placeholder.com/300x300?text=No+Image';">

                    <!-- CATEGORY NAME -->
                    <h3><?php echo htmlspecialchars($cat_name); ?></h3>

                    <!-- PRODUCT COUNT -->
                    <p class="category-count">
                        <?php echo $product_count; ?> Product<?php echo ($product_count != 1) ? 's' : ''; ?>
                    </p>

                    <!-- VIEW DETAILS -->
                    <a href="details.php?category_id=<?php echo $category_id; ?>" class="btn-outline">View Details</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; background: white; border-radius: 12px;">
                <h3>No Categories Found</h3>
                <p>Please add categories from the admin panel.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- =====================================================
     CONTACT
===================================================== -->
<section id="contact">
    <h2 class="title">Contact Us</h2>
    <div class="contact-card">
        <h3>Get in Touch with She Bakes</h3>
        <p style="color: #666; margin-top: 5px;">
            Orders, custom cake queries, or direct pickup-ku engala kela irukura details moolama contact pannunga.
        </p>

        <div class="contact-info-list">
            <p>📍 <strong>Address:</strong> Main Road, City Name, Tamil Nadu</p>
            <p>📞 <strong>Phone:</strong> +91 7339092171</p>
            <p>⏰ <strong>Working Hours:</strong> 9:00 AM - 9:00 PM (All Days)</p>
        </div>

        <div class="contact-btns">
            <a href="tel:+917339092171" class="btn" style="background-color: var(--secondary-color);">📞 Call Us Now</a>
            <a href="https://wa.me/917339092171" target="_blank" class="btn" style="background-color: #25D366; border-color: #25D366;">💬 WhatsApp Order</a>
        </div>
    </div>
</section>

<!-- =====================================================
     FOOTER
===================================================== -->
<footer>
    <p>&copy; 2026 She Bakes. All Rights Reserved.</p>
</footer>

<!-- =====================================================
     JAVASCRIPT FOR SIDEBAR TOGGLE
===================================================== -->
<script>
    function openNav() {
        document.getElementById("mySidebar").style.width = "280px";
        document.getElementById("overlay").style.display = "block";
    }

    function closeNav() {
        document.getElementById("mySidebar").style.width = "0";
        document.getElementById("overlay").style.display = "none";
    }
</script>

</body>
</html>