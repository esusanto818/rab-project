<?php
/*
Document : login.php
Description : Login Page - RAB-PROJECT (Selaras Landing Page Dark Theme + Show/Hide Password Icon)
*/

require_once __DIR__ . '/php-class/crudClass.php';
require_once __DIR__ . '/php-func/function.all.php';

if (!isset($_SESSION)) { session_start(); }

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION["user_id"]) && !is_null($_SESSION["user_id"])) {
    header('Location: views/dashboard.php');
    exit;
}

$error_msg = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        try {
            $db = new crud();
            $stmt = $db->prepare("
                SELECT id, login_name, password, active
                FROM m_user_system
                WHERE LOWER(login_name) = LOWER(:username)
                LIMIT 1
            ");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                $error_msg = "Username atau Password salah!";
            } else {
                if ((int)$user['active'] !== 1) {
                    $error_msg = "Akun Anda tidak aktif. Hubungi administrator.";
                } else {
                    $isPasswordValid = false;
                    
                    // Cek multiple methods
                    if ($user['password'] === $password) $isPasswordValid = true;
                    if (!$isPasswordValid && function_exists('EncodeData')) {
                        if ($user['password'] === EncodeData($password)) $isPasswordValid = true;
                    }
                    if (!$isPasswordValid && $user['password'] === md5($password)) $isPasswordValid = true;
                    if (!$isPasswordValid && function_exists('password_verify')) {
                        if (password_verify($password, $user['password'])) $isPasswordValid = true;
                    }
                    
                    if ($isPasswordValid) {
                        $_SESSION["user_id"] = $user['id'];
                        $_SESSION["username"] = $user['login_name'];
                        $_SESSION["FormAccess"] = isset($user['form_access']) ? (int)$user['form_access'] : 0;
                        session_regenerate_id(true);
                        header('Location: views/dashboard.php');
                        exit;
                    } else {
                        $error_msg = "Username atau Password salah!";
                    }
                }
            }
        } catch (Exception $e) {
            error_log("[Login Error] " . $e->getMessage());
            $error_msg = "Terjadi kesalahan sistem.";
        }
    } else {
        $error_msg = "Username dan Password wajib diisi!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - RAB-PROJECT</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Orbitron:wght@500;700;900&family=Rajdhani:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="assets/favicon.ico?v=<?= date('YmdHis') ?>" type="image/x-icon">
    <style>
        :root {
            --bg-darker: #051525;
            --bg-dark: #071d30;
            --bg-deep: #0a2d4a;
            --accent-cyan: #22d3ee;
            --accent-orange: #f39c12;
            --accent-orange-hover: #f97316;
            --glass-bg: rgba(7, 29, 48, 0.72);
            --glass-border: rgba(34, 211, 238, 0.18);
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background:
                radial-gradient(circle at 20% 15%, rgba(34, 211, 238, 0.12), transparent 42%),
                radial-gradient(circle at 80% 80%, rgba(243, 156, 18, 0.09), transparent 45%),
                linear-gradient(160deg, var(--bg-dark) 0%, var(--bg-darker) 65%, #04101c 100%);
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            padding: 24px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(34, 211, 238, 0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(34, 211, 238, 0.04) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none;
            z-index: 0;
        }

        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 430px;
        }

        .logo-wrapper {
            text-align: center;
            margin-bottom: 24px;
        }

        .logo-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--accent-cyan), var(--accent-orange));
            color: var(--bg-dark);
            font-family: 'Orbitron', sans-serif;
            font-weight: 700;
            font-size: 20px;
            margin-bottom: 12px;
            box-shadow: 0 10px 25px rgba(34, 211, 238, 0.22);
        }

        .logo-title {
            font-family: 'Orbitron', sans-serif;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.06em;
            color: #ffffff;
        }

        .logo-title .rab {
            color: #ffffff;
        }

        .logo-title .project {
            background: linear-gradient(90deg, var(--accent-cyan), var(--accent-orange));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .logo-subtitle {
            margin-top: 6px;
            font-size: 12px;
            color: var(--text-muted);
            letter-spacing: 0.02em;
        }

        .login-card {
            background: var(--glass-bg);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 28px 24px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.5), 0 0 30px rgba(34, 211, 238, 0.08);
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-family: 'Rajdhani', sans-serif;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #cbd5e1;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            color: var(--accent-cyan);
            pointer-events: none;
        }

        .input-icon svg,
        .toggle-password svg,
        .back-link svg {
            width: 18px;
            height: 18px;
            max-width: 18px;
            max-height: 18px;
            display: block;
            flex-shrink: 0;
        }

        .back-link svg {
            width: 14px;
            height: 14px;
            max-width: 14px;
            max-height: 14px;
        }

        .form-input {
            width: 100%;
            height: 44px;
            padding: 0 42px 0 38px;
            border-radius: 10px;
            border: 1px solid rgba(148, 163, 184, 0.25);
            background: rgba(5, 21, 37, 0.85);
            color: #f8fafc;
            font-size: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-input::placeholder {
            color: #64748b;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent-cyan);
            box-shadow: 0 0 0 3px rgba(34, 211, 238, 0.15);
        }

        .toggle-password {
            position: absolute;
            right: 8px;
            background: transparent;
            border: none;
            padding: 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
        }

        .toggle-password:hover {
            background: rgba(255, 255, 255, 0.06);
        }

        .btn-submit {
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 10px;
            background: var(--accent-orange);
            color: var(--bg-dark);
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 0.02em;
            cursor: pointer;
            margin-top: 6px;
            box-shadow: 0 10px 24px rgba(243, 156, 18, 0.28);
            transition: background-color 0.2s ease, transform 0.15s ease;
        }

        .btn-submit:hover {
            background: var(--accent-orange-hover);
        }

        .btn-submit:active {
            transform: translateY(1px);
        }

        .error-box {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px;
            margin-bottom: 18px;
            border-radius: 10px;
            background: rgba(244, 63, 94, 0.14);
            border: 1px solid rgba(244, 63, 94, 0.4);
            color: #fda4af;
            font-size: 13px;
        }

        .error-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 999px;
            background: rgba(244, 63, 94, 0.25);
            color: #fecdd3;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .back-link {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid rgba(148, 163, 184, 0.14);
            text-align: center;
        }

        .back-link a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--text-muted);
            font-size: 13px;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .back-link a:hover {
            color: var(--accent-cyan);
        }

        .footer-text {
            margin-top: 18px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }
    
    input:-webkit-autofill,
    input:-webkit-autofill:hover,
    input:-webkit-autofill:focus {
        -webkit-text-fill-color: #f8fafc !important;
        -webkit-box-shadow: 0 0 0px 1000px #0f172a inset !important;
        transition: background-color 5000s ease-in-out 0s;
    }
    
</style>
</head>
<body>

    <div class="login-container">
        
        <!-- Logo Section -->
        <div class="logo-wrapper">
            <div class="logo-icon">R</div>
            <div class="logo-title">
                <span class="rab">RAB-</span><span class="project">PROJECT</span>
            </div>
            <div class="logo-subtitle">Smart ERP for Contractors: Zero-Manual Accounting, AI-Driven Insights</div>
        </div>
        
        <!-- Login Card -->
        <div class="login-card">
            
            <!-- Error Message -->
            <?php if ($error_msg): ?>
                <div class="error-box">
                    <div class="error-icon">✕</div>
                    <span><?= htmlspecialchars($error_msg); ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form method="POST" action="">
                
                <!-- Username -->
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </span>
                        <input 
                            type="text" 
                            name="username" 
                            class="form-input"
                            placeholder="Masukkan username"
                            value="<?= htmlspecialchars($username); ?>"
                            required
                            autocomplete="username"
                            autofocus
                        >
                    </div>
                </div>
                
                <!-- Password -->
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-wrapper">
                        <span class="input-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input 
                            type="password" 
                            name="password" 
                            id="login-password"
                            class="form-input"
                            placeholder="Masukkan password"
                            required
                            autocomplete="current-password"
                        >
                        <!-- Tombol Toggle Mata -->
                        <button type="button" id="toggle-password-btn" class="toggle-password" title="Tampilkan password">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="btn-submit">
                    Masuk ke Sistem
                </button>
            </form>
            
            <!-- Back Link -->
            <div class="back-link">
                <a href="index.php">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    Kembali ke Halaman Produk
                </a>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer-text">
            &copy; <?= date('Y'); ?> RAB-PROJECT. All rights reserved.
        </div>
    </div>

    <!-- Script Logika Toggle Show/Hide Password -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var passwordInput = document.getElementById('login-password');
            var toggleBtn = document.getElementById('toggle-password-btn');

            if (!passwordInput || !toggleBtn) return;

            var ICON_EYE_OPEN = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#22d3ee" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
            var ICON_EYE_CLOSED = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';

            toggleBtn.onclick = function(e) {
                e.preventDefault();
                var isPassword = (passwordInput.type === 'password');
                
                if (isPassword) {
                    passwordInput.type = 'text';
                    toggleBtn.innerHTML = ICON_EYE_OPEN;
                    toggleBtn.title = 'Sembunyikan password';
                } else {
                    passwordInput.type = 'password';
                    toggleBtn.innerHTML = ICON_EYE_CLOSED;
                    toggleBtn.title = 'Tampilkan password';
                }
            };
        });
    </script>
</body>
</html>