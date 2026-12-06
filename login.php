<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getConnection();
    $username = $conn->real_escape_string($_POST['username']);
    $password = md5($_POST['password']);
    
    $result = $conn->query("SELECT * FROM users WHERE username = '$username' AND password = '$password'");
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $conn->close();
        redirect('dashboard.php');
    } else {
        $error = 'Invalid username or password';
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mbwambo Boutique - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #e8ecf1;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            background: #fff;
            border-radius: 14px;
            overflow: hidden;
            width: 100%;
            max-width: 960px;
            min-height: 560px;
            box-shadow: 0 10px 35px rgba(0,0,0,0.12);
            display: flex;
        }

        /* ================= LEFT SIDEBAR ================= */
        .sidebar {
            background: #7a1620;
            width: 320px;
            flex-shrink: 0;
            padding: 45px 30px 30px;
            color: #fff;
            display: flex;
            flex-direction: column;
        }

        .sidebar .brand {
            text-align: center;
            margin-bottom: 25px;
        }

        .sidebar .logo-icon {
            background: #fff;
            color: #dc3545;
            width: 56px;
            height: 56px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .sidebar .brand h2 {
            font-weight: 700;
            font-size: 19px;
            letter-spacing: -0.2px;
            margin: 0;
        }

        .sidebar .brand .subtitle {
            color: rgba(255,255,255,0.7);
            font-size: 12.5px;
            margin-top: 3px;
        }

        .sidebar .divider {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.18);
            margin: 10px 0 26px;
        }

        .role-cards {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .role-card {
            background: rgba(255,255,255,0.08);
            border-radius: 10px;
            padding: 16px 18px;
            display: flex;
            gap: 12px;
        }

        .role-card i {
            font-size: 20px;
            color: rgba(255,255,255,0.85);
            margin-top: 2px;
        }

        .role-card .role-name {
            font-weight: 700;
            font-size: 14.5px;
            margin-bottom: 4px;
        }

        .role-card .role-desc {
            color: rgba(255,255,255,0.7);
            font-size: 12px;
            line-height: 1.5;
        }

        .role-card .role-badge {
            font-size: 10px;
            padding: 3px 12px;
            border-radius: 20px;
            margin-top: 8px;
            display: inline-block;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            background: rgba(255,255,255,0.18);
            color: #fff;
        }

        /* ================= RIGHT PANEL ================= */
        .form-panel {
            flex: 1;
            padding: 60px 60px 30px;
            display: flex;
            flex-direction: column;
        }

        .form-panel .welcome {
            margin-bottom: 30px;
        }

        .form-panel .welcome h1 {
            color: #1a1a2e;
            font-weight: 700;
            font-size: 28px;
            margin: 0 0 6px 0;
        }

        .form-panel .welcome p {
            color: #6c757d;
            font-size: 14px;
            margin: 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            font-weight: 500;
            color: #1a1a2e;
            font-size: 13px;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .form-group label i {
            color: #dc3545;
            font-size: 12px;
        }

        .form-group .form-control {
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 14px;
            transition: all 0.2s;
            background: #fafbfc;
            width: 100%;
        }

        .form-group .form-control:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.08);
            background: #fff;
            outline: none;
        }

        .form-group .form-control::placeholder {
            color: #adb5bd;
            font-size: 13px;
        }

        .btn-login {
            background: #7a1620;
            border: none;
            border-radius: 8px;
            padding: 13px;
            font-weight: 600;
            font-size: 15px;
            color: #fff;
            width: 100%;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
            margin-top: 8px;
        }

        .btn-login:hover {
            background: #5e1119;
            color: #fff;
        }

        .footer {
            text-align: center;
            margin-top: auto;
            padding-top: 25px;
            border-top: 1px solid #e9ecef;
        }

        .footer a {
            color: #6c757d;
            font-size: 12px;
            text-decoration: none;
            margin: 0 6px;
        }

        .footer a:hover {
            color: #dc3545;
            text-decoration: underline;
        }

        .footer span {
            color: #dee2e6;
        }

        .footer p {
            color: #6c757d;
            font-size: 11px;
            margin-top: 8px;
            margin-bottom: 0;
        }

        .alert {
            border-radius: 6px;
            border: none;
            font-size: 13px;
            padding: 10px 15px;
        }

        .demo-credentials {
            margin-top: 14px;
        }

        .demo-credentials small {
            font-size: 11px;
            color: #6c757d;
        }

        .demo-credentials strong {
            color: #1a1a2e;
        }

        @media (max-width: 800px) {
            .login-container {
                flex-direction: column;
                max-width: 460px;
                min-height: unset;
            }
            .sidebar {
                width: 100%;
                padding: 30px 25px;
            }
            .form-panel {
                padding: 35px 30px 25px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">

        <!-- LEFT: Sidebar -->
        <div class="sidebar">
            <div class="brand">
                <div class="logo-icon">M</div>
                <h2>Mbwambo Boutique</h2>
                <div class="subtitle">Management Information System</div>
            </div>
            <hr class="divider">

            <div class="role-cards">
                <div class="role-card">
                    <i class="fas fa-cash-register"></i>
                    <div>
                        <div class="role-name">Cashier</div>
                        <div class="role-desc">Make sales &amp; invoices</div>
                        <span class="role-badge">Cashier Access</span>
                    </div>
                </div>
                <div class="role-card">
                    <i class="fas fa-user-cog"></i>
                    <div>
                        <div class="role-name">Manager</div>
                        <div class="role-desc">Full system control</div>
                        <span class="role-badge">Manager Access</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT: Login Form -->
        <div class="form-panel">
            <div class="welcome">
                <h1>Welcome Back</h1>
                <p>Sign in to access your dashboard</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Enter your username" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                </div>

                <button type="submit" class="btn-login"><i class="fas fa-arrow-right-to-bracket"></i> LOGIN</button>
            </form>

            <div class="demo-credentials">
                <small>
                Demo credentials: username: florian | password: florian123. 
                username: admin | password:admin123
                </small>
            </div>

            <div class="footer">
                <a href="#">Terms of Use</a>
                <span>|</span>
                <a href="#">Policy</a>
                <span>|</span>
                <a href="#">Help</a>
                <p>&copy; 2026 Mbwambo Boutique</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>