<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include "db.php";
session_start();

/* =========================================================
   DELETE PRODUCT
========================================================= */
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    $stmt = mysqli_prepare($conn, "SELECT image FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $delete_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);

    if ($product) {
        $old_image = $product['image'] ?? '';

        /* DELETE PRODUCT */
        $delete_stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
        mysqli_stmt_bind_param($delete_stmt, "i", $delete_id);
        mysqli_stmt_execute($delete_stmt);

        /* DELETE OLD IMAGE */
        if (!empty($old_image)) {
            $image_path = "images/" . $old_image;
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }

        header("Location: add_product.php?status=deleted");
        exit();
    }
}

/* =========================================================
   UPDATE PRODUCT
========================================================= */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_product'])) {

    $id = intval($_POST['id'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock_status = $_POST['stock_status'] ?? 'In Stock';

    if ($category_id > 0 && !empty($name) && $price >= 0) {

        /* UPDATE PRODUCT DETAILS */
        $update_stmt = mysqli_prepare(
            $conn,
            "UPDATE products SET category_id = ?, name = ?, price = ?, stock_status = ? WHERE id = ?"
        );
        mysqli_stmt_bind_param($update_stmt, "isdsi", $category_id, $name, $price, $stock_status, $id);
        mysqli_stmt_execute($update_stmt);

        /* UPDATE IMAGE */
        if (isset($_FILES['edit_image']) && $_FILES['edit_image']['error'] == 0) {

            $allowed_extensions = ["jpg", "jpeg", "png", "gif", "webp"];
            $file_name = $_FILES['edit_image']['name'];
            $tmp_name = $_FILES['edit_image']['tmp_name'];
            $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if (in_array($extension, $allowed_extensions)) {

                $new_image_name = time() . "_" . uniqid() . "." . $extension;
                $upload_path = "images/" . $new_image_name;

                if (move_uploaded_file($tmp_name, $upload_path)) {

                    /* GET OLD IMAGE */
                    $old_stmt = mysqli_prepare($conn, "SELECT image FROM products WHERE id = ?");
                    mysqli_stmt_bind_param($old_stmt, "i", $id);
                    mysqli_stmt_execute($old_stmt);
                    $old_result = mysqli_stmt_get_result($old_stmt);
                    $old_data = mysqli_fetch_assoc($old_result);
                    $old_image = $old_data['image'] ?? '';

                    /* UPDATE DB WITH NEW IMAGE */
                    $image_stmt = mysqli_prepare($conn, "UPDATE products SET image = ? WHERE id = ?");
                    mysqli_stmt_bind_param($image_stmt, "si", $new_image_name, $id);
                    mysqli_stmt_execute($image_stmt);

                    /* DELETE OLD IMAGE FROM FOLDER */
                    if (!empty($old_image)) {
                        $old_path = "images/" . $old_image;
                        if (file_exists($old_path)) {
                            unlink($old_path);
                        }
                    }
                }
            }
        }

        header("Location: add_product.php?status=updated");
        exit();

    } else {
        $error = "Please select a category, enter product name and price.";
    }
}

$status = $_GET['status'] ?? '';

/* =========================================================
   EDIT PRODUCT
========================================================= */
$edit_product = null;
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $edit_stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
    mysqli_stmt_bind_param($edit_stmt, "i", $edit_id);
    mysqli_stmt_execute($edit_stmt);
    $edit_result = mysqli_stmt_get_result($edit_stmt);
    $edit_product = mysqli_fetch_assoc($edit_result);
}

/* =========================================================
   GET CATEGORIES
========================================================= */
$categories = mysqli_query(
    $conn,
    "SELECT id, category_name FROM categories WHERE category_name IS NOT NULL AND category_name != '' ORDER BY category_name ASC"
);

/* =========================================================
   GET PRODUCTS
========================================================= */
$products = mysqli_query(
    $conn,
    "SELECT p.id, p.category_id, p.name, p.price, p.image, p.stock_status, 
            COALESCE(c.category_name, 'No Category') AS category_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     ORDER BY p.id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Product Management - She Bakes</title>

<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; background: #fff7f2; color: #333; }
.header { background: #5c3d2e; color: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
.header h1 { margin: 0; font-size: 26px; }
.dashboard-btn { text-decoration: none; background: white; color: #5c3d2e; padding: 10px 18px; border-radius: 8px; font-weight: bold; }
.container { width: 95%; max-width: 1200px; margin: 30px auto; }
.top-section { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); margin-bottom: 25px; }
.top-section h2 { margin-top: 0; }
.add-items-btn { display: inline-block; margin-top: 10px; padding: 13px 25px; background: #b85c38; color: white; text-decoration: none; border-radius: 25px; font-weight: bold; font-size: 16px; transition: 0.3s; }
.add-items-btn:hover { background: #5c3d2e; transform: translateY(-2px); }
.success { background: #d4edda; color: #155724; padding: 14px; border-radius: 8px; margin-bottom: 20px; }
.error { background: #f8d7da; color: #721c24; padding: 14px; border-radius: 8px; margin-bottom: 20px; }
.search-box { background: white; padding: 20px; border-radius: 15px; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
.search-box h2 { margin-top: 0; }
.search-row { display: flex; gap: 15px; flex-wrap: wrap; }
.search-row input, .search-row select { padding: 12px; border: 1px solid #ccc; border-radius: 8px; font-size: 15px; }
.search-row input { flex: 1; min-width: 220px; }
.clear-btn { padding: 12px 20px; background: #777; color: white; border: none; border-radius: 8px; cursor: pointer; }
.edit-box { background: white; padding: 25px; border-radius: 15px; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
.edit-box h2 { margin-top: 0; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; margin-bottom: 6px; font-weight: bold; }
.form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 8px; font-size: 15px; }
.update-btn { padding: 12px 25px; border: none; background: #5c3d2e; color: white; border-radius: 8px; cursor: pointer; font-weight: bold; }
.cancel-btn { display: inline-block; padding: 12px 25px; margin-left: 10px; background: #777; color: white; text-decoration: none; border-radius: 8px; }
.products-box { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); overflow-x: auto; }
.products-box h2 { margin-top: 0; }
table { width: 100%; border-collapse: collapse; min-width: 750px; }
th { background: #5c3d2e; color: white; padding: 13px; text-align: left; }
td { padding: 12px; border-bottom: 1px solid #ddd; vertical-align: middle; }
.product-img { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd; }
.edit-btn { display: inline-block; background: #3498db; color: white; text-decoration: none; padding: 7px 12px; border-radius: 6px; margin-bottom: 5px; }
.delete-btn { display: inline-block; background: #e74c3c; color: white; text-decoration: none; padding: 7px 12px; border-radius: 6px; }
.stock { font-weight: bold; }
.in-stock { color: green; }
.out-stock { color: red; }
@media(max-width:700px) { .header { padding: 18px; } .container { width: 92%; } }
</style>
</head>

<body>

<div class="header">
    <h1>🍰 She Bakes - Product Management</h1>
    <a href="admin_dashboard.php" class="dashboard-btn">← Dashboard</a>
</div>

<div class="container">

<?php if ($status == "added") { ?><div class="success">✅ Product added successfully!</div><?php } ?>
<?php if ($status == "updated") { ?><div class="success">✅ Product updated successfully!</div><?php } ?>
<?php if ($status == "deleted") { ?><div class="success">✅ Product deleted successfully!</div><?php } ?>

<div class="top-section">
    <h2>📦 Manage Bakery Items</h2>
    <p>Add new bakery items, edit existing items and manage your products.</p>
    <a href="add_item.php" class="add-items-btn">➕ Add Items</a>
</div>

<?php if ($edit_product) { ?>
<div class="edit-box">
    <h2>✏️ Edit Product</h2>
    <?php if (isset($error)) { ?><div class="error"><?= htmlspecialchars($error) ?></div><?php } ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= intval($edit_product['id'] ?? 0) ?>">

        <div class="form-group">
            <label>Category</label>
            <select name="category_id" required>
                <option value="">Select Category</option>
                <?php
                if ($categories && mysqli_num_rows($categories) > 0) {
                    mysqli_data_seek($categories, 0);
                    while ($cat = mysqli_fetch_assoc($categories)) {
                ?>
                    <option value="<?= intval($cat['id']) ?>" <?= (intval($cat['id']) == intval($edit_product['category_id'] ?? 0)) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category_name'] ?? '') ?>
                    </option>
                <?php
                    }
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($edit_product['name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Price</label>
            <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($edit_product['price'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Stock Status</label>
            <select name="stock_status">
                <option value="In Stock" <?= (($edit_product['stock_status'] ?? 'In Stock') == 'In Stock') ? 'selected' : '' ?>>In Stock</option>
                <option value="Out of Stock" <?= (($edit_product['stock_status'] ?? '') == 'Out of Stock') ? 'selected' : '' ?>>Out of Stock</option>
            </select>
        </div>

        <div class="form-group">
            <label>Change Image</label>
            <input type="file" name="edit_image" accept="image/*">
        </div>

        <?php $current_image = $edit_product['image'] ?? ''; ?>
        <?php if (!empty($current_image)) { ?>
            <div class="form-group">
                <label>Current Image</label>
                <img src="images/<?= htmlspecialchars($current_image) ?>" class="product-img" onerror="this.src='images/no-image.png'">
            </div>
        <?php } ?>

        <button type="submit" name="update_product" class="update-btn">Update Product</button>
        <a href="add_product.php" class="cancel-btn">Cancel</a>
    </form>
</div>
<?php } ?>

<div class="search-box">
    <h2>🔍 Search Products</h2>
    <div class="search-row">
        <input type="text" id="productSearch" placeholder="Search product name..." onkeyup="filterProducts()">
        <select id="categorySearch" onchange="filterProducts()">
            <option value="">All Categories</option>
            <?php
            if ($categories && mysqli_num_rows($categories) > 0) {
                mysqli_data_seek($categories, 0);
                while ($cat = mysqli_fetch_assoc($categories)) {
            ?>
                <option value="<?= intval($cat['id']) ?>">
                    <?= htmlspecialchars($cat['category_name'] ?? '') ?>
                </option>
            <?php
                }
            }
            ?>
        </select>
        <button type="button" class="clear-btn" onclick="clearSearch()">Clear</button>
    </div>
</div>

<div class="products-box">
    <h2>🍰 All Products</h2>
    <table>
        <thead>
            <tr>
                <th>Image</th>
                <th>Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="productTable">
        <?php
        if ($products && mysqli_num_rows($products) > 0) {
            while ($product = mysqli_fetch_assoc($products)) {
                $product_id = intval($product['id'] ?? 0);
                $product_name = $product['name'] ?? '';
                $product_category_id = intval($product['category_id'] ?? 0);
                $product_category = $product['category_name'] ?? 'No Category';
                $product_price = floatval($product['price'] ?? 0);
                $product_stock = $product['stock_status'] ?? 'In Stock';
                $product_image = $product['image'] ?? '';
                $image_path = (!empty($product_image) && file_exists("images/" . $product_image)) ? "images/" . $product_image : "images/no-image.png";
        ?>
                <tr class="product-row" data-name="<?= htmlspecialchars(strtolower($product_name)) ?>" data-category="<?= $product_category_id ?>">
                    <td>
                        <img src="<?= htmlspecialchars($image_path) ?>" class="product-img" onerror="this.src='images/no-image.png'">
                    </td>
                    <td><strong><?= htmlspecialchars($product_name) ?></strong></td>
                    <td><?= htmlspecialchars($product_category) ?></td>
                    <td>₹<?= number_format($product_price, 2) ?></td>
                    <td class="stock">
                        <?php if ($product_stock == 'In Stock') { ?>
                            <span class="in-stock">✓ In Stock</span>
                        <?php } else { ?>
                            <span class="out-stock">✕ Out of Stock</span>
                        <?php } ?>
                    </td>
                    <td>
                        <a href="add_product.php?edit_id=<?= $product_id ?>" class="edit-btn">✏️ Edit</a>
                        <a href="add_product.php?delete_id=<?= $product_id ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this product?');">🗑 Delete</a>
                    </td>
                </tr>
        <?php
            }
        } else {
        ?>
            <tr>
                <td colspan="6" style="text-align:center;padding:30px;">No products found.</td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
</div>

</div>

<script>
function filterProducts() {
    let search = document.getElementById("productSearch").value.toLowerCase();
    let category = document.getElementById("categorySearch").value;
    let rows = document.querySelectorAll(".product-row");
    
    rows.forEach(function(row) {
        let name = row.getAttribute("data-name") || "";
        let rowCategory = row.getAttribute("data-category") || "";
        let nameMatch = name.includes(search);
        let categoryMatch = category === "" || category === rowCategory;

        if (nameMatch && categoryMatch) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    });
}

function clearSearch() {
    document.getElementById("productSearch").value = "";
    document.getElementById("categorySearch").value = "";
    filterProducts();
}
</script>

</body>
</html>