<?php

session_start();

include "db.php";

// 1. பயனர் Login செய்துள்ளாரா என்பதைச் சரிபார்க்கிறோம்

if (!isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

    header("Location: login.php?redirect_to=order.php?product_id=" . $product_id);

    exit();

}

// 2. URL-ல் இருந்து product_id-ஐ எடுக்கிறோம்

if (!isset($_GET['product_id'])) {

    die("Product not selected. <a href='front.php'>Go Back</a>");

}

$product_id = intval($_GET['product_id']);

// 3. Database-ல் இருந்து குறிப்பிட்ட பொருளின் தகவல்களை எடுக்கிறோம்

$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");

mysqli_stmt_bind_param($stmt, "i", $product_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$product = mysqli_fetch_assoc($result);

if (!$product) {

    die("Product not found. <a href='front.php'>Go Back</a>");

}

// Order Form Submit செய்யப்பட்டால்

$order_success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user_id       = $_SESSION['user_id'] ?? $_SESSION['user'] ?? 0;

    $cust_name     = mysqli_real_escape_string($conn, $_POST['customer_name'] ?? '');$cust_phone    = mysqli_real_escape_string($conn,$_POST['customer_phone'] ?? '');

    $address       = mysqli_real_escape_string($conn, $_POST['address'] ?? '');$cake_type     = mysqli_real_escape_string($conn,$_POST['cake_type'] ?? 'With Egg');

    $cake_weight   = floatval($_POST['cake_weight'] ?? 1);

    $cake_design   = mysqli_real_escape_string($conn, $_POST['cake_design'] ?? 'Standard Design');$custom_msg    = mysqli_real_escape_string($conn,$_POST['custom_msg'] ?? '');

    $delivery_date = mysqli_real_escape_string($conn, $_POST['delivery_date'] ?? '');$delivery_time = mysqli_real_escape_string($conn,$_POST['delivery_time'] ?? '');

    $quantity      = intval($_POST['quantity'] ?? 1);

    $total_price   = floatval($_POST['total_price'] ?? 0);

    $payment_type  = mysqli_real_escape_string($conn, $_POST['payment_method'] ?? 'COD');$txn_id        = mysqli_real_escape_string($conn,$_POST['txn_id'] ?? '');

    // Database-ல் Order விவரங்களைச் சேமித்தல்

    $insert_sql = "INSERT INTO orders (user_id, product_id, customer_name, customer_phone, address, cake_type, cake_weight, cake_design, custom_msg, delivery_date, delivery_time, quantity, total_price, payment_method, txn_id, order_status)

                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')";

    $stmt_insert = mysqli_prepare($conn,$insert_sql);

    mysqli_stmt_bind_param($stmt_insert, "iissssdsdssdiss", $user_id, $product_id,$cust_name, $cust_phone,$address, $cake_type,$cake_weight, $cake_design,$custom_msg, $delivery_date,$delivery_time, $quantity,$total_price, $payment_type,$txn_id);

    if (mysqli_stmt_execute($stmt_insert)) {$order_success = true;

    }

}

?>

<!DOCTYPE html>

<html lang="ta">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order - <?php echo htmlspecialchars($product['name']); ?></title>

    <style>

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }

        body { background-color: #fffaf5; color: #2d2424; padding: 30px 15px; }

        .order-container {

            max-width: 650px;

            margin: 0 auto;

            background: white;

            padding: 25px;

            border-radius: 15px;

            box-shadow: 0 5px 15px rgba(0,0,0,0.1);

            border: 1px solid #f0e4d7;

        }

        h2 { text-align: center; color: #5c3d2e; margin-bottom: 20px; }

        .product-summary {

            display: flex;

            align-items: center;

            gap: 15px;

            background: #fff8f5;

            padding: 15px;

            border-radius: 10px;

            border-left: 5px solid #b85c38;

            margin-bottom: 20px;

        }

        .product-summary img {

            width: 90px;

            height: 90px;

            object-fit: cover;

            border-radius: 8px;

        }

        .product-info h3 { color: #5c3d2e; font-size: 1.2rem; }

        .product-info p { font-weight: bold; color: #b85c38; margin-top: 5px; }

        .form-row {

            display: flex;

            gap: 15px;

        }

        .form-row .form-group { flex: 1; }

        .form-group { margin-bottom: 15px; }

        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; color: #5c3d2e; font-size: 0.9rem; }

        .form-group input, .form-group select, .form-group textarea {

            width: 100%;

            padding: 10px;

            border: 1px solid #ccc;

            border-radius: 8px;

            font-size: 0.95rem;

        }

        .radio-group { display: flex; gap: 20px; margin-top: 5px; }

        .radio-group label { font-weight: normal; cursor: pointer; }

        /* QR Code & Payment Details Box */

        .qr-box {

            display: none;

            text-align: center;

            background: #fff8f5;

            padding: 20px;

            border-radius: 12px;

            margin-top: 15px;

            border: 2px dashed #b85c38;

        }

        .qr-box img {

            width: 200px;

            height: 200px;

            border-radius: 8px;

            border: 1px solid #ddd;

            padding: 5px;

            background: white;

            margin: 10px 0;

        }

        .price-box {

            background: #5c3d2e;

            color: white;

            padding: 12px;

            border-radius: 8px;

            text-align: center;

            font-size: 1.2rem;

            font-weight: bold;

            margin: 20px 0;

        }

        .btn-submit {

            width: 100%;

            background: #b85c38;

            color: white;

            padding: 12px;

            border: none;

            border-radius: 25px;

            font-size: 1rem;

            font-weight: bold;

            cursor: pointer;

            transition: 0.3s;

        }

        .btn-submit:hover { background: #5c3d2e; }

        .btn-whatsapp {

            width: 100%;

            background: #25D366;

            color: white;

            padding: 12px;

            border: none;

            border-radius: 25px;

            font-size: 1rem;

            font-weight: bold;

            cursor: pointer;

            margin-top: 10px;

            display: block;

            text-align: center;

            text-decoration: none;

        }

        .success-msg {

            background: #d4edda;

            color: #155724;

            padding: 15px;

            border-radius: 8px;

            text-align: center;

            margin-bottom: 20px;

        }

    </style>

</head>

<body>

<div class="order-container">

    <h2>🎂 Place Your Order</h2>

    <?php if ($order_success): ?>

        <div class="success-msg">

            🎉 Thank you! Your order has been placed successfully.

        </div>

    <?php endif; ?>

    <!-- Selected Product Summary -->

    <div class="product-summary">

        <img src="images/<?php echo htmlspecialchars($product['image']); ?>" alt="Cake Image" onerror="this.src='https://via.placeholder.com/100?text=Cake'">

        <div class="product-info">

            <h3><?php echo htmlspecialchars($product['name']); ?></h3>

            <p>1 Kg Base Price: ₹<span id="basePrice"><?php echo htmlspecialchars($product['price']); ?></span></p>

        </div>

    </div>

    <!-- Order Form -->

    <form action="" method="POST" id="orderForm" enctype="multipart/form-data">

        <div class="form-row">

            <div class="form-group">

                <label>Your Name</label>

                <input type="text" name="customer_name" id="custName" required placeholder="Enter full name">

            </div>

            <div class="form-group">

                <label>Phone / WhatsApp Number</label>

                <input type="tel" name="customer_phone" id="custPhone" required placeholder="10 digit number">

            </div>

        </div>

        <div class="form-group">

            <label>Delivery Address</label>

            <textarea name="address" id="custAddress" rows="2" required placeholder="Enter complete delivery address"></textarea>

        </div>

        <!-- Customizations Section -->

        <div class="form-row">

            <div class="form-group">

                <label>Cake Weight (Kg)</label>

                <select name="cake_weight" id="cakeWeight" onchange="calculateTotal()" required>

                    <option value="0.5">0.5 Kg (Half Kg)</option>

                    <option value="1" selected>1 Kg</option>

                    <option value="1.5">1.5 Kg</option>

                    <option value="2">2 Kg</option>

                    <option value="3">3 Kg</option>

                    <option value="5">5 Kg</option>

                </select>

            </div>

            <div class="form-group">

                <label>Design / Customization</label>

                <select name="cake_design" id="cakeDesign" onchange="calculateTotal()" required>

                    <option value="Standard Design">Standard Design</option>

                    <option value="Photo Print (+₹100)">Edible Photo Print (+₹100)</option>

                    <option value="Theme Design (+₹150)">Special Theme Design (+₹150)</option>

                </select>

            </div>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>Cake Option</label>

                <div class="radio-group">

                    <label><input type="radio" name="cake_type" value="With Egg" checked onclick="calculateTotal()"> With Egg</label>

                    <label><input type="radio" name="cake_type" value="Eggless (+₹50)" id="egglessOpt" onclick="calculateTotal()"> Eggless (+₹50)</label>

                </div>

            </div>

            <div class="form-group">

                <label>Quantity (Boxes)</label>

                <input type="number" name="quantity" id="quantity" value="1" min="1" max="10" onchange="calculateTotal()" onkeyup="calculateTotal()">

            </div>

        </div>

        <div class="form-group">

            <label>Message / Name on Cake (Optional)</label>

            <input type="text" name="custom_msg" id="customMsg" placeholder="e.g., Happy Birthday Rahul!">

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>Delivery Date</label>

                <input type="date" name="delivery_date" id="deliveryDate" required>

            </div>

            <div class="form-group">

                <label>Preferred Time</label>

                <select name="delivery_time" id="deliveryTime" required>

                    <option value="10:00 AM - 01:00 PM">Morning (10 AM - 1 PM)</option>

                    <option value="02:00 PM - 05:00 PM">Afternoon (2 PM - 5 PM)</option>

                    <option value="06:00 PM - 09:00 PM">Evening (6 PM - 9 PM)</option>

                </select>

            </div>

        </div>

        <!-- Price Display -->

        <div class="price-box">

            Total Amount: ₹<span id="displayTotal"><?php echo $product['price']; ?></span>

            <input type="hidden" name="total_price" id="totalPriceInput" value="<?php echo $product['price']; ?>">

        </div>

        <!-- Payment Method -->

        <div class="form-group">

            <label>Payment Method</label>

            <select name="payment_method" id="paymentMethod" onchange="togglePaymentQR()" required>

                <option value="Cash on Delivery">Cash on Delivery (COD)</option>

                <option value="Google Pay / PhonePe">Google Pay / PhonePe</option>

            </select>

        </div>

        <!-- QR Code Display Box -->

        <div class="qr-box" id="qrBox">

            <p style="font-weight: bold; color: #5c3d2e;">📲 Scan & Pay via GPay / PhonePe / Paytm</p>

            <img src="images/qr.jpeg" alt="Payment QR Code" onerror="this.src='https://via.placeholder.com/180?text=Scan+GPay+QR'">

            <p style="font-size: 0.9rem; color: #333; margin-bottom: 10px;">

                UPI ID: <strong>7339092171@upi</strong>

            </p>

            <div class="form-group" style="text-align: left; margin-top: 15px;">

                <label>GPay / PhonePe Transaction ID / UTR No (Required)</label>

                <input type="text" name="txn_id" id="txnId" placeholder="Enter 12 digit UTR / Ref No">

            </div>

        </div>

        <br>

        <button type="submit" class="btn-submit">Confirm Order</button>

        <a href="javascript:void(0)" onclick="sendToWhatsApp()" class="btn-whatsapp">📲 Direct Order via WhatsApp</a>

    </form>

</div>

<script>

    // 1. Dynamic Price Calculation

    function calculateTotal() {

        let basePrice = parseFloat(document.getElementById('basePrice').innerText);

        let weight = parseFloat(document.getElementById('cakeWeight').value) || 1;

        let qty = parseInt(document.getElementById('quantity').value) || 1;

        let isEggless = document.getElementById('egglessOpt').checked;

        let design = document.getElementById('cakeDesign').value;

        let calculatedPrice = basePrice * weight;

        if (isEggless) {

            calculatedPrice += (50 * weight);

        }

        if (design.includes("+₹100")) {

            calculatedPrice += 100;

        } else if (design.includes("+₹150")) {

            calculatedPrice += 150;

        }

        let grandTotal = calculatedPrice * qty;

        document.getElementById('displayTotal').innerText = grandTotal;

        document.getElementById('totalPriceInput').value = grandTotal;

    }

    // 2. Toggle Payment QR Box

    function togglePaymentQR() {

        let paymentMethod = document.getElementById('paymentMethod').value;

        let qrBox = document.getElementById('qrBox');

        if (paymentMethod === "Google Pay / PhonePe") {

            qrBox.style.display = "block";

            document.getElementById('txnId').setAttribute('required', 'required');

        } else {

            qrBox.style.display = "none";

            document.getElementById('txnId').removeAttribute('required');

        }

    }

    // 3. Send Order to WhatsApp

    function sendToWhatsApp() {

        let cakeName = "<?php echo htmlspecialchars($product['name']); ?>";

        let name = document.getElementById('custName').value;

        let phone = document.getElementById('custPhone').value;

        let address = document.getElementById('custAddress').value;

        let weight = document.getElementById('cakeWeight').value;

        let design = document.getElementById('cakeDesign').value;

        let cakeType = document.querySelector('input[name="cake_type"]:checked').value;

        let qty = document.getElementById('quantity').value;

        let msg = document.getElementById('customMsg').value || "None";

        let date = document.getElementById('deliveryDate').value;

        let time = document.getElementById('deliveryTime').value;

        let totalPrice = document.getElementById('displayTotal').innerText;

        let payment = document.getElementById('paymentMethod').value;

        let txnId = document.getElementById('txnId').value || "N/A";

        if (!name || !phone || !address || !date) {

            alert("தயவுசெய்து Name, Phone Number, Address மற்றும் Delivery Date விவரங்களைப் பூர்த்தி செய்யவும்!");

            return;

        }

        if (payment === "Google Pay / PhonePe" && !txnId) {

            alert("தயவுசெய்து Transaction ID / UTR எண்ணை உள்ளிடவும்!");

            return;

        }

        let whatsappNum = "7339092171";

        let message = `*NEW CAKE ORDER* 🎂%0A%0A` +

                      `*Cake Name:* ${cakeName}%0A` +

                      `*Weight:* ${weight} Kg%0A` +

                      `*Option:* ${cakeType}%0A` +

                      `*Design:* ${design}%0A` +

                      `*Message on Cake:* ${msg}%0A` +

                      `*Quantity:* ${qty}%0A` +

                      `*Total Amount:* ₹${totalPrice}%0A%0A` +

                      `*Delivery Date:* ${date}%0A` +

                      `*Preferred Time:* ${time}%0A%0A` +

                      `*Customer Name:* ${name}%0A` +

                      `*Phone:* ${phone}%0A` +

                      `*Address:* ${address}%0A` +

                      `*Payment Method:* ${payment}%0A` +

                      `*Transaction ID / UTR:* ${txnId}`;

        let waUrl = `https://wa.me/${whatsappNum}?text=${message}`;

        window.open(waUrl, '_blank');

    }

</script>

</body>

</html>