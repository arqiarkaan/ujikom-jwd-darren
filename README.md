# Sistem Pendaftaran Beasiswa (PHP Native)

Implementasi aplikasi pendaftaran beasiswa kampus menggunakan **PHP Native** (tanpa framework), kompatibel dengan **PHP 7.2.34**.

UI dibuat dengan gaya **minimalis + neobrutalism-ish**, responsif, dan mengikuti alur yang diminta pada tugas.

---

## Fitur Utama

1. **Menu utama 3 tab**
   - `Pilihan Beasiswa`
   - `Daftar`
   - `Hasil`

2. **Pilihan beasiswa minimal 2 jenis**
   - Beasiswa Akademik
   - Beasiswa Non-Akademik

3. **Form daftar sesuai ketentuan**
   - Nama wajib isi
   - Email divalidasi format
   - Nomor HP hanya angka
   - Semester hanya 1–8
   - IPK tampil otomatis dari konstanta (`ASSUMED_IPK`)

4. **Aturan IPK**
   - Jika IPK `< 3.00`: pilihan beasiswa, upload berkas, dan tombol daftar **nonaktif**
   - Jika IPK `>= 3.00`: kursor otomatis fokus ke field pilihan beasiswa
   - Tersedia **floating control Demo IPK** di kanan bawah (di luar form) untuk simulasi cepat nilai di bawah/di atas syarat

5. **Upload berkas syarat**
   - Format: `pdf`, `jpg`, `jpeg`, `png`, `zip`
   - Ukuran maksimal 2 MB

6. **Simpan hasil pendaftaran**
   - Disimpan ke `storage/applications.json`
   - Menambahkan field `status_ajuan` default: **belum di verifikasi**

7. **Halaman hasil**
   - Menampilkan semua elemen data form + `status_ajuan`

---

## Urutan Akses Komponen UI

1. Buka tab `Pilihan Beasiswa` untuk melihat jenis dan syarat.
2. Pindah ke tab `Daftar`.
3. Sistem menampilkan IPK otomatis dari konstanta.
4. Jika IPK memenuhi syarat, user memilih beasiswa lalu upload berkas.
5. Klik `Daftar` untuk menyimpan pengajuan.
6. Buka tab `Hasil` untuk melihat data pendaftaran + status ajuan.

---

## Struktur Folder

```text
ujikom/
├── assets/
│   └── css/
│       └── style.css
├── inc/
│   ├── config.php
│   └── functions.php
├── storage/
│   └── applications.json
├── uploads/
│   └── .gitkeep
├── index.php
├── README.md
└── task.md
```

---

## Alur Proses (Diagram)

```mermaid
flowchart TD
    A[User buka menu Daftar] --> B[IPK otomatis dari konstanta]
    B --> C{IPK >= 3.00?}
    C -- Tidak --> D[Disable pilihan beasiswa upload dan daftar]
    C -- Ya --> E[Isi form dan pilih beasiswa]
    E --> F[Upload berkas]
    F --> G[Klik Daftar]
    G --> H[Validasi server]
    H --> I{Valid?}
    I -- Tidak --> J[Tampilkan error di form]
    I -- Ya --> K[Simpan file upload]
    K --> L[Simpan data ke applications.json]
    L --> M[Set status_ajuan belum di verifikasi]
    M --> N[Tampilkan di menu Hasil]
```

---

## Cara Menjalankan (Laragon)

1. Pastikan project berada di:
   - `C:\laragon\www\ujikom`
2. Gunakan PHP versi:
   - `7.2.34`
3. Jalankan Laragon (Apache/Nginx + PHP)
4. Akses di browser:
   - `http://localhost/ujikom/`

---

## Konfigurasi Penting

Ubah konfigurasi di `inc/config.php`:

- `ASSUMED_IPK` untuk simulasi IPK otomatis
- `MIN_IPK_FOR_ELIGIBILITY` batas minimal IPK
- `MAX_UPLOAD_SIZE` ukuran maksimal upload

Contoh:

```php
define('ASSUMED_IPK', 3.40);
define('MIN_IPK_FOR_ELIGIBILITY', 3.00);
```

---

## Mekanisme Eksekusi Source Code

1. **Cara eksekusi**
   - Melalui web server Laragon (Apache/Nginx) dengan URL `http://localhost/ujikom/`.

2. **Parameter penting eksekusi**
   - PHP aktif versi `7.2.34`
   - `file_uploads=On`
   - Folder `uploads/` dan `storage/` harus bisa ditulis oleh server.

3. **Peletakan source code**
   - Root aplikasi di dalam web root Laragon: `C:\laragon\www\ujikom`

4. **Perbedaan running vs debugging vs executable**
   - **Running**: menjalankan aplikasi melalui browser.
   - **Debugging**: menelusuri alur/error (mis. Xdebug atau log PHP).
   - **Executable file**: tidak relevan untuk aplikasi web PHP karena dieksekusi oleh interpreter di server.

---

## Catatan Asumsi Tambahan

- Data disimpan ke file JSON (tanpa database) agar tetap sederhana dan native.
- Status awal pendaftaran selalu: `belum di verifikasi`.
- Link berkas pada menu hasil akan membuka file yang sudah terunggah di folder `uploads`.
- Validasi dilakukan di sisi client (HTML) dan sisi server (PHP) untuk keamanan.
