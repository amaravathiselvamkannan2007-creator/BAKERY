<?php
session_start();

// Database Connection
$host = "localhost";
$user = "root";
$password = "";
$database = "she_bakes"; // Ungaloda DB Name

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// User Login Check - User Login panni irundha mattum dhaan Favourites access panna mudiyum
if (!isset($_SESSION['user_id'])) {
    // User login pannala na login page-ku redirect panna
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']); // Current logged-in user ID

// REMOVE FROM FAVOURITE ACTION
if (isset($_GET['remove_id'])) {
    $remove_id = intval($_GET['remove_id']);
    
    // Logged-in user-oda specific product-a mattum delete pannum
    $delete_query = "DELETE FROM favourites WHERE user_id = '$user_id' AND product_id = '$remove_id'";
    mysqli_query($conn, $delete_query);
    
    // Refresh page to clear URL parameters
    header("Location: favourites.php");
    exit();
}

// FETCH ONLY CURRENT LOGGED-IN USER'S FAVOURITES
$query = "SELECT p.* FROM favourites f 
          JOIN products p ON f.product_id = p.id 
          WHERE f.user_id = '$user_id'
          ORDER BY f.created_at DESC";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favourites | She Bakes</title>

    <!-- Font Awesome CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background: #fff8f5; color: #2d2424; min-height: 100vh; }
        
        header { 
            background: #5c3d2e; 
            padding: 15px 30px; 
            color: white; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.1); 
        }
        header nav a { color: white; text-decoration: none; margin-left: 20px; font-weight: bold; }
        header nav a:hover { color: #f7d6c8; }

        h1 { text-align: center; padding: 30px; color: #5c3d2e; font-size: 32px; }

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
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08); 
            display: flex; 
            flex-direction: column; 
            justify-content: space-between; 
            min-height: 480px; 
            position: relative; 
        }

        .img-container { position: relative; width: 100%; }
        .product img { width: 100%; height: 300px; object-fit: cover; border-radius: 10px; background: #f5f5f5; }

        /* RED HEART REMOVE BUTTON */
        .remove-btn { 
            position: absolute; 
            top: 15px; 
            right: 15px; 
            background: rgba(255, 255, 255, 0.9); 
            border-radius: 50%; 
            width: 38px; 
            height: 38px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            box-shadow: 0 2px 6px rgba(0,0,0,0.2); 
            text-decoration: none; 
            transition: transform 0.2s; 
        }
        .remove-btn i { font-size: 20px; color: #ff385c; }
        .remove-btn:hover { transform: scale(1.1); }

        .product h2 { font-size: 20px; margin: 15px 0 10px 0; color: #2d2424; }
        .price { font-size: 18px; font-weight: bold; color: #b85c38; margin-bottom: 15px; }

        .btn-order { 
            display: inline-block; 
            background-color: #b85c38; 
            color: white; 
            padding: 10px 20px; 
            text-decoration: none; 
            border-radius: 20px; 
            font-weight: bold; 
        }
        .btn-order:hover { background-color: #5c3d2e; }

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
        }

        .empty-msg { grid-column: 1 / -1; text-align: center; padding: 50px; color: #5c3d2e; }

        @media (max-width: 900px) { .products { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) { .products { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <header>
        <h2>She Bakes</h2>
        <nav>
            <a href="front.php">Home</a>
            <a href="favourites.php" style="color: #f7d6c8;">
                <a href="favourites.php" style="text-decoration:none; font-size:20px;">❤️</a>
                <i class="fa-solid fa-heart" style="color: #ff385c;"></i> Favourites
            </a>
        </nav>
    </header>

    <h1>My Favourite Products</h1>

    <div class="products">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($product = mysqli_fetch_assoc($result)): ?>
                <?php 
                    // Image Path Configuration
                    $raw_image = trim($product['image'] ?? $product['img'] ?? '');
                    
                    if ($raw_image !== '') {
                        // Image Name-la 'images/' path illana sethukko
                        $image_path = (strpos($raw_image, 'images/') === 0) ? $raw_image : "images/" . $raw_image;
                    } else {
                        $image_path = "images/no-image.png";
                    }
                ?>
                <div class="product">
                    <div>
                        <div class="img-container">
                            <!-- Click panna indha user-oda fav item delete aagum -->
                            <a href="favourites.php?remove_id=<?php echo (int)$product['id']; ?>" class="remove-btn" title="Remove from Favourites">
                                <i class="fa-solid fa-heart"></i>
                            </a>
                            <a href="details.php?id=<?php echo (int)$product['id']; ?>">
                                <img src="<?php echo htmlspecialchars($image_path); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     onerror="this.onerror=null; this.src='images/no-image.png';">
                            </a>
                        </div>
                        <a href="details.php?id=<?php echo (int)$product['id']; ?>" style="text-decoration:none; color:inherit;">
                            <h2><?php echo htmlspecialchars($product['name']); ?></h2>
                        </a>
                        <p class="price">₹<?php echo number_format((float)$product['price'], 2); ?></p>
                    </div>
                    <a href="order.php?product_id=<?php echo (int)$product['id']; ?>" class="btn-order">Order Now</a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <h2 class="empty-msg">No favourite items added yet!</h2>
        <?php endif; ?>
    </div>

    <a href="front.php" class="back">← Back to Home</a>

</body>
</html>