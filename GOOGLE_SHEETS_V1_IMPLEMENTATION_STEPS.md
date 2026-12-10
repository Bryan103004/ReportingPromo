# Langkah Implementasi Google Sheets — v1

Panduan ini mengikuti cakupan fitur pada [rancangan v1](./GOOGLE_SHEETS_INTEGRATION_v1.md):

- Katalog banyak dokumen spreadsheet di website.
- Buat spreadsheet kosong.
- Unggah Excel dan konversi ke Google Sheets.
- Tautkan spreadsheet yang sudah ada.
- Edit menggunakan UI Google Sheets asli.
- Download hasil sebagai `.xlsx`.
- Hapus dokumen yang dibuat/diunggah aplikasi.

## Perubahan keamanan wajib dari rancangan v1

Rancangan v1 menyebut permission **“Anyone with the link can edit”**. Langkah ini **tidak digunakan** dalam panduan ini karena membuat siapa pun yang memperoleh URL dapat mengubah file.

Service Account hanya digunakan backend Laravel untuk operasi Drive/Sheets API. Service Account **tidak masuk ke sesi browser dan tidak membuat iframe berhak mengedit**. Pengguna yang mengedit melalui UI Google Sheets harus memiliki sesi Google dan akses ke file tersebut.

Google iframe `/pubhtml` tetap hanya untuk melihat. URL editor `/edit` harus diuji; Google tidak boleh diasumsikan mengizinkan UI editor penuh di iframe. Jika diblokir atau tidak berfungsi andal, fallback yang aman adalah tombol **“Buka di Google Sheets”** pada tab baru. Jangan menurunkan keamanan file menjadi publik agar iframe terlihat bisa diedit.

## Arsitektur v1 yang aman

```text
Pengguna login ke Laravel
  -> Membuat, mengunggah, atau menautkan spreadsheet
  -> Laravel menyimpan metadata dan memeriksa hak akses
  -> Service Account mengelola file yang dibagikan dengannya
  -> Pengguna membuka editor Google Sheets dengan akun Google yang berizin
  -> Pengguna mengunduh XLSX atau mengelola dokumen dari website
```

Disarankan memakai **Google Workspace Shared Drive** khusus aplikasi. Service Account menjadi anggota Shared Drive tersebut. File tetap privat dan dibagikan hanya kepada pengguna yang berhak. Folder biasa di My Drive tidak sama dengan Shared Drive dan tidak boleh dianggap mengatasi batas penyimpanan Service Account.

## Tahap 0 — Konfirmasi prasyarat produk

Sebelum implementasi, pastikan:

1. Pengguna yang perlu mengedit memiliki akun Google dan dapat diberi akses ke file.
2. Organisasi memiliki Google Workspace Shared Drive yang bisa digunakan, atau pemilik aplikasi menyetujui model penyimpanan Google Drive lain.
3. Pengguna menerima bahwa iframe editor mungkin tidak didukung dan tombol buka di tab baru menjadi fallback.
4. File tidak akan diberi akses `anyone` / `anyoneWithLink`.
5. Siapkan workbook uji tanpa data sensitif dengan formula, format, sheet, dan ukuran yang mewakili penggunaan nyata.

Jika syaratnya adalah pengguna **tanpa akun/sesi Google** harus mengedit UI Google Sheets asli di website, hentikan sebelum implementasi: Service Account tidak menyediakan sesi browser tersebut. Jangan menyelesaikannya dengan membuat file publik untuk diedit.

## Tahap 1 — Siapkan Google Cloud dan Shared Drive

1. Buat atau pilih project di Google Cloud Console.
2. Aktifkan Google Drive API dan Google Sheets API.
3. Buat Google Workspace Shared Drive khusus untuk dokumen aplikasi.
4. Buat Service Account untuk backend.
5. Tambahkan Service Account ke Shared Drive dengan role minimum yang cukup untuk kebutuhan aplikasi.
6. Batasi file yang dapat diakses Service Account hanya ke Shared Drive/folder aplikasi dan file yang memang dibagikan kepadanya.
7. Catat ID Shared Drive dan, bila digunakan, ID folder khusus di dalamnya.
8. Buat serta uji kredensial Service Account di environment lokal dan staging.

**Jangan:** membuat permission publik, menyimpan file JSON di `public/`, memasukkan credential ke Git, atau menyalin credential ke chat.

## Tahap 2 — Konfigurasi credential dan dependency

1. Pilih Google API client PHP yang kompatibel dengan PHP dan Laravel yang benar-benar terpasang.
2. Simpan credential Service Account melalui secret manager atau file konfigurasi di luar web root. Pastikan akses filesystem dibatasi.
3. Tambahkan konfigurasi environment untuk path/secret credential dan ID Shared Drive/folder.
4. Tambahkan nilai tersebut ke konfigurasi Laravel; jangan membaca credential langsung dari controller.
5. Jangan menaruh credential di JavaScript, Blade HTML, `public/`, atau log.
6. Pastikan `.gitignore` mengecualikan file lokal credential tanpa menghapus perubahan `.gitignore` yang sudah ada.

Contoh nama konfigurasi (tanpa nilai rahasia):

```text
GOOGLE_APPLICATION_CREDENTIALS=
GOOGLE_DRIVE_SHARED_DRIVE_ID=
GOOGLE_DRIVE_FOLDER_ID=
```

## Tahap 3 — Buat model katalog dokumen

Buat migration dan model `UserSpreadsheet` dengan metadata minimum:

- `id`.
- `user_id` pemilik entri katalog Laravel.
- `title`.
- `spreadsheet_id` dari Google Drive/Sheets.
- `source_type`: `blank`, `upload`, atau `link`.
- `created_at` dan `updated_at`.

Tambahkan indeks yang sesuai, termasuk unique constraint pada pasangan `user_id` dan `spreadsheet_id` bila satu pengguna tidak boleh mendaftarkan file yang sama dua kali.

**Penting:** `user_id` di database mengatur siapa yang melihat entri pada website; itu tidak otomatis memberi izin Google ke file. Hak akses Google harus diperiksa terpisah.

## Tahap 4 — Buat service backend untuk Google APIs

Buat service terpisah untuk operasi Drive/Sheets, misalnya:

- Membuat spreadsheet di Shared Drive.
- Mengunggah dan mengonversi Excel.
- Mengambil metadata dan memeriksa akses ke file.
- Mengekspor spreadsheet ke XLSX.
- Memindahkan file ke Trash atau menghapus file yang dimiliki aplikasi.

Service harus:

1. Menggunakan credential Service Account hanya di backend.
2. Menargetkan Shared Drive yang sudah dikonfigurasi.
3. Meminta hanya field API yang diperlukan.
4. Meneruskan error API secara eksplisit; jangan membuat respons sukses palsu.
5. Membedakan `404`, `403`, quota, timeout, dan file yang sudah dihapus.

## Tahap 5 — Implementasikan operasi buat baru

1. Tambahkan tombol **Buat spreadsheet** pada katalog.
2. Laravel membuat spreadsheet Google baru dengan nama yang divalidasi.
3. Letakkan file pada Shared Drive/folder aplikasi.
4. Berikan akses hanya kepada pengguna/kelompok yang memang diizinkan.
5. Verifikasi file dapat dibaca kembali melalui API.
6. Simpan metadata dengan `source_type = blank`.
7. Tampilkan aksi buka editor dan download.

Jangan memberikan izin publik sebagai cara agar pengguna dapat membuka file.

## Tahap 6 — Implementasikan upload Excel

1. Buat form upload untuk `.xlsx` sebagai cakupan awal.
2. Validasi login, ukuran maksimum, ekstensi, MIME type, dan status upload.
3. Unggah file melalui Drive API ke Shared Drive dan lakukan konversi ke format Google Sheets.
4. Buktikan jalur konversi menggunakan API dan file uji sebelum menyatakan upload berhasil.
5. Setelah konversi, ambil metadata dan konfirmasi bahwa hasilnya adalah Google Sheets.
6. Simpan metadata hasil konversi dengan `source_type = upload`.
7. Jika konversi gagal, hapus file sementara bila aman dan tampilkan error yang jelas.
8. Uji ulang formula, format, tanggal, multiple sheets, serta ukuran mendekati batas upload.
9. Tambahkan `.xls` dan `.csv` setelah alur masing-masing terbukti. Jangan menganggap seluruh fitur Excel ikut terkonversi.

## Tahap 7 — Implementasikan tautkan spreadsheet yang sudah ada

1. Buat form untuk memasukkan URL Google Sheets.
2. Ekstrak spreadsheet ID dengan pola URL yang diizinkan; tolak domain dan format URL lain.
3. Laravel meminta metadata spreadsheet melalui API menggunakan Service Account.
4. Jika Service Account tidak memiliki akses, tampilkan instruksi agar pemilik membagikan file ke alamat Service Account atau memindahkannya ke Shared Drive yang benar.
5. Simpan tautan katalog dengan `source_type = link` hanya setelah API membuktikan file dapat diakses.
6. Untuk membuka editor Google Sheets di browser, pengguna juga harus memiliki izin Google sendiri. Akses Service Account tidak menggantikan izin browser pengguna.
7. Jangan membuat file publik otomatis saat menautkan URL.

## Tahap 8 — Daftar dokumen dan kontrol akses website

Buat halaman `/spreadsheets` yang menampilkan dokumen milik pengguna Laravel yang sedang login, dengan aksi:

- Buat baru.
- Upload Excel.
- Tautkan Google Sheets.
- Buka editor.
- Download XLSX.
- Hapus dari katalog / hapus file yang dimiliki aplikasi.

Semua route harus memakai middleware autentikasi dan:

1. Memuat dokumen melalui relasi/query yang dibatasi `user_id`.
2. Memvalidasi kembali hak akses sebelum operasi API.
3. Menghindari IDOR: jangan mengandalkan ID numerik atau `spreadsheet_id` dari request tanpa otorisasi.
4. Mencatat aktivitas penting tanpa merekam credential atau isi sel sensitif.

## Tahap 9 — Integrasikan editor Google Sheets

1. Bentuk URL editor yang benar:

   ```text
   https://docs.google.com/spreadsheets/d/{SPREADSHEET_ID}/edit
   ```

2. Jangan menggunakan `/pubhtml` untuk edit; itu hanya tampilan publikasi.
3. Buat proof of concept dengan file privat dan akun Google penguji yang memang punya akses edit.
4. Uji URL editor di iframe pada browser/domain deployment yang dipakai. Periksa redirect login, cookie, kebijakan frame, CSP, dan alur penyimpanan.
5. Jangan menambahkan `anyoneWithLink` jika iframe gagal.
6. Jika editor tidak bisa di-embed dengan aman/andal, gunakan tombol **Buka di Google Sheets** pada tab baru.
7. Setelah dibuka, Google Sheets sendiri yang menangani edit dan kalkulasi formula. Formula yang didukung adalah formula Google Sheets; konversi dari Excel tetap perlu diuji.

**Gerbang keputusan:** lanjutkan iframe hanya bila uji nyata berhasil pada akun pengguna yang tepat, file privat, browser yang didukung, dan tanpa izin publik. Jika tidak, rilis dengan tab baru.

## Tahap 10 — Download XLSX

1. Tambahkan route download yang terautentikasi.
2. Pastikan pengguna berhak atas entri katalog dan file dapat diakses.
3. Ekspor Google Sheets ke MIME type XLSX menggunakan Drive API.
4. Stream file ke browser dengan nama yang aman dan header download yang sesuai.
5. Tangani file kosong, quota, permission, dan kegagalan ekspor secara eksplisit.
6. Uji bahwa formula dan format yang kompatibel ikut dalam hasil ekspor.

## Tahap 11 — Penghapusan yang aman

Bedakan dua operasi:

- **Hapus dari katalog:** hapus entri aplikasi, tetapi jangan menghapus file Google.
- **Hapus file Google:** hanya tersedia untuk `blank`/`upload` yang dibuat atau dimiliki alur aplikasi, setelah konfirmasi pengguna dan pemeriksaan izin.

Untuk `link`, aksi default hanya melepas tautan dari katalog. Jangan menghapus spreadsheet asli yang dimiliki pihak lain.

## Tahap 12 — Route konseptual

Nama route berikut contoh; sesuaikan dengan pola routes aplikasi:

```text
GET    /spreadsheets
POST   /spreadsheets
POST   /spreadsheets/upload
POST   /spreadsheets/link
GET    /spreadsheets/{spreadsheet}/open
GET    /spreadsheets/{spreadsheet}/download
DELETE /spreadsheets/{spreadsheet}
DELETE /spreadsheets/{spreadsheet}/drive-file
```

Pisahkan tanggung jawab antara controller, validasi request, Google API service, model, dan Blade view. Endpoint penghapusan file Drive sebaiknya berbeda dari penghapusan katalog agar akibatnya jelas.

## Tahap 13 — Pengujian sebelum rilis

### Alur dokumen

- Buat spreadsheet baru pada Shared Drive.
- Upload workbook `.xlsx` valid dan konfirmasi konversi.
- Tautkan file yang dapat diakses Service Account.
- Tolak file yang tidak dapat diakses atau URL yang tidak valid.
- Download sebagai `.xlsx`.
- Hapus entri `link` tanpa menghapus file aslinya.
- Hapus file `upload`/`blank` hanya setelah konfirmasi.

### Editor dan izin

- File privat tidak bisa dibuka oleh akun Google tanpa izin.
- Pengguna dengan izin edit dapat mengubah file melalui UI Google Sheets.
- Uji apakah iframe editor bekerja pada browser target; jika tidak, pastikan tombol buka di tab baru tersedia.
- Pastikan tidak ada permission `anyone` atau `anyoneWithLink` pada file.
- Pastikan Service Account tidak dapat mengakses file di luar ruang lingkup yang dibagikan kepadanya.

### Konversi dan ketahanan

- Bandingkan workbook sebelum/sesudah konversi: formula, hasil kalkulasi, format, tanggal, dan semua sheet.
- Uji formula penting pengguna, termasuk lookup, formula antar-sheet, dan formula lanjutan yang dipakai.
- Uji file rusak, file terlalu besar, quota, timeout, permission dicabut, dan file dipindah/dihapus.
- Pastikan credential dan isi spreadsheet tidak muncul pada log atau error page.

## Tahap 14 — Rilis bertahap

1. Jalankan proof of concept di project Google Cloud dan Shared Drive non-produksi.
2. Uji dengan akun Google pengelola dan akun pengguna biasa.
3. Rilis kepada kelompok kecil pengguna.
4. Pantau error API, kegagalan konversi, dan kendala iframe tanpa mencatat isi workbook.
5. Buka untuk pengguna lain setelah hak akses, konversi, dan alur download lolos pengujian.

## Kriteria penerimaan v1

- Pengguna Laravel dapat mengelola katalog dokumen miliknya.
- Dokumen baru dan hasil upload tersimpan pada Shared Drive privat.
- Spreadsheet yang ditautkan hanya masuk katalog setelah backend memvalidasi akses.
- Pengguna yang punya izin Google dapat membuka dan mengedit spreadsheet native.
- Jika iframe editor tidak kompatibel, pengguna dapat membuka file pada tab Google Sheets.
- Spreadsheet dapat diunduh kembali sebagai `.xlsx`.
- Menghapus tautan tidak menghapus file asli.
- Tidak ada permission publik `anyone`/`anyoneWithLink`.
- Perbedaan konversi Excel ditampilkan dan didokumentasikan, bukan disembunyikan.

## Referensi

- [Rancangan v1](./GOOGLE_SHEETS_INTEGRATION_v1.md)
- [Google Sheets API](https://developers.google.com/workspace/sheets/api)
- [Google Drive API: manage files](https://developers.google.com/workspace/drive/api/guides/manage-files)
- [Google Drive API: upload files](https://developers.google.com/workspace/drive/api/guides/manage-uploads)
- [Google Drive API scopes](https://developers.google.com/workspace/drive/api/guides/api-specific-auth)
- [Google Sheets publish/embed behavior](https://support.google.com/docs/answer/183965)
