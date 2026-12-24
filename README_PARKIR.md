# Backend Sistem Parkir

Backend API untuk Sistem Manajemen Parkir menggunakan Laravel 11 dengan OCR.

## 🚀 Teknologi

- **Framework**: Laravel 11
- **Database**: MySQL
- **Authentication**: Laravel Sanctum
- **OCR**: Python FastAPI + EasyOCR (opsional)

## 📋 Fitur

### Autentikasi
- Login & Logout
- Token-based authentication (Sanctum)
- Role-based access (Admin & Petugas)

### Manajemen Master Data
- **Vehicles**: CRUD kendaraan
- **Tariffs**: CRUD tarif parkir per jenis kendaraan
- **Parking Areas**: CRUD area parkir

### Operasional Parkir
- **Check-in**: Catat kendaraan masuk
- **Check-out**: Catat kendaraan keluar dengan perhitungan biaya
- **Active Vehicles**: List kendaraan yang sedang parkir
- **History**: Riwayat transaksi parkir

### Pembayaran
- Multiple payment methods (Tunai, QRIS, E-Wallet)
- Automatic change calculation
- Payment history

### Dashboard & Reporting
- Dashboard statistics
- Daily reports
- Monthly reports
- Occupancy reports
- Revenue analysis

### OCR (Optional)
- Scan plat nomor kendaraan
- Manual correction support
- OCR logs

## 📁 Struktur Database

### Tables
1. **users** - User accounts (Admin & Petugas)
2. **vehicles** - Data kendaraan
3. **tariffs** - Tarif parkir per jenis kendaraan
4. **parking_areas** - Area parkir
5. **parking_transactions** - Transaksi parkir (check-in/out)
6. **payments** - Pembayaran
7. **ocr_logs** - Log scan OCR

## 🔧 Installation

### 1. Install Dependencies
```bash
composer install
```

### 2. Configure Environment
```bash
cp .env.example .env
php artisan key:generate
```

### 3. Configure Database
Edit file `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_parkir
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Run Migrations & Seeders
```bash
php artisan migrate:fresh --seed
```

### 5. Install Sanctum
```bash
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

### 6. Create Storage Link
```bash
php artisan storage:link
```

### 7. Start Server
```bash
php artisan serve
```

API akan berjalan di: `http://localhost:8000`

## 👤 Default Users

Setelah menjalankan seeder, berikut adalah user default:

| Email | Password | Role |
|-------|----------|------|
| admin@parkir.com | password | admin |
| petugas1@parkir.com | password | petugas |
| petugas2@parkir.com | password | petugas |

## 📡 API Endpoints

### Authentication
```
POST   /api/login              - Login
POST   /api/logout             - Logout (auth)
GET    /api/profile            - Get profile (auth)
POST   /api/register           - Register new user (admin only)
```

### Dashboard
```
GET    /api/dashboard          - Get dashboard statistics (auth)
```

### Vehicles
```
GET    /api/vehicles           - List vehicles (auth)
POST   /api/vehicles           - Create vehicle (auth)
GET    /api/vehicles/{id}      - Show vehicle detail (auth)
PUT    /api/vehicles/{id}      - Update vehicle (auth)
DELETE /api/vehicles/{id}      - Delete vehicle (auth)
```

### Tariffs
```
GET    /api/tariffs            - List tariffs (auth)
POST   /api/tariffs            - Create tariff (auth)
GET    /api/tariffs/{id}       - Show tariff (auth)
PUT    /api/tariffs/{id}       - Update tariff (auth)
DELETE /api/tariffs/{id}       - Delete tariff (auth)
```

### Parking Areas
```
GET    /api/parking-areas      - List areas (auth)
POST   /api/parking-areas      - Create area (auth)
GET    /api/parking-areas/{id} - Show area (auth)
PUT    /api/parking-areas/{id} - Update area (auth)
DELETE /api/parking-areas/{id} - Delete area (auth)
```

### Parking Operations
```
POST   /api/parking/check-in   - Check-in kendaraan (auth)
POST   /api/parking/check-out  - Check-out kendaraan (auth)
GET    /api/parking/active     - List active vehicles (auth)
GET    /api/parking/history    - Parking history (auth)
GET    /api/parking/{id}       - Show transaction detail (auth)
```

### Payments
```
POST   /api/payments           - Process payment (auth)
GET    /api/payments           - Payment history (auth)
GET    /api/payments/{id}      - Payment detail (auth)
```

### Reports
```
GET    /api/reports/daily      - Daily report (auth)
GET    /api/reports/monthly    - Monthly report (auth)
GET    /api/reports/occupancy  - Occupancy report (auth)
```

### OCR
```
POST   /api/ocr/scan           - Scan plate number (auth)
GET    /api/ocr/logs           - OCR logs (auth)
```

## 📝 API Usage Examples

### 1. Login
```bash
POST /api/login
Content-Type: application/json

{
  "email": "admin@parkir.com",
  "password": "password"
}

Response:
{
  "success": true,
  "message": "Login berhasil",
  "data": {
    "user": {...},
    "token": "1|xxx...",
    "token_type": "Bearer"
  }
}
```

### 2. Check-in
```bash
POST /api/parking/check-in
Authorization: Bearer {token}
Content-Type: application/json

{
  "plate_number": "B1234XYZ",
  "vehicle_type": "mobil",
  "area_id": 3,
  "owner_name": "John Doe"
}

Response:
{
  "success": true,
  "message": "Check-in berhasil",
  "data": {
    "id": 1,
    "vehicle_id": 1,
    "area_id": 3,
    "entry_time": "2024-01-15 08:00:00",
    "status": "active",
    ...
  }
}
```

### 3. Check-out
```bash
POST /api/parking/check-out
Authorization: Bearer {token}
Content-Type: application/json

{
  "plate_number": "B1234XYZ",
  "penalty": 0
}

Response:
{
  "success": true,
  "message": "Check-out berhasil",
  "data": {
    "id": 1,
    "exit_time": "2024-01-15 11:30:00",
    "duration_minutes": 210,
    "parking_fee": 16000,
    "penalty": 0,
    "total_fee": 16000,
    "status": "active",
    ...
  }
}
```

### 4. Process Payment
```bash
POST /api/payments
Authorization: Bearer {token}
Content-Type: application/json

{
  "transaction_id": 1,
  "payment_method": "tunai",
  "amount_received": 20000
}

Response:
{
  "success": true,
  "message": "Pembayaran berhasil",
  "data": {
    "id": 1,
    "transaction_id": 1,
    "amount": 16000,
    "amount_received": 20000,
    "change": 4000,
    "status": "paid",
    ...
  }
}
```

## 🎯 Business Rules

1. **Check-in Rules**:
   - Kendaraan tidak boleh check-in ganda (harus check-out dulu)
   - Area harus sesuai dengan jenis kendaraan
   - Area tidak boleh penuh
   - Tarif untuk jenis kendaraan harus tersedia

2. **Check-out Rules**:
   - Hanya kendaraan dengan transaksi aktif yang bisa check-out
   - Biaya dihitung otomatis berdasarkan durasi
   - Minimum 1 jam, pembulatan ke atas

3. **Payment Rules**:
   - Transaksi harus sudah check-out sebelum bayar
   - Untuk tunai, uang diterima harus >= total biaya
   - Tidak boleh double payment

4. **Tariff Calculation**:
   ```php
   $minutes = $entry_time->diffInMinutes($exit_time);
   $hours = max(1, ceil($minutes / 60));
   $parking_fee = $hours * $hourly_rate;
   $total = $parking_fee + $penalty;
   ```

## 🔐 Security

- API menggunakan Laravel Sanctum untuk autentikasi
- Semua endpoint (kecuali login) memerlukan token
- Password di-hash menggunakan bcrypt
- Role-based access control

## 🧪 Testing

Run tests (jika tersedia):
```bash
php artisan test
```

## 📦 OCR Integration (Optional)

Untuk mengintegrasikan dengan service OCR Python:

1. Install Python dependencies
2. Run FastAPI OCR service
3. Configure `.env`:
```env
OCR_SERVICE_URL=http://localhost:8001/api/ocr/scan
```

4. Uncomment OCR integration code di `OcrController.php`

## 🛠️ Troubleshooting

### Issue: Migration Error
```bash
php artisan migrate:fresh --seed
```

### Issue: Permission Error (Storage/Cache)
```bash
php artisan cache:clear
php artisan config:clear
chmod -R 775 storage bootstrap/cache
```

### Issue: Sanctum Token Not Working
Pastikan `APP_URL` di `.env` sesuai dengan URL API

## 📄 License

MIT License

## 👨‍💻 Developer

Backend Parkir API - Tugas Akhir Mobile 2

---

**Happy Coding! 🚗🅿️**
