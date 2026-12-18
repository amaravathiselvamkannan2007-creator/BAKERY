```php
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


// =========================================================
// DATABASE CONNECTION
// =========================================================
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "she_bakes";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


// =========================================================
// GET CATEGORIES
// =========================================================
$categories = [];

$category_sql = "
    SELECT id, category_name
    FROM categories
    WHERE category_name IS NOT NULL
      AND category_name != ''
    ORDER BY category_name ASC
";

$category_result = $conn->query($category_sql);

if ($category_result) {
    while ($row = $category_result->fetch_assoc()) {
        $categories[] = $row;
    }
}


// =========================================================
// ADD PRODUCT
// =========================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_id = isset($_POST['category_id'])
        ? intval($_POST['category_id'])
        : 0;

    $item_name = isset($_POST['item_name'])
        ? trim($_POST['item_name'])
        : "";

    $price = isset($_POST['price'])
        ? floatval($_POST['price'])
        : 0;


    // =====================================================
    // VALIDATION
    // =====================================================

    if ($category_id <= 0) {

        $_SESSION['message'] = "Please select a category.";
        $_SESSION['status_type'] = "error";

    } elseif ($item_name === "") {

        $_SESSION['message'] = "Please enter product name.";
        $_SESSION['status_type'] = "error";

    } elseif ($price <= 0) {

        $_SESSION['message'] = "Please enter a valid price.";
        $_SESSION['status_type'] = "error";

    } elseif (
        !isset($_FILES['item_image']) ||
        $_FILES['item_image']['error'] !== UPLOAD_ERR_OK
    ) {

        $_SESSION['message'] = "Please select a product image.";
        $_SESSION['status_type'] = "error";

    } else {


        // =================================================
        // IMAGE FOLDER
        // =================================================

        $upload_dir = __DIR__ . DIRECTORY_SEPARATOR . "images";


        // Create images folder if it doesn't exist
        if (!is_dir($upload_dir)) {

            if (!mkdir($upload_dir, 0777, true)) {

                $_SESSION['message'] = "Unable to create images folder.";
                $_SESSION['status_type'] = "error";

                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        }


        // =================================================
        // CHECK FOLDER PERMISSION
        // =================================================

        if (!is_writable($upload_dir)) {

            $_SESSION['message'] = "Images folder is not writable.";
            $_SESSION['status_type'] = "error";

        } else {


            // =================================================
            // IMAGE VALIDATION
            // =================================================

            $original_name = basename($_FILES["item_image"]["name"]);

            $file_extension = strtolower(
                pathinfo($original_name, PATHINFO_EXTENSION)
            );

            $allowed_extensions = [
                "jpg",
                "jpeg",
                "png",
                "gif",
                "webp"
            ];


            if (!in_array($file_extension, $allowed_extensions, true)) {

                $_SESSION['message'] =
                    "Only JPG, JPEG, PNG, GIF and WEBP images are allowed.";

                $_SESSION['status_type'] = "error";

            } else {


                // =================================================
                // IMAGE SIZE CHECK
                // =================================================

                if ($_FILES["item_image"]["size"] > 5 * 1024 * 1024) {

                    $_SESSION['message'] =
                        "Image size must be less than 5 MB.";

                    $_SESSION['status_type'] = "error";

                } else {


                    // =================================================
                    // CREATE UNIQUE IMAGE NAME
                    // =================================================

                    $image_name =
                        time() . "_" .
                        uniqid() . "." .
                        $file_extension;

                    $target_file =
                        $upload_dir .
                        DIRECTORY_SEPARATOR .
                        $image_name;


                    // =================================================
                    // MOVE IMAGE
                    // =================================================

                    if (
                        move_uploaded_file(
                            $_FILES["item_image"]["tmp_name"],
                            $target_file
                        )
                    ) {


                        // =================================================
                        // INSERT PRODUCT
                        // =================================================

                        $sql = "
                            INSERT INTO products
                            (
                                category_id,
                                name,
                                price,
                                image
                            )
                            VALUES (?, ?, ?, ?)
                        ";

                        $stmt = $conn->prepare($sql);


                        if ($stmt) {

                            $stmt->bind_param(
                                "isds",
                                $category_id,
                                $item_name,
                                $price,
                                $image_name
                            );


                            if ($stmt->execute()) {

                                $_SESSION['message'] =
                                    "Product added successfully! 🎉";

                                $_SESSION['status_type'] = "success";

                            } else {

                                $_SESSION['message'] =
                                    "Database Error: " . $stmt->error;

                                $_SESSION['status_type'] = "error";


                                // Delete uploaded image
                                if (file_exists($target_file)) {
                                    unlink($target_file);
                                }
                            }

                            $stmt->close();

                        } else {

                            $_SESSION['message'] =
                                "Database Prepare Error: " . $conn->error;

                            $_SESSION['status_type'] = "error";


                            // Delete uploaded image
                            if (file_exists($target_file)) {
                                unlink($target_file);
                            }
                        }

                    } else {

                        $_SESSION['message'] =
                            "Failed to upload image.";

                        $_SESSION['status_type'] = "error";
                    }
                }
            }
        }
    }


    // =========================================================
    // REFRESH PAGE
    // =========================================================

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}


// =========================================================
// SESSION MESSAGE
// =========================================================

$message = $_SESSION['message'] ?? "";
$status_type = $_SESSION['status_type'] ?? "";

unset(
    $_SESSION['message'],
    $_SESSION['status_type']
);

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Add New Product | She Bakes</title>


<style>

/* =========================================================
   RESET
========================================================= */

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: 'Segoe UI', Arial, sans-serif;
}


/* =========================================================
   BODY
========================================================= */

body {

    background:
        linear-gradient(
            135deg,
            #0f172a 0%,
            #1e1b4b 50%,
            #311042 100%
        );

    min-height: 100vh;

    display: flex;

    align-items: center;

    justify-content: center;

    padding: 30px 20px;
}


/* =========================================================
   MAIN CONTAINER
========================================================= */

.page-wrapper {

    width: 100%;

    max-width: 500px;
}


/* =========================================================
   CARD
========================================================= */

.card-container {

    background: #ffffff;

    width: 100%;

    border-radius: 20px;

    box-shadow:
        0 20px 40px rgba(0,0,0,0.30);

    overflow: hidden;
}


/* =========================================================
   HEADER
========================================================= */

.card-header {

    background:
        linear-gradient(
            135deg,
            #ec4899 0%,
            #8b5cf6 100%
        );

    color: white;

    padding: 30px 20px;

    text-align: center;
}

.card-header h2 {

    font-size: 27px;

    font-weight: 700;
}

.card-header p {

    font-size: 14px;

    opacity: 0.9;

    margin-top: 6px;
}


/* =========================================================
   BODY
========================================================= */

.card-body {

    padding: 30px;
}


/* =========================================================
   ALERT
========================================================= */

.alert {

    padding: 14px;

    border-radius: 10px;

    font-size: 14px;

    margin-bottom: 20px;

    text-align: center;

    font-weight: 600;
}

.alert-success {

    background: #d1fae5;

    color: #065f46;

    border: 1px solid #a7f3d0;
}

.alert-error {

    background: #ffe4e6;

    color: #9f1239;

    border: 1px solid #fecdd3;
}


/* =========================================================
   FORM GROUP
========================================================= */

.form-group {

    margin-bottom: 20px;
}

.form-group label {

    display: block;

    font-size: 12px;

    font-weight: 700;

    color: #475569;

    margin-bottom: 8px;

    text-transform: uppercase;

    letter-spacing: 0.8px;
}


/* =========================================================
   INPUTS
========================================================= */

.form-control {

    width: 100%;

    padding: 12px 16px;

    border:
        2px solid #e2e8f0;

    border-radius: 10px;

    font-size: 15px;

    color: #0f172a;

    outline: none;

    background: #f8fafc;
}

.form-control:focus {

    border-color: #8b5cf6;

    background: #ffffff;

    box-shadow:
        0 0 0 4px
        rgba(139,92,246,0.15);
}


/* =========================================================
   BUTTON
========================================================= */

.submit-btn {

    width: 100%;

    padding: 14px;

    background:
        linear-gradient(
            135deg,
            #ec4899 0%,
            #8b5cf6 100%
        );

    border: none;

    border-radius: 10px;

    color: white;

    font-size: 16px;

    font-weight: 700;

    cursor: pointer;

    margin-top: 10px;

    box-shadow:
        0 4px 12px
        rgba(236,72,153,0.3);

    transition: 0.2s;
}

.submit-btn:hover {

    transform: translateY(-2px);
}


/* =========================================================
   BACK BUTTON
========================================================= */

.back {

    display: block;

    width: 100%;

    text-align: center;

    margin-top: 15px;

    padding: 12px;

    background: #334155;

    color: white;

    text-decoration: none;

    border-radius: 10px;

    font-weight: 600;

    transition: 0.2s;
}

.back:hover {

    background: #1e293b;
}


/* =========================================================
   MOBILE
========================================================= */

@media(max-width:600px) {

    .card-body {

        padding: 20px;
    }

}

</style>

</head>


<body>


<div class="page-wrapper">


    <!-- =====================================================
         ADD PRODUCT CARD
    ====================================================== -->

    <div class="card-container">


        <!-- HEADER -->

        <div class="card-header">

            <h2>She Bakes 🧁</h2>
           
            <p>
                Add new delicious item to menu
            </p>

        </div>


        <!-- BODY -->

        <div class="card-body">


            <!-- =================================================
                 MESSAGE
            ================================================== -->

            <?php if (!empty($message)): ?>

                <div
                    class="alert alert-<?php
                        echo htmlspecialchars($status_type);
                    ?>"
                >

                    <?php
                        echo htmlspecialchars($message);
                    ?>

                </div>

            <?php endif; ?>


            <!-- =================================================
                 FORM
            ================================================== -->

            <form
                action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"
                method="POST"
                enctype="multipart/form-data"
            >


                <!-- CATEGORY -->

                <div class="form-group">

                    <label for="category_id">
                        Category
                    </label>

                    <select
                        name="category_id"
                        id="category_id"
                        class="form-control"
                        required
                    >

                        <option
                            value=""
                            disabled
                            selected
                        >
                            -- Choose Category --
                        </option>


                        <?php foreach ($categories as $cat): ?>

                            <option
                                value="<?php
                                    echo (int)$cat['id'];
                                ?>"
                            >

                                <?php
                                    echo htmlspecialchars(
                                        $cat['category_name']
                                    );
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- PRODUCT NAME -->

                <div class="form-group">

                    <label for="item_name">
                        Product Name
                    </label>

                    <input
                        type="text"
                        name="item_name"
                        id="item_name"
                        class="form-control"
                        placeholder="e.g. Red Velvet Cake"
                        required
                    >

                </div>


                <!-- PRICE -->

                <div class="form-group">

                    <label for="price">
                        Price (₹)
                    </label>

                    <input
                        type="number"
                        step="0.01"
                        min="1"
                        name="price"
                        id="price"
                        class="form-control"
                        placeholder="e.g. 500"
                        required
                    >

                </div>


                <!-- IMAGE -->

                <div class="form-group">

                    <label for="item_image">
                        Product Image
                    </label>

                    <input
                        type="file"
                        name="item_image"
                        id="item_image"
                        class="form-control"
                        accept=".jpg,.jpeg,.png,.gif,.webp"
                        required
                    >

                </div>


                <!-- SUBMIT -->

                <button
                    type="submit"
                    class="submit-btn"
                >
                    Save Product
                </button>


            </form>


            <!-- BACK -->

            <a
                href="add_product.php"
                class="back"
            >
                ← Back to Home
            </a>


        </div>

    </div>


</div>


</body>

</html>
```
