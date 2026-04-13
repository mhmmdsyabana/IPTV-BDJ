<?php
require_once __DIR__ . '/../app/auth.php';

if (is_logged_in()) {
    header('Location: ' . app_url('dashboard.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = trim((string) ($_POST['password'] ?? ''));

    if (attemptLogin($username, $password)) {
        setFlash('Login berhasil.', 'success');
        header('Location: ' . app_url('dashboard.php'));
        exit;
    }

    setFlash('Username atau password salah.', 'error');
    header('Location: ' . app_url('login.php'));
    exit;
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
    <style>
        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(59, 130, 246, 0.18), transparent 28%),
                radial-gradient(circle at bottom right, rgba(15, 23, 42, 0.08), transparent 24%),
                linear-gradient(135deg, #eef3fb 0%, #dfe9f7 100%);
            min-height: 100vh;
        }

        .login-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px;
        }

        .login-card {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border-radius: 32px;
            box-shadow: 0 28px 80px rgba(15, 23, 42, 0.16);
            border: 1px solid #e5edf7;
            overflow: hidden;
        }

        .login-header {
            padding: 34px 34px 26px;
            background:
                radial-gradient(circle at top right, rgba(96, 165, 250, 0.24), transparent 26%),
                linear-gradient(180deg, #0a1831 0%, #12284e 100%);
            color: #ffffff;
        }

        .logo-badge {
            width: 64px;
            height: 64px;
            border-radius: 20px;
            background: linear-gradient(135deg, #60a5fa, #2563eb 62%, #123ea8);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            letter-spacing: 0.05em;
            margin-bottom: 22px;
            box-shadow: 0 16px 30px rgba(37, 99, 235, 0.28);
        }

        .login-title {
            margin: 0 0 12px;
            font-size: 32px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .login-subtitle {
            margin: 0;
            color: #dbe7ff;
            line-height: 1.6;
            font-size: 15px;
        }

        .login-body {
            padding: 30px 34px 34px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #0f172a;
            font-weight: 700;
            font-size: 15px;
        }

        .form-group input {
            width: 100%;
            box-sizing: border-box;
            border: 1px solid #d6e2f2;
            background: #f8fbff;
            border-radius: 16px;
            padding: 16px 18px;
            outline: none;
            transition: 0.2s ease;
            font-size: 15px;
        }

        .form-group input:focus {
            border-color: #8db7ff;
            background: #ffffff;
            box-shadow: 0 0 0 5px rgba(37, 99, 235, 0.08);
        }

        .btn-login {
            width: 100%;
            border: none;
            border-radius: 16px;
            padding: 16px 18px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            background: linear-gradient(135deg, #3b82f6, #2563eb 65%, #1d4ed8);
            color: #ffffff;
            transition: 0.2s ease;
            box-shadow: 0 16px 28px rgba(37, 99, 235, 0.24);
        }

        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 18px 32px rgba(37, 99, 235, 0.28);
        }

        .login-note {
            margin-top: 16px;
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
        }

        .alert {
            margin-bottom: 18px;
            padding: 14px 16px;
            border-radius: 16px;
            font-weight: 600;
            transition: opacity 0.35s ease, transform 0.35s ease, margin 0.35s ease, padding 0.35s ease;
        }

        .alert.is-hiding {
            opacity: 0;
            transform: translateY(-8px);
        }

        .alert-success {
            background: #e8f7ee;
            color: #166534;
            border: 1px solid #ccefd8;
        }

        .alert-error {
            background: #fff1f2;
            color: #b91c1c;
            border: 1px solid #fecdd3;
        }

        @media (max-width: 640px) {
            .login-wrap {
                padding: 18px;
            }

            .login-header,
            .login-body {
                padding-left: 22px;
                padding-right: 22px;
            }

            .login-title {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-header">
            <div class="logo-badge">IPTV</div>
            <h1 class="login-title">IPTV Content Manager</h1>
            <p class="login-subtitle">
                Login untuk mengelola daftar konten IPTV bandara dengan tampilan yang lebih rapi dan terpusat.
            </p>
        </div>

        <div class="login-body">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(app_url('login.php')) ?>">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Masukkan username" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                </div>

                <button type="submit" class="btn-login">Login</button>
            </form>
        </div>
    </div>
</div>
<script>
    const flashAlert = document.querySelector('.alert');

    if (flashAlert) {
        setTimeout(() => {
            flashAlert.classList.add('is-hiding');
            setTimeout(() => {
                flashAlert.remove();
            }, 350);
        }, 2000);
    }
</script>
</body>
</html>
