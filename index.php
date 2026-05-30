<?php
require __DIR__ . "/inc/config.php";
require __DIR__ . "/inc/functions.php";

ensure_storage_ready();

$page = get_page();
$options = get_scholarship_options();
$errors = [];

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["action"]) &&
    $_POST["action"] === "set_demo_ipk"
) {
    $demoIpkValue = isset($_POST["demo_ipk"]) ? trim($_POST["demo_ipk"]) : "";

    if ($demoIpkValue === "reset") {
        unset($_SESSION["demo_ipk"]);
    } elseif (is_numeric($demoIpkValue)) {
        $demoIpk = (float) $demoIpkValue;

        if ($demoIpk < 0) {
            $demoIpk = 0;
        }

        if ($demoIpk > 4) {
            $demoIpk = 4;
        }

        $_SESSION["demo_ipk"] = number_format($demoIpk, 2, ".", "");
    } else {
        set_flash("error", "Nilai IPK tidak valid.");
    }

    header("Location: index.php?page=" . $page);
    exit();
}

$assumedIpk =
    isset($_SESSION["demo_ipk"]) && is_numeric($_SESSION["demo_ipk"])
        ? (float) $_SESSION["demo_ipk"]
        : (float) ASSUMED_IPK;
$isEligible = $assumedIpk >= MIN_IPK_FOR_ELIGIBILITY;

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["action"]) &&
    $_POST["action"] === "register"
) {
    $formInput = [
        "name" => isset($_POST["name"]) ? trim($_POST["name"]) : "",
        "email" => isset($_POST["email"]) ? trim($_POST["email"]) : "",
        "phone" => isset($_POST["phone"]) ? trim($_POST["phone"]) : "",
        "semester" => isset($_POST["semester"]) ? trim($_POST["semester"]) : "",
        "scholarship" => isset($_POST["scholarship"])
            ? trim($_POST["scholarship"])
            : "",
    ];

    set_old_input($formInput);

    $documentFile = isset($_FILES["document"]) ? $_FILES["document"] : null;
    $errors = validate_registration(
        $formInput,
        $documentFile,
        $isEligible,
        $options
    );

    if (empty($errors) && is_email_already_registered($formInput["email"])) {
        $errors["email"] = "Email sudah terdaftar. Gunakan email yang berbeda.";
    }

    $uploadedPath = "";
    if (empty($errors)) {
        $uploadedPath = save_uploaded_document($documentFile);
        if ($uploadedPath === false) {
            $errors["document"] = "Berkas gagal disimpan. Coba unggah ulang.";
        }
    }

    if (empty($errors)) {
        $record = [
            "nama" => $formInput["name"],
            "email" => $formInput["email"],
            "nomor_hp" => $formInput["phone"],
            "semester" => $formInput["semester"],
            "ipk" => number_format($assumedIpk, 2, ".", ""),
            "pilihan_beasiswa" => $options[$formInput["scholarship"]]["label"],
            "berkas_path" => $uploadedPath,
            "status_ajuan" => "belum di verifikasi",
            "tanggal_daftar" => date("Y-m-d H:i:s"),
        ];

        if (append_application($record)) {
            clear_old_input();
            set_flash(
                "success",
                "Pendaftaran berhasil disimpan. Status ajuan: belum di verifikasi."
            );
            header("Location: index.php?page=hasil");
            exit();
        }

        $errors["general"] = "Data valid, tetapi gagal disimpan ke storage.";
    }

    if (!empty($errors)) {
        set_flash(
            "error",
            "Pendaftaran gagal. Silakan periksa kembali form Anda."
        );
        $page = "daftar";
    }
}

$flash = get_flash();
$applications = load_applications();

if (!empty($applications)) {
    usort($applications, function ($a, $b) {
        $timeA = isset($a["tanggal_daftar"])
            ? strtotime($a["tanggal_daftar"])
            : 0;
        $timeB = isset($b["tanggal_daftar"])
            ? strtotime($b["tanggal_daftar"])
            : 0;

        if ($timeA === $timeB) {
            return 0;
        }

        return $timeA < $timeB ? 1 : -1;
    });
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="app-shell">
        <header class="top-header">
            <h1><?php echo e(APP_NAME); ?></h1>
            <p>Portal pendaftaran beasiswa kampusaja.</p>
        </header>

        <nav class="nav-tabs" aria-label="Menu utama">
            <a href="index.php?page=pilihan" class="tab <?php echo $page ===
            "pilihan"
                ? "active"
                : ""; ?>">Pilihan Beasiswa</a>
            <a href="index.php?page=daftar" class="tab <?php echo $page ===
            "daftar"
                ? "active"
                : ""; ?>">Daftar</a>
            <a href="index.php?page=hasil" class="tab <?php echo $page ===
            "hasil"
                ? "active"
                : ""; ?>">Hasil</a>
        </nav>

        <?php if ($flash !== null): ?>
            <div class="alert <?php echo $flash["type"] === "success"
                ? "alert-success"
                : "alert-error"; ?>">
                <?php echo e($flash["message"]); ?>
            </div>
        <?php endif; ?>

        <main class="content-panel">
            <?php if ($page === "pilihan"): ?>
                <section>
                    <h2>Pilihan Beasiswa</h2>
                    <p class="section-subtitle">Tersedia 2 jenis beasiswa dengan ketentuan IPK minimal 3.00.</p>

                    <div class="cards-grid">
                        <?php foreach ($options as $option): ?>
                            <article class="neo-card">
                                <h3><?php echo e($option["label"]); ?></h3>
                                <p class="benefit"><?php echo e(
                                    $option["benefit"]
                                ); ?></p>
                                <ul>
                                    <?php foreach (
                                        $option["requirements"]
                                        as $requirement
                                    ): ?>
                                        <li><?php echo e($requirement); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php elseif ($page === "daftar"): ?>
                <section>
                    <h2>Daftar Beasiswa</h2>
                    <p class="section-subtitle">Isi form berikut sesuai data yang diminta.</p>



                    <?php if (isset($errors["general"])): ?>
                        <div class="field-error-box"><?php echo e(
                            $errors["general"]
                        ); ?></div>
                    <?php endif; ?>

                    <?php if (!$isEligible): ?>
                        <div class="eligibility-warning">
                            IPK Anda <strong><?php echo e(
                                format_ipk($assumedIpk)
                            ); ?></strong> (di bawah 3.00).
                            Pilihan beasiswa, upload berkas, dan tombol daftar dinonaktifkan.
                        </div>
                    <?php endif; ?>

                    <form action="index.php?page=daftar" method="POST" enctype="multipart/form-data" class="neo-form" novalidate>
                        <input type="hidden" name="action" value="register">

                        <div class="form-row">
                            <label for="name">Masukkan Nama</label>
                            <div>
                                <input id="name" name="name" type="text" value="<?php echo e(
                                    old_input("name")
                                ); ?>" required>
                                <?php if (
                                    isset($errors["name"])
                                ): ?><small class="field-error"><?php echo e(
    $errors["name"]
); ?></small><?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row">
                            <label for="email">Masukkan Email</label>
                            <div>
                                <input id="email" name="email" type="email" value="<?php echo e(
                                    old_input("email")
                                ); ?>" required>
                                <?php if (
                                    isset($errors["email"])
                                ): ?><small class="field-error"><?php echo e(
    $errors["email"]
); ?></small><?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row">
                            <label for="phone">Nomor HP</label>
                            <div>
                                <input id="phone" name="phone" type="text" inputmode="numeric" pattern="[0-9]+" value="<?php echo e(
                                    old_input("phone")
                                ); ?>" required>
                                <?php if (
                                    isset($errors["phone"])
                                ): ?><small class="field-error"><?php echo e(
    $errors["phone"]
); ?></small><?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row">
                            <label for="semester">Semester saat ini</label>
                            <div>
                                <select id="semester" name="semester" required>
                                    <option value="">Pilih semester</option>
                                    <?php foreach (range(1, 8) as $semester): ?>
                                        <?php $selected =
                                            old_input("semester") ===
                                            (string) $semester
                                                ? "selected"
                                                : ""; ?>
                                        <option value="<?php echo e(
                                            $semester
                                        ); ?>" <?php echo $selected; ?>><?php echo e(
    $semester
); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (
                                    isset($errors["semester"])
                                ): ?><small class="field-error"><?php echo e(
    $errors["semester"]
); ?></small><?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row">
                            <label for="ipk">IPK terakhir (otomatis)</label>
                            <div>
                                <input id="ipk" name="ipk" type="text" value="<?php echo e(
                                    format_ipk($assumedIpk)
                                ); ?>" readonly>
                                <?php if (
                                    isset($errors["ipk"])
                                ): ?><small class="field-error"><?php echo e(
    $errors["ipk"]
); ?></small><?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row">
                            <label for="scholarship">Pilihan Beasiswa</label>
                            <div>
                                <select id="scholarship" name="scholarship" <?php echo !$isEligible
                                    ? "disabled"
                                    : ""; ?>>
                                    <option value="">Pilih beasiswa</option>
                                    <?php foreach (
                                        $options
                                        as $value => $option
                                    ): ?>
                                        <?php $selected =
                                            old_input("scholarship") === $value
                                                ? "selected"
                                                : ""; ?>
                                        <option value="<?php echo e(
                                            $value
                                        ); ?>" <?php echo $selected; ?>><?php echo e(
    $option["label"]
); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (
                                    isset($errors["scholarship"])
                                ): ?><small class="field-error"><?php echo e(
    $errors["scholarship"]
); ?></small><?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row">
                            <label for="document">Upload Berkas Syarat</label>
                            <div>
                                <input id="document" name="document" type="file" accept=".pdf,.jpg,.jpeg,.png,.zip" <?php echo !$isEligible
                                    ? "disabled"
                                    : ""; ?>>
                                <?php if (
                                    isset($errors["document"])
                                ): ?><small class="field-error"><?php echo e(
    $errors["document"]
); ?></small><?php endif; ?>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary" <?php echo !$isEligible
                                ? "disabled"
                                : ""; ?>>Daftar</button>
                            <button type="reset" class="btn btn-neutral">Batal</button>
                        </div>
                    </form>
                </section>
            <?php elseif ($page === "hasil"): ?>
                <section>
                    <h2>Hasil Pendaftaran Beasiswa</h2>
                    <p class="section-subtitle">Menampilkan seluruh data yang sudah terdaftar.</p>

                    <?php if (empty($applications)): ?>
                        <div class="empty-state">Belum ada data pendaftaran beasiswa.</div>
                    <?php else: ?>
                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama</th>
                                        <th>Email</th>
                                        <th>Nomor HP</th>
                                        <th>Semester</th>
                                        <th>IPK</th>
                                        <th>Pilihan Beasiswa</th>
                                        <th>Berkas</th>
                                        <th>Status Ajuan</th>
                                        <th>Tanggal Daftar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (
                                        $applications
                                        as $index => $item
                                    ): ?>
                                        <tr>
                                            <td><?php echo e(
                                                $index + 1
                                            ); ?></td>
                                            <td><?php echo e(
                                                isset($item["nama"])
                                                    ? $item["nama"]
                                                    : "-"
                                            ); ?></td>
                                            <td><?php echo e(
                                                isset($item["email"])
                                                    ? $item["email"]
                                                    : "-"
                                            ); ?></td>
                                            <td><?php echo e(
                                                isset($item["nomor_hp"])
                                                    ? $item["nomor_hp"]
                                                    : "-"
                                            ); ?></td>
                                            <td><?php echo e(
                                                isset($item["semester"])
                                                    ? $item["semester"]
                                                    : "-"
                                            ); ?></td>
                                            <td><?php echo e(
                                                isset($item["ipk"])
                                                    ? $item["ipk"]
                                                    : "-"
                                            ); ?></td>
                                            <td><?php echo e(
                                                isset($item["pilihan_beasiswa"])
                                                    ? $item["pilihan_beasiswa"]
                                                    : "-"
                                            ); ?></td>
                                            <td>
                                                <?php if (
                                                    !empty($item["berkas_path"])
                                                ): ?>
                                                    <a href="<?php echo e(
                                                        $item["berkas_path"]
                                                    ); ?>" target="_blank" rel="noopener noreferrer">Lihat Berkas</a>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="status-chip"><?php echo e(
                                                isset($item["status_ajuan"])
                                                    ? $item["status_ajuan"]
                                                    : "-"
                                            ); ?></span></td>
                                            <td><?php echo e(
                                                isset($item["tanggal_daftar"])
                                                    ? $item["tanggal_daftar"]
                                                    : "-"
                                            ); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </main>

        <footer class="footer">
            Copyright &copy; kampuskuaja.ac.id
        </footer>
    </div>

    <div class="ipk-floating-demo" aria-label="Kontrol IPK">
        <button class="ipk-floating-trigger" type="button">Ubah IPK</button>
        <div class="ipk-floating-panel">
            <p>Pilih nilai IPK</p>

            <form action="index.php?page=<?php echo e($page); ?>" method="POST">
                <input type="hidden" name="action" value="set_demo_ipk">
                <button type="submit" name="demo_ipk" value="2.90" class="mini-btn">Set 2,90</button>
            </form>

            <form action="index.php?page=<?php echo e($page); ?>" method="POST">
                <input type="hidden" name="action" value="set_demo_ipk">
                <button type="submit" name="demo_ipk" value="3.40" class="mini-btn">Set 3,40</button>
            </form>

            <form action="index.php?page=<?php echo e($page); ?>" method="POST">
                <input type="hidden" name="action" value="set_demo_ipk">
                <button type="submit" name="demo_ipk" value="reset" class="mini-btn mini-btn-muted">Default</button>
            </form>
        </div>
    </div>

    <?php if ($page === "daftar" && $isEligible): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var scholarship = document.getElementById('scholarship');
                if (scholarship) {
                    scholarship.focus();
                }
            });
        </script>
    <?php endif; ?>
</body>

</html>
