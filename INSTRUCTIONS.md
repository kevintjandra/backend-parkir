# Instruksi Penggunaan Backend Parkir

## 📋 Persyaratan Sistem

- PHP >= 8.3
- MySQL >= 5.7 atau MariaDB >= 10.3
- Composer
- Laragon (Recommended untuk Windows)

## 🚀 Setup Project

### 1. Clone/Setup Project
```bash
cd E:\TAmobile2\backend-parkir
```

### 2. Install Dependencies
```bash
composer install
```

### 3. Setup Environment
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Konfigurasi Database
Buat database `db_parkir` di MySQL melalui SQLyog atau phpMyAdmin, lalu edit `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_parkir
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Jalankan Migration & Seeder
```bash
php artisan migrate:fresh --seed
```

### 6. Create Storage Link
```bash
php artisan storage:link
```

### 7. Start Server
```bash
php artisan serve
```

API siap digunakan di: **http://localhost:8000**

## 👤 Default Login Credentials

### Admin
- Email: `admin@parkir.com`
- Password: `password`

### Petugas
- Email: `petugas1@parkir.com`
- Password: `password`

- Email: `petugas2@parkir.com`
- Password: `password`

## 🧪 Testing API

### Menggunakan Postman
1. Import file `Parkir_API.postman_collection.json`
2. Set variable `base_url` = `http://localhost:8000/api`
3. Login terlebih dahulu untuk mendapatkan token
4. Token akan otomatis tersimpan di collection variable
5. Gunakan endpoint lainnya dengan authentication Bearer token

### Manual Testing dengan curl

#### 1. Login
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@parkir.com",
    "password": "password"
  }'
```

Response akan berisi token yang digunakan untuk request selanjutnya.

#### 2. Get Dashboard (dengan token)
```bash
curl -X GET http://localhost:8000/api/dashboard \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

#### 3. Check-in Kendaraan
```bash
curl -X POST http://localhost:8000/api/parking/check-in \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "plate_number": "B1234XYZ",
    "vehicle_type": "motor",
    "area_id": 1,
    "owner_name": "John Doe"
  }'
```

#### 4. Check-out Kendaraan
```bash
curl -X POST http://localhost:8000/api/parking/check-out \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "plate_number": "B1234XYZ",
    "penalty": 0
  }'
```

#### 5. Process Payment
```bash
curl -X POST http://localhost:8000/api/payments \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "transaction_id": 1,
    "payment_method": "tunai",
    "amount_received": 20000
  }'
```

## 📊 Data Default Setelah Seeding

### Tariff (Tarif Parkir)
| Jenis Kendaraan | Tarif per Jam | Denda Tiket Hilang |
|----------------|---------------|-------------------|
| Motor | Rp 2.000 | Rp 20.000 |
| Mobil | Rp 4.000 | Rp 50.000 |
| Bus | Rp 10.000 | Rp 100.000 |
| Truk | Rp 8.000 | Rp 80.000 |

### Parking Areas
- Area Motor A (Kapasitas: 50)
- Area Motor B (Kapasitas: 50)
- Area Mobil A (Kapasitas: 30)
- Area Mobil B (Kapasitas: 30)
- Area Bus (Kapasitas: 10)
- Area Truk (Kapasitas: 15)

## 🔄 Alur Penggunaan Sistem

### Flow Check-in
1. Petugas scan/input plat nomor kendaraan
2. Pilih jenis kendaraan (motor/mobil/bus/truk)
3. Pilih area parkir yang sesuai
4. Sistem validasi:
   - Cek apakah kendaraan sudah parkir
   - Cek kapasitas area
   - Cek kesesuaian jenis kendaraan dengan area
5. Sistem catat waktu masuk dan buat transaksi aktif

### Flow Check-out
1. Petugas scan/input plat nomor kendaraan
2. Sistem cari transaksi aktif
3. Sistem hitung durasi parkir
4. Sistem hitung biaya (pembulatan ke atas, min 1 jam)
5. Tambahkan denda jika ada (tiket hilang)
6. Tampilkan total biaya
7. Proses pembayaran

### Flow Payment
1. Pilih transaksi yang sudah checkout
2. Pilih metode pembayaran (tunai/QRIS/e-wallet)
3. Jika tunai, input jumlah uang diterima
4. Sistem hitung kembalian
5. Sistem update status transaksi menjadi completed

## 🛠️ Troubleshooting

### Error: "SQLSTATE[HY000] [2002] Connection refused"
- Pastikan MySQL sudah running di Laragon
- Cek konfigurasi DB di file `.env`

### Error: "Class 'Laravel\Sanctum\...' not found"
```bash
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan migrate
```

### Error: Permission denied (storage/logs)
```bash
chmod -R 775 storage bootstrap/cache
```

### Clear Cache
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### Reset Database
```bash
php artisan migrate:fresh --seed
```

## 📱 Integrasi dengan Mobile App (Expo)

Base URL untuk API: `http://localhost:8000/api` atau `http://YOUR_IP:8000/api`

Headers yang diperlukan:
```
Content-Type: application/json
Accept: application/json
Authorization: Bearer {token}
```

Contoh Axios config:
```javascript
import axios from 'axios';

const api = axios.create({
  baseURL: 'http://localhost:8000/api',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  }
});

// Add token to every request
api.interceptors.request.use(config => {
  const token = getToken(); // Get from AsyncStorage
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export default api;
```

## 📝 Catatan Penting

1. **Token Expiration**: Token Sanctum secara default tidak expire. Untuk production, sebaiknya set expiration.

2. **CORS**: Jika mobile app berjalan di device/emulator berbeda, tambahkan CORS configuration.

3. **Storage**: Foto plat nomor disimpan di `storage/app/public/ocr`. Pastikan storage link sudah dibuat.

4. **Tarif**: Perubahan tarif tidak mempengaruhi transaksi yang sudah berjalan (snapshot tarif).

5. **Validation**: Semua input sudah divalidasi di backend. Mobile app tinggal tampilkan error message.

## 🔐 Security Notes

- Password di-hash menggunakan bcrypt
- API menggunakan token-based authentication
- Role-based access control (admin vs petugas)
- Input validation untuk mencegah SQL injection
- File upload validation untuk OCR images

## 📞 Support

Jika ada pertanyaan atau issues, silakan dokumentasikan di README atau contact developer.

---
**Sistem Parkir v1.0 - Tugas Akhir Mobile 2**
