<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama             = trim($_POST['nama']);
    $email            = trim($_POST['email']);
    $password         = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $bidang_keahlian  = trim($_POST['bidang_keahlian']);

    // Validasi
    if (empty($nama) || empty($email) || empty($password) || empty($bidang_keahlian)) {
        $error = "Semua field wajib diisi.";
    } elseif ($password !== $confirm_password) {
        $error = "Password dan konfirmasi password tidak cocok.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else {
        // Cek email sudah terdaftar
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email sudah terdaftar. Silakan gunakan email lain atau login.";
        } else {
            try {
                $pdo->beginTransaction();

                // Insert ke users
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'reviewer')");
                $stmt->execute([$nama, $email, $hashed_password]);
                $user_id = $pdo->lastInsertId();

                // Insert ke reviewer
                $stmt = $pdo->prepare("INSERT INTO reviewer (user_id, bidang_keahlian, status) VALUES (?, ?, 'active')");
                $stmt->execute([$user_id, $bidang_keahlian]);

                $pdo->commit();

                // Redirect ke Dashboard Admin
                header('Location: ../dashboard/index.php?msg=reviewer_success');
                exit;
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = "Gagal mendaftar: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Reviewer - Jurnal Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center vh-100">
    <div class="card shadow-lg p-4" style="max-width: 500px; width: 100%;">
        <h3 class="text-center mb-4 fw-bold"> Daftar sebagai Reviewer</h3>
        
        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-bold">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" required placeholder="Nama lengkap Anda">
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Email</label>
                <input type="email" name="email" class="form-control" required placeholder="email@contoh.com">
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Password</label>
                <input type="password" name="password" class="form-control" required placeholder="Minimal 6 karakter">
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Konfirmasi Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <div class="mb-4">
                <label class="form-label fw-bold">Bidang Keahlian</label>
                <input type="text" name="bidang_keahlian" class="form-control" required placeholder="Contoh: Informatika, Teknik Komputer">
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                Daftar
            </button>
        </form>
        
        <div class="mt-3 text-center small text-muted">
            Sudah punya akun? <a href="../auth/login.php">Login di sini</a>
        </div>
    </div>
</body>
</html>