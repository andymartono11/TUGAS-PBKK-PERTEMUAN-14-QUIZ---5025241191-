# PBKK Pertemuan 14 (QUIZ) — Latihan Web Framework TIKETIN CodeIgniter

| Identitas | Keterangan |
|---|---|
| Nama | Antonius Andy Martono |
| NRP | 5025241191 |
| Kelas | PBKK-C |
| Pertemuan | 14 (QUIZ) |

## Tujuan

Membangun platform pemesanan tiket berbasis web menggunakan CodeIgniter 4. TIKETIN menyediakan pencarian acara, reservasi tiket, simulasi pembayaran, penerbitan e-ticket, pengelolaan acara serta validasi kehadiran berdasarkan peran pengguna.

## Teknologi dan arsitektur

Aplikasi menggunakan PHP, CodeIgniter 4, MySQL/MariaDB, HTML, CSS dan JavaScript dengan pola MVC serta service untuk aturan bisnis.

| Komponen | Peran |
|---|---|
| [Routes](app/Config/Routes.php) | Memetakan URL ke controller |
| [Portal](app/Controllers/Portal.php) | Menangani permintaan pengguna dan hak akses |
| [Models](app/Models/) | Akses data pengguna dan acara |
| [View](app/Views/portal.php) | Antarmuka customer dan pengelola |
| [BookingService](app/Services/BookingService.php) | Reservasi stok, pembayaran, e-ticket dan check-in |
| [PdfService](app/Services/PdfService.php) | Pembuatan dokumen PDF |
| [Database](app/Database/) | Migrasi tabel dan data demo |

Customer dapat memilih event dan kategori tiket, memesan, lalu melakukan simulasi pembayaran. Booking menahan stok selama 15 menit; pembayaran menghasilkan e-ticket dengan token unik. Admin mengelola data, organizer mengelola event miliknya, dan ticket officer memvalidasi tiket sesuai penugasan. Tiket yang sudah digunakan tidak dapat digunakan kembali. Pembayaran bersifat simulasi lokal, bukan transaksi uang sungguhan.

## Hasil demo

### 1. Video demonstrasi aplikasi TIKETIN

[Buka atau unduh video demo](./img/VIDEO-DEMO.mp4) (MP4, 58 detik).
