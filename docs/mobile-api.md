# API Mobile BillNet

API ini dipakai aplikasi Android BillNet (`mobile-app/`) untuk membaca dan
mengubah data pelanggan serta tagihan. Seluruh endpoint mengembalikan JSON:

```json
{ "success": true, "message": "...", "data": {} }
```

Jika gagal, `success` bernilai `false`, `message` berisi pesan yang aman
ditampilkan ke pengguna, dan `errors` (opsional) berisi kesalahan validasi.

## Autentikasi

1. `POST /api/login`
   ```json
   { "email": "admin@domain.com", "password": "rahasia" }
   ```
   Respons berisi `data.token`, `data.expires_at`, dan `data.user`.
2. Kirim token pada setiap permintaan:
   ```
   Authorization: Bearer <token>
   Accept: application/json
   ```
3. Token berlaku 30 hari dan otomatis tidak berlaku jika password pengguna
   berubah. Tidak ada tabel tambahan — payload dienkripsi dengan `APP_KEY`.

Akun harus sudah memiliki `email_verified_at`. Login mobile tidak memakai
Cloudflare Turnstile (hanya berlaku untuk login web).

## Endpoint

| Metode | Endpoint | Body / Query | Keterangan |
| --- | --- | --- | --- |
| `POST` | `/api/login` | `email`, `password` | Terbitkan token |
| `GET` | `/api/me` | — | Profil pengguna |
| `POST` | `/api/logout` | — | Akhiri sesi (token stateless) |
| `GET` | `/api/stats` | — | Jumlah pelanggan tersambung dan putus |
| `GET` | `/api/customers` | `search`, `status=all\|active\|inactive` | Daftar pelanggan |
| `POST` | `/api/customers` | `name`, `internet_number`, `pppoe_username`, `pppoe_password`, `monthly_price`, `phone`, `profile`, `address`, `is_active` | Tambah pelanggan |
| `PUT` | `/api/customers/{id}` | `name`, `internet_number`, `monthly_price`, `phone`, `profile`, `address`, `is_active` | Ubah pelanggan |
| `DELETE` | `/api/customers/{id}` | — | Hapus pelanggan |
| `GET` | `/api/invoices` | `status=all\|paid\|unpaid`, `month`, `year`, `customer_id`, `search` | Daftar tagihan |
| `PATCH` | `/api/invoices/{id}/paid` | `{ "paid": true\|false }` | Lunas / batal lunas |

### Statistik koneksi

`GET /api/stats` mengembalikan:

```json
{
  "success": true,
  "message": "Statistik koneksi pelanggan dimuat.",
  "data": {
    "total_customers": 120,
    "connected_customers": 98,
    "disconnected_customers": 22,
    "router_connected": true,
    "source": "router"
  }
}
```

Jika router Mikrotik tidak dapat dijangkau, `router_connected` bernilai
`false` dan `source` bernilai `database`; jumlah tersambung memakai status
pelanggan aktif di database sebagai perkiraan. Hasil disimpan di cache
selama 60 detik per tenant.

### Notifikasi WhatsApp saat lunas

Ketika `PATCH /api/invoices/{id}/paid` mengubah tagihan dari belum lunas
menjadi **lunas**, server utama mengirim notifikasi WhatsApp pembayaran ke
nomor pelanggan memakai konfigurasi WhatsApp tenant. Respons menyertakan:

```json
"whatsapp": {
  "sent": true,
  "message": "Notifikasi WhatsApp terkirim."
}
```

Jika nomor HP belum diisi atau gateway WhatsApp belum dikonfigurasi,
tagihan tetap ditandai lunas dan `whatsapp.sent` bernilai `false` beserta
alasannya pada `whatsapp.message`.

Pembatasan data mengikuti `TenantScope`:

- **superadmin** melihat seluruh data;
- **admin** melihat data dengan `admin_id` miliknya;
- **operator** melihat data milik admin induknya dan pelanggan dengan
  `operator_id` miliknya.

## Deployment

Kode API berada di:

```
app/Http/Controllers/Api/
app/Http/Middleware/AuthenticateApiToken.php
app/Support/ApiToken.php
routes/api.php
```

Tidak ada migrasi baru. Setelah kode terpasang di server:

```bash
php artisan route:clear
php artisan config:clear
php artisan optimize:clear
```

Pastikan `APP_KEY` sudah diisi dan `https://pay.mufind.net` memakai HTTPS.
Uji cepat:

```bash
curl -X POST https://pay.mufind.net/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@domain.com","password":"rahasia"}'
```

Jika respons masih `404`, kode backend belum terpasang di server tersebut.
