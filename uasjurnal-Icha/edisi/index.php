<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Cek admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$action = $_GET['action'] ?? 'list';

// Handle post Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vol  = trim($_POST['volume']);
    $no   = !empty($_POST['nomor']) ? (int)$_POST['nomor'] : null;
    $thn  = !empty($_POST['tahun']) ? (int)$_POST['tahun'] : date('Y');
    $tgl  = !empty($_POST['tanggal_terbit']) ? $_POST['tanggal_terbit'] : null;
    $st   = $_POST['status'];
    
    // otomatis ke generate nama edisi dari Volume, Nomor, dan Tahun
    $nama = "Vol. " . ($vol ?: '?') . " No. " . ($no ?: '?') . " (" . $thn . ")";

    if ($action === 'create') {
        $pdo->prepare("INSERT INTO edisi (nama_edisi, volume, nomor, tahun, tanggal_terbit, status) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$nama, $vol, $no, $thn, $tgl, $st]);
        header("Location: index.php");
        exit;
    }
    
    if ($action === 'edit' && isset($_POST['id'])) {
        $pdo->prepare("UPDATE edisi SET nama_edisi=?, volume=?, nomor=?, tahun=?, tanggal_terbit=?, status=? WHERE id=?")
            ->execute([$nama, $vol, $no, $thn, $tgl, $st, $_POST['id']]);
        header("Location: index.php");
        exit;
    }
}

//  Delete
if ($action === 'delete' && isset($_GET['id'])) {
    $pdo->prepare("DELETE FROM edisi WHERE id=?")->execute([$_GET['id']]);
    header("Location: index.php");
    exit;
}

// Load Data
$edisi_list = [];
$edit       = null;

if ($action === 'list') {
    $edisi_list = $pdo->query("SELECT * FROM edisi ORDER BY tahun DESC, volume DESC")->fetchAll();
} elseif ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM edisi WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit = $stmt->fetch();
}

$page_title = 'Edisi';
$active = 'edisi';
require_once __DIR__ . '/../templates/header.php';
?>

<?php if ($action === 'list'): ?>
<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0">Daftar Edisi</h5>
            <a href="?action=create" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> Tambah Edisi
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>Nama Edisi</th>
                        <th>Volume</th>
                        <th>Nomor</th>
                        <th>Tahun</th>
                        <th>Tanggal Terbit</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($edisi_list as $e): ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($e['nama_edisi']) ?></td>
                        <td><?= htmlspecialchars($e['volume'] ?: '-') ?></td>
                        <td><?= htmlspecialchars($e['nomor'] ?: '-') ?></td>
                        <td><?= htmlspecialchars($e['tahun']) ?></td>
                        <td><?= $e['tanggal_terbit'] ? date('d M Y', strtotime($e['tanggal_terbit'])) : '-' ?></td>
                        <td>
                            <span class="badge rounded-pill bg-<?= match($e['status']){
                                'published'=>'success',
                                'closed'=>'danger',
                                default=>'warning'
                            } ?> px-3 py-2"><?= ucfirst($e['status']) ?></span>
                        </td>
                        <td class="text-end">
                            <a href="?action=edit&id=<?= $e['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i
                                    class="bi bi-pencil"></i></a>
                            <a href="?action=delete&id=<?= $e['id'] ?>" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Hapus edisi?')"><i class="bi bi-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0"><?= $action === 'create' ? 'Tambah' : ' Edit' ?> Edisi</h5>
            <a href="index.php" class="btn btn-secondary btn-sm">Batal</a>
        </div>

        <form method="POST" class="row g-3">
            <?php if ($action === 'edit'): ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars($edit['id']) ?>">
            <?php endif; ?>

            <!-- Preview buat nm edisi -->
            <div class="col-md-12">
                <div class="alert alert-info d-flex align-items-center">
                    <i class="bi bi-info-circle me-2"></i>
                    <div>
                        <strong>Preview Nama Edisi:</strong>
                        <div class="fw-bold mt-1" id="previewNamaEdisi">
                            Vol. <?= htmlspecialchars($edit['volume'] ?? '?') ?>
                            No. <?= htmlspecialchars($edit['nomor'] ?? '?') ?>
                            (<?= htmlspecialchars($edit['tahun'] ?? date('Y')) ?>)
                        </div>
                    </div>
                </div>
                <!-- Hidden input buat mnyimpan nama edisi -->
                <input type="hidden" name="nama_edisi" id="namaEdisi"
                    value="<?= htmlspecialchars($edit['nama_edisi'] ?? '') ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label fw-bold">Volume <span class="text-danger">*</span></label>
                <input type="text" name="volume" class="form-control"
                    value="<?= htmlspecialchars($edit['volume'] ?? '') ?>" placeholder="Contoh: 1" required>
                <small class="text-muted">Angka volume</small>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Nomor <span class="text-danger">*</span></label>
                <input type="text" name="nomor" class="form-control"
                    value="<?= htmlspecialchars($edit['nomor'] ?? '') ?>" placeholder="Contoh: 1" required>
                <small class="text-muted">Nomor edisi</small>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Tahun <span class="text-danger">*</span></label>
                <input type="text" name="tahun" class="form-control"
                    value="<?= htmlspecialchars($edit['tahun'] ?? date('Y')) ?>" placeholder="<?= date('Y') ?>"
                    required>
                <small class="text-muted">Tahun terbit</small>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">Status</label>
                <select name="status" class="form-select">
                    <option value="upcoming" <?= ($edit['status'] ?? 'upcoming') == 'upcoming' ? 'selected' : '' ?>>
                        Upcoming</option>
                    <option value="published" <?= ($edit['status'] ?? '') == 'published' ? 'selected' : '' ?>>Published
                    </option>
                    <option value="closed" <?= ($edit['status'] ?? '') == 'closed' ? 'selected' : '' ?>>Closed</option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-bold">Tanggal Terbit</label>
                <input type="date" name="tanggal_terbit" class="form-control"
                    value="<?= htmlspecialchars($edit['tanggal_terbit'] ?? '') ?>">
                <small class="text-muted">Kosongkan jika belum ada jadwal</small>
            </div>

            <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save"></i> Simpan Data
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Js untuk otomatis generate edisi -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const volumeInput = document.querySelector('input[name="volume"]');
    const nomorInput = document.querySelector('input[name="nomor"]');
    const tahunInput = document.querySelector('input[name="tahun"]');
    const namaEdisiInput = document.getElementById('namaEdisi');
    const previewElement = document.getElementById('previewNamaEdisi');

    function updateNamaEdisi() {
        const vol = volumeInput.value || '?';
        const no = nomorInput.value || '?';
        const thn = tahunInput.value || new Date().getFullYear();

        const namaEdisi = `Vol. ${vol} No. ${no} (${thn})`;

        if (namaEdisiInput) namaEdisiInput.value = namaEdisi;
        if (previewElement) previewElement.textContent = namaEdisi;
    }

    // Event listener untuk setiap perubahan
    volumeInput?.addEventListener('input', updateNamaEdisi);
    nomorInput?.addEventListener('input', updateNamaEdisi);
    tahunInput?.addEventListener('input', updateNamaEdisi);

    // Jalankan sekali saat halaman load
    updateNamaEdisi();
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>