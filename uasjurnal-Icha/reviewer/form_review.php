<?php
session_start();
require_once __DIR__ . '/../config/db.php';

//  Cek apakah user adalah reviewer
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'reviewer') {
    header('Location: ../auth/login.php');
    exit;
}

// Ambil ID reviewer
$stmt = $pdo->prepare("SELECT id FROM reviewer WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$reviewer = $stmt->fetch();

if (!$reviewer) {
    die("Akun Anda belum terdaftar sebagai reviewer.");
}
$reviewer_id = $reviewer['id'];
$naskah_id = $_GET['naskah_id'] ?? null;
$success_msg = '';
$error_msg = '';

//  LOAD DATA DULU (sebelum POST handler!)
$naskah = null;
$existing_review = null;

if ($naskah_id) {
    // Load data naskah
    $stmt = $pdo->prepare("SELECT n.*, e.nama_edisi FROM naskah n LEFT JOIN edisi e ON n.edisi_id = e.id WHERE n.id = ?");
    $stmt->execute([$naskah_id]);
    $naskah = $stmt->fetch();
    
    if ($naskah && $naskah['reviewer_id'] == $reviewer_id) {
        // Load review yang sudah ada (jika ada)
        $stmt = $pdo->prepare("SELECT * FROM review WHERE naskah_id = ? AND reviewer_id = ?");
        $stmt->execute([$naskah_id, $reviewer_id]);
        $existing_review = $stmt->fetch();
    } else {
        $error_msg = 'Naskah tidak ditemukan atau bukan tugas Anda.';
        $naskah = null;
    }
}

// Cek apakah mode edit (dari parameter URL ?action=edit)
$edit_mode = isset($_GET['action']) && $_GET['action'] === 'edit';

// PROSES POST (setelah $existing_review tersedia)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['naskah_id'])) {
    $naskah_id = (int)$_POST['naskah_id'];
    $skor = (int)$_POST['skor'];
    $komentar = trim($_POST['komentar']);
    $rekomendasi = $_POST['rekomendasi'];
    
    // Validasi naskah
    $check = $pdo->prepare("SELECT reviewer_id FROM naskah WHERE id = ?");
    $check->execute([$naskah_id]);
    $naskah_data = $check->fetch();
    
    if ($naskah_data && $naskah_data['reviewer_id'] == $reviewer_id) {
        try {
            if ($existing_review) {
                //  UPDATE review yang sudah ada
                $pdo->prepare("
                    UPDATE review 
                    SET skor = ?, komentar = ?, rekomendasi = ?, reviewed_at = NOW()
                    WHERE naskah_id = ? AND reviewer_id = ?
                ")->execute([$skor, $komentar, $rekomendasi, $naskah_id, $reviewer_id]);
                
                $success_msg = '✅ Review berhasil **diperbarui**!';
            } else {
                // INSERT review baru
                $pdo->prepare("
                    INSERT INTO review (naskah_id, reviewer_id, skor, komentar, rekomendasi, reviewed_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ")->execute([$naskah_id, $reviewer_id, $skor, $komentar, $rekomendasi]);
                
                $success_msg = '✅ Review berhasil dikirim!';
            }
            
            // Update status naskah
            $new_status = match($rekomendasi) {
                'accept' => 'accepted',
                'reject' => 'rejected',
                'revise' => 'reviewing',
                default => 'reviewing'
            };
            $pdo->prepare("UPDATE naskah SET status = ? WHERE id = ?")->execute([$new_status, $naskah_id]);
            
            // Reload data agar form langsung update
            $stmt = $pdo->prepare("SELECT * FROM review WHERE naskah_id = ? AND reviewer_id = ?");
            $stmt->execute([$naskah_id, $reviewer_id]);
            $existing_review = $stmt->fetch();
            
            // Kembali ke view mode setelah submit
            header("Location: form_review.php?naskah_id=$naskah_id");
            exit;
            
        } catch (PDOException $e) {
            $error_msg = '❌ Gagal: ' . $e->getMessage();
        }
    }
}

$page_title = 'Form Review';
$active = 'review';
require_once __DIR__ . '/../templates/header.php';
?>

<?php if ($success_msg): ?>
<div class="alert alert-success mb-4"><?= $success_msg ?></div>
<?php endif; ?>

<?php if ($error_msg): ?>
<div class="alert alert-danger mb-4"><?= $error_msg ?></div>
<?php endif; ?>

<?php if ($naskah): ?>
<div class="row g-4">
    <!-- Kolom Kiri: Detail Naskah -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm" style="border-radius: 20px;">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">📄 Detail Naskah</h6>

                <div class="mb-3">
                    <label class="text-muted small">Judul</label>
                    <p class="fw-bold"><?= htmlspecialchars($naskah['judul']) ?></p>
                </div>
                <div class="mb-3">
                    <label class="text-muted small">Penulis</label>
                    <p><?= htmlspecialchars($naskah['penulis']) ?></p>
                </div>
                <div class="mb-3">
                    <label class="text-muted small">Topik</label>
                    <p><?= htmlspecialchars($naskah['topik'] ?? '-') ?></p>
                </div>
                <div class="mb-3">
                    <label class="text-muted small">Status</label>
                    <p>
                        <span
                            class="badge rounded-pill bg-<?= $naskah['status']=='accepted'?'success':($naskah['status']=='rejected'?'danger':'warning') ?> px-3 py-2">
                            <?= ucfirst($naskah['status']) ?>
                        </span>
                    </p>
                </div>
                <div class="mb-3">
                    <label class="text-muted small">Edisi</label>
                    <p><?= htmlspecialchars($naskah['nama_edisi'] ?? '-') ?></p>
                </div>

                <hr>

                <div class="mb-3">
                    <label class="text-muted small">File Naskah</label><br>
                    <?php if (!empty($naskah['file_path'])): ?>
                    <a href="../<?= htmlspecialchars($naskah['file_path']) ?>" target="_blank"
                        class="btn btn-outline-danger btn-sm mt-1">
                        <i class="bi bi-file-pdf"></i> Buka/Download PDF
                    </a>
                    <?php else: ?>
                    <span class="badge bg-light text-dark border mt-1">PDF belum diupload</span>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="text-muted small">Abstrak</label>
                    <div class="bg-light p-3 rounded" style="max-height: 300px; overflow-y: auto;">
                        <p class="mb-0 small"><?= nl2br(htmlspecialchars($naskah['abstrak'] ?? 'Tidak ada abstrak.')) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Form/View Review -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm" style="border-radius: 20px;">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">
                    <?= $existing_review && !$edit_mode ? ' Hasil Review Anda' : ' Form Review' ?>
                </h6>

                <?php if ($existing_review && !$edit_mode): ?>
                <!--Tampilkan hasil review yang sudah ada -->
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Ini adalah review yang sudah Anda kirim sebelumnya.
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Skor Penilaian</label>
                    <div class="h2 text-primary"><?= $existing_review['skor'] ?> / 10</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Rekomendasi</label>
                    <p>
                        <span
                            class="badge rounded-pill bg-<?= $existing_review['rekomendasi']=='accept'?'success':($existing_review['rekomendasi']=='reject'?'danger':'warning') ?> px-3 py-2">
                            <?= ucfirst($existing_review['rekomendasi']) ?>
                        </span>
                    </p>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Komentar untuk Penulis</label>
                    <div class="bg-light p-3 rounded">
                        <?= nl2br(htmlspecialchars($existing_review['komentar'])) ?>
                    </div>
                </div>

                <div class="text-muted small">
                    <i class="bi bi-clock"></i> Direview pada:
                    <?= date('d M Y H:i', strtotime($existing_review['reviewed_at'])) ?>
                </div>

                <div class="mt-4">
                    <a href="form_review.php?naskah_id=<?= $naskah_id ?>&action=edit" class="btn btn-primary">
                        <i class="bi bi-pencil"></i> Edit Review
                    </a>
                </div>

                <?php else: ?>
                <!-- EDIT MODE / FORM BARU -->
                <form method="POST">
                    <input type="hidden" name="naskah_id" value="<?= $naskah_id ?>">

                    <div class="mb-4">
                        <label class="form-label fw-bold">Skor Penilaian (1-10) <span
                                class="text-danger">*</span></label>
                        <div class="row">
                            <div class="col-md-6">
                                <input type="number" name="skor" class="form-control form-control-lg" min="1" max="10"
                                    required placeholder="Contoh: 8"
                                    value="<?= htmlspecialchars($existing_review['skor'] ?? '') ?>">
                                <small class="text-muted">1 = Sangat Buruk, 10 = Sangat Baik</small>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Rekomendasi <span class="text-danger">*</span></label>
                        <select name="rekomendasi" class="form-select form-select-lg" required>
                            <option value="">-- Pilih Rekomendasi --</option>
                            <option value="accept"
                                <?= ($existing_review['rekomendasi'] ?? '') == 'accept' ? 'selected' : '' ?>>✅ Accept
                                (Terima)</option>
                            <option value="revise"
                                <?= ($existing_review['rekomendasi'] ?? '') == 'revise' ? 'selected' : '' ?>>🔄 Revise
                                (Revisi)</option>
                            <option value="reject"
                                <?= ($existing_review['rekomendasi'] ?? '') == 'reject' ? 'selected' : '' ?>>❌ Reject
                                (Tolak)</option>
                        </select>
                        <small class="text-muted d-block mt-1">
                            <strong>Accept:</strong> Naskah layak terbit<br>
                            <strong>Revise:</strong> Perlu perbaikan<br>
                            <strong>Reject:</strong> Naskah tidak layak terbit
                        </small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Komentar untuk Penulis <span
                                class="text-danger">*</span></label>
                        <textarea name="komentar" class="form-control" rows="6" required
                            placeholder="Berikan masukan konstruktif untuk penulis..."><?= htmlspecialchars($existing_review['komentar'] ?? '') ?></textarea>
                        <small class="text-muted">Komentar akan dikirim ke penulis sebagai feedback</small>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-send"></i> <?= $existing_review ? 'Perbarui Review' : 'Kirim Review' ?>
                        </button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
                        </a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-body p-5 text-center text-muted">
        <i class="bi bi-file-earmark-text display-1"></i>
        <h5 class="mt-3">Pilih Naskah untuk Direview</h5>
        <p>Silakan pilih naskah dari dashboard Anda.</p>
        <a href="dashboard.php" class="btn btn-primary mt-3">
            <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>