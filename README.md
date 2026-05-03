# VoteSphere - Aplikasi Polling & Voting

Platform polling modern berbasis PHP + SQLite dengan tampilan dark mode premium.

## Struktur Direktori

```
polling-app/
├── public/           # Document root web server
│   ├── index.php     # Halaman utama
│   ├── create.php    # Buat polling baru
│   ├── poll.php      # Halaman voting (butuh kode akses)
│   ├── join.php      # Form masukkan kode akses
│   ├── manage.php    # Panel kelola polling
│   └── .htaccess     # Apache rewrite rules
├── includes/
│   ├── db.php        # Database & helper functions
│   ├── header.php    # Template header
│   └── footer.php    # Template footer
├── db/               # SQLite database (auto-created)
│   └── polling.db
└── nginx.conf        # Contoh konfigurasi Nginx
```

## Requirement

- PHP 8.0+ dengan ekstensi PDO & SQLite
- Web server: Apache (dengan mod_rewrite) atau Nginx
- Izin tulis ke direktori `db/`

## Instalasi

### Apache
1. Copy folder ke document root
2. Pastikan `mod_rewrite` aktif
3. Set document root ke `/polling-app/public`
4. Berikan izin tulis ke `db/`:
   ```bash
   mkdir -p polling-app/db
   chmod 755 polling-app/db
   ```

### Nginx
1. Sesuaikan `nginx.conf` dengan domain dan path Anda
2. Aktifkan konfigurasi dan restart Nginx

### PHP Built-in Server (Development)
```bash
cd polling-app/public
php -S localhost:8080
```
Buka http://localhost:8080

## Fitur

- **Kode Akses Unik** — Setiap polling dilindungi 6-karakter kode acak
- **URL Unik** — UUID berbeda untuk setiap polling
- **3 Tipe Polling** — Pilihan tunggal, multi pilihan, sistem rating
- **Hasil Real-time** — Bar chart dinamis dengan persentase
- **Kontrol Visibilitas** — Pilih kapan hasil ditampilkan
- **Batas Waktu** — Polling otomatis tutup sesuai jadwal
- **Komentar** — Pemilih bisa menyertakan komentar
- **Reaksi** — Emoji reactions pada polling
- **Panel Kelola** — Tutup, buka kembali, reset, atau hapus polling
- **Grafik Aktivitas** — Chart partisipasi 7 hari terakhir
- **Anti-Duplikat** — Cookie-based untuk mencegah voting berulang
- **Tanpa Login** — Tidak perlu registrasi apapun
- **Responsif** — Tampil baik di mobile & desktop
