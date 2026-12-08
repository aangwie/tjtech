# WhatsApp Gateway (Baileys) — Multi Session

Gateway ini mendukung **satu sesi WhatsApp per tenant/admin**. Session ID dibuat
oleh aplikasi Laravel dengan format `user-{id_admin}`, misalnya `user-2`.

## Menjalankan

```bash
cd whatsapp-gateway
npm install
npm start          # sama dengan: node server.js
```

Port default `3000`, bisa diubah dengan environment `PORT`.

## Base URL

Aplikasi Laravel (menu **WhatsApp Gateway → Konfigurasi WhatsApp**) memakai
nilai **Base URL** berupa host saja:

```
http://gateway.billnesia.com
```

`/server.js` hanyalah nama file entry point Node.js di hosting, **bukan** bagian
dari Base URL. Jika terlanjur diisi, aplikasi otomatis membuang bagian tersebut.

Gateway ini mendaftarkan endpoint di **root** dan juga di path **`/server.js`**,
sehingga keduanya tetap bisa diakses:

```
http://gateway.billnesia.com
http://gateway.billnesia.com/server.js
```

Aplikasi Laravel mendukung dua gaya API gateway: gaya **device**
(`/status/{device}`, `/qr/{device}`, `/disconnect/{device}`) dan gaya
**multi-session** (`/status?session=`, `/qr`, `/connect`, `/logout`).

> Penting: pastikan reverse proxy/Node.js App meneruskan request
> `/status`, `/connect`, `/send`, dan `/logout` ke proses Node ini.
> Jangan hanya menyajikan file `server.js` sebagai file statis.

## Endpoint

Semua endpoint menerima `session` (query untuk GET, JSON body untuk POST).
Jika tidak diisi, dipakai session `default`.

| Method | Path | Keterangan |
| ------ | ---- | ---------- |
| GET | `/` | Health check |
| GET | `/status?session=user-2` | Status + QR (data URL) sesi |
| GET | `/sessions` | Daftar semua sesi |
| POST | `/connect` | Mulai sesi / tampilkan QR |
| POST | `/qr` | Ambil QR sesi |
| POST | `/send` | Kirim pesan `{session, number, message}` |
| POST | `/logout` | Putuskan sesi & hapus auth |

Contoh kirim:

```bash
curl -X POST http://gateway.billnesia.com/server.js/send \
  -H "Content-Type: application/json" \
  -d '{"session":"user-2","number":"6281234567890","message":"Halo"}'
```

## Penyimpanan sesi

Kredensial tiap sesi disimpan di folder `auth/{session}` dan otomatis
di-ignore oleh Git. Folder ini berisi kredensial login WhatsApp — jangan
dibagikan.
