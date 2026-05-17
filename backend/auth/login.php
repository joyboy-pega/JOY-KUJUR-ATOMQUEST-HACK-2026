<?php
require_once dirname(__DIR__, 1) . '/config/db.php';
require_once dirname(__DIR__, 1) . '/config/session.php';
require_once dirname(__DIR__, 1) . '/includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password';
    } else {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT id, name, email, password, role, is_active FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (!$user['is_active']) {
                $error = 'Your account has been deactivated. Contact admin.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['last_activity'] = time();
                redirectByRole();
            }
        } else {
            $error = 'Invalid email or password';
        }
    }
}

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    redirectByRole();
}

$expired = isset($_GET['expired']);
$unauthorized = isset($_GET['unauthorized']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Goal Tracker</title>
    <style>
        :root {
            --primary: #F5B800;
            --primary-dark: #D9A000;
            --bg: #0A0E1A;
            --bg-secondary: #141824;
            --card: #1A1F2E;
            --border: #2D3548;
            --text: #F9FAFB;
            --text-secondary: #D1D5DB;
            --text-muted: #9CA3AF;
            --error: #EF4444;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
            --radius-full: 9999px;
            --font: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--font);
            background: var(--bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            position: relative;
            overflow: hidden;
        }

        /* Ambient glow effects */
        body::before {
            content: '';
            position: absolute;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(245, 184, 0, 0.08) 0%, transparent 70%);
            top: -150px;
            right: -100px;
        }
        body::after {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(245, 184, 0, 0.05) 0%, transparent 70%);
            bottom: -100px;
            left: -50px;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            position: relative;
            z-index: 1;
        }

        .login-brand {
            text-align: center;
            margin-bottom: 40px;
        }

        .brand-icon {
            width: 56px;
            height: 56px;
            background: var(--primary);
            border-radius: var(--radius-lg);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            box-shadow: 0 8px 32px rgba(245, 184, 0, 0.3);
        }

        .brand-icon svg { width: 28px; height: 28px; color: var(--bg); }

        .brand-title {
            font-size: 28px;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.02em;
        }

        .brand-subtitle {
            font-size: 14px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .login-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            padding: 36px;
        }

        .login-card h2 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 24px;
        }

        .alert {
            padding: 12px 16px;
            border-radius: var(--radius-md);
            font-size: 13px;
            margin-bottom: 20px;
            background: rgba(239, 68, 68, 0.1);
            color: var(--error);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .form-group { margin-bottom: 20px; }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }

        .form-input {
            width: 100%;
            padding: 12px 16px;
            background: var(--bg-secondary);
            border: 2px solid var(--border);
            border-radius: var(--radius-md);
            color: var(--text);
            font-size: 14px;
            font-family: var(--font);
            transition: all 0.3s ease;
        }

        .form-input::placeholder { color: var(--text-muted); }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(245, 184, 0, 0.1);
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            background: var(--primary);
            color: var(--bg);
            border: none;
            border-radius: var(--radius-md);
            font-size: 15px;
            font-weight: 700;
            font-family: var(--font);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-login:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(245, 184, 0, 0.3);
        }

        .quick-login {
            margin-top: 24px;
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 20px;
        }

        .quick-login-title {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            margin-bottom: 12px;
        }

        .quick-login-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }

        .quick-btn {
            padding: 10px 8px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            color: var(--text);
            font-size: 13px;
            font-weight: 600;
            font-family: var(--font);
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }

        .quick-btn:hover {
            border-color: var(--primary);
            background: rgba(245, 184, 0, 0.05);
            color: var(--primary);
            transform: translateY(-2px);
        }

        .quick-btn .role-icon {
            font-size: 20px;
            display: block;
            margin-bottom: 4px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-brand">
            <div class="brand-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
            <div class="brand-title">Goal Tracker</div>
            <div class="brand-subtitle">In-House Goal Setting & Tracking Portal</div>
        </div>

        <div class="login-card">
            <?php if ($expired): ?>
                <div class="alert">Session expired. Please log in again.</div>
            <?php endif; ?>
            <?php if ($unauthorized): ?>
                <div class="alert">You do not have permission to access that page.</div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert"><?= escape($error) ?></div>
            <?php endif; ?>

            <h2>Sign in to your account</h2>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" required value="<?= escape($_POST['email'] ?? '') ?>"
                        class="form-input" placeholder="you@company.com">
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" required
                        class="form-input" placeholder="Enter your password">
                </div>

                <button type="submit" class="btn-login">Sign In</button>
            </form>
        </div>

        <div class="quick-login">
            <div class="quick-login-title">Quick Login (Demo)</div>
            <div class="quick-login-grid">
                <button type="button" class="quick-btn" onclick="quickLogin('admin@atomberg.local', 'admin123')">
                    <span class="role-icon">🛡️</span>
                    Admin
                </button>
                <button type="button" class="quick-btn" onclick="quickLogin('rohan@atomberg.local', 'manager123')">
                    <span class="role-icon">👥</span>
                    Manager
                </button>
                <button type="button" class="quick-btn" onclick="quickLogin('sneha@atomberg.local', 'employee123')">
                    <span class="role-icon">💼</span>
                    Employee
                </button>
            </div>
        </div>
    </div>

    <script>
        function quickLogin(email, password) {
            document.querySelector('input[name="email"]').value = email;
            document.querySelector('input[name="password"]').value = password;
            document.querySelector('form').submit();
        }
    </script>
</body>
</html>
