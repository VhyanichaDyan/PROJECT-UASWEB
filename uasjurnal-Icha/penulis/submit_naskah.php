<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Cek apakah user sudah login sebagai penulis
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'penulis') {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Proses form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul   = trim($_POST['judul']);
    $abstrak = trim($_POST['abstrak']);
    $topik   = trim($_POST['topik']);
    
    // Validasi
    if (empty($judul) || empty($abstrak)) {
        $error_msg = "Judul dan abstrak wajib diisi.";
    } else {
        // Handle file upload
        $upload_dir = __DIR__ . '/../uploads/';
        
        // Buat folder uploads jika belum ada
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file = $_FILES['file_naskah'];
        $allowed_types = ['application/pdf'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        // Validasi file
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error_msg = "Gagal upload file. Error code: " . $file['error'];
        } elseif (!in_array($file['type'], $allowed_types)) {
            $error_msg = "File harus berformat PDF.";
        } elseif ($file['size'] > $max_size) {
            $error_msg = "Ukuran file tidak boleh lebih dari 5MB.";
        } else {
            // Generate nama file unik
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $file_name = 'naskah_' . time() . '_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            $relative_path = 'uploads/' . $file_name;
            
            // Pindahkan file
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                try {
                    // Simpan ke database
                    $pdo->prepare("
                        INSERT INTO naskah (judul, penulis, abstrak, topik, file_path, status, penulis_id)
                        VALUES (?, ?, ?, ?, ?, 'submitted', ?)
                    ")->execute([
                        $judul,
                        $_SESSION['user_name'],
                        $abstrak,
                        $topik,
                        $relative_path,
                        $user_id
                    ]);
                    
                    $success_msg = ' Naskah berhasil disubmit! Menunggu review dari admin.';
                    
                    // Reset form
                    $_POST = [];
                } catch (PDOException $e) {
                    // Hapus file jika insert database gagal
                    unlink($file_path);
                    $error_msg = "Gagal menyimpan data: " . $e->getMessage();
                }
            } else {
                $error_msg = "Gagal mengupload file.";
            }
        }
    }
}

$page_title = 'Submit Naskah';
$active = 'submit';
require_once __DIR__ . '/../templates/header.php';
?>

<style>
.card {
    transition: none !important;
}

.fw-bold {
    font-weight: 500 !important;
}
</style>

<?php if ($success_msg): ?>
<div class="alert alert-success mb-4"><?= $success_msg ?></div>
<?php endif; ?>

<?php if ($error_msg): ?>
<div class="alert alert-danger mb-4"><?= $error_msg ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0">Submit Naskah Baru</h5>
            <a href="dashboard.php" class="btn btn-secondary btn-sm">Kembali</a>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-bold">Judul Naskah <span class="text-danger">*</span></label>
                    <input type="text" name="judul" class="form-control"
                        value="<?= htmlspecialchars($_POST['judul'] ?? '') ?>" placeholder="Masukkan judul naskah"
                        required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Topik</label>
                    <input type="text" name="topik" class="form-control"
                        value="<?= htmlspecialchars($_POST['topik'] ?? '') ?>"
                        placeholder="Contoh: Teknologi, Pendidikan, Kesehatan">
                </div>

                <div class="col-12">
                    <label class="form-label fw-bold">Abstrak <span class="text-danger">*</span></label>
                    <textarea name="abstrak" class="form-control" rows="5" required
                        placeholder="Tuliskan abstrak naskah Anda (minimal 150 kata)..."><?= htmlspecialchars($_POST['abstrak'] ?? '') ?></textarea>
                    <small class="text-muted">Abstrak harus jelas dan menggambarkan isi naskah</small>
                </div>

                <div class="col-12">
                    <label class="form-label fw-bold">Upload File PDF <span class="text-danger">*</span></label>
                    <div class="border border-dashed rounded p-4 text-center" style="border: 2px dashed #dee2e6;">
                        <i class="bi bi-cloud-upload display-4 text-primary"></i>
                        <h6 class="mt-3">Pilih File PDF</h6>
                        <input type="file" name="file_naskah" class="form-control d-inline-block w-auto"
                            accept=".pdf,application/pdf" required>
                        <small class="text-muted d-block mt-2">
                            Format: PDF | Maksimal: 5MB
                        </small>
                    </div>
                </div>

                <div class="col-12 mt-4">
                    <div class="alert alert-info small">
                        <i class="bi bi-info-circle"></i>
                        <strong>Petunjuk:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Pastikan naskah sesuai dengan template jurnal</li>
                            <li>File PDF harus berisi naskah lengkap</li>
                            <li>Naskah akan direview oleh reviewer kami</li>
                            <li>Hasil review akan dikirim via email</li>
                        </ul>
                    </div>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-lg px-5">
                        <i class="bi bi-upload"></i> Submit Naskah
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>