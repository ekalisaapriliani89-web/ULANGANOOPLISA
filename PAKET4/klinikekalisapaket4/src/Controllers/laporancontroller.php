<?php

namespace App\Controllers;

use mysqli;
use RuntimeException;

class LaporanController
{
    private mysqli $koneksi;

    public function __construct(mysqli $koneksi)
    {
        $this->koneksi = $koneksi;
    }

    // =====================================================
    // 1. LAPORAN KUNJUNGAN HARIAN
    // =====================================================

    public function laporanharian(): void
    {
        $tanggal = $_GET['tanggal'] ?? date('Y-m-d');

        $this->tampilkanLaporanKunjungan(
            'harian',
            $tanggal,
            false
        );
    }

    public function cetaklaporanharian(): void
    {
        $tanggal = $_GET['tanggal'] ?? date('Y-m-d');

        $this->tampilkanLaporanKunjungan(
            'harian',
            $tanggal,
            true
        );
    }

    // =====================================================
    // 2. LAPORAN KUNJUNGAN BULANAN
    // =====================================================

    public function laporanbulanan(): void
    {
        $bulan = $_GET['bulan'] ?? date('m');
        $tahun = $_GET['tahun'] ?? date('Y');

        $this->tampilkanLaporanKunjungan(
            'bulanan',
            $bulan,
            false,
            $tahun
        );
    }

    public function cetaklaporanbulanan(): void
    {
        $bulan = $_GET['bulan'] ?? date('m');
        $tahun = $_GET['tahun'] ?? date('Y');

        $this->tampilkanLaporanKunjungan(
            'bulanan',
            $bulan,
            true,
            $tahun
        );
    }

    // =====================================================
    // 3. LAPORAN KUNJUNGAN TAHUNAN
    // =====================================================

    public function laporantahunan(): void
    {
        $tahun = $_GET['tahun'] ?? date('Y');

        $this->tampilkanLaporanKunjungan(
            'tahunan',
            $tahun,
            false
        );
    }

    public function cetaklaporantahunan(): void
    {
        $tahun = $_GET['tahun'] ?? date('Y');

        $this->tampilkanLaporanKunjungan(
            'tahunan',
            $tahun,
            true
        );
    }

    // =====================================================
    // 4. LAPORAN STOK OBAT
    // =====================================================

    public function laporanobat(): void
    {
        $this->tampilkanLaporanObat(false);
    }

    public function cetaklaporanobat(): void
    {
        $this->tampilkanLaporanObat(true);
    }

    // =====================================================
    // 5. PROSES DATA LAPORAN KUNJUNGAN
    // =====================================================

    private function tampilkanLaporanKunjungan(
        string $periode,
        $nilai,
        bool $cetak,
        $tahun = null
    ): void {

        $sql = "
            SELECT
                k.idkunjungan,
                k.tanggalkunjungan,
                p.namapasien,
                d.namadokter,
                d.spesialis,
                u.namauser,
                k.keluhan,
                k.diagnosis,
                k.totalkunjungan,
                k.jumlahbayar,
                k.kembalian,
                k.statuspembayaran,
                k.statuskunjungan

            FROM kunjungan k

            INNER JOIN pasien p
                ON k.idpasien = p.idpasien

            INNER JOIN dokter d
                ON k.iddokter = d.iddokter

            INNER JOIN `user` u
                ON k.iduser = u.iduser
        ";

        // Filter periode laporan
        if ($periode === 'harian') {

            $tanggal = $this->validasiTanggal($nilai);

            $sql .= "
                WHERE k.tanggalkunjungan = ?
                ORDER BY k.idkunjungan DESC
            ";

            $stmt = $this->koneksi->prepare($sql);
            $stmt->bind_param("s", $tanggal);

            $judul = "Laporan Kunjungan Harian";
            $keterangan = "Tanggal: " . $tanggal;

        } elseif ($periode === 'bulanan') {

            $bulan = filter_var(
                $nilai,
                FILTER_VALIDATE_INT
            );

            $tahun = filter_var(
                $tahun,
                FILTER_VALIDATE_INT
            );

            if (!$bulan || $bulan < 1 || $bulan > 12 ||
                !$tahun || $tahun < 2000 || $tahun > 2100) {
                exit("Bulan atau tahun tidak valid.");
            }

            $sql .= "
                WHERE MONTH(k.tanggalkunjungan) = ?
                AND YEAR(k.tanggalkunjungan) = ?
                ORDER BY k.tanggalkunjungan DESC
            ";

            $stmt = $this->koneksi->prepare($sql);
            $stmt->bind_param("ii", $bulan, $tahun);

            $namaBulan = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember'
            ];

            $judul = "Laporan Kunjungan Bulanan";
            $keterangan = "Bulan: " .
                $namaBulan[$bulan] . " " . $tahun;

        } elseif ($periode === 'tahunan') {

            $tahun = filter_var(
                $nilai,
                FILTER_VALIDATE_INT
            );

            if (!$tahun || $tahun < 2000 || $tahun > 2100) {
                exit("Tahun tidak valid.");
            }

            $sql .= "
                WHERE YEAR(k.tanggalkunjungan) = ?
                ORDER BY k.tanggalkunjungan DESC
            ";

            $stmt = $this->koneksi->prepare($sql);
            $stmt->bind_param("i", $tahun);

            $judul = "Laporan Kunjungan Tahunan";
            $keterangan = "Tahun: " . $tahun;

        } else {
            exit("Periode laporan tidak dikenal.");
        }

        if (!$stmt) {
            throw new Exception(
                "Gagal menyiapkan laporan: " .
                $this->koneksi->error
            );
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $data = [];
        $totalKunjungan = 0;
        $totalPembayaran = 0;

        while ($row = $result->fetch_assoc()) {

            $data[] = $row;

            $totalKunjungan += (int) $row['totalkunjungan'];
            $totalPembayaran += (int) $row['jumlahbayar'];
        }

        $stmt->close();

        $this->headerLaporan($judul, $cetak);

        echo "<h3>" . $this->escape($judul) . "</h3>";
        echo "<p>" . $this->escape($keterangan) . "</p>";

        echo "<p>Jumlah kunjungan: <b>" .
            count($data) . "</b></p>";

        echo "<p>Total biaya kunjungan: <b>" .
            $this->rupiah($totalKunjungan) . "</b></p>";

        echo "<p>Total pembayaran diterima: <b>" .
            $this->rupiah($totalPembayaran) . "</b></p>";

        if (!$cetak) {
            $this->formFilter($periode, $nilai, $tahun);
            $this->tombolCetak($periode, $nilai, $tahun);
        }

        echo '<div class="table-responsive">';
        echo '<table>';
        echo '<thead><tr>
            <th>No</th>
            <th>ID Kunjungan</th>
            <th>Tanggal</th>
            <th>Nama Pasien</th>
            <th>Dokter</th>
            <th>Spesialis</th>
            <th>Petugas</th>
            <th>Keluhan</th>
            <th>Diagnosis</th>
            <th>Total</th>
            <th>Dibayar</th>
            <th>Kembalian</th>
            <th>Status Pembayaran</th>
            <th>Status Kunjungan</th>
        </tr></thead><tbody>';

        if (count($data) > 0) {

            foreach ($data as $i => $row) {

                echo "<tr>";

                echo "<td>" . ($i + 1) . "</td>";
                echo "<td>" . $this->escape($row['idkunjungan']) . "</td>";
                echo "<td>" . $this->escape($row['tanggalkunjungan']) . "</td>";
                echo "<td>" . $this->escape($row['namapasien']) . "</td>";
                echo "<td>" . $this->escape($row['namadokter']) . "</td>";
                echo "<td>" . $this->escape($row['spesialis']) . "</td>";
                echo "<td>" . $this->escape($row['namauser']) . "</td>";
                echo "<td>" . $this->escape($row['keluhan']) . "</td>";
                echo "<td>" . $this->escape($row['diagnosis']) . "</td>";

                echo "<td>" . $this->rupiah($row['totalkunjungan']) . "</td>";
                echo "<td>" . $this->rupiah($row['jumlahbayar']) . "</td>";
                echo "<td>" . $this->rupiah($row['kembalian']) . "</td>";

                echo "<td>" . $this->escape($row['statuspembayaran']) . "</td>";
                echo "<td>" . $this->escape($row['statuskunjungan']) . "</td>";

                echo "</tr>";
            }

        } else {

            echo '<tr>
                <td colspan="14" style="text-align:center;">
                    Belum ada data kunjungan.
                </td>
            </tr>';
        }

        echo '</tbody></table></div>';

        $this->footerLaporan($cetak);
    }

    // =====================================================
    // 6. PROSES DATA LAPORAN OBAT
    // =====================================================

    private function tampilkanLaporanObat(bool $cetak): void
    {
        $sql = "
            SELECT
                o.idobat,
                o.namaobat,
                m.namamerk,
                k.namakategori,
                o.harga,
                o.tanggalstok,
                o.stok,
                o.foto

            FROM obat o

            LEFT JOIN merk m
                ON o.idmerk = m.idmerk

            LEFT JOIN kategori k
                ON o.idkategori = k.idkategori

            ORDER BY o.namaobat ASC
        ";

        $result = $this->koneksi->query($sql);

        if (!$result) {
            throw new Exception(
                "Gagal mengambil laporan obat: " .
                $this->koneksi->error
            );
        }

        $data = [];
        $totalStok = 0;
        $totalNilai = 0;

        while ($row = $result->fetch_assoc()) {

            $data[] = $row;

            $totalStok += (int) $row['stok'];

            $totalNilai +=
                (int) $row['harga'] *
                (int) $row['stok'];
        }

        $this->headerLaporan(
            "Laporan Stok Obat",
            $cetak
        );

        echo "<h3>Laporan Stok Obat</h3>";

        echo "<p>Jumlah jenis obat: <b>" .
            count($data) . "</b></p>";

        echo "<p>Total seluruh stok: <b>" .
            $totalStok . "</b></p>";

        echo "<p>Estimasi nilai stok: <b>" .
            $this->rupiah($totalNilai) . "</b></p>";

        if (!$cetak) {
            echo '<a class="btn" href="index.php?module=laporan&action=cetaklaporanobat">
                Cetak Laporan Obat
            </a>';
        }

        echo '<div class="table-responsive">';
        echo '<table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>ID Obat</th>
                    <th>Nama Obat</th>
                    <th>Merk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Tanggal Stok</th>
                    <th>Stok</th>
                    <th>Nilai Stok</th>
                </tr>
            </thead>
            <tbody>';

        if (count($data) > 0) {

            foreach ($data as $i => $row) {

                $nilaiStok =
                    (int) $row['harga'] *
                    (int) $row['stok'];

                echo "<tr>";
                echo "<td>" . ($i + 1) . "</td>";
                echo "<td>" . $this->escape($row['idobat']) . "</td>";
                echo "<td>" . $this->escape($row['namaobat']) . "</td>";
                echo "<td>" . $this->escape($row['namamerk']) . "</td>";
                echo "<td>" . $this->escape($row['namakategori']) . "</td>";
                echo "<td>" . $this->rupiah($row['harga']) . "</td>";
                echo "<td>" . $this->escape($row['tanggalstok']) . "</td>";
                echo "<td>" . $this->escape($row['stok']) . "</td>";
                echo "<td>" . $this->rupiah($nilaiStok) . "</td>";
                echo "</tr>";
            }

        } else {

            echo '<tr>
                <td colspan="9" style="text-align:center;">
                    Belum ada data obat.
                </td>
            </tr>';
        }

        echo '</tbody></table></div>';

        $this->footerLaporan($cetak);
    }

    // =====================================================
    // 7. FORM FILTER LAPORAN
    // =====================================================

    private function formFilter(
        string $periode,
        $nilai,
        $tahun
    ): void {

        echo '<form method="GET" class="filter">';

        echo '<input type="hidden" name="module" value="laporan">';
        echo '<input type="hidden" name="action" value="laporan' .
            $periode . '">';

        if ($periode === 'harian') {

            echo '<label>Pilih Tanggal:</label>';
            echo '<input type="date" name="tanggal" value="' .
                $this->escape($nilai) . '" required>';

        } elseif ($periode === 'bulanan') {

            echo '<label>Pilih Bulan:</label>';

            echo '<select name="bulan">';

            for ($i = 1; $i <= 12; $i++) {

                $selected = ((int) $nilai === $i)
                    ? 'selected'
                    : '';

                echo '<option value="' . $i . '" ' .
                    $selected . '>' .
                    date('F', mktime(0, 0, 0, $i, 1)) .
                    '</option>';
            }

            echo '</select>';

            echo '<label>Pilih Tahun:</label>';
            echo '<input type="number" name="tahun" min="2000" max="2100" value="' .
                $this->escape($tahun) . '" required>';

        } elseif ($periode === 'tahunan') {

            echo '<label>Pilih Tahun:</label>';

            echo '<input type="number" name="tahun" min="2000" max="2100" value="' .
                $this->escape($nilai) . '" required>';
        }

        echo '<button type="submit">Tampilkan Laporan</button>';
        echo '</form>';
    }

    // =====================================================
    // 8. TOMBOL CETAK
    // =====================================================

    private function tombolCetak(
        string $periode,
        $nilai,
        $tahun
    ): void {

        $url = "index.php?module=laporan&action=cetaklaporan" .
            $periode;

        if ($periode === 'harian') {

            $url .= "&tanggal=" . urlencode($nilai);

        } elseif ($periode === 'bulanan') {

            $url .= "&bulan=" . urlencode($nilai);
            $url .= "&tahun=" . urlencode($tahun);

        } elseif ($periode === 'tahunan') {

            $url .= "&tahun=" . urlencode($nilai);
        }

        echo '<p><a class="btn" href="' .
            $this->escape($url) .
            '" target="_blank">Cetak Laporan</a></p>';
    }

    // =====================================================
    // 9. VALIDASI TANGGAL
    // =====================================================

    private function validasiTanggal($tanggal): string
    {
        $tanggal = (string) $tanggal;

        $date = \DateTime::createFromFormat(
            '!Y-m-d',
            $tanggal
        );

        if (
            !$date ||
            $date->format('Y-m-d') !== $tanggal
        ) {
            exit("Format tanggal tidak valid.");
        }

        return $tanggal;
    }

    // =====================================================
    // 10. FORMAT RUPIAH
    // =====================================================

    private function rupiah($angka): string
    {
        return 'Rp ' . number_format(
            (float) $angka,
            0,
            ',',
            '.'
        );
    }

    // =====================================================
    // 11. ESCAPE HTML
    // =====================================================

    private function escape($nilai): string
    {
        return htmlspecialchars(
            (string) ($nilai ?? '-'),
            ENT_QUOTES,
            'UTF-8'
        );
    }

    // =====================================================
    // 12. HEADER LAPORAN
    // =====================================================

    private function headerLaporan(
        string $judul,
        bool $cetak
    ): void {

        echo '<!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">

            <title>' . $this->escape($judul) . '</title>

            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 25px;
                    color: #333;
                }

                h2, h3 {
                    text-align: center;
                }

                .filter {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 10px;
                    align-items: center;
                    margin: 20px 0;
                }

                input, select, button {
                    padding: 9px;
                    border: 1px solid #ccc;
                    border-radius: 4px;
                }

                button, .btn {
                    background: #198754;
                    color: white;
                    padding: 10px 15px;
                    border: none;
                    border-radius: 4px;
                    text-decoration: none;
                    cursor: pointer;
                    display: inline-block;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 20px;
                }

                th, td {
                    border: 1px solid #ddd;
                    padding: 9px;
                    text-align: left;
                    font-size: 12px;
                }

                th {
                    background: #198754;
                    color: white;
                }

                tr:nth-child(even) {
                    background: #f2f2f2;
                }

                .table-responsive {
                    overflow-x: auto;
                }

                @media print {
                    body {
                        margin: 10px;
                    }

                    .filter, .btn {
                        display: none !important;
                    }

                    table {
                        width: 100%;
                    }

                    th, td {
                        font-size: 9px;
                    }
                }
            </style>
        </head>
        <body>

        <h2>RUMAH SAKIT EKA LISA</h2>
        <p style="text-align:center;">
            Sistem Informasi Rumah Sakit
        </p>
        <hr>';
    }

    // =====================================================
    // 13. FOOTER LAPORAN
    // =====================================================

    private function footerLaporan(bool $cetak): void
    {
        echo '<hr>';

        echo '<p style="text-align:right;">
            Dicetak pada: ' .
            date('d-m-Y H:i:s') .
            '</p>';

        echo '<p style="text-align:right; margin-top:40px;">
            Mengetahui,<br><br><br>
            Admin Rumah Sakit Eka Lisa
        </p>';

        if ($cetak) {
            echo '<script>
                window.onload = function() {
                    window.print();
                };
            </script>';
        }

        echo '</body></html>';
    }
}
