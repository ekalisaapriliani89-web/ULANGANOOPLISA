<?php

namespace App\Controllers;

use App\Models\User;

class AuthController
{
    private User $userModel;

    /**
     * Konstruktor.
     */
    public function __construct(User $userModel)
    {
        $this->userModel = $userModel;
    }

    /**
     * Menampilkan halaman login dan memproses autentikasi.
     */
    public function login(): void
    {
        // Jika sudah login, arahkan ke dashboard.
        if (isset($_SESSION['iduser'])) {
            header('Location: index.php?module=dashboard');
            exit;
        }

        // Proses login.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

            // Validasi CSRF.
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                setFlash(
                    'danger',
                    'Token keamanan tidak valid. Silakan coba kembali.'
                );

                header('Location: index.php?module=auth&action=login');
                exit;
            }

            // Ambil input.
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            // Validasi input.
            if ($username === '' || $password === '') {
                setFlash(
                    'danger',
                    'Username dan password wajib diisi.'
                );

                header('Location: index.php?module=auth&action=login');
                exit;
            }

            // Cari username.
            $user = $this->userModel->getByUsername($username);

            // Periksa password.
            if (
                !$user ||
                !password_verify($password, $user['password'])
            ) {
                setFlash(
                    'danger',
                    'Username atau password salah.'
                );

                header('Location: index.php?module=auth&action=login');
                exit;
            }

            // Regenerasi session.
            session_regenerate_id(true);

            // Simpan data pengguna.
            $_SESSION['iduser'] = (int) $user['iduser'];
            $_SESSION['namauser'] = $user['namauser'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['foto'] = $user['foto'] ?? null;

            // Login berhasil.
            setFlash(
                'success',
                'Login berhasil. Selamat datang!'
            );

            header('Location: index.php?module=dashboard');
            exit;
        }

        // Tampilkan halaman login.
        require VIEW_PATH . '/Auth/login.php';
    }

    /**
     * Mengakhiri session pengguna.
     */
    public function logout(): void
    {
        // Logout hanya melalui POST.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            exit('Metode tidak diizinkan.');
        }

        // Validasi CSRF.
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Token keamanan tidak valid.');
        }

        // Kosongkan session.
        $_SESSION = [];

        // Hapus cookie session.
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        // Hancurkan session.
        session_destroy();

        // Kembali ke login.
        header('Location: index.php?module=auth&action=login');
        exit;
    }
}
