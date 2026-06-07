<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$error = '';
$success = '';
$email_verified = false;
$user_data = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Step 1: Verifikasi Email
    if (isset($_POST['verify_email'])) {
        $email = trim($_POST['email']);
        
        if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user_data = $stmt->fetch();
            
            if ($user_data) {
                $email_verified = true;
                $_SESSION['reset_user_id'] = $user_data['id'];
                $_SESSION['reset_email'] = $email;
            } else {
                $error = 'Email tidak terdaftar di sistem.';
            }
        } else {
            $error = 'Format email tidak valid.';
        }
    }
    
    // Step 2: Update Password
    if (isset($_POST['update_password'])) {
        $password = $_POST['password'];
        $confirm = $_POST['confirm_password'];
        $user_id = $_SESSION['reset_user_id'] ?? null;
        
        if ($user_id) {
            if (empty($password)) {
                $error = 'Password tidak boleh kosong.';
            } elseif ($password !== $confirm) {
                $error = 'Password dan konfirmasi tidak cocok.';
            } elseif (strlen($password) < 6) {
                $error = 'Password minimal 6 karakter.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hash, $user_id]);
                
                // Clear session
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['reset_email']);
                
                $success = ' Password berhasil diubah! Silakan login dengan password baru.';
                $email_verified = false;
            }
        }
    }
}


if (isset($_SESSION['reset_user_id']) && !$success) {
    $email_verified = true;
    $user_data = ['email' => $_SESSION['reset_email']];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Portal Jurnal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    body {
        background: linear-gradient(135deg, #5bb5f1 0%, #58d3e6 100%);
    }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center vh-100">
    <div class="card shadow-lg p-4" style="max-width: 450px; width: 100%;">
        
        <?php if ($success): ?>
            <!-- SUCCESS MESSAGE -->
            <div class="text-center">
                <div class="mb-3" style="font-size: 4rem;"></div>
                <h3 class="fw-bold mb-3">Password Berhasil Diubah!</h3>
                <p class="text-muted mb-4"><?= $success ?></p>
                <a href="login.php" class="btn btn-primary w-100 py-2 fw-semibold">Login Sekarang</a>
            </div>
            
        <?php elseif ($email_verified && $user_data): ?>
            <!--FORM RESET PASSWORD -->
            <h3 class="text-center mb-4 fw-bold"> Reset Password</h3>
            
            <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><?= $error ?></div>
            <?php endif; ?>
            
            <div class="alert alert-info small mb-3">
                <strong>Email:</strong> <?= htmlspecialchars($user_data['email']) ?>
            </div>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password Baru</label>
                    <input type="password" name="password" class="form-control" required minlength="6" autofocus>
                    <small class="text-muted">Minimal 6 karakter</small>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                </div>
                <button type="submit" name="update_password" class="btn btn-primary w-100 py-2 fw-semibold">
                    Ubah Password
                </button>
            </form>
            
        <?php else: ?>
            <!-- STEP 1: FORM EMAIL -->
            <h3 class="text-center mb-4 fw-bold"> Lupa Password?</h3>
            
            <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email Terdaftar</label>
                    <input type="email" name="email" class="form-control" required placeholder="nama@email.com" autofocus>
                    <small class="text-muted">Masukkan email yang digunakan saat mendaftar</small>
                </div>
                <button type="submit" name="verify_email" class="btn btn-primary w-100 py-2 fw-semibold">
                    Lanjutkan
                </button>
            </form>
        <?php endif; ?>
        
        <div class="mt-3 text-center">
            <a href="login.php" class="text-decoration-none small"> Kembali ke Login</a>
        </div>
    </div>
</body>
</html>