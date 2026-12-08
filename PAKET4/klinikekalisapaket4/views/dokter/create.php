<?php
$judul = 'Tambah Data Dokter';
$zona = 'user';

require_once __DIR__ . '/../component/header.php';

$flash = getFlash();
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
?>
<style>
body{background:#f4f6f9}
.dashboard-layout{display:flex;min-height:100vh;width:100%}
.dashboard-main{flex:1;min-width:0;display:flex;flex-direction:column}
.dashboard-content{flex:1;min-width:0;padding:25px;width:100%}
.page-heading{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;margin-bottom:22px}
.page-heading h4{font-weight:700;color:#333;margin-bottom:5px}
.page-heading p{color:#888;font-size:13px;margin-bottom:0}
.data-card{border:none;border-radius:12px;box-shadow:0 3px 12px rgba(0,0,0,.05);max-width:100%;margin-bottom:22px}
.data-card .card-header{background:white;border-bottom:1px solid #eee;padding:17px 20px}
.data-card .card-header h6{font-weight:700;margin:0;color:#333}
.data-card .card-body{padding:22px}
.data-card .card-footer{background:white;border-top:1px solid #eee;padding:15px 20px}
.form-label{color:#444;font-weight:600;font-size:13px}
.form-control{font-size:13px}
</style>
<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../component/user/sidebar.php'; ?>
    <div class="dashboard-main">
        <?php require_once __DIR__ . '/../component/user/navbar.php'; ?>
        <div class="dashboard-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show small">
                    <i class="bi bi-info-circle me-1"></i>
                    <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="page-heading">
                <div>
                    <h4>
                        <i class="bi bi-person-plus text-primary me-2"></i>
                        Tambah Data Dokter
                    </h4>
                    <p>Tambahkan data dokter baru untuk KlinikAhmadi.</p>
                </div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb small mb-0">
                        <li class="breadcrumb-item">
                            <a href="index.php?module=dashboard&action=index">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="index.php?module=dokter&action=index">Data Dokter</a>
                        </li>
                        <li class="breadcrumb-item active">Tambah Dokter</li>
                    </ol>
                </nav>
            </div>

            <div class="card data-card">
                <div class="card-header">
                    <h6>
                        <i class="bi bi-person-badge text-primary me-2"></i>
                        Form Tambah Dokter
                    </h6>
                </div>
                <form action="index.php?module=dokter&action=store" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="namadokter" class="form-label">
                                    Nama Dokter <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    name="namadokter"
                                    id="namadokter"
                                    class="form-control"
                                    placeholder="Contoh: dr. Ahmad Fauzi"
                                    value="<?= htmlspecialchars($old['namadokter'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </div>
                            <div class="col-md-6">
                                <label for="spesialis" class="form-label">
                                    Spesialis <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    name="spesialis"
                                    id="spesialis"
                                    class="form-control"
                                    placeholder="Contoh: Dokter Umum / Anak / Penyakit Dalam"
                                    value="<?= htmlspecialchars($old['spesialis'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </div>
                            <div class="col-md-6">
                                <label for="no_hp" class="form-label">No. Telepon / HP</label>
                                <input
                                    type="text"
                                    name="no_hp"
                                    id="no_hp"
                                    class="form-control"
                                    placeholder="Contoh: 081234567890"
                                    value="<?= htmlspecialchars($old['no_hp'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                >
                            </div>
                            <div class="col-md-6">
                                <label for="foto" class="form-label">Foto Dokter</label>
                                <input
                                    type="file"
                                    name="foto"
                                    id="foto"
                                    class="form-control"
                                    accept="image/*"
                                >
                                <div class="form-text small">Format JPG, JPEG, atau PNG (opsional).</div>
                            </div>
                            <div class="col-12">
                                <label for="alamat" class="form-label">Alamat</label>
                                <textarea
                                    name="alamat"
                                    id="alamat"
                                    rows="3"
                                    class="form-control"
                                    placeholder="Alamat lengkap dokter (opsional)"
                                ><?= htmlspecialchars($old['alamat'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between">
                        <a href="index.php?module=dokter&action=index" class="btn btn-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i>
                            Kembali
                        </a>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-save me-1"></i>
                            Simpan Dokter
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php require_once __DIR__ . '/../component/user/footer.php'; ?>
    </div>
</div>