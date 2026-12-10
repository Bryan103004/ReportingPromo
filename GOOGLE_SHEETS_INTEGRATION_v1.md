# Rancangan Manajemen & Editor Spreadsheet (Google Sheets Integration)

Dokumen ini menjelaskan rancangan teknis untuk membuat, mengunggah, mengelola banyak dokumen spreadsheet secara dinamis, dan mengeditnya langsung dari halaman website menggunakan editor Google Sheets.

---

## 1. Tujuan

- Pengguna dapat mengelola banyak dokumen spreadsheet (membuat baru, mengunggah file Excel, menautkan URL Google Sheets, serta menghapus dokumen) dari satu dasbor aplikasi.
- Pengguna dapat membuka dan mengedit spreadsheet langsung di dalam website tanpa perlu login ke akun Google secara manual.
- Setiap perubahan pada sel, rumus, maupun format tersimpan otomatis (*auto-save*) ke Google Drive.
- Pengguna dapat mengunduh ulang hasil pekerjaan dalam format Microsoft Excel (`.xlsx`).

---

## 2. Kondisi Aplikasi Saat Ini

- **Backend:** Laravel 8 (PHP `^7.3|^8.0`).
- **Frontend:** Blade + Vite.
- **Kondisi Sebelumnya:** Menggunakan `<iframe>` dengan URL `/pubhtml` yang hanya bersifat tampilan publikasi (*read-only*) dan tidak mendukung pengeditan interaktif maupun pengelolaan banyak dokumen dinamis.

---

## 3. Arsitektur yang Diusulkan

Sistem menggunakan pendekatan **Hybrid Catalog & Cloud Editor**, di mana database aplikasi bertindak sebagai katalog metadata dan hak akses, sementara Google Drive API & Google Sheets bertindak sebagai mesin penyimpanan dan editor utama.

1. **Autentikasi Backend (Service Account):**
   - Laravel terhubung ke Google Cloud menggunakan **Service Account** (`google/apiclient`).
   - Pengguna aplikasi tidak perlu melakukan login OAuth Google.
2. **Manajemen Dokumen Dinamis (Katalog Database):**
   - Setiap dokumen yang dibuat, diunggah, atau ditautkan akan disimpan metadata-nya (`user_id`, `title`, `spreadsheet_id`, `source_type`) ke dalam tabel `user_spreadsheets` di database Laravel.
   - Pengguna dapat memilih dokumen mana saja yang ingin dibuka dari daftar dokumen di aplikasi.
3. **Pembuatan & Konversi Otomatis (Google Drive API v3):**
   - **Buat Baru:** Laravel membuat file Google Sheets kosong di folder Drive terpusat.
   - **Upload Excel:** Pengguna mengunggah `.xlsx` / `.xls` / `.csv` ke Laravel, lalu Drive API otomatis mengonversinya menjadi Google Sheets (`application/vnd.google-apps.spreadsheet`).
   - **Tautkan Link:** Pengguna memasukkan URL Google Sheets yang sudah ada; Laravel mengekstrak `spreadsheet_id`-nya dan menyimpannya ke katalog.
4. **Editor UI (`<iframe>` Embed):**
   - Halaman editor memuat URL editor asli Google Sheets (`https://google.com{SPREADSHEET_ID}/edit?rm=minimal`) di dalam `<iframe>`.
   - Izin akses file disetel ke *Anyone with the link can edit* (`type: anyone`, `role: writer`) saat file dibuat melalui API sehingga dapat langsung diedit tanpa hambatan login Google di browser.
5. **Ekspor & Sinkronisasi Hapus:**
   - **Download Excel:** Laravel memanggil `files.export` dari Drive API untuk mengonversi Google Sheets kembali menjadi file `.xlsx` siap unduh.
   - **Hapus Dokumen:** Menghapus data di database sekaligus menghapus file terkait di Google Drive agar kapasitas penyimpanan tetap terjaga.

---

## 4. Desain Database

Tabel: `user_spreadsheets`

| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint (PK)` | Primary key auto-increment |
| `user_id` | `bigint (FK)` | Relasi ke tabel `users` (pemilik/pembuat dokumen) |
| `title` | `varchar(255)` | Nama dokumen yang tampil di daftar aplikasi |
| `spreadsheet_id` | `varchar(255)` | ID unik file dari Google Drive (`unique`) |
| `source_type` | `enum` | Asal dokumen: `'blank'`, `'upload'`, atau `'link'` |
| `created_at` | `timestamp` | Waktu dokumen ditambahkan |
| `updated_at` | `timestamp` | Waktu pembaruan metadata terakhir |

---

## 5. Kompatibilitas Rumus & Fitur

Karena pengeditan menggunakan mesin asli Google Sheets:
- **Rumus & Kalkulasi:** Mendukung penuh rumus standar hingga lanjutan (`SUM`, `IF`, `VLOOKUP`/`XLOOKUP`, `INDEX-MATCH`, `QUERY`, `ARRAYFORMULA`, dan referensi antar-sheet) tanpa perlu mesin kalkulasi tambahan di frontend.
- **Format & Lokal:** Mendukung pemformatan angka, mata uang, tanggal, persen, serta *conditional formatting* bawaan Google Sheets.
- **Batasan Konversi Excel:** Fitur spesifik desktop Microsoft Excel seperti VBA/Macro (`.xlsm`), Power Query, atau koneksi data eksternal tidak ikut berjalan di Google Sheets dan perlu diinformasikan kepada pengguna saat mengunggah file.

---

## 6. Keamanan & Manajemen Akses

- **Proteksi Route & Kepemilikan:** Seluruh endpoint (`index`, `create`, `upload`, `edit`, `download`, `delete`) dilindungi middleware autentikasi Laravel dan pengecekan kepemilikan/hak akses `user_id` sebelum `spreadsheet_id` dirender ke halaman.
- **Penyimpanan Kredensial:** File JSON *Service Account* disimpan di `storage/app/google/` (di luar folder `public/` dan dikecualikan di `.gitignore`), serta direferensikan melalui `.env`.
- **Validasi File Upload:** Membatasi ekstensi file hanya `.xlsx`, `.xls`, dan `.csv` dengan batas ukuran maksimal (misalnya 10 MB).
- **Manajemen Kuota Drive:** Seluruh file hasil pembuatan/konversi disimpan ke dalam satu *Shared Folder* Google Drive milik akun utama yang telah dibagikan (*Share*) ke email *Service Account* sebagai **Editor** agar tidak membebani kuota default Service Account.

---

## 7. Tahapan Implementasi

1. **Setup Google Cloud & Environment:**
   - Mengaktifkan **Google Drive API** pada project Google Cloud.
   - Membuat **Service Account** dan mengunduh file kredensial JSON.
   - Membuat folder terpusat di Google Drive, membagikannya ke email Service Account, dan mencatat `GOOGLE_DRIVE_FOLDER_ID` ke `.env`.
2. **Backend Service & Database:**
   - Menginstal package `google/apiclient` via Composer.
   - Membuat migration & model `UserSpreadsheet`.
   - Membuat `GoogleSheetEditorService` (method: `createBlankSheet`, `uploadAndConvertToSheet`, `extractIdFromUrl`, `downloadAsExcel`, dan `deleteSheet`).
3. **Controller & Routing:**
   - Membuat `SpreadsheetController` untuk mengelola daftar dokumen, pembuatan file baru, upload Excel, tautan URL, tampilan editor, unduh `.xlsx`, dan hapus file.
4. **Antarmuka Pengguna (Blade):**
   - Membuat halaman daftar dokumen (`/spreadsheets`) lengkap dengan aksi tambah/upload/tautkan dan filter pencarian.
   - Membuat halaman editor (`/spreadsheets/{id}/edit`) dengan `<iframe>` responsif, navigasi pindah dokumen cepat, serta tombol unduh `.xlsx`.
5. **Pengujian & Rilis:**
   - Menguji alur buat baru, upload berbagai template `.xlsx`, edit bersamaan, unduh hasil `.xlsx`, serta memastikan hak akses antar-pengguna terisolasi dengan baik.

---

## 8. Kriteria Penerimaan (Acceptance Criteria)

- Pengguna dapat menambah banyak dokumen melalui 3 cara (buat kosong, upload `.xlsx`, dan tautkan URL Google Sheets) dan melihatnya di daftar dokumen.
- Pengguna dapat memilih salah satu dokumen dan langsung mengedit nilai maupun rumus di dalam website tanpa diminta login akun Google.
- Perubahan pada spreadsheet tersimpan otomatis dan tetap ada saat halaman dimuat ulang.
- Dokumen yang telah diedit dapat diunduh kembali dalam format `.xlsx` dengan data dan rumus yang valid.
- Menghapus dokumen di aplikasi juga menghapus file terkait di Google Drive (khusus dokumen dengan `source_type` `'blank'` dan `'upload'`).
