<?php

//   Middleware buat  proteksi halaman berdasarkan role
 

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Fungsi untuk cek akses berdasarkan role
 * @param array $allowed_roles Role yang diizinkan akses
 */
function checkAuth($allowed_roles = ['admin']) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../auth/login.php');
        exit;
    }
    
    if (!in_array($_SESSION['user_role'], $allowed_roles)) {
        header('Location: ../auth/login.php');
        exit;
    }
}
?>