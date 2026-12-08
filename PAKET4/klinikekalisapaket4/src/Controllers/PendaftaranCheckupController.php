<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\JadwalDokter;
use App\Models\Pasien;
use App\Models\PendaftaranCheckup;
use DateTimeImmutable;
use mysqli;
use RuntimeException;
use Throwable;

class PendaftaranCheckupController
{
    private mysqli $conn;
    private PendaftaranCheckup $pendaftaranModel;
    private Pasien $pasienModel;
    private JadwalDokter $jadwalModel;

    // =====================================================
    // CONSTRUCTOR
    // =====================================================
    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
        $this->pendaftaranModel = new PendaftaranCheckup($conn);
        $this->pasienModel = new Pasien($conn);
        $this->jadwalModel = new JadwalDokter($conn);
    }

    // =====================================================
    // RENDER VIEW
    // =====================================================
    private function render(string $view, array $data = []): void
    {
        extract($data);
        $basePath = rtrim(VIEW_PATH, '/\\') . DIRECTORY_SEPARATOR;
        require $basePath . 'PendaftaranCheckup' . DIRECTORY_SEPARATOR . $view . '.php';
    }

    // =====================================================
    // REDIRECT
    // =====================================================
    private function redirect(string $action = 'index'): void
    {
        header('Location: index.php?module=pendaftarancheckup&action=' . $action);
        exit;
    }

    // =====================================================
    // VALIDASI REQUEST POST DAN CSRF
    // =====================================================
    private function validatePost(): void
    {
        requireLogin();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            exit('Method tidak diizinkan.');
        }

        $token = $_POST['csrf_token'] ?? '';
        if (!verifyCsrfToken($token)) {
            http_response_code(419);
            exit('419 - Token CSRF tidak valid. Silakan muat ulang halaman.');
        }
    }

    // =====================================================
    // VALIDASI FORMAT TANGGAL (YYYY-MM-DD)
    // =====================================================
    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    // =====================================================
    // PESAN ERROR AMAN UNTUK FLASH
    // =====================================================
    private function getSafeErrorMessage(Throwable $e, string $fallback): string
    {
        if ($e instanceof RuntimeException) {
            return $e->getMessage();
        }

        return $fallback;
    }

    // =====================================================
    // INDEX
    // MENAMPILKAN SELURUH PENDAFTARAN
    // =====================================================
    public function index(): void
    {
        requireLogin();

        $pendaftaran = $this->pendaftaranModel->getAll();
        $statistik = $this->pendaftaranModel->getStatistics();

        $this->render('index', [
            'pendaftaran' => $pendaftaran,
            'statistik' => $statistik,
        ]);
    }

    // =====================================================
    // CREATE
    // FORM PENDAFTARAN PASIEN
    // =====================================================
    public function create(): void
    {
        requireLogin();

        $pasien = $this->pasienModel->getAll();
        $jadwal = $this->jadwalModel->getAll();

        $this->render('create', [
            'pasien' => $pasien,
            'jadwal' => $jadwal,
        ]);
    }

    // =====================================================
    // STORE
    // MENYIMPAN PENDAFTARAN BARU
    // =====================================================
    public function store(): void
    {
        $this->validatePost();

        try {
            $idpasien = (int) ($_POST['idpasien'] ?? 0);
            $idjadwal = (int) ($_POST['idjadwal'] ?? 0);
            $tanggalperiksa = trim((string) ($_POST['tanggalperiksa'] ?? ''));
            $keluhan = trim((string) ($_POST['keluhan'] ?? ''));

            if (
                $idpasien <= 0 ||
                $idjadwal <= 0 ||
                $tanggalperiksa === '' ||
                $keluhan === ''
            ) {
                throw new RuntimeException('Semua data pendaftaran wajib diisi.');
            }

            if (!$this->isValidDate($tanggalperiksa)) {
                throw new RuntimeException('Format tanggal periksa tidak valid.');
            }

            $success = $this->pendaftaranModel->create(
                $idpasien,
                $idjadwal,
                $tanggalperiksa,
                $keluhan
            );

            if (!$success) {
                throw new RuntimeException('Pendaftaran checkup gagal disimpan.');
            }

            setFlash(
                'success',
                'Pendaftaran checkup berhasil ditambahkan dan menunggu proses.'
            );
            $this->redirect();
        } catch (Throwable $e) {
            setFlash(
                'danger',
                $this->getSafeErrorMessage($e, 'Terjadi kesalahan saat menyimpan pendaftaran.')
            );
            header('Location: index.php?module=pendaftarancheckup&action=create');
            exit;
        }
    }

    // =====================================================
    // SHOW
    // DETAIL PENDAFTARAN
    // =====================================================
    public function show(): void
    {
        requireLogin();

        $idpendaftaran = (int) ($_GET['id'] ?? 0);
        if ($idpendaftaran <= 0) {
            setFlash('danger', 'ID pendaftaran tidak valid.');
            $this->redirect();
        }

        $pendaftaran = $this->pendaftaranModel->getById($idpendaftaran);
        if (!$pendaftaran) {
            setFlash('danger', 'Data pendaftaran tidak ditemukan.');
            $this->redirect();
        }

        $this->render('show', [
            'pendaftaran' => $pendaftaran,
        ]);
    }

    // =====================================================
    // EDIT
    // FORM EDIT PENDAFTARAN
    // =====================================================
    public function edit(): void
    {
        requireLogin();

        $idpendaftaran = (int) ($_GET['id'] ?? 0);
        if ($idpendaftaran <= 0) {
            setFlash('danger', 'ID pendaftaran tidak valid.');
            $this->redirect();
        }

        $pendaftaran = $this->pendaftaranModel->getById($idpendaftaran);
        if (!$pendaftaran) {
            setFlash('danger', 'Data pendaftaran tidak ditemukan.');
            $this->redirect();
        }

        if (($pendaftaran['status'] ?? '') !== 'Menunggu') {
            setFlash(
                'warning',
                'Hanya pendaftaran berstatus Menunggu yang dapat diedit.'
            );
            $this->redirect();
        }

        $pasien = $this->pasienModel->getAll();
        $jadwal = $this->jadwalModel->getAll();

        $this->render('edit', [
            'pendaftaran' => $pendaftaran,
            'pasien' => $pasien,
            'jadwal' => $jadwal,
        ]);
    }

    // =====================================================
    // UPDATE
    // MEMPERBARUI DATA PENDAFTARAN
    // =====================================================
    public function update(): void
    {
        $this->validatePost();

        $idpendaftaran = (int) ($_POST['idpendaftaran'] ?? 0);

        try {
            $idpasien = (int) ($_POST['idpasien'] ?? 0);
            $idjadwal = (int) ($_POST['idjadwal'] ?? 0);
            $tanggalperiksa = trim((string) ($_POST['tanggalperiksa'] ?? ''));
            $keluhan = trim((string) ($_POST['keluhan'] ?? ''));

            if (
                $idpendaftaran <= 0 ||
                $idpasien <= 0 ||
                $idjadwal <= 0 ||
                $tanggalperiksa === '' ||
                $keluhan === ''
            ) {
                throw new RuntimeException('Data pendaftaran belum lengkap.');
            }

            if (!$this->isValidDate($tanggalperiksa)) {
                throw new RuntimeException('Format tanggal periksa tidak valid.');
            }

            $success = $this->pendaftaranModel->update(
                $idpendaftaran,
                $idpasien,
                $idjadwal,
                $tanggalperiksa,
                $keluhan
            );

            if (!$success) {
                throw new RuntimeException(
                    'Pendaftaran tidak dapat diperbarui. Pastikan status masih Menunggu.'
                );
            }

            setFlash('success', 'Data pendaftaran berhasil diperbarui.');
            $this->redirect();
        } catch (Throwable $e) {
            setFlash(
                'danger',
                $this->getSafeErrorMessage($e, 'Terjadi kesalahan saat memperbarui pendaftaran.')
            );
            header(
                'Location: index.php?module=pendaftarancheckup&action=edit&id=' . $idpendaftaran
            );
            exit;
        }
    }

    // =====================================================
    // APPROVE
    // MENYETUJUI PENDAFTARAN DAN MEMBUAT KUNJUNGAN
    // =====================================================
    public function approve(): void
    {
        $this->validatePost();

        try {
            $idpendaftaran = (int) ($_POST['idpendaftaran'] ?? 0);
            $catatanadmin = trim((string) ($_POST['catatanadmin'] ?? ''));

            $iduser = (int) (
                $_SESSION['user']['iduser']
                ?? $_SESSION['iduser']
                ?? 0
            );

            if ($idpendaftaran <= 0 || $iduser <= 0) {
                throw new RuntimeException('Data persetujuan tidak valid.');
            }

            $idkunjungan = $this->pendaftaranModel->approve(
                $idpendaftaran,
                $iduser,
                $catatanadmin
            );

            setFlash(
                'success',
                'Pendaftaran berhasil disetujui. Data kunjungan #' .
                $idkunjungan . ' berhasil dibuat.'
            );
            $this->redirect();
        } catch (Throwable $e) {
            setFlash(
                'danger',
                $this->getSafeErrorMessage($e, 'Terjadi kesalahan saat menyetujui pendaftaran.')
            );
            $this->redirect();
        }
    }

    // =====================================================
    // REJECT
    // MENOLAK PENDAFTARAN
    // =====================================================
    public function reject(): void
    {
        $this->validatePost();

        try {
            $idpendaftaran = (int) ($_POST['idpendaftaran'] ?? 0);
            $catatanadmin = trim((string) ($_POST['catatanadmin'] ?? ''));

            if ($idpendaftaran <= 0) {
                throw new RuntimeException('ID pendaftaran tidak valid.');
            }

            $success = $this->pendaftaranModel->reject(
                $idpendaftaran,
                $catatanadmin
            );

            if (!$success) {
                throw new RuntimeException(
                    'Pendaftaran tidak dapat ditolak. Pastikan status masih Menunggu.'
                );
            }

            setFlash('success', 'Pendaftaran berhasil ditolak.');
            $this->redirect();
        } catch (Throwable $e) {
            setFlash(
                'danger',
                $this->getSafeErrorMessage($e, 'Terjadi kesalahan saat menolak pendaftaran.')
            );
            $this->redirect();
        }
    }

    // =====================================================
    // DELETE
    // MENGHAPUS PENDAFTARAN
    // =====================================================
    public function delete(): void
    {
        $this->validatePost();

        try {
            $idpendaftaran = (int) ($_POST['idpendaftaran'] ?? 0);

            if ($idpendaftaran <= 0) {
                throw new RuntimeException('ID pendaftaran tidak valid.');
            }

            $success = $this->pendaftaranModel->delete($idpendaftaran);

            if (!$success) {
                throw new RuntimeException(
                    'Pendaftaran tidak dapat dihapus karena sudah terhubung dengan kunjungan atau statusnya tidak memenuhi syarat.'
                );
            }

            setFlash('success', 'Data pendaftaran berhasil dihapus.');
            $this->redirect();
        } catch (Throwable $e) {
            setFlash(
                'danger',
                $this->getSafeErrorMessage($e, 'Terjadi kesalahan saat menghapus pendaftaran.')
            );
            $this->redirect();
        }
    }
}