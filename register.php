<?php
// register.php - User Registration with DB Storage
session_start();
$conn = mysqli_connect("localhost", "root", "", "she_bakes");

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

$message = "";
$status = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? ''); // Phone number-a correct-a vangurom
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($mobile) || empty($email) || empty($password) || empty($confirm_password)) {
        $message = "தயவுசெய்து அனைத்து விவரங்களையும் நிரப்பவும்!";
        $status = "error";
    } elseif ($password !== $confirm_password) {
        $message = "Password மற்றும் Confirm Password பொருந்தவில்லை!";
        $status = "error";
    } else {
        // Email ஏற்கனவே உள்ளதா என சரிபார்த்தல்
        $check_email = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
        if (mysqli_num_rows($check_email) > 0) {
            $message = "இந்த Email ID ஏற்கனவே பதிவு செய்யப்பட்டுள்ளது!";
            $status = "error";
        } else {
            // Password-ஐ Secure-ஆக Hash செய்தல்
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // SQL Query-la 'mobile' column-kula data-va insert panrom
            $sql = "INSERT INTO users (name, mobile, email, password) VALUES ('$name', '$mobile', '$email', '$hashed_password')";

            if (mysqli_query($conn, $sql)) {
                header("Location: login.php?registered=success");
                exit();
            } else {
                $message = "Error: " . mysqli_error($conn);
                $status = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - She Bakes</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: linear-gradient(rgba(0, 0, 0, 0.75), rgba(0, 0, 0, 0.75)), url('images/bread-bg.jpg') no-repeat center center/cover; background-color: #121212; min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .register-card { background-color: rgba(22, 22, 22, 0.94); width: 100%; max-width: 420px; padding: 35px 30px; border-radius: 8px; box-shadow: 0 8px 25px rgba(0,0,0,0.6); border: 1px solid #333; color: #fff; }
        .register-card h2 { color: #d97724; font-size: 1.8rem; text-align: center; margin-bottom: 5px; }
        .subtitle { text-align: center; color: #aaa; font-size: 0.9rem; margin-bottom: 25px; }
        .alert-box { padding: 10px 15px; border-radius: 4px; font-size: 0.88rem; margin-bottom: 20px; text-align: center; }
        .alert-box.error { background-color: rgba(231, 76, 60, 0.2); color: #e74c3c; border: 1px solid #e74c3c; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 0.9rem; color: #ddd; }
        .form-group input { width: 100%; padding: 12px 14px; background-color: #242424; border: 1px solid #444; border-radius: 5px; color: #fff; font-size: 0.95rem; outline: none; }
        .form-group input:focus { border-color: #d97724; }
        .password-wrapper { position: relative; display: flex; align-items: center; }
        .password-wrapper input { padding-right: 42px; }
        .eye-icon { position: absolute; right: 12px; cursor: pointer; width: 22px; height: 22px; fill: #aaa; }
        .eye-icon:hover { fill: #d97724; }
        .submit-btn { width: 100%; padding: 12px; background-color: #d97724; color: white; border: none; border-radius: 5px; font-size: 1rem; font-weight: bold; cursor: pointer; margin-top: 10px; }
        .submit-btn:hover { background-color: #b85f1b; }
        .footer-link { text-align: center; margin-top: 20px; font-size: 0.88rem; color: #aaa; }
        .footer-link a { color: #d97724; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <div class="register-card">
        <h2>She Bakes</h2>
        <p class="subtitle">Create your new account</p>

        <?php if (!empty($message)): ?>
            <div class="alert-box <?php echo $status; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" placeholder="Enter your name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label>Phone Number</label>
                <!-- Fix panniyachu: name="mobile" nu maathirukken -->
                <input type="text" name="mobile" placeholder="Enter your number" required value="<?php echo htmlspecialchars($_POST['mobile'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="Enter your email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="Create a password" required>
                    <svg id="eyePass" class="eye-icon" onclick="togglePass('password', 'eyePass')" viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                </div>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                    <svg id="eyeConfirmPass" class="eye-icon" onclick="togglePass('confirm_password', 'eyeConfirmPass')" viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                </div>
            </div>

            <button type="submit" class="submit-btn">Register</button>
        </form>

        <div class="footer-link">Already have an account? <a href="login.php">Login Here</a></div>
    </div>

    <script>
        function togglePass(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            const openPath = "M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z";
            const closedPath = "M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.44-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46C3.08 8.3 1.78 10.02 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2z";

            if (input.type === 'password') {
                input.type = 'text';
                icon.querySelector('path').setAttribute('d', closedPath);
            } else {
                input.type = 'password';
                icon.querySelector('path').setAttribute('d', openPath);
            }
        }
    </script>
</body>
</html>