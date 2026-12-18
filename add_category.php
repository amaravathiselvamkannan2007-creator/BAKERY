<?php
// =========================================================
// ERROR DISPLAY
// =========================================================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "db.php";

// =========================================================
// VARIABLES
// =========================================================
$msg = "";
$error = "";

$edit_mode = false;
$edit_id = 0;
$edit_name = "";
$edit_image = "";

$selected_category = "";

// =========================================================
// IMAGE PATH FUNCTION
// =========================================================
function getImagePath($img_name)
{
    if (empty($img_name)) {
        return "";
    }

    if (file_exists("uploads/" . $img_name)) {
        return "uploads/" . $img_name;
    }

    if (file_exists($img_name)) {
        return $img_name;
    }

    if (file_exists("images/" . $img_name)) {
        return "images/" . $img_name;
    }

    return "";
}

// =========================================================
// EDIT CATEGORY
// =========================================================
if (isset($_GET['edit_id'])) {

    $edit_id = intval($_GET['edit_id']);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, category_name, image
         FROM categories
         WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {

        $edit_mode = true;
        $edit_name = $row['category_name'];
        $edit_image = $row['image'];

    } else {

        $error = "Category not found.";
    }

    mysqli_stmt_close($stmt);
}

// =========================================================
// ADD / UPDATE CATEGORY
// =========================================================
if (isset($_POST['save_category'])) {

    $category_name = trim($_POST['category_name'] ?? "");
    $category_id = intval($_POST['category_id'] ?? 0);

    if ($category_name == "") {

        $error = "Please enter category name.";

    } else {

        $image_name = $_POST['old_image'] ?? "";

        // -----------------------------------------------------
        // IMAGE UPLOAD
        // -----------------------------------------------------
        if (
            isset($_FILES['category_image']) &&
            $_FILES['category_image']['error'] == 0
        ) {

            $upload_dir = "uploads/";

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $original_name = $_FILES['category_image']['name'];
            $tmp_name = $_FILES['category_image']['tmp_name'];

            $ext = strtolower(
                pathinfo($original_name, PATHINFO_EXTENSION)
            );

            $allowed = [
                "jpg",
                "jpeg",
                "png",
                "gif",
                "webp"
            ];

            if (in_array($ext, $allowed)) {

                $new_name =
                    time() . "_" .
                    uniqid() . "." .
                    $ext;

                $destination =
                    $upload_dir . $new_name;

                if (move_uploaded_file(
                    $tmp_name,
                    $destination
                )) {

                    // Delete old image during update
                    if (
                        $category_id > 0 &&
                        !empty($image_name) &&
                        file_exists("uploads/" . $image_name)
                    ) {

                        @unlink(
                            "uploads/" . $image_name
                        );
                    }

                    $image_name = $new_name;

                } else {

                    $error = "Image upload failed.";
                }

            } else {

                $error =
                    "Only JPG, JPEG, PNG, GIF and WEBP images are allowed.";
            }
        }

        // -----------------------------------------------------
        // UPDATE
        // -----------------------------------------------------
        if (
            $error == "" &&
            $category_id > 0
        ) {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE categories
                 SET category_name = ?, image = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $category_name,
                $image_name,
                $category_id
            );

            if (mysqli_stmt_execute($stmt)) {

                $msg =
                    "Category updated successfully.";

                $edit_mode = false;
                $edit_id = 0;
                $edit_name = "";
                $edit_image = "";

            } else {

                $error =
                    "Update failed: " .
                    mysqli_error($conn);
            }

            mysqli_stmt_close($stmt);

        // -----------------------------------------------------
        // INSERT
        // -----------------------------------------------------
        } elseif (
            $error == "" &&
            $category_id == 0
        ) {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO categories
                 (category_name, image)
                 VALUES (?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ss",
                $category_name,
                $image_name
            );

            if (mysqli_stmt_execute($stmt)) {

                $msg =
                    "Category added successfully.";

            } else {

                $error =
                    "Insert failed: " .
                    mysqli_error($conn);
            }

            mysqli_stmt_close($stmt);
        }
    }
}

// =========================================================
// DELETE CATEGORY
// =========================================================
if (isset($_GET['delete_id'])) {

    $delete_id = intval($_GET['delete_id']);

    // Get image first
    $stmt = mysqli_prepare(
        $conn,
        "SELECT image
         FROM categories
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $delete_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $image = "";

    if ($row = mysqli_fetch_assoc($result)) {
        $image = $row['image'];
    }

    mysqli_stmt_close($stmt);

    // Delete image
    if (
        !empty($image) &&
        file_exists("uploads/" . $image)
    ) {

        @unlink(
            "uploads/" . $image
        );
    }

    // Delete category
    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM categories
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $delete_id
    );

    if (mysqli_stmt_execute($stmt)) {

        $msg =
            "Category deleted successfully.";

    } else {

        $error =
            "Delete failed: " .
            mysqli_error($conn);
    }

    mysqli_stmt_close($stmt);
}

// =========================================================
// SEARCH CATEGORY
// =========================================================
if (isset($_GET['search_category'])) {

    $selected_category =
        trim($_GET['search_category']);
}

// =========================================================
// GET CATEGORIES
// =========================================================
if ($selected_category != "") {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, category_name, image
         FROM categories
         WHERE category_name = ?
         ORDER BY id DESC"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "s",
        $selected_category
    );

    mysqli_stmt_execute($stmt);

    $categories =
        mysqli_stmt_get_result($stmt);

} else {

    $categories = mysqli_query(
        $conn,
        "SELECT id, category_name, image
         FROM categories
         ORDER BY id DESC"
    );
}

// =========================================================
// GET CATEGORY DROPDOWN
// =========================================================
$dropdown_result = mysqli_query(
    $conn,
    "SELECT id, category_name, image
     FROM categories
     ORDER BY id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Manage Categories - She Bakes</title>

<style>

/* =========================================================
   GENERAL
========================================================= */

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 0;

    font-family: Arial, sans-serif;

    background: #fffaf5;

    color: #5c3d2e;
}

/* =========================================================
   CONTAINER
========================================================= */

.container {

    width: 95%;

    max-width: 1100px;

    margin: 30px auto;

    background: white;

    padding: 25px;

    border-radius: 12px;

    box-shadow:
        0 4px 15px rgba(0,0,0,0.10);
}

/* =========================================================
   TITLE
========================================================= */

h1 {

    text-align: center;

    margin-bottom: 25px;

    color: #5c3d2e;
}

/* =========================================================
   MESSAGE
========================================================= */

.success {

    background: #d4edda;

    color: #155724;

    padding: 12px;

    border-radius: 6px;

    margin-bottom: 15px;

    text-align: center;
}

.error {

    background: #f8d7da;

    color: #721c24;

    padding: 12px;

    border-radius: 6px;

    margin-bottom: 15px;

    text-align: center;
}

/* =========================================================
   FORM
========================================================= */

.form-box {

    background: #fff7ef;

    padding: 20px;

    border-radius: 10px;

    margin-bottom: 25px;
}

.form-box h2 {

    margin-top: 0;

    color: #b85c38;
}

.form-group {

    margin-bottom: 15px;
}

.form-group label {

    display: block;

    margin-bottom: 6px;

    font-weight: bold;
}

.form-group input[type="text"],
.form-group input[type="file"] {

    width: 100%;

    padding: 10px;

    border: 1px solid #d6c0ad;

    border-radius: 6px;

    font-size: 15px;
}

/* =========================================================
   BUTTON
========================================================= */

.btn {

    border: none;

    padding: 10px 18px;

    border-radius: 6px;

    cursor: pointer;

    font-weight: bold;

    text-decoration: none;

    display: inline-block;
}

.btn-save {

    background: #b85c38;

    color: white;
}

.btn-save:hover {

    background: #963f21;
}

.btn-cancel {

    background: #777;

    color: white;

    margin-left: 5px;
}

/* =========================================================
   SEARCH
========================================================= */

.search-container {

    display: flex;

    gap: 10px;

    margin-bottom: 20px;

    align-items: center;
}

.search-container select {

    flex: 1;

    padding: 10px;

    border: 1px solid #d6c0ad;

    border-radius: 6px;

    font-size: 15px;
}

.search-btn {

    background: #5c3d2e;

    color: white;

    border: none;

    padding: 10px 18px;

    border-radius: 6px;

    cursor: pointer;

    font-weight: bold;
}

.clear-btn {

    background: #999;

    color: white;

    padding: 10px 18px;

    border-radius: 6px;

    text-decoration: none;

    font-weight: bold;
}

/* =========================================================
   TABLE
========================================================= */

.table-container {

    width: 100%;

    overflow-x: auto;
}

table {

    width: 100%;

    border-collapse: collapse;

    min-width: 650px;
}

th {

    background: #5c3d2e;

    color: white;

    padding: 12px;

    text-align: center;
}

td {

    padding: 12px;

    border-bottom: 1px solid #eadfd6;

    text-align: center;

    vertical-align: middle;
}

tr:hover {

    background: #fff7ef;
}

/* =========================================================
   CATEGORY IMAGE
========================================================= */

.category-img {

    width: 65px;

    height: 65px;

    object-fit: cover;

    border-radius: 8px;

    border: 1px solid #ddd;
}

.no-image {

    width: 65px;

    height: 65px;

    background: #eee;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 8px;

    font-size: 11px;

    color: #777;
}

/* =========================================================
   ACTION BUTTONS
   EDIT + DELETE SAME LINE
========================================================= */

.action-btns {

    display: flex;

    flex-direction: row;

    align-items: center;

    justify-content: center;

    gap: 8px;

    white-space: nowrap;
}

/* =========================================================
   EDIT BUTTON
========================================================= */

.btn-edit {

    background: #ffc107;

    color: #000;

    padding: 7px 12px;

    text-decoration: none;

    border-radius: 5px;

    font-size: 13px;

    font-weight: bold;

    display: inline-block;
}

.btn-edit:hover {

    background: #e0a800;
}

/* =========================================================
   DELETE BUTTON
========================================================= */

.btn-delete {

    background: #dc3545;

    color: white;

    padding: 7px 12px;

    text-decoration: none;

    border-radius: 5px;

    font-size: 13px;

    font-weight: bold;

    display: inline-block;
}

.btn-delete:hover {

    background: #bd2130;
}

/* =========================================================
   CURRENT IMAGE
========================================================= */

.current-image {

    margin-top: 10px;
}

.current-image img {

    width: 80px;

    height: 80px;

    object-fit: cover;

    border-radius: 8px;
}

/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 650px) {

    .container {

        width: 98%;

        padding: 15px;

        margin: 15px auto;
    }

    .search-container {

        flex-direction: column;

        align-items: stretch;
    }

    .search-btn,
    .clear-btn {

        width: 100%;

        text-align: center;
    }

    table {

        font-size: 13px;
    }

    th,
    td {

        padding: 8px;
    }

    /* KEEP EDIT + DELETE IN ONE LINE */
    .action-btns {

        flex-direction: row;

        justify-content: center;

        gap: 5px;

        white-space: nowrap;
    }

    .btn-edit,
    .btn-delete {

        padding: 6px 9px;

        font-size: 12px;
    }
    
}


</style>

</head>

<body>

<div class="container">

    <h1>🍰 Manage Categories</h1>
    

    <!-- =====================================================
         MESSAGE
    ====================================================== -->

    <?php if ($msg != ""): ?>

        <div class="success">
            <?php echo htmlspecialchars($msg); ?>
        </div>

    <?php endif; ?>


    <?php if ($error != ""): ?>

        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>


    <!-- =====================================================
         ADD / EDIT FORM
    ====================================================== -->

    <div class="form-box">

        <h2>

            <?php

            echo $edit_mode
                ? "✏️ Edit Category"
                : "➕ Add Category";

            ?>

        </h2>

        <form
            method="POST"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="category_id"
                value="<?php echo $edit_id; ?>"
            >

            <input
                type="hidden"
                name="old_image"
                value="<?php echo htmlspecialchars($edit_image); ?>"
            >

            <div class="form-group">

                <label>
                    Category Name
                </label>

                <input
                    type="text"
                    name="category_name"
                    placeholder="Enter category name"
                    value="<?php echo htmlspecialchars($edit_name); ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Category Image
                </label>

                <input
                    type="file"
                    name="category_image"
                    accept=".jpg,.jpeg,.png,.gif,.webp"
                >

            </div>


            <?php if (
                $edit_mode &&
                !empty($edit_image)
            ): ?>

                <div class="current-image">

                    <p>
                        <strong>Current Image:</strong>
                    </p>

                    <?php

                    $current_path =
                        getImagePath($edit_image);

                    ?>

                    <?php if ($current_path != ""): ?>

                        <img
                            src="<?php echo htmlspecialchars($current_path); ?>"
                            alt="Category Image"
                        >

                    <?php endif; ?>

                </div>

            <?php endif; ?>


            <br>

            <button
                type="submit"
                name="save_category"
                class="btn btn-save"
            >

                <?php

                echo $edit_mode
                    ? "Update Category"
                    : "Add Category";

                ?>

            </button>


            <?php if ($edit_mode): ?>

                <a
                    href="add_category.php"
                    class="btn btn-cancel"
                >
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </div>


    <!-- =====================================================
         SEARCH CATEGORY
    ====================================================== -->

    <h2>
        🔎 Search Category
    </h2>

    <form
        method="GET"
        class="search-container"
    >

        <select name="search_category">

            <option value="">
                -- Select Category --
            </option>

            <?php

            if ($dropdown_result):

                while (
                    $cat =
                    mysqli_fetch_assoc(
                        $dropdown_result
                    )
                ):

            ?>

                <option
                    value="<?php echo htmlspecialchars($cat['category_name']); ?>"
                    <?php

                    if (
                        $selected_category ==
                        $cat['category_name']
                    ) {

                        echo "selected";
                    }

                    ?>
                >

                    <?php
                    echo htmlspecialchars(
                        $cat['category_name']
                    );
                    ?>

                </option>

            <?php

                endwhile;

            endif;

            ?>

        </select>


        <button
            type="submit"
            class="search-btn"
        >
            Search
        </button>


        <a
            href="add_category.php"
            class="clear-btn"
        >
            Clear
        </a>

    </form>


    <!-- =====================================================
         CATEGORY TABLE
    ====================================================== -->

    <h2>
        📋 Category List
    </h2>

    <div class="table-container">

        <table>

            <thead>

                <tr>

                    <th>
                        S.No
                    </th>

                    <th>
                        Image
                    </th>

                    <th>
                        Category Name
                    </th>

                    <th>
                        Action
                    </th>

                </tr>

            </thead>


            <tbody>

            <?php

            $serial = 1;

            if (
                $categories &&
                mysqli_num_rows($categories) > 0
            ):

                while (
                    $row =
                    mysqli_fetch_assoc($categories)
                ):

                    $image_path =
                        getImagePath(
                            $row['image']
                        );

            ?>

                <tr>

                    <td>
                        <?php echo $serial++; ?>
                    </td>


                    <td>

                        <?php if ($image_path != ""): ?>

                            <img
                                src="<?php echo htmlspecialchars($image_path); ?>"
                                class="category-img"
                                alt="Category"
                            >

                        <?php else: ?>

                            <div class="no-image">
                                No Image
                            </div>

                        <?php endif; ?>

                    </td>


                    <td>

                        <strong>
                            <?php

                            echo htmlspecialchars(
                                $row['category_name']
                            );

                            ?>
                        </strong>

                    </td>


                    <td>

                        <!-- EDIT + DELETE SAME LINE -->

                        <div class="action-btns">

                            <a
                                href="add_category.php?edit_id=<?php echo $row['id']; ?>"
                                class="btn-edit"
                            >
                                ✏️ Edit
                            </a>


                            <a
                                href="add_category.php?delete_id=<?php echo $row['id']; ?>"
                                class="btn-delete"
                                onclick="return confirm('Are you sure you want to delete this category?');"
                            >
                                🗑️ Delete
                            </a>

                        </div>

                    </td>

                </tr>

            <?php

                endwhile;

            else:

            ?>

                <tr>

                    <td
                        colspan="4"
                        style="padding:25px;"
                    >
                        No categories found.
                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>

</html>