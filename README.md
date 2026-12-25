# Ruang Stok

Aplikasi web untuk mencatat barang, memantau persediaan, dan mengelola inventaris dalam satu ruang kerja yang rapi. Setiap pengguna memiliki inventarisnya sendiri, sedangkan admin dapat memantau inventaris semua pengguna.

Dibangun dengan Laravel 13, Livewire 4, Tailwind CSS 4, dan MySQL/MariaDB.

## Fitur

- **Ringkasan inventaris:** total jenis barang, stok tersedia, barang yang perlu perhatian, dan nilai persediaan.
- **Pengelolaan barang:** tambah, ubah, dan hapus barang lengkap dengan SKU, satuan, harga, batas minimum, gambar, dan deskripsi Markdown.
- **Status stok otomatis:** tersedia, menipis, atau habis, dihitung dari jumlah dan batas minimum.
- **Penyesuaian cepat:** tambah atau kurangi stok langsung dari daftar barang.
- **Pencarian dan filter:** cari berdasarkan nama, SKU, atau deskripsi, lalu saring berdasarkan status.
- **Impor dan ekspor Excel:** impor XLSX, XLS, atau CSV, dan ekspor ke XLSX.
- **Bantuan AI:** buat usulan barang dari deskripsi singkat, tinjau, lalu simpan yang dipilih.
- **Akun dan profil:** pendaftaran dua tahap, login dengan username atau email, ubah identitas, password, dan foto profil.

### Hak akses

| Peran | Akses |
| --- | --- |
| Member | Mengelola inventaris miliknya sendiri |
| Admin | Melihat daftar pengguna, serta melihat dan mengekspor inventaris mereka tanpa bisa mengubahnya |

Pendaftaran melalui halaman daftar selalu menghasilkan akun member.

## Teknologi

| Bagian | Teknologi |
| --- | --- |
| Backend | PHP 8.4, Laravel 13, Livewire 4 |
| Tampilan | Blade, Tailwind CSS 4, Alpine.js, Vite 8 |
| Database | MySQL atau MariaDB |
| Excel | PhpSpreadsheet |
| Penyimpanan gambar | Disk lokal atau layanan yang kompatibel dengan S3 |
| Editor Markdown | Toast UI Editor |
| AI | OpenAI API (opsional) |
| Pengujian | PHPUnit, Playwright, Axe, Lighthouse |

## Instalasi

### Kebutuhan

- PHP 8.4.1 atau lebih baru, dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `gd`, `exif`, `zip`, `dom`, `simplexml`, `xmlreader`, dan `xmlwriter`
- Composer
- Node.js 22.12 atau lebih baru, beserta npm
- MySQL atau MariaDB

### Langkah

1. Clone repository dan pasang dependency.

   ```bash
   git clone https://github.com/panjieyna/ruang-stok.git
   cd ruang-stok
   composer install
   npm ci --ignore-scripts
   ```

2. Siapkan file environment. Di PowerShell, gunakan `Copy-Item` sebagai pengganti `cp`.

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Buat database.

   ```sql
   CREATE DATABASE ruang_stok CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. Sesuaikan `.env`.

   ```dotenv
   APP_URL=http://127.0.0.1:8000

   DB_DATABASE=ruang_stok
   DB_USERNAME=nama_pengguna_database
   DB_PASSWORD=password_database
   ```

5. Siapkan tabel, data contoh, dan aset, lalu jalankan aplikasi.

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   php artisan serve
   ```

Buka `http://127.0.0.1:8000`. Saat mengubah tampilan, jalankan `npm run dev` di terminal terpisah.

### HTTPS lokal di Windows (opsional)

Memerlukan XAMPP di `C:\xampp`. Jalankan setup satu kali, lalu nyalakan server HTTPS:

```powershell
.\setup-local-https.bat
.\start-https.bat
```

Aplikasi tersedia di `https://ruang-stok.test`. Setup menambahkan hostname tersebut ke file `hosts`, memasang sertifikat lokal, dan mengubah `APP_URL` di `.env`.

### Akun contoh

`migrate --seed` membuat dua akun dan beberapa contoh barang:

| Peran | Username | Password |
| --- | --- | --- |
| Admin | `admin` | `admin` |
| Member | `member` | `member` |

Akun ini hanya untuk penggunaan lokal. Ganti password-nya sebelum aplikasi dapat diakses orang lain.

## Impor Excel

Cara termudah adalah mengekspor inventaris, lalu memakai hasilnya sebagai template. Baris pertama harus memuat kolom berikut:

```text
name, sku, description, quantity, unit, price, min_stock
```

- Kolom `sku`, `description`, dan `price` boleh kosong.
- Maksimal 1.000 baris dan 10 MB per file.
- Formula Excel ditolak.
- Jika satu baris tidak valid, seluruh impor dibatalkan.

## Bantuan AI

Fitur ini opsional. Untuk mengaktifkannya, isi API key OpenAI di `.env`:

```dotenv
OPENAI_ENDPOINT=https://api.openai.com/v1
OPENAI_KEY=
OPENAI_MODEL=gpt-4o-mini
```

Tanpa API key, fitur lain tetap berjalan normal.

## Struktur proyek

Kode dikelompokkan per fitur:

```text
app/Features/
  Admin/      Daftar pengguna dan inventaris mereka
  Ai/         Usulan barang dari OpenAI
  Auth/       Login dan pendaftaran
  Profile/    Identitas, password, dan foto profil
  Stock/      Barang, status stok, serta impor dan ekspor
lang/id/                      Pesan berbahasa Indonesia
resources/views/livewire/     Tampilan setiap fitur
tests/                        Pengujian unit, fitur, dan browser
```

## Pengujian

```bash
php artisan test
```

Pengujian memakai SQLite di memori, sehingga database aplikasi tidak tersentuh.

| Perintah | Kegunaan |
| --- | --- |
| `composer test` | Menjalankan semua tes dan memastikan coverage `app/` 100%. Memerlukan PCOV, atau Xdebug dengan `XDEBUG_MODE=coverage` |
| `npm run test:browser` | Menguji alur utama dan aksesibilitas di browser |
| `npm run audit:pages` | Mengukur halaman dengan Lighthouse |

Dua perintah terakhir memerlukan server yang sedang berjalan, akun contoh, dan Chrome atau Edge. Atur lokasi browser melalui `CHROME_PATH`. Uji browser menambah dan menghapus barang percobaan, jadi jangan jalankan pada database production.

## Deployment

### Vercel

Repository ini memuat `Dockerfile`, `Caddyfile`, dan `vercel.json`, sehingga Vercel dapat menjalankan aplikasi sebagai container. Penyimpanan container bersifat sementara, jadi data disimpan di layanan lain:

- **Database:** layanan yang kompatibel dengan MySQL dan mendukung TLS, misalnya TiDB Cloud.
- **Gambar dan berkas unggahan:** layanan yang kompatibel dengan S3, misalnya Tigris atau Cloudflare R2.

1. Buat database, lalu buat bucket privat dan kunci akses yang hanya dapat membaca dan menulis di bucket tersebut.
2. Di bucket tersebut, tambahkan aturan CORS agar browser dapat mengunggah berkas:

   ```json
   [
     {
       "AllowedOrigins": ["https://domain-anda.vercel.app"],
       "AllowedMethods": ["PUT"],
       "AllowedHeaders": ["content-type", "x-amz-acl"]
     }
   ]
   ```

   Jika tersedia, tambahkan aturan lifecycle yang menghapus objek berawalan `livewire-tmp/` setelah 1 hari. Jangan terapkan aturan itu pada seluruh bucket, karena gambar pengguna akan ikut terhapus.

3. Impor repository ke Vercel dengan **Application Preset** `Container`, lalu isi environment variable berikut:

   | Nama | Isi |
   | --- | --- |
   | `APP_KEY` | Hasil `php artisan key:generate --show` |
   | `APP_URL` | Alamat aplikasi, diawali `https://` |
   | `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi database |
   | `STORAGE_ACCESS_KEY_ID`, `STORAGE_SECRET_ACCESS_KEY` | Kunci akses bucket |
   | `STORAGE_BUCKET` | Nama bucket |
   | `STORAGE_ENDPOINT` | Endpoint S3 tanpa nama bucket, misalnya `https://t3.storage.dev` untuk Tigris |
   | `STORAGE_REGION` | Opsional, bawaannya `auto` |
   | `OPENAI_KEY` | Opsional, untuk bantuan AI |

   Pengaturan production lainnya sudah ada di `Dockerfile`.

4. Siapkan tabel dan akun admin dari komputer Anda. Simpan koneksi database production di `.env.production` (tidak ikut ke repository), termasuk `MYSQL_ATTR_SSL_CA` yang berisi lokasi file sertifikat CA, lalu jalankan:

   ```bash
   php artisan migrate --force --env=production
   php artisan admin:create --env=production
   ```

Jalankan kembali `migrate` setiap kali ada migrasi baru. Migrasi tidak berjalan otomatis saat deploy.

### Server sendiri

1. Arahkan document root web server ke folder `public/`.
2. Atur environment production:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-anda.com
   FORCE_HTTPS=true
   SESSION_SECURE_COOKIE=true
   ```

3. Isi koneksi database dan buat `APP_KEY` satu kali dengan `php artisan key:generate`. Jangan menggantinya pada setiap deploy.
4. Pasang dependency, bangun aset, dan siapkan database:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci --ignore-scripts
   npm run build
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```

5. Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis oleh web server.

Hal yang perlu diperhatikan:

- Gambar barang dan foto profil disimpan di `storage/app/public`. Gunakan penyimpanan yang tidak terhapus saat deploy ulang, atau pakai layanan yang kompatibel dengan S3 melalui `PUBLIC_DISK_DRIVER=cloud`.
- Jika aplikasi berada di belakang reverse proxy, isi `TRUSTED_PROXIES` dengan alamat IP proxy tersebut.
- Aplikasi memerlukan HTTPS di production.
- Jangan menjalankan seeder di production. Buat akun admin dengan `php artisan admin:create`.
- Simpan nilai rahasia hanya di environment server, bukan di repository.
