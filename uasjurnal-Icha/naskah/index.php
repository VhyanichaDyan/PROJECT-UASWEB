<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Cek admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$action = $_GET['action'] ?? 'list';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul   = trim($_POST['judul']);
    $penulis = trim($_POST['penulis']);
    $abstrak = trim($_POST['abstrak']);
    $topik   = trim($_POST['topik']);
    $status  = $_POST['status'];
    $eid     = !empty($_POST['edisi_id']) ? (int)$_POST['edisi_id'] : null;
    $rid     = !empty($_POST['reviewer_id']) ? (int)$_POST['reviewer_id'] : null;

    if ($action === 'create') {
        $pdo->prepare("INSERT INTO naskah (judul, penulis, abstrak, topik, status, edisi_id, reviewer_id) VALUES (?,?,?,?,?,?,?)")
            ->execute([$judul, $penulis, $abstrak, $topik, $status, $eid, $rid]);
        header("Location: index.php");
        exit;
    }
    
    if ($action === 'edit' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $pdo->prepare("UPDATE naskah SET judul=?, penulis=?, abstrak=?, topik=?, status=?, edisi_id=?, reviewer_id=? WHERE id=?")
            ->execute([$judul, $penulis, $abstrak, $topik, $status, $eid, $rid, $id]);
        header("Location: index.php");
        exit;
    }
}

// Handle Delete
if ($action === 'delete' && isset($_GET['id'])) {
    $pdo->prepare("DELETE FROM naskah WHERE id=?")->execute([$_GET['id']]);
    header("Location: index.php");
    exit;
}

// Load Data
$edisi_list    = $pdo->query("SELECT id, nama_edisi FROM edisi ORDER BY tahun DESC")->fetchAll();
$reviewer_list = $pdo->query("SELECT r.id, u.nama FROM reviewer r JOIN users u ON r.user_id = u.id WHERE r.status='active' ORDER BY u.nama")->fetchAll();

$naskah = [];
$edit   = null;

if ($action === 'list') {
    $naskah = $pdo->query("
        SELECT n.*, e.nama_edisi, u.nama as rev_nama,
               rev.skor, rev.komentar, rev.rekomendasi, rev.reviewed_at
        FROM naskah n 
        LEFT JOIN edisi e ON n.edisi_id = e.id 
        LEFT JOIN reviewer r ON n.reviewer_id = r.id 
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN review rev ON n.id = rev.naskah_id AND rev.reviewer_id = r.id
        ORDER BY n.created_at DESC
    ")->fetchAll();
} elseif ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM naskah WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit = $stmt->fetch();
}

$page_title = 'Naskah';
$active = 'naskah';
require_once __DIR__ . '/../templates/header.php';
?>

<!-- TAMPILAN LIST -->
<?php if ($action === 'list'): ?>
<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0"> Daftar Naskah</h5>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>Judul</th>
                        <th>Penulis</th>
                        <th>Topik</th>
                        <th>Status</th>
                        <th>Edisi</th>
                        <th>Reviewer</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($naskah as $n): ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($n['judul']) ?></td>
                        <td><?= htmlspecialchars($n['penulis']) ?></td>
                        <td><?= htmlspecialchars($n['topik'] ?? '-') ?></td>
                        <td>
                            <span class="badge rounded-pill bg-<?= match($n['status']){
                                'accepted'=>'success',
                                'rejected'=>'danger',
                                'reviewing'=>'warning',
                                'submitted'=>'info',
                                default=>'secondary'
                            } ?> px-3 py-2"><?= ucfirst($n['status']) ?></span>
                        </td>
                        <td><?= htmlspecialchars($n['nama_edisi'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($n['rev_nama'] ?? '-') ?></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-info me-1" data-bs-toggle="modal"
                                data-bs-target="#detailModal" 
                                data-judul="<?= htmlspecialchars($n['judul']) ?>"
                                data-penulis="<?= htmlspecialchars($n['penulis']) ?>"
                                data-topik="<?= htmlspecialchars($n['topik'] ?? '-') ?>"
                                data-status="<?= ucfirst($n['status']) ?>"
                                data-edisi="<?= htmlspecialchars($n['nama_edisi'] ?? '-') ?>"
                                data-reviewer="<?= htmlspecialchars($n['rev_nama'] ?? '-') ?>"
                                data-abstrak="<?= htmlspecialchars($n['abstrak'] ?? 'Tidak ada abstrak.') ?>"
                                data-tanggal="<?= date('d M Y', strtotime($n['created_at'])) ?>"
                                data-file-path="<?= htmlspecialchars($n['file_path'] ?? '') ?>"
                                data-skor="<?= $n['skor'] ?? '' ?>"
                                data-komentar="<?= htmlspecialchars($n['komentar'] ?? '') ?>"
                                data-rekomendasi="<?= $n['rekomendasi'] ?? '' ?>"
                                data-reviewed_at="<?= $n['reviewed_at'] ? date('d M Y H:i', strtotime($n['reviewed_at'])) : '' ?>">
                                <i class="bi bi-eye"></i>
                            </button>
                            <a href="?action=edit&id=<?= $n['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="?action=delete&id=<?= $n['id'] ?>" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Hapus naskah?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL DETAIL -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-file-text"></i> Detail Naskah</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Info Utama -->
                <div class="row mb-3">
                    <div class="col-md-8">
                        <h4 class="fw-bold text-primary" id="modalJudul">Judul Naskah</h4>
                        <p class="text-muted mb-1"><i class="bi bi-person"></i> Penulis: <span id="modalPenulis" class="fw-semibold"></span></p>
                        <p class="text-muted mb-1"><i class="bi bi-tag"></i> Topik: <span id="modalTopik"></span></p>
                    </div>
                    <div class="col-md-4 text-end">
                        <span class="badge bg-info text-dark p-2" id="modalStatus">Status</span>
                        <div class="mt-2 small text-muted">Diajukan: <span id="modalTanggal"></span></div>
                    </div>
                </div>
                <hr>

                <!-- Metadata -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Edisi Jurnal:</strong> <span id="modalEdisi" class="text-muted"></span>
                    </div>
                    <div class="col-md-6">
                        <strong>Reviewer:</strong> <span id="modalReviewer" class="text-muted"></span>
                    </div>
                </div>

                <!-- SECTION FILE PDF -->
                <div id="pdfSection" class="mb-3 d-none">
                    <div class="alert alert-light border d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-file-earmark-pdf text-danger fs-2 me-3"></i>
                            <div>
                                <strong class="d-block">File Naskah PDF</strong>
                                <small class="text-muted">Baca file naskah untuk memeriksa kualitas.</small>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="#" id="btnViewPDF" target="_blank" class="btn btn-danger btn-sm">
                                <i class="bi bi-eye-fill"></i> Lihat PDF
                            </a>
                            <a href="#" id="btnDownloadPDF" download class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-download"></i> Download
                            </a>
                        </div>
                    </div>
                </div>

                <!--  HASIL REVIEW -->
                <div id="reviewSection" class="mb-3 d-none">
                    <div class="p-3 bg-light rounded border-start border-4 border-primary">
                        <h6 class="fw-bold text-primary mb-3">
                            <i class="bi bi-clipboard-check"></i> Hasil Review
                        </h6>
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <div class="text-center p-3 bg-white rounded shadow-sm">
                                    <small class="text-muted d-block">Skor Penilaian</small>
                                    <h3 class="fw-bold text-primary mb-0" id="modalSkor"></h3>
                                    <small class="text-muted">/ 10</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center p-3 bg-white rounded shadow-sm">
                                    <small class="text-muted d-block">Rekomendasi</small>
                                    <div id="modalRekomendasi" class="mt-2"></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center p-3 bg-white rounded shadow-sm">
                                    <small class="text-muted d-block">Tanggal Review</small>
                                    <div class="fw-semibold mt-2" id="modalReviewedAt"></div>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <small class="text-muted fw-semibold"><i class="bi bi-chat-left-text"></i> Komentar untuk Penulis:</small>
                        <p class="mb-0 mt-2 p-3 bg-white border rounded" style="line-height: 1.6;" id="modalKomentar"></p>
                    </div>
                </div>

                <!--  ABSTRAK -->
                <div class="card bg-light border-0">
                    <div class="card-body">
                        <h6 class="fw-bold text-secondary mb-2"><i class="bi bi-card-text"></i> Abstrak:</h6>
                        <p class="text-justify" style="line-height: 1.6; color: #444;" id="modalAbstrak"></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Script Modal -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    var detailModal = document.getElementById('detailModal');
    detailModal.addEventListener('show.bs.modal', function(event) {
        var button = event.relatedTarget;

        // Data dasar
        document.getElementById('modalJudul').textContent = button.getAttribute('data-judul');
        document.getElementById('modalPenulis').textContent = button.getAttribute('data-penulis');
        document.getElementById('modalTopik').textContent = button.getAttribute('data-topik');
        document.getElementById('modalStatus').textContent = button.getAttribute('data-status');
        document.getElementById('modalEdisi').textContent = button.getAttribute('data-edisi');
        document.getElementById('modalReviewer').textContent = button.getAttribute('data-reviewer');
        document.getElementById('modalAbstrak').textContent = button.getAttribute('data-abstrak');
        document.getElementById('modalTanggal').textContent = button.getAttribute('data-tanggal');

        // Handle PDF Section
        var filePath = button.getAttribute('data-file-path');
        var pdfSection = document.getElementById('pdfSection');
        if (filePath) {
            pdfSection.classList.remove('d-none');
            document.getElementById('btnViewPDF').href = '../' + filePath;
            document.getElementById('btnDownloadPDF').href = '../' + filePath;
        } else {
            pdfSection.classList.add('d-none');
        }

        // Data Review
        var skor = button.getAttribute('data-skor');
        var komentar = button.getAttribute('data-komentar');
        var rekomendasi = button.getAttribute('data-rekomendasi');
        var reviewedAt = button.getAttribute('data-reviewed_at');
        var reviewSection = document.getElementById('reviewSection');

        if (skor && rekomendasi) {
            reviewSection.classList.remove('d-none');
            document.getElementById('modalSkor').textContent = skor;
            document.getElementById('modalKomentar').textContent = komentar;
            document.getElementById('modalReviewedAt').textContent = reviewedAt;

            var rekBadge = document.getElementById('modalRekomendasi');
            if (rekomendasi === 'accept') {
                rekBadge.innerHTML = '<span class="badge bg-success px-3 py-2"> Accept</span>';
            } else if (rekomendasi === 'reject') {
                rekBadge.innerHTML = '<span class="badge bg-danger px-3 py-2"> Reject</span>';
            } else if (rekomendasi === 'revise') {
                rekBadge.innerHTML = '<span class="badge bg-warning text-dark px-3 py-2">Revise</span>';
            }
        } else {
            reviewSection.classList.add('d-none');
        }
    });
});
</script>

<!-- FORM CREATE/EDIT -->
<?php else: ?>
<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0"><?= $action === 'create' ? '➕ Tambah' : '✏️ Edit' ?> Naskah</h5>
            <a href="index.php" class="btn btn-secondary btn-sm">Batal</a>
        </div>

        <form method="POST" class="row g-3">
            <?php if ($action === 'edit'): ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars($edit['id']) ?>">
            <?php endif; ?>

            <div class="col-md-6">
                <label class="form-label fw-bold">Judul Naskah</label>
                <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($edit['judul'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Penulis</label>
                <input type="text" name="penulis" class="form-control" value="<?= htmlspecialchars($edit['penulis'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Topik</label>
                <input type="text" name="topik" class="form-control" value="<?= htmlspecialchars($edit['topik'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Status</label>
                <select name="status" class="form-select">
                    <?php foreach(['draft','submitted','reviewing','accepted','rejected'] as $s): ?>
                    <option value="<?= $s ?>" <?= ($edit['status'] ?? 'draft') == $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Edisi</label>
                <select name="edisi_id" class="form-select">
                    <option value="">Pilih Edisi</option>
                    <?php foreach($edisi_list as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= ($edit['edisi_id'] ?? '') == $e['id'] ? 'selected' : '' ?>><?= htmlspecialchars($e['nama_edisi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Reviewer</label>
                <select name="reviewer_id" class="form-select">
                    <option value="">Pilih Reviewer</option>
                    <?php foreach($reviewer_list as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= ($edit['reviewer_id'] ?? '') == $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-bold">Abstrak</label>
                <textarea name="abstrak" class="form-control" rows="4"><?= htmlspecialchars($edit['abstrak'] ?? '') ?></textarea>
            </div>
            <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save"></i> Simpan Data
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>