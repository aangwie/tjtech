# BillNet Mobile

Aplikasi Android **BillNet** untuk memantau operasional layanan internet dari
genggaman. Dibangun dengan **Flutter** dan **Material 3**, memakai aksen
**putih, emerald, dan rose** di atas netral **zinc**.

Versi saat ini: **26.12.4** (build 261204). Aplikasi terhubung ke backend
Laravel di **`https://pay.mufind.net`**.

## Fitur

Aplikasi menampilkan empat menu utama:

1. **Dashboard** — ringkasan pendapatan bulan berjalan, total pelanggan,
   pelanggan tersambung, pelanggan putus, pelanggan aktif, tagihan belum
   dibayar, tingkat pembayaran, tagihan terbaru, dan pelanggan terbaru.
2. **Manajemen Pelanggan** — pencarian, filter status, detail pelanggan,
   tambah, ubah, dan hapus data pelanggan.
3. **Tagihan** — ringkasan tagihan, filter status, daftar tagihan per bulan,
   detail tagihan, serta aksi *Tandai Lunas* / *Batalkan Pembayaran*.
4. **Monitor** — pemantauan jaringan langsung dari Mikrotik:
   - **PPPoE Monitoring** — status online/offline pelanggan, IP, uptime,
     profile, serta trafik unduh/unggah. Diperbarui otomatis tiap 5 detik.
   - **DHCP Leases** — alamat IP, MAC, hostname, status, dan masa berlaku
     lease.
   - **Static User** — daftar user hotspot terdaftar beserta profile dan
     pemakaian datanya.
   - **Simple Queue** — limit bandwidth dan trafik realtime per queue,
     diperbarui otomatis tiap 5 detik.

Setiap halaman Monitor memiliki pencarian, tarik-untuk-muat-ulang, indikator
status router, dan penanda waktu pembaruan terakhir.

Saat tagihan ditandai **Lunas** dari aplikasi, server utama otomatis
mengirim notifikasi WhatsApp pembayaran ke nomor pelanggan. Status
pengiriman ditampilkan pada pesan setelah aksi berhasil.

Jumlah **Tersambung** dan **Putus** diambil dari API `/api/stats`. Bila
router Mikrotik dapat dijangkau, server menghitung sesi PPPoE aktif; bila
tidak, jumlah pelanggan aktif di database dipakai sebagai perkiraan.

## API

Semua perubahan dikirim ke server melalui API mobile BillNet:

| Metode | Endpoint | Keterangan |
| --- | --- | --- |
| `POST` | `/api/login` | Masuk dan memperoleh token (berlaku 30 hari) |
| `GET` | `/api/me` | Profil pengguna untuk sesi aktif |
| `POST` | `/api/logout` | Mengakhiri sesi |
| `GET` | `/api/stats` | Jumlah pelanggan tersambung dan putus |
| `GET` | `/api/customers` | Daftar pelanggan (`search`, `status`) |
| `POST` | `/api/customers` | Tambah pelanggan |
| `PUT` | `/api/customers/{id}` | Ubah pelanggan |
| `DELETE` | `/api/customers/{id}` | Hapus pelanggan |
| `GET` | `/api/invoices` | Daftar tagihan (`status`, `month`, `year`) |
| `PATCH` | `/api/invoices/{id}/paid` | Tandai lunas / batalkan pembayaran |
| `GET` | `/api/monitor` | Ringkasan jumlah data monitor |
| `GET` | `/api/monitor/pppoe` | Status online/offline pelanggan PPPoE |
| `GET` | `/api/monitor/dhcp-leases` | Daftar DHCP lease |
| `GET` | `/api/monitor/static-users` | Daftar static user hotspot |
| `GET` | `/api/monitor/simple-queues` | Daftar simple queue + rate |

Token dikirim melalui header `Authorization: Bearer <token>`. Endpoint
terlindungi otomatis memfilter data sesuai tenant pemilik akun (admin,
operator, atau superadmin), sama seperti aplikasi web.

Jika server belum dapat dijangkau, halaman masuk menyediakan tombol
**Coba mode demo** yang menampilkan data contoh lokal tanpa mengubah data
server.

## Tema

| Peran | Warna |
| --- | --- |
| Kanvas / permukaan | Putih `#FFFFFF` dan zinc `#FAFAFA` |
| Aksen utama | Emerald `#059669` / `#10B981` |
| Aksen status | Rose `#F43F5E` / `#E11D48` |
| Teks & netral | Zinc `#18181B` – `#71717A` |

Material 3 aktif (`useMaterial3: true`), dengan `ColorScheme` khusus, kartu
bersudut lembut, dan `NavigationBar` / `NavigationRail` adaptif.

## Struktur Proyek

```
lib/
├── app.dart                     # MaterialApp, auth gate, splash
├── main.dart                    # Inisialisasi locale & runApp
├── core/app_info.dart           # Nama, versi, tagline
├── data/
│   ├── api_client.dart          # Klien HTTP API mobile
│   ├── app_store.dart           # State, sesi, operasi CRUD
│   ├── app_scope.dart           # InheritedNotifier untuk akses state
│   ├── demo_data.dart           # Data contoh untuk mode demo
│   └── token_store.dart         # Penyimpanan token di perangkat
├── models/                      # AppUser, Customer, Invoice, ConnectionStats,
│                                #   MonitorData
├── screens/
│   ├── auth/login_screen.dart   # Halaman masuk & mode demo
│   ├── home_shell.dart          # Navigasi 4 menu
│   ├── dashboard/
│   ├── customers/
│   ├── invoices/
│   └── monitor/                 # PPPoE, DHCP, Static User, Queue
├── theme/                       # Palet & tema Material 3
├── utils/formatters.dart        # Format rupiah, tanggal, periode
└── widgets/                     # Komponen UI bersama
```

## Menjalankan

```bash
cd mobile-app
flutter pub get
flutter run
```

Prasyarat: Flutter 3.50+, Android SDK, dan JDK 17/21. Untuk masuk ke data
asli, gunakan akun BillNet yang emailnya sudah diverifikasi.

## Build APK

APK dipisah per ABI agar ukurannya optimal:

```bash
flutter build apk --release --split-per-abi
```

Hasil build:

```
build/app/outputs/flutter-apk/app-armeabi-v7a-release.apk   # Android 32-bit (v7)
build/app/outputs/flutter-apk/app-arm64-v8a-release.apk     # Android 64-bit (v8)
build/app/outputs/flutter-apk/app-x86_64-release.apk        # Emulator x86_64
```

Pada rilis **26.12.4**, ketiga APK disalin ke folder `release/` dengan nama:

- `BillNet-26.12.4-armeabi-v7a.apk`
- `BillNet-26.12.4-arm64-v8a.apk`
- `BillNet-26.12.4-x86_64.apk`

> APK rilis ini ditandatangani dengan debug key bawaan Flutter dan ditujukan
> untuk pengujian/internal. Untuk publikasi ke Play Store, buat keystore
> rilis sendiri lalu sesuaikan `android/app/build.gradle.kts`.

## Backend

API mobile berada di repository Laravel yang sama:

- `routes/api.php`
- `app/Http/Controllers/Api/*`
- `app/Http/Middleware/AuthenticateApiToken.php`
- `app/Support/ApiToken.php`

Agar aplikasi dapat memakai data asli, kode backend versi ini harus sudah
terpasang di server `pay.mufind.net` (tidak ada perubahan skema database
tambahan; token API bersifat stateless dan memakai `APP_KEY` yang sudah ada).
Setelah terpasang, jalankan:

```bash
php artisan route:clear
php artisan config:clear
php artisan optimize:clear
```

## Pengujian

```bash
flutter test
```

Tes mencakup halaman masuk, validasi form, mode demo, tampilan empat menu,
navigasi antar-layar, pembukaan detail pelanggan/tagihan, form tambah
pelanggan, halaman Monitor, serta pemetaan respons API.
