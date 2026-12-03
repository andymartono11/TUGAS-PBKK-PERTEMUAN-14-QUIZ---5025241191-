# PBKK Pertemuan 14 (QUIZ) — Latihan Web Framework TIKETIN CodeIgniter

**TIKETIN** adalah aplikasi pemesanan tiket acara berbasis web yang menghubungkan pembeli, penyelenggara acara, administrator, dan petugas validasi tiket dalam satu sistem.

| Identitas | Keterangan |
|---|---|
| Nama | Antonius Andy Martono |
| NRP | 5025241191 |
| Kelas | PBKK-C |
| Pertemuan | 14 (QUIZ) |

## Tujuan

Proyek ini bertujuan menerapkan framework CodeIgniter 4 untuk membangun sistem pemesanan tiket digital. TIKETIN membantu pengguna menemukan acara seperti konser, seminar, workshop, dan festival, melakukan pemesanan serta memperoleh tiket elektronik. Di sisi pengelola, sistem mempermudah pengaturan kuota, pemantauan transaksi, dan validasi kehadiran peserta sehingga proses tidak perlu dilakukan secara manual.

## Teknologi dan arsitektur

### Teknologi yang digunakan

| Teknologi | Fungsi |
|---|---|
| CodeIgniter 4 dan PHP | Framework dan bahasa pemrograman backend |
| MySQL/MariaDB | Penyimpanan data akun, acara, tiket, dan transaksi |
| HTML, CSS, Bootstrap | Antarmuka web |
| JavaScript | Interaksi antarmuka dan QR Code |
| Composer | Pengelolaan dependency PHP |

### Arsitektur MVC

Aplikasi menerapkan pola **Model–View–Controller (MVC)** untuk memisahkan pengelolaan data, tampilan, dan logika permintaan pengguna. Aturan bisnis transaksi dipisahkan ke dalam service agar lebih mudah dipahami dan dipelihara.

```mermaid
flowchart TD
    A[Browser pengguna] --> B[Routing]
    B --> C[Controller]
    C --> D[Model dan Query Builder]
    C --> E[Booking Service]
    D --> F[(MySQL / MariaDB)]
    E --> F
    C --> G[View]
    G --> A
```

| Komponen | Peran dalam aplikasi |
|---|---|
| [Routes.php](app/Config/Routes.php) | Mengarahkan URL dan permintaan HTTP ke controller |
| [Portal.php](app/Controllers/Portal.php) | Memproses login, pemesanan, dashboard, dan hak akses |
| [EventModel.php](app/Models/EventModel.php) dan [UserModel.php](app/Models/UserModel.php) | Mendefinisikan model data acara dan pengguna |
| [portal.php](app/Views/portal.php) | Menampilkan halaman customer dan pengelola |
| [BookingService.php](app/Services/BookingService.php) | Mengatur reservasi, pembayaran, penerbitan tiket, dan check-in |
| [PdfService.php](app/Services/PdfService.php) | Menghasilkan e-ticket dan laporan PDF |
| [Database](app/Database/) | Migrasi struktur tabel dan penyediaan data demo |
| [tiketin.css](public/css/tiketin.css) dan [ticket-qr.js](public/css/ticket-qr.js) | Mengatur tampilan dan QR Code |

### Peran pengguna dan fitur

TIKETIN menerapkan pembagian hak akses berdasarkan peran pengguna. Setiap peran memiliki tanggung jawab berbeda.

| Peran | Fitur utama |
|---|---|
| **Customer** | Registrasi, login, cari dan filter acara, pilih tiket, booking, simulasi pembayaran, riwayat pesanan, dan unduh e-ticket PDF |
| **Administrator** | Kelola akun dan role, kelola acara dan kategori tiket, pantau transaksi, validasi tiket, dan laporan penjualan |
| **Event Organizer** | Kelola acara miliknya, atur harga serta kuota, lihat pesanan dan kehadiran, ekspor laporan |
| **Ticket Officer** | Validasi token tiket dan check-in peserta pada acara yang ditugaskan |

### Alur kerja pemesanan tiket

```mermaid
flowchart TD
    A[Customer memilih event] --> B[Pilih kategori dan jumlah tiket]
    B --> C[Booking: stok direservasi]
    C --> D{Pembayaran dalam 15 menit?}
    D -->|Ya| E[Status Paid]
    D -->|Tidak| F[Status Expired]
    F --> G[Stok dikembalikan]
    E --> H[E-ticket dan token unik]
    H --> I[Petugas memvalidasi tiket]
    I --> J[Status Used]
```

1. **Pencarian acara:** customer melihat daftar acara yang dipublikasikan dan dapat mencari berdasarkan nama atau kategori.
2. **Pemesanan:** customer memilih kategori tiket, jumlah, dan nama peserta. Sistem memeriksa ketersediaan stok, menghitung total, serta membuat booking berstatus `Pending`.
3. **Reservasi:** stok ditahan selama 15 menit. Jika booking kedaluwarsa, stok dikembalikan ketika proses pengecekan kedaluwarsa dijalankan.
4. **Pembayaran:** customer memilih metode simulasi QRIS, transfer, atau virtual account. Booking berubah menjadi `Paid` dan stok dipindahkan dari reservasi ke terjual.
5. **E-ticket:** sistem membuat satu tiket elektronik dengan token unik untuk setiap tiket yang dibeli. Customer dapat melihat QR Code dan mengunduh PDF.
6. **Check-in:** petugas memvalidasi token. Tiket yang valid berubah menjadi `Used` sehingga pemakaian ulang ditolak.

### Contoh skenario pemesanan

Pada data demo, customer membeli dua tiket Regular untuk Surabaya Music Fest dengan harga Rp150.000 per tiket.

| Rincian | Jumlah |
|---|---:|
| 2 tiket Regular | Rp300.000 |
| Biaya admin per booking | Rp5.000 |
| **Total pembayaran** | **Rp305.000** |

Jika kuota awal adalah 100 tiket, setelah booking tersedia 98 tiket dan 2 tiket direservasi. Ketika pembayaran berhasil, kedua tiket tersebut menjadi tiket terjual. Jika pembayaran tidak diselesaikan dan booking kedaluwarsa, kedua tiket kembali tersedia. Contoh ini merupakan ilustrasi aturan bisnis, bukan klaim tentang transaksi pada video.

### Struktur database

| Tabel | Data yang disimpan |
|---|---|
| `users` | Akun, password yang di-hash, role, status aktif |
| `events` | Nama acara, kategori, lokasi, waktu, penyelenggara, status |
| `tickets` | Kategori tiket, harga, kuota, reservasi, jumlah terjual |
| `bookings` | Kode booking, pembeli, jumlah, total, status dan batas pembayaran |
| `payments` | Metode, jumlah, dan waktu pembayaran |
| `etickets` | Token unik, status validasi, dan waktu check-in |
| `event_officers` | Hubungan antara acara dan petugas yang ditugaskan |

### Aturan bisnis dan batasan implementasi

- **Konsistensi transaksi:** proses booking, pembayaran, dan check-in menggunakan database transaction. Jika proses gagal, perubahan dibatalkan melalui rollback.
- **Pencegahan kelebihan penjualan:** pemeriksaan stok dan row locking pada MySQL/MariaDB membantu menjaga konsistensi ketika ada pemesanan bersamaan.
- **Keamanan akses:** password disimpan dalam bentuk hash; controller memeriksa role dan kepemilikan data sebelum menjalankan tindakan tertentu.
- **Validasi satu kali:** tiket berstatus `Used` tidak dapat digunakan kembali; petugas hanya dapat memvalidasi acara yang ditugaskan.
- **Pengelolaan acara:** status `draft`, `published`, dan `archived` memungkinkan pengaturan publikasi tanpa menghapus riwayat transaksi.
- **Batasan:** pembayaran masih merupakan simulasi lokal, bukan integrasi payment gateway nyata. Pengiriman tiket melalui email dan pengujian keamanan produksi belum diimplementasikan. Pemindaian dari gambar QR bergantung pada dukungan browser.

## Hasil demo

### 1. Video demonstrasi aplikasi TIKETIN

Video berikut merupakan bukti demonstrasi aplikasi yang disertakan bersama source code tugas.

| Informasi | Keterangan |
|---|---|
| File | `VIDEO-DEMO.mp4` |
| Format | MP4 |
| Durasi | 58 detik |

**[Tonton atau unduh video demo TIKETIN](./img/VIDEO-DEMO.mp4)**

Sebagai panduan memahami aplikasi, alur customer dimulai dari pencarian acara, pemilihan tiket, booking, pembayaran simulasi, hingga penerbitan e-ticket. Pengelola menggunakan dashboard sesuai perannya untuk mengatur acara, memantau transaksi, dan melakukan validasi tiket. Penjelasan ini merujuk pada implementasi source code; video merupakan bukti demo yang terpisah.
