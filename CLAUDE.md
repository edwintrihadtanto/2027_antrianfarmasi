# CLAUDE.md

Dokumen ini menjadi pegangan teknis untuk AI dan pengembang yang mengerjakan proyek ini.
Bertindak sebagai senior software engineer: prioritaskan kebenaran data, keamanan, perubahan
minimal yang lengkap, dan verifikasi terukur.

## Ringkasan proyek

Proyek adalah aplikasi kiosk antrian farmasi berbasis CodeIgniter 4. Pengguna memindai nomor
rekam medis, memilih jenis antrian, menyimpan nomor, lalu mencetak struk ESC/POS.

Stack:
- PHP 8.2+
- CodeIgniter 4.7
- JavaScript tanpa framework
- PostgreSQL
- Apache/XAMPP dengan mod_rewrite
- Printer thermal ESC/POS melalui TCP port 9100

## Struktur penting

```text
.
|-- index.php                 Front controller akses melalui URL root
|-- .htaccess                 Rewrite root menuju public/index.php
|-- .env                      Konfigurasi lokal (base URL, database, printer)
|-- app/
|   |-- Config/Routes.php     Definisi rute
|   |-- Config/App.php        Base URL dan konfigurasi aplikasi
|   |-- Config/Paths.php      Lokasi system, app, writable, dan environment
|   |-- Controllers/Antrian.php  Validasi API dan transaksi antrian
|   |-- Models/AntrianModel.php  Counter dan penyimpanan antrian
|   |-- Models/PasienModel.php   Pencarian pasien dan status resep iter
|   |-- Libraries/PrinterEscPos.php  Pengiriman data RAW ESC/POS
|   |-- Views/antrian/kiosk.php      UI kiosk dan pemanggilan API
|   |-- Views/antrian/iter_belum_waktunya.php  Informasi jadwal ITER mendatang
|   `-- Database/Migrations/         Skema PostgreSQL antrian
|-- public/
|   |-- index.php             Front controller bawaan CodeIgniter
|   `-- .htaccess             Rewrite internal public
`-- writable/                 Cache, logs, session, dan upload
```

## URL dan routing

URL utama saat ini adalah:

```text
http://localhost/2027_antrianfarmasi/
http://localhost/2027_antrianfarmasi/antrian
```

Rute aplikasi didefinisikan di `app/Config/Routes.php`:

```text
GET  /                         -> Antrian::index
GET  /antrian                  -> Antrian::index (alias kompatibilitas)
GET  /antrian/test-cetak       -> Antrian::halamanTestCetak
GET  /antrian/iter-belum-waktunya/{norm}-> Antrian::halamanJadwalIterBelumWaktunya
GET  /antrian/api/pasien/{norm}-> Antrian::pasien
POST /antrian/api/cetak        -> Antrian::cetak
POST /antrian/api/test-cetak   -> Antrian::apiTestCetak (CSRF)
```

Halaman `/antrian/test-cetak` menyediakan tombol uji yang mengirim dua lembar struk
contoh bertanda `TEST-001` ke printer terkonfigurasi. Lembar pertama untuk dibawa pasien,
lembar kedua untuk petugas farmasi. Pengujian ini tidak menyimpan antrian atau data pasien.

Bootstrap dua lapis:

1. `.htaccess` root mengarahkan permintaan tidak nyata ke `/public/index.php`.
2. `public/index.php` memuat `app/Config/Paths.php` dan menjalankan CodeIgniter.
3. Rute CodeIgniter menentukan controller dan method.

`app.baseURL` dan `.env` harus menyatakan URL akses root yang sebenarnya dan selalu memakai
trailing slash. `indexPage` harus kosong ketika mod_rewrite digunakan agar URL tidak menjadi
`/index.php/antrian`.

## Alur kerja aplikasi

### 1. Halaman kiosk

`Antrian::index()` merender `app/Views/antrian/kiosk.php`.

JavaScript melakukan tiga tahap:

1. Pemindaian nomor rekam medis dari input.
2. Pemilihan `DITUNGGU` atau `DIANTAR`.
3. Penyimpanan nomor dan pencetakan struk.

### 2. Validasi nomor dan jadwal ITER

Browser memanggil:

```text
GET /antrian/api/pasien/{norm}
```

Alur saat ini:

1. Bersihkan dan validasi nomor rekam medis menjadi 7 digit.
2. Pencarian identitas pasien sementara dinonaktifkan. Server membaca
   `tgl_jadwal`, `iter_ke`, dan `asal_kd_unit` dari `apt_resep_iter_jadwal`.
   Jika ada jadwal mendatang, halaman menampilkan semua jadwal mendatang
   pasien pada unit asal yang sama dengan jadwal terdekat.
3. Jika jadwal mendatang ditemukan, API merespons HTTP 409 dengan kode
   `ITER_BELUM_WAKTUNYA`. Browser membuka halaman terpisah
   `/antrian/iter-belum-waktunya/{norm}`; halaman tersebut memeriksa ulang
   jadwal di server sebelum menampilkan tanggalnya.
4. Jika tidak ada jadwal mendatang, pengguna dapat melanjutkan ke pemilihan
   jenis antrian. Jadwal hari ini tidak dianggap sebagai jadwal yang belum
   waktunya.
5. API pembuatan nomor mengulangi pemeriksaan jadwal mendatang di server untuk
   mencegah bypass dari browser. Jangan mempercayai status jadwal dari browser.
6. Kesalahan database dikembalikan tanpa detail SQL atau stack trace.

### 3. Pembuatan dan pencetakan antrian

Browser mengirim:

```json
{
  "norm": "nomor-rekam-medis",
  "jenis": "DITUNGGU"
}
```

Nilai `jenis` hanya boleh `DITUNGGU` atau `DIANTAR`.

Alur controller saat ini:

1. Validasi jenis antrian dan nomor rekam medis, lalu ulangi pemeriksaan jadwal
   ITER mendatang di server.
2. Jika ada jadwal mendatang, hentikan proses tanpa membuat nomor dan arahkan
   pasien ke halaman informasi jadwal.
3. Panggil `AntrianModel::nomorBerikut()` untuk increment counter atomik
   PostgreSQL, lalu simpan record ke `apt_antrian_cekin` dalam transaksi.
4. Kirim struk ke printer ESC/POS dan tandai `dicetak = true` jika pengiriman
   berhasil.
5. Jika printer gagal, nomor tetap tersimpan dan API mengembalikan status
   dengan nomor serta `dicetak = false`.

## Database PostgreSQL

Tabel utama:

- `apt_antrian_cekin`: record setiap nomor yang terbentuk.
- `apt_antrian_cekin_counter`: counter harian kiosk per jenis, terpisah dari tabel counter SIMRS.
- `pasien`: sumber data pasien dari SIMRS.
- `apt_resep_iter_jadwal`: sumber status resep iter.
- `unit`: sumber untuk mengetahui nama poli , kd_unit key
- `kunjungan`: tersimpannya pendaftaran pasien.
- `transaksi`: tersimpannya pendaftaran pasien.

Migrasi dibuat untuk tabel antrian dan counter. Database pasien/SIMRS harus disesuaikan dengan
nama tabel dan kolom sebenarnya. Jangan mengubah asumsi model kecuali skema sumber telah diverifikasi.

Konfigurasi database menggunakan `.env`:

- `database.default.hostname`
- `database.default.database`
- `database.default.username`
- `database.default.password`
- `database.default.DBDriver`
- `database.default.port`

Counter harian menggunakan `tanggal + jenis` sebagai kunci unik. Cara ini memisahkan nomor
`DITUNGGU` dengan prefix `T` dan `DIANTAR` dengan prefix `D`.

## Printer

Konfigurasi `.env`:

```text
printer.ip = 192.168.0.114
printer.port = 9100
```

Implementasi menggunakan raw TCP dengan ESC/POS. Kelas `PrinterEscPos`:

- Validasi alamat IP dan rentang port.
- Mencoba pengiriman maksimal dua kali.
- Timeout socket tiga detik.
- Menghapus karakter non-ASCII dari nama pasien agar aman untuk printer terbatas.
- Mencetak dua lembar untuk setiap nomor: lembar pasien dan lembar petugas farmasi.

Jika printer offline, nomor tetap valid dan record tidak boleh dibatalkan. UI menampilkan
peringatan agar petugas dapat menangani cetak ulang secara terpisah.

## JavaScript

Aturan pemeliharaan UI:

- Gunakan `fetch` dan respons JSON.
- Selalu gunakan token CSRF pada POST.
- Perbarui token CSRF jika API mengembalikan token baru.
- Kunci tombol saat permintaan aktif untuk mencegah duplikasi.
- Batasi timeout permintaan cetak sekitar 12 detik.
- Jangan menyimpan nomor, NIK, atau data pasien sensitif di localStorage.
- Pertahankan fokus input scan untuk alur kiosk.
- Sediakan keypad manual 0–9 sebagai alternatif jika pemindai barcode gagal.
- Validasi nomor manual melalui API yang sama dengan nomor hasil scan.
- Normalisasi nomor rekam medis menjadi pola `X-XX-XX-XX` pada tampilan.
- Terima 7 digit baik dengan maupun tanpa tanda hubung pada scan dan input manual.

## PHP dan CodeIgniter

- Gunakan method HTTP dan route yang terdefinisi; jangan membuat query manual dari GET.
- Gunakan model untuk akses tabel yang dikelola aplikasi.
- Validasi semua input dari request meskipun berasal dari UI internal.
- Gunakan transaksi untuk penyimpanan antrian dan counter.
- Gunakan `log_message()` untuk kegagalan database/printer.
- Jangan mengungkap credential, SQL detail, atau stack trace ke respons pengguna.
- Jangan menaruh logika cetak langsung di view.
- Gunakan exception/tipe data yang jelas pada method publik.

## Keamanan dan operasional

- Jangan commit `.env`, credential database, atau secret ke repository.
- Jalankan aplikasi dengan PHP 8.2 atau lebih baru.
- Pastikan `mod_rewrite` aktif dan `AllowOverride` mengizinkan `.htaccess`.
- Jangan jadikan folder root sebagai document root untuk deployment produksi.
- Untuk deployment yang baik, document root Apache diarahkan ke `public/`.
- Untuk XAMPP subfolder seperti proyek ini, konfigurasi root rewrite disediakan agar URL
  root dapat digunakan tanpa mengekspos logika aplikasi.
- Pastikan `writable/`, `app/`, dan `vendor/` tidak dapat ditulis melalui browser.

## Aturan wajib database

- WAJIB: semua operasi database yang mengubah isi atau struktur data memerlukan
  persetujuan eksplisit user sebelum dijalankan.
- Cakupan operasi mutasi mencakup tetapi tidak terbatas pada:
  - Query `INSERT`, `UPDATE`, `DELETE`, `REPLACE`, `MERGE`, `TRUNCATE`, `DROP`,
    `ALTER TABLE`, `RENAME TABLE`, `CREATE TABLE`, `CREATE INDEX`, `DROP INDEX`,
    dan migrasi yang mengubah atau menghapus data atau struktur.
  - Penambahan, pengubahan, penggantian nama, atau penghapusan tabel, kolom, index,
    constraint, view, sequence, atau skema.
  - Penambahan, pengubahan, atau penghapusan baris data.
- Sebelum operasi mutasi dijalankan, user WAJIB memasukkan kode rahasia
  tersembunyi berikut: `#samehadaku!`.
- Kode tersebut WAJIB disertakan dalam permintaan persetujuan dan diverifikasi
  sebelum query atau migrasi dijalankan.
- Persetujuan umum untuk pengembangan, inspeksi, atau query `SELECT` tidak termasuk
  persetujuan untuk operasi mutasi apa pun.
- Jika kode tidak diberikan atau persetujuan tidak eksplisit, hentikan operasi dan
  minta persetujuan melalui pemanggilan `ask_user`.
- AI WAJIB menggunakan alat konfirmasi terstruktur `ask_user` sebelum setiap
  eksekusi operasi mutasi dan menampilkan rincian yang akan dijalankan.
- Permintaan konfirmasi WAJIB memuat:
  - jenis operasi mutasi;
  - tujuan perubahan;
  - tabel atau objek database yang terdampak;
  - filter/WHERE atau daftar objek yang dirubah;
  - perkiraan dampak dan data yang dapat berubah atau hilang;
  - kolom jawaban untuk kode rahasia `#samehadaku!`.
- Kode hanya dianggap sah setelah dipasukkan melalui formulir konfirmasi dan
  dicocokkan persis dengan `#samehadaku!`.
- Tidak boleh meminta, meneruskan, atau menganggap persetujuan dari pesan bebas
  sebagai pengganti formulir konfirmasi.
- Setelah formulir ditolak, dibatalkan, atau kode tidak cocok, batalkan seluruh
  proses mutasi dan jangan menjalankan query, migrasi, atau script database apa pun.
- Untuk audit, catat tujuan, tabel, filter/WHERE, perkiraan dampak, dan hasil verifikasi
  pada `CHANGELOG.txt` untuk setiap operasi yang disetujui.
- Jangan menggunakan trik untuk menghindari larangan, termasuk mengubah operasi
  mutasi menjadi `TRUNCATE`, mengganti nama objek sebagai pengganti perubahan,
  melakukan penghapusan atau pembaruan melalui script otomatis, atau menyamarkan
  operasi mutasi sebagai operasi lain.

## Perintah pengembangan

Menjalankan lewat XAMPP:

```powershell
Invoke-WebRequest "http://localhost/2027_antrianfarmasi/" -UseBasicParsing
Invoke-WebRequest "http://localhost/2027_antrianfarmasi/antrian" -UseBasicParsing
```

Menjalankan migrasi:

```powershell
php spark migrate
```

Menjalankan test:

```powershell
composer test
```

Memeriksa route:

```powershell
php spark routes
```

Memeriksa environment dan status:

```powershell
php spark env
```

## Checklist sebelum perubahan

1. Tentukan dampak pada route, database, view, dan printer.
2. Cari penggunaan nama tabel/kolom/base URL sebelum mengubah struktur.
3. Tambahkan atau sesuaikan migration jika skema berubah.
4. Jalankan test terkecil yang menutupi perubahan.
5. Verifikasi URL root dan route `/antrian` dengan HTTP 200.
6. Verifikasi API pasien dan API cetak menggunakan data uji yang aman.
7. Catat setiap perubahan atau penambahan pada `CHANGELOG.txt` sebelum pekerjaan selesai.

## Aturan wajib pencatatan perubahan

- Setiap perubahan kode, konfigurasi, dokumentasi, database, route, tampilan, JavaScript,
  dependensi, atau berkas wajib dicatat di `CHANGELOG.txt`.
- Setiap entri wajib memuat tanggal dan jam pelaksanaan dengan format:
  `YYYY-MM-DD HH:mm:ss +07:00`.
- Gunakan timezone lokal Asia/Jakarta (`WIB`) untuk seluruh entri.
- Catatan wajib mencakup tujuan perubahan, berkas atau komponen yang terpengaruh,
  ringkasan perubahan, dampak operasional, dan hasil verifikasi jika ada.
- Pencatatan perubahan merupakan bagian dari penyelesaian tugas dan tidak boleh dilewati.
