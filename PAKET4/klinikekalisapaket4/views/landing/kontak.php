<?php
$judul = $judul ?? 'Kontak - KlinikAhmadi';
$zona = 'public';

require_once __DIR__ . '/../component/header.php';
require_once __DIR__ . '/../component/landing/navbar.php';
?>
<style>
.page-hero{background:linear-gradient(120deg,#0d6efd,#084298);color:white;padding:35px;border-radius:12px;margin-bottom:30px}
.page-hero h1{font-size:27px;font-weight:700}
.page-hero p{font-size:13px;line-height:1.8;margin-bottom:0}
.info-card{border:0;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.07);height:100%}
.section-space{margin-bottom:35px}
</style>

<div class="container-fluid px-3 px-md-4 py-4">
    <!-- HERO SECTION -->
    <section class="page-hero">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <span class="badge bg-light text-primary mb-3">
                    <i class="bi bi-telephone"></i>
                    Hubungi KlinikAhmadi
                </span>
                <h1>Kontak Kami</h1>
                <p>
                    Silakan hubungi KlinikAhmadi untuk informasi layanan,
                    jadwal pemeriksaan dokter, maupun ketersediaan obat.
                </p>
            </div>
            <div class="col-lg-4 text-center mt-3 mt-lg-0">
                <i class="bi bi-headset" style="font-size: 90px; opacity: .9;"></i>
            </div>
        </div>
    </section>

    <!-- INFORMASI KONTAK -->
    <section class="section-space">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card info-card p-4">
                    <h5 class="fw-bold mb-2">
                        <i class="bi bi-geo-alt text-primary"></i> Alamat
                    </h5>
                    <p class="text-muted mb-0">
                        Informasi alamat klinik dapat disesuaikan di sini.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card info-card p-4">
                    <h5 class="fw-bold mb-2">
                        <i class="bi bi-telephone text-primary"></i> Telepon / WhatsApp
                    </h5>
                    <p class="text-muted mb-0">
                        Silakan hubungi pihak klinik pada jam operasional.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card info-card p-4">
                    <h5 class="fw-bold mb-2">
                        <i class="bi bi-clock text-primary"></i> Jam Layanan
                    </h5>
                    <p class="text-muted mb-0">
                        Senin – Sabtu, sesuai jadwal pelayanan klinik.
                    </p>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <a href="index.php?module=landing&action=home" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Kembali ke Beranda
            </a>
        </div>
    </section>
</div>

<?php
require_once __DIR__ . '/../component/landing/footer.php';

$footerJsLanding = __DIR__ . '/../component/landing/footerjs.php';
$footerJsUmum = __DIR__ . '/../component/footerjs.php';

if (file_exists($footerJsLanding)) {
    require_once $footerJsLanding;
} elseif (file_exists($footerJsUmum)) {
    require_once $footerJsUmum;
}
?>