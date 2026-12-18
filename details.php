<?php
session_start();
include "db.php";

/* =========================================================
   AJAX FAVORITE TOGGLE
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['action']) &&
    $_POST['action'] === 'toggle_favorite'
) {

    header('Content-Type: application/json');

    $user_id = $_SESSION['user_id']
        ?? $_SESSION['user']['id']
        ?? 0;

    $user_id = (int)$user_id;

    /* User Login Check */
    if ($user_id <= 0) {
        echo json_encode([
            'status' => 'unauthorized',
            'redirect' => 'login.php'
        ]);
        exit();
    }

    /* Product ID */
    $product_id = (int)($_POST['product_id'] ?? 0);

    if ($product_id <= 0) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid product ID'
        ]);
        exit();
    }

    /* Check favourites table */
    $table_check = mysqli_query(
        $conn,
        "SHOW TABLES LIKE 'favourites'"
    );

    if (!$table_check || mysqli_num_rows($table_check) == 0) {
        echo json_encode([
            'status' => 'error',
            'message' => 'favourites table not found in database'
        ]);
        exit();
    }

    /* Check whether already favourite */
    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT id
         FROM favourites
         WHERE user_id = ?
         AND product_id = ?
         LIMIT 1"
    );

    if (!$check_stmt) {
        echo json_encode([
            'status' => 'error',
            'message' => mysqli_error($conn)
        ]);
        exit();
    }

    mysqli_stmt_bind_param(
        $check_stmt,
        "ii",
        $user_id,
        $product_id
    );

    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);

    /* =====================================================
       REMOVE FAVORITE
    ===================================================== */
    if ($check_result && mysqli_num_rows($check_result) > 0) {

        mysqli_stmt_close($check_stmt);

        $delete_stmt = mysqli_prepare(
            $conn,
            "DELETE FROM favourites
             WHERE user_id = ?
             AND product_id = ?"
        );

        if (!$delete_stmt) {
            echo json_encode([
                'status' => 'error',
                'message' => mysqli_error($conn)
            ]);
            exit();
        }

        mysqli_stmt_bind_param(
            $delete_stmt,
            "ii",
            $user_id,
            $product_id
        );

        if (mysqli_stmt_execute($delete_stmt)) {
            echo json_encode([
                'status' => 'success',
                'is_favorite' => false
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => mysqli_error($conn)
            ]);
        }

        mysqli_stmt_close($delete_stmt);
        exit();
    }


    /* =====================================================
       ADD FAVORITE
    ===================================================== */
    mysqli_stmt_close($check_stmt);

    $insert_stmt = mysqli_prepare(
        $conn,
        "INSERT INTO favourites (user_id, product_id)
         VALUES (?, ?)"
    );

    if (!$insert_stmt) {
        echo json_encode([
            'status' => 'error',
            'message' => mysqli_error($conn)
        ]);
        exit();
    }

    mysqli_stmt_bind_param(
        $insert_stmt,
        "ii",
        $user_id,
        $product_id
    );

    if (mysqli_stmt_execute($insert_stmt)) {
        echo json_encode([
            'status' => 'success',
            'is_favorite' => true
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => mysqli_error($conn)
        ]);
    }

    mysqli_stmt_close($insert_stmt);
    exit();
}


/* =========================================================
   CATEGORY CHECK
========================================================= */

if (!isset($_GET['category_id'])) {
    die("Category not selected.");
}

$category_id = (int)$_GET['category_id'];

if ($category_id <= 0) {
    die("Invalid category.");
}


/* =========================================================
   CURRENT USER
========================================================= */

$user_id = $_SESSION['user_id']
    ?? $_SESSION['user']['id']
    ?? 0;

$user_id = (int)$user_id;


/* =========================================================
   GET CURRENT USER FAVORITES
========================================================= */

$favorite_product_ids = [];

if ($user_id > 0) {

    $table_check = mysqli_query(
        $conn,
        "SHOW TABLES LIKE 'favourites'"
    );

    if ($table_check && mysqli_num_rows($table_check) > 0) {

        $fav_stmt = mysqli_prepare(
            $conn,
            "SELECT product_id
             FROM favourites
             WHERE user_id = ?"
        );

        if ($fav_stmt) {

            mysqli_stmt_bind_param(
                $fav_stmt,
                "i",
                $user_id
            );

            mysqli_stmt_execute($fav_stmt);
            $fav_result = mysqli_stmt_get_result($fav_stmt);

            if ($fav_result) {
                while ($fav_row = mysqli_fetch_assoc($fav_result)) {
                    $favorite_product_ids[] = (int)$fav_row['product_id'];
                }
            }

            mysqli_stmt_close($fav_stmt);
        }
    }
}


/* =========================================================
   GET PRODUCTS
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        category_id,
        name,
        price,
        image,
        stock_status
     FROM products
     WHERE category_id = ?
     ORDER BY id ASC"
);

if (!$stmt) {
    die(
        "Database Error: " .
        htmlspecialchars(mysqli_error($conn))
    );
}

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $category_id
);

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die(
        "Error: " .
        htmlspecialchars(mysqli_error($conn))
    );
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bakery Varieties | She Bakes</title>

<style>
/* RESET */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

:root {
    --accent-color: #b85c38;
    --bg-color: #fff8f5;
}

body {
    background: var(--bg-color);
    color: #2d2424;
    min-height: 100vh;
}

/* HEADER */
.header-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 15px 30px;
    background: #ffffff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.menu-open-btn {
    font-size: 22px;
    background: none;
    border: none;
    cursor: pointer;
    color: #5c3d2e;
    font-weight: bold;
}

/* SIDEBAR OVERLAY */
.overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.4);
    z-index: 998;
}

/* SIDEBAR */
.sidebar {
    height: 100%;
    width: 0;
    position: fixed;
    z-index: 999;
    top: 0;
    left: 0;
    background-color: #ffffff;
    overflow-x: hidden;
    transition: 0.3s ease;
    padding-top: 50px;
    box-shadow: 3px 0 10px rgba(0,0,0,0.1);
}

.sidebar a {
    padding: 12px 24px;
    text-decoration: none;
    font-size: 17px;
    color: #333;
    display: block;
    transition: 0.2s;
}

.sidebar a:hover {
    background-color: #ffe6ee;
    color: #b85c38;
}

.sidebar .close-btn {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 28px;
    cursor: pointer;
    color: #5c3d2e;
}

.sidebar-header {
    font-size: 20px;
    font-weight: bold;
    padding: 0 24px 20px;
    color: #b85c38;
    border-bottom: 1px solid #eee;
    margin-bottom: 10px;
}

/* TITLE */
h1 {
    text-align: center;
    padding: 30px;
    color: #5c3d2e;
    font-size: 32px;
}

/* PRODUCT GRID */
.products {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    padding: 0 30px 30px 30px;
    max-width: 1200px;
    margin: 0 auto;
}

.product {
    background: white;
    padding: 20px;
    text-align: center;
    border-radius: 12px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.08);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 500px;
    transition: transform 0.3s;
    position: relative;
}

.product:hover {
    transform: translateY(-5px);
}

.product img {
    width: 100%;
    height: 350px;
    object-fit: cover;
    border-radius: 10px;
    display: block;
    background: #f5f5f5;
}

/* HEART BUTTON STYLES */
.heart-btn {
    position: absolute;
    top: 30px;
    right: 30px;
    z-index: 5;
    width: 45px;
    height: 45px;
    border: 1px solid #dddddd;
    border-radius: 50%;
    background: #ffffff;
    cursor: pointer;
    box-shadow: 0 3px 10px rgba(0,0,0,0.15);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    outline: none;
}

.heart-btn svg {
    width: 24px;
    height: 24px;
    fill: #cccccc;
    transition: fill 0.3s ease, transform 0.2s ease;
}

.heart-btn:hover {
    transform: scale(1.1);
    background: #fff0f3;
}

/* ACTIVE HEART RED STYLES */
.heart-btn.active {
    border-color: #ff0000;
    background: #ffe6e6;
    box-shadow: 0 4px 12px rgba(255,0,0,0.25);
}

.heart-btn.active svg {
    fill: #ff0000 !important;
    transform: scale(1.15);
}

.product h2 {
    font-size: 20px;
    margin: 15px 0 10px 0;
    color: #2d2424;
}

.price {
    font-size: 18px;
    font-weight: bold;
    color: #b85c38;
    margin-bottom: 10px;
}

.stock-badge {
    display: inline-block;
    padding: 6px 14px;
    font-size: 13px;
    font-weight: bold;
    border-radius: 20px;
    margin-bottom: 15px;
}

.in-stock {
    background-color: #e6f4ea;
    color: #137333;
}

.out-of-stock {
    background-color: #fce8e6;
    color: #c5221f;
}

.btn-order {
    display: inline-block;
    background-color: #b85c38;
    color: white;
    padding: 10px 20px;
    text-decoration: none;
    border-radius: 20px;
    font-weight: bold;
    transition: background-color 0.3s;
}

.btn-order:hover {
    background-color: #5c3d2e;
}

.btn-disabled {
    background-color: #cccccc !important;
    color: #666666 !important;
    cursor: not-allowed;
    pointer-events: none;
}

.back {
    display: block;
    width: 160px;
    margin: 30px auto;
    padding: 12px;
    text-align: center;
    background: #5c3d2e;
    color: white;
    text-decoration: none;
    border-radius: 20px;
    font-weight: bold;
    transition: background-color 0.3s;
}

.back:hover {
    background: #b85c38;
}

@media (max-width: 900px) {
    .products {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    .products {
        grid-template-columns: 1fr;
        padding: 0 15px 30px 15px;
    }
    h1 {
        font-size: 26px;
    }
}
</style>
</head>

<body>

<div id="overlay" class="overlay" onclick="closeNav()"></div>

<div id="mySidebar" class="sidebar">
    <span class="close-btn" onclick="closeNav()">&times;</span>
    <div class="sidebar-header">🍰 She Bakes</div>
    <a href="front.php" onclick="closeNav()">🏠 Home</a>
    <a href="about.php" onclick="closeNav()">ℹ️ About</a>
    <a href="front.php#menu" onclick="closeNav()">🧁 Menu / Categories</a>
    <a href="favourites.php">❤️ Favourites</a>
    <a href="contact.php" onclick="closeNav()">📞 Contact</a>

    <?php
    $user_name = $_SESSION['user_name']
        ?? $_SESSION['user']['name']
        ?? null;
    ?>

    <?php if ($user_name): ?>
        <a href="logout.php" style="color:#ff6b6b; margin-top:20px;">
            🚪 Logout (<?php echo htmlspecialchars($user_name); ?>)
        </a>
    <?php else: ?>
        <a href="login.php" style="color:var(--accent-color); margin-top:20px;">
            🔑 Login / Register
        </a>
    <?php endif; ?>
</div>

<div class="header-bar">
    <button class="menu-open-btn" onclick="openNav()">☰ Menu</button>
    <a href="favourites.php" style="text-decoration:none; font-size:20px;">❤️</a>
</div>

<h1>Our Varieties</h1>

<div class="products">

<?php
if (mysqli_num_rows($result) > 0) {

    while ($row = mysqli_fetch_assoc($result)) {

        $product_id = (int)$row['id'];

        /* Check favourite */
        $is_favorite = in_array($product_id, $favorite_product_ids, true);

        /* Stock */
        $stock_status = isset($row['stock_status']) ? trim($row['stock_status']) : 'In Stock';
        $is_in_stock = (strtolower($stock_status) !== 'out of stock');

        /* Login / Order URL */
        $logged_in = isset($_SESSION['user_id']) || isset($_SESSION['user_name']) || isset($_SESSION['user']);

        if ($logged_in) {
            $target_url = "order.php?product_id=" . $product_id;
        } else {
            $target_url = "login.php?redirect_product=" . $product_id;
        }

        /* Image */
        $image_name = trim($row['image'] ?? '');
        $image_path = ($image_name !== '') ? "images/" . $image_name : "images/no-image.png";
?>

<div class="product">

    <!-- HEART BUTTON -->
    <button
        type="button"
        class="heart-btn <?php echo $is_favorite ? 'active' : ''; ?>"
        data-product-id="<?php echo $product_id; ?>"
        title="<?php echo $is_favorite ? 'Remove from Favourite' : 'Add to Favourite'; ?>"
        onclick="toggleFavorite(this)"
    >
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5C2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3C19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
        </svg>
    </button>

    <div>
        <img
            src="<?php echo htmlspecialchars($image_path); ?>"
            alt="<?php echo htmlspecialchars($row['name']); ?>"
            onerror="this.onerror=null; this.src='images/no-image.png';"
        >

        <h2><?php echo htmlspecialchars($row['name']); ?></h2>

        <p class="price">₹<?php echo number_format((float)$row['price'], 2); ?></p>

        <?php if ($is_in_stock): ?>
            <span class="stock-badge in-stock">● In Stock</span>
        <?php else: ?>
            <span class="stock-badge out-of-stock">● Out of Stock</span>
        <?php endif; ?>
    </div>

    <?php if ($is_in_stock): ?>
        <a href="<?php echo htmlspecialchars($target_url); ?>" class="btn-order">Order Now</a>
    <?php else: ?>
        <a href="javascript:void(0)" class="btn-order btn-disabled">Out of Stock</a>
    <?php endif; ?>

</div>

<?php
    }
} else {
?>
    <h2 style="grid-column:1/-1; text-align:center; padding:50px;">No varieties found.</h2>
<?php
}
?>

</div>

<a href="front.php" class="back">← Back to Home</a>

<script>
function openNav() {
    document.getElementById("mySidebar").style.width = "260px";
    document.getElementById("overlay").style.display = "block";
}

function closeNav() {
    document.getElementById("mySidebar").style.width = "0";
    document.getElementById("overlay").style.display = "none";
}

/* FAVORITE TOGGLE */
function toggleFavorite(btn) {
    const productId = btn.getAttribute("data-product-id");

    if (!productId) {
        alert("Product ID not found!");
        return;
    }

    if (btn.dataset.loading === "true") {
        return;
    }

    btn.dataset.loading = "true";

    const formData = new FormData();
    formData.append("action", "toggle_favorite");
    formData.append("product_id", productId);

    fetch(window.location.href, {
        method: "POST",
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error("Server error: " + response.status);
        }
        return response.json();
    })
    .then(data => {
        if (data.status === "unauthorized") {
            window.location.href = data.redirect;
            return;
        }

        if (data.status === "success") {
            if (data.is_favorite === true) {
                btn.classList.add("active");
                btn.setAttribute("title", "Remove from Favourite");
            } else {
                btn.classList.remove("active");
                btn.setAttribute("title", "Add to Favourite");
            }
        } else {
            alert("Favorite Error: " + (data.message || "Unknown error"));
        }
    })
    .catch(error => {
        console.error("Favorite Error:", error);
        alert("Favorite update failed!");
    })
    .finally(() => {
        btn.dataset.loading = "false";
    });
}
</script>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>