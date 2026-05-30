<?php
/**
 * Kumpulan fungsi utilitas aplikasi pendaftaran beasiswa.
 *
 * Initial state:
 * - Konstanta dari config.php sudah tersedia.
 *
 * Final state:
 * - Fungsi bantu untuk validasi, session, file, dan tampilan dapat dipakai.
 *
 */

/**
 * Escape output agar aman ditampilkan di HTML.
 */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

/**
 * Simpan flash message ke session.
 */
function set_flash($type, $message)
{
    $_SESSION["flash"] = [
        "type" => $type,
        "message" => $message,
    ];
}

/**
 * Ambil flash message lalu hapus dari session.
 */
function get_flash()
{
    if (!isset($_SESSION["flash"])) {
        return null;
    }

    $flash = $_SESSION["flash"];
    unset($_SESSION["flash"]);

    return $flash;
}

/**
 * Simpan input lama untuk kebutuhan refill form saat validasi gagal.
 */
function set_old_input(array $input)
{
    $_SESSION["old_input"] = $input;
}

/**
 * Ambil nilai input lama berdasarkan key.
 */
function old_input($key, $default = "")
{
    if (!isset($_SESSION["old_input"]) || !is_array($_SESSION["old_input"])) {
        return $default;
    }

    return isset($_SESSION["old_input"][$key])
        ? $_SESSION["old_input"][$key]
        : $default;
}

/**
 * Hapus input lama dari session.
 */
function clear_old_input()
{
    unset($_SESSION["old_input"]);
}

/**
 * Menentukan halaman aktif dari parameter URL.
 */
function get_page()
{
    $allowed = ["pilihan", "daftar", "hasil"];
    $page = isset($_GET["page"]) ? $_GET["page"] : "pilihan";

    if (!in_array($page, $allowed, true)) {
        return "pilihan";
    }

    return $page;
}

/**
 * Daftar pilihan beasiswa beserta syarat utama.
 */
function get_scholarship_options()
{
    return [
        "akademik" => [
            "label" => "Beasiswa Akademik",
            "benefit" => "Potongan UKT hingga 50%",
            "requirements" => [
                "IPK minimal 3.00",
                "Aktif kuliah semester berjalan",
                "Melampirkan KHS/KRS atau dokumen pendukung",
            ],
        ],
        "non_akademik" => [
            "label" => "Beasiswa Non-Akademik",
            "benefit" => "Bantuan dana pembinaan prestasi",
            "requirements" => [
                "IPK minimal 3.00",
                "Memiliki prestasi organisasi/kompetisi",
                "Melampirkan sertifikat/portofolio pendukung",
            ],
        ],
    ];
}

/**
 * Menjamin file storage dan direktori upload tersedia.
 */
function ensure_storage_ready()
{
    if (!is_dir(dirname(DATA_FILE))) {
        mkdir(dirname(DATA_FILE), 0777, true);
    }

    if (!file_exists(DATA_FILE)) {
        file_put_contents(DATA_FILE, "[]");
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0777, true);
    }
}

/**
 * Membaca seluruh data pendaftaran dari file JSON.
 */
function load_applications()
{
    if (!file_exists(DATA_FILE)) {
        return [];
    }

    $raw = file_get_contents(DATA_FILE);
    if ($raw === false || trim($raw) === "") {
        return [];
    }

    $decoded = json_decode($raw, true);

    if (!is_array($decoded)) {
        return [];
    }

    return $decoded;
}

/**
 * Menyimpan seluruh data pendaftaran ke file JSON.
 */
function save_applications(array $applications)
{
    $json = json_encode(
        $applications,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    if ($json === false) {
        return false;
    }

    return file_put_contents(DATA_FILE, $json, LOCK_EX) !== false;
}

/**
 * Menambahkan satu data pendaftaran baru ke storage.
 */
function append_application(array $record)
{
    $applications = load_applications();
    $applications[] = $record;

    return save_applications($applications);
}

/**
 * Format angka IPK agar tampil konsisten.
 */
function format_ipk($ipk)
{
    return number_format((float) $ipk, 2, ",", ".");
}

/**
 * Normalisasi email agar konsisten saat komparasi.
 */
function normalize_email($email)
{
    return strtolower(trim((string) $email));
}

/**
 * Cek apakah email sudah pernah terdaftar.
 */
function is_email_already_registered($email, $applications = null)
{
    $normalizedTarget = normalize_email($email);

    if ($normalizedTarget === "") {
        return false;
    }

    if ($applications === null || !is_array($applications)) {
        $applications = load_applications();
    }

    foreach ($applications as $application) {
        if (!isset($application["email"])) {
            continue;
        }

        if (normalize_email($application["email"]) === $normalizedTarget) {
            return true;
        }
    }

    return false;
}

/**
 * Validasi data form pendaftaran.
 */
function validate_registration(array $input, $file, $isEligible, array $options)
{
    $errors = [];

    if ($input["name"] === "") {
        $errors["name"] = "Nama wajib diisi.";
    }

    if ($input["email"] === "") {
        $errors["email"] = "Email wajib diisi.";
    } elseif (!filter_var($input["email"], FILTER_VALIDATE_EMAIL)) {
        $errors["email"] = "Format email tidak valid.";
    }

    if ($input["phone"] === "") {
        $errors["phone"] = "Nomor HP wajib diisi.";
    } elseif (!preg_match('/^[0-9]+$/', $input["phone"])) {
        $errors["phone"] = "Nomor HP hanya boleh angka.";
    }

    $validSemesters = array_map("strval", range(1, 8));
    if (!in_array($input["semester"], $validSemesters, true)) {
        $errors["semester"] = "Semester harus berada di antara 1 sampai 8.";
    }

    if (!$isEligible) {
        $errors["ipk"] =
            "IPK di bawah 3.00, pendaftaran beasiswa belum bisa dilanjutkan.";

        return $errors;
    }

    if ($input["scholarship"] === "") {
        $errors["scholarship"] = "Silakan pilih jenis beasiswa.";
    } elseif (!array_key_exists($input["scholarship"], $options)) {
        $errors["scholarship"] = "Pilihan beasiswa tidak valid.";
    }

    if (
        !is_array($file) ||
        !isset($file["error"]) ||
        $file["error"] === UPLOAD_ERR_NO_FILE
    ) {
        $errors["document"] = "Berkas syarat wajib diunggah.";

        return $errors;
    }

    if ((int) $file["error"] !== UPLOAD_ERR_OK) {
        $errors["document"] = "Terjadi kendala saat upload berkas.";

        return $errors;
    }

    $allowedExtensions = ["pdf", "jpg", "jpeg", "png", "zip"];
    $extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        $errors["document"] = "Format berkas harus pdf/jpg/jpeg/png/zip.";
    }

    if ((int) $file["size"] > MAX_UPLOAD_SIZE) {
        $errors["document"] = "Ukuran berkas maksimal 2 MB.";
    }

    return $errors;
}

/**
 * Menyimpan berkas upload ke folder uploads.
 */
function save_uploaded_document(array $file)
{
    $extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $filename =
        "berkas_" .
        date("YmdHis") .
        "_" .
        mt_rand(1000, 9999) .
        "." .
        $extension;
    $targetPath = UPLOAD_DIR . "/" . $filename;

    if (!move_uploaded_file($file["tmp_name"], $targetPath)) {
        return false;
    }

    return "uploads/" . $filename;
}
