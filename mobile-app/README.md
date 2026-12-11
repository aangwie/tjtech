# TJTech Mobile

Aplikasi Android TJTech untuk memantau operasional layanan internet dari
genggaman. Dibangun dengan **Flutter** dan **Material 3**, memakai aksen
**putih, emerald, dan rose** di atas netral **zinc**.

Versi saat ini: **26.12.1** (build 261201).

## Fitur

Aplikasi hanya menampilkan tiga menu utama:

1. **Dashboard** — ringkasan pendapatan bulan berjalan, total pelanggan,
   pelanggan aktif, tagihan belum dibayar, tingkat pembayaran, tagihan
   terbaru, dan pelanggan terbaru.
2. **Manajemen Pelanggan** — pencarian, filter status, detail pelanggan,
   tambah, ubah, dan hapus data pelanggan (tersimpan lokal selama sesi).
3. **Tagihan** — ringkasan tagihan, filter status, daftar tagihan per bulan,
   detail tagihan, serta aksi *Tandai Lunas* / *Batalkan Pembayaran*.

Data yang tampil adalah data contoh (demo) yang dibangkitkan otomatis, sehingga
aplikasi bisa langsung dicoba tanpa backend. Struktur data sudah disiapkan agar
mudah dihubungkan ke API Laravel TJTech.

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
├── app.dart                     # MaterialApp + penyedia state
├── main.dart                    # Inisialisasi locale & runApp
├── core/app_info.dart           # Nama, versi, tagline
├── data/
│   ├── app_store.dart           # State & operasi CRUD (ChangeNotifier)
│   ├── app_scope.dart           # InheritedNotifier untuk akses state
│   └── demo_data.dart           # Data contoh pelanggan & tagihan
├── models/                      # Customer, Invoice
├── screens/
│   ├── home_shell.dart          # Navigasi 3 menu
│   ├── dashboard/
│   ├── customers/
│   └── invoices/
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

Prasyarat: Flutter 3.50+, Android SDK, dan JDK 17/21.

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

Pada rilis **26.12.1**, ketiga APK tersebut diunggah ke halaman *Releases*
GitHub dengan nama:

- `TJTech-26.12.1-armeabi-v7a.apk`
- `TJTech-26.12.1-arm64-v8a.apk`
- `TJTech-26.12.1-x86_64.apk`

> APK rilis ini ditandatangani dengan debug key bawaan Flutter dan ditujukan
> untuk pengujian/internal. Untuk publikasi ke Play Store, buat keystore
> rilis sendiri lalu sesuaikan `android/app/build.gradle.kts`.

## Integrasi API (rencana)

`AppStore` adalah satu-satunya sumber data untuk seluruh layar. Untuk memakai
data asli, cukup ganti isi `AppStore` dengan pemanggilan HTTP ke Laravel
(misalnya `GET /api/customers` dan `GET /api/invoices`) lalu panggil
`notifyListeners()` setelah data diterima. Tampilan tidak perlu diubah.

## Pengujian

```bash
flutter test
```

Tes mencakup tampilan tiga menu, navigasi antar-layar, pembukaan detail
pelanggan/tagihan, dan form tambah pelanggan pada ukuran layar ponsel.
