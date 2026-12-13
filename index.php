<?php
session_start();
require_once 'bioskop.php';

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function rupiah(int $n): string { return 'Rp ' . number_format($n, 0, ',', '.'); }

$bioskop = new Bioskop();
$errors  = [];
$flash   = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$data = $_POST;

// ===== PROSES FORM (Create, Update, Delete) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    switch ($aksi) {
        case 'tambah':
        case 'ubah':
            $errors = $bioskop->validasi($_POST);
            if (count($errors) === 0) {
                if ($aksi === 'tambah') {
                    $bioskop->tambah($_POST);
                    $_SESSION['flash'] = 'Tiket berhasil dipesan.';
                } else {
                    $bioskop->ubah($_POST['kode'], $_POST);
                    $_SESSION['flash'] = 'Tiket berhasil diubah.';
                }
                header('Location: index.php');
                exit;
            }
            break;
        case 'hapus':
            $bioskop->hapus($_POST['kode'] ?? '');
            $_SESSION['flash'] = 'Tiket berhasil dibatalkan.';
            header('Location: index.php');
            exit;
    }
} elseif (isset($_GET['edit'])) {
    $data = $bioskop->cari($_GET['edit']) ?? [];   // isi form untuk mode edit
}
$mode    = empty($data['kode']) ? 'tambah' : 'ubah';
$riwayat = $bioskop->semua();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layar Jambi - Tiket Bioskop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark mb-4" style="background:#1b1f3b">
    <div class="container"><span class="navbar-brand fw-bold">Layar Jambi</span><small class="text-white-50">Sistem Tiket Bioskop</small></div>
</nav>
<main class="container pb-5">
    <?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <!-- FORM INPUT (Create / Update) -->
    <form method="post" class="card card-body mb-4">
        <h2 class="h5 mb-3"><?= $mode === 'ubah' ? 'Ubah tiket ' . e($data['kode']) : 'Pesan tiket baru' ?></h2>
        <input type="hidden" name="aksi" value="<?= $mode ?>">
        <?php if ($mode === 'ubah'): ?><input type="hidden" name="kode" value="<?= e($data['kode']) ?>"><?php endif; ?>
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Nama pemesan</label>
                <input type="text" name="nama" class="form-control" value="<?= e($data['nama'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label">Film</label>
                <select name="film" class="form-select">
                    <?php foreach ($bioskop->getDaftarFilm() as $judul => $harga): ?>
                        <option value="<?= e($judul) ?>" <?= ($data['film'] ?? '') === $judul ? 'selected' : '' ?>><?= e($judul) ?> (<?= rupiah($harga) ?>)</option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md-4"><label class="form-label">Studio</label>
                <select name="studio" class="form-select">
                    <?php foreach (['Regular', 'Premium', 'IMAX'] as $s): ?>
                        <option <?= ($data['studio'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md-4"><label class="form-label">Tanggal tayang</label>
                <input type="date" name="tanggal" class="form-control" value="<?= e($data['tanggal'] ?? date('Y-m-d')) ?>"></div>
            <div class="col-md-4"><label class="form-label">Jumlah tiket</label>
                <input type="number" name="jumlah" class="form-control" min="1" max="10" value="<?= e((string) ($data['jumlah'] ?? 1)) ?>"></div>
            <div class="col-md-4 d-flex align-items-end gap-2">
                <button class="btn btn-danger"><?= $mode === 'ubah' ? 'Simpan perubahan' : 'Pesan tiket' ?></button>
                <?php if ($mode === 'ubah'): ?><a href="index.php" class="btn btn-outline-secondary">Batal</a><?php endif; ?>
            </div>
        </div>
        <small class="text-muted mt-3">Premium +Rp 15.000, IMAX +Rp 30.000, akhir pekan +Rp 10.000. Diskon grup 10% (3-4 tiket), 15% (5+ tiket).</small>
    </form>

    <!-- DAFTAR TIKET (Read + tombol Edit/Hapus) -->
    <div class="card card-body">
        <h2 class="h5 mb-3">Daftar pemesanan</h2>
        <?php if (count($riwayat) === 0): ?>
            <p class="text-muted mb-0">Belum ada pesanan.</p>
        <?php else: ?>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th>No</th><th>Kode</th><th>Pemesan</th><th>Film</th><th>Studio</th><th>Tanggal</th><th>Jml</th><th>Diskon</th><th class="text-end">Total</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($riwayat as $i => $t): ?>
                <tr>
                    <td><?= $i + 1 ?></td><td><?= e($t['kode']) ?></td><td><?= e($t['nama']) ?></td><td><?= e($t['film']) ?></td>
                    <td><?= e($t['studio']) ?></td><td><?= e($t['tanggal']) ?></td><td><?= $t['jumlah'] ?></td><td><?= $t['diskon'] ?>%</td>
                    <td class="text-end"><?= rupiah($t['total']) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="?edit=<?= e($t['kode']) ?>" class="btn btn-sm btn-outline-primary">Ubah</a>
                        <form method="post" class="d-inline" onsubmit="return confirm('Batalkan tiket ini?')">
                            <input type="hidden" name="aksi" value="hapus"><input type="hidden" name="kode" value="<?= e($t['kode']) ?>">
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="8" class="text-end">Total pendapatan</th><th class="text-end"><?= rupiah($bioskop->totalPendapatan()) ?></th><th></th></tr></tfoot>
        </table></div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
