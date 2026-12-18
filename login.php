<?php
session_start();
require_once 'db.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $login_input = trim($_POST['email'] ?? ''); // Input can be Email or Mobile Number
    $password    = trim($_POST['password'] ?? '');

    if (!empty($login_input) && !empty($password)) {

        // ==========================================
        // 1. ADMIN LOGIN CHECK
        // ==========================================
        $admin_credential = "7339092171";
        $admin_password   = "selvam";

        if ($login_input === $admin_credential && $password === $admin_password) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user']      = $admin_credential;

            header("Location: admin_dashboard.php");
            exit();
        }

        // ==========================================
        // 2. NORMAL USER LOGIN CHECK (Email or Mobile)
        // ==========================================
        
        $sql = "SELECT * FROM users WHERE email = ? OR mobile = ?";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $login_input, $login_input);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) > 1) {
                // Oruvela orae mobile number-la multiple accounts irunthal first account-ai edukum (or handle accordingly)
                $user = mysqli_fetch_assoc($result);
            } elseif ($result && mysqli_num_rows($result) == 1) {
                $user = mysqli_fetch_assoc($result);
            } else {
                $user = null;
            }

            if ($user) {
                // Password Validation (Hash and Plain-text support)
                $password_correct = false;

                if (password_verify($password, $user['password'])) {
                    $password_correct = true;
                } elseif ($password === $user['password']) {
                    $password_correct = true;
                }

                if ($password_correct) {
                    // User Session values
                    $_SESSION['user_id']    = $user['id'];
                    $_SESSION['user_name']  = $user['name'];

                    if (isset($user['email'])) {
                        $_SESSION['user_email'] = $user['email'];
                    }

                    if (isset($user['mobile'])) {
                        $_SESSION['user_mobile'] = $user['mobile'];
                    }

                    header("Location: front.php");
                    exit();
                } else {
                    $error = "Incorrect Password!";
                }
            } else {
                $error = "This Email / Mobile Number is not Registered. Please Register.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $error = "Database query preparation failed!";
        }

    } else {
        $error = "Please enter Email / Mobile Number and Password.";
    }
}
?>

<!DOCTYPE html>
<html lang="ta">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | She Bakes</title>

    <style>
        :root {
            --primary-color: #5c3d2e;
            --secondary-color: #b85c38;
            --bg-color: #fffaf5;
            --text-color: #2d2424;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #fffaf5 0%, #f7e7ce 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .login-card {
            background: white;
            padding: 35px 30px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(92, 61, 46, 0.12);
            width: 100%;
            max-width: 360px;
            border: 1px solid #f0e4d7;
        }

        .login-card h2 {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 6px;
            font-size: 1.8rem;
        }

        .subtitle {
            text-align: center;
            color: #777;
            font-size: 0.9rem;
            margin-bottom: 22px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: var(--text-color);
            font-weight: 600;
            font-size: 0.9rem;
        }

        .form-group input {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #dddddd;
            border-radius: 8px;
            font-size: 0.95rem;
            outline: none;
        }

        .form-group input:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(184, 92, 56, 0.15);
        }

        .password-container {
            position: relative;
        }

        .password-container input {
            padding-right: 45px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #888;
        }

        .toggle-password svg {
            width: 20px;
            height: 20px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
        }

        .btn {
            background-color: var(--secondary-color);
            color: white;
            border: none;
            padding: 12px;
            width: 100%;
            border-radius: 25px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            margin-top: 5px;
        }

        .btn:hover {
            background-color: #8c3f20;
        }

        .error {
            background-color: #fde8e8;
            color: #c0392b;
            padding: 10px;
            border-radius: 8px;
            font-size: 0.88rem;
            margin-bottom: 18px;
            text-align: center;
            border: 1px solid #f8b4b4;
        }

        .reg-link {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9rem;
            color: #666;
        }

        .reg-link a {
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: bold;
        }

        .reg-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

    <div class="login-card">
        <h2>🍰 She Bakes</h2>
        <p class="subtitle">Login with Email or Mobile</p>

        <?php if ($error != ""): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <!-- Email / Mobile -->
            <div class="form-group">
                <label for="email">Email / Mobile Number</label>
                <input type="text" id="email" name="email" placeholder="Enter Email or Mobile" autocomplete="username" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
                    <button type="button" class="toggle-password" onclick="togglePasswordVisibility()" aria-label="Show password">
                        <svg id="eyeIcon" viewBox="0 0 24 24">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Login Button -->
            <button type="submit" class="btn">Login</button>
        </form>

        <!-- Register Link -->
        <div class="reg-link">
            Don't have an account? <a href="register.php">Register</a>
        </div>
    </div>

    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById("password");
            const eyeIcon = document.getElementById("eyeIcon");

            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                eyeIcon.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                `;
            } else {
                passwordInput.type = "password";
                eyeIcon.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                `;
            }
        }
    </script>
</body>
</html>