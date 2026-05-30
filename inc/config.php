<?php
/**
 * Konfigurasi global aplikasi pendaftaran beasiswa.
 *
 * Initial state:
 * - File ini di-load sebelum fungsi dan halaman utama.
 *
 * Final state:
 * - Konstanta aplikasi tersedia untuk digunakan di seluruh sistem.
 *
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set("Asia/Jakarta");

define("APP_NAME", "Sistem Pendaftaran Beasiswa");
define("APP_VERSION", "1.0.0");
define("AUTHOR_NAME", "Darren Arqiarkaan Dyazfajri Teddy");

define("ASSUMED_IPK", 2.4);
define("MIN_IPK_FOR_ELIGIBILITY", 3.0);

define("DATA_FILE", __DIR__ . "/../storage/applications.json");
define("UPLOAD_DIR", __DIR__ . "/../uploads");
define("MAX_UPLOAD_SIZE", 2 * 1024 * 1024); // 2 MB
