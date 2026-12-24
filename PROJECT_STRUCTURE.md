# Struktur Project Backend Parkir

## 📂 Direktori Utama

```
backend-parkir/
├── app/
│   ├── Http/
│   │   └── Controllers/
│   │       └── Api/
│   │           ├── AuthController.php          # Login, logout, register
│   │           ├── DashboardController.php     # Dashboard statistics
│   │           ├── OcrController.php           # OCR scan plat
│   │           ├── ParkingAreaController.php   # CRUD area parkir
│   │           ├── ParkingController.php       # Check-in, check-out
│   │           ├── PaymentController.php       # Process payment
│   │           ├── ReportController.php        # Reports (daily, monthly, occupancy)
│   │           ├── TariffController.php        # CRUD tarif
│   │           └── VehicleController.php       # CRUD kendaraan
│   └── Models/
│       ├── User.php                            # User model (Admin, Petugas)
│       ├── Vehicle.php                         # Vehicle model
│       ├── Tariff.php                          # Tariff model
│       ├── ParkingArea.php                     # Parking area model
│       ├── ParkingTransaction.php              # Transaction model
│       ├── Payment.php                         # Payment model
│       └── OcrLog.php                          # OCR log model
├── database/
│   ├── migrations/                             # Database migrations
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 2026_12_23_102759_create_vehicles_table.php
│   │   ├── 2026_12_23_102817_create_tariffs_table.php
│   │   ├── 2026_12_23_102818_create_parking_areas_table.php
│   │   ├── 2026_12_23_102822_create_parking_transactions_table.php
│   │   ├── 2026_12_23_102826_create_payments_table.php
│   │   └── 2026_12_23_102831_create_ocr_logs_table.php
│   └── seeders/                                # Database seeders
│       ├── DatabaseSeeder.php                  # Main seeder
│       ├── UserSeeder.php                      # User seeder (admin, petugas)
│       ├── TariffSeeder.php                    # Tariff seeder
│       └── ParkingAreaSeeder.php               # Parking area seeder
├── routes/
│   ├── api.php                                 # API routes
│   └── web.php                                 # Web routes
├── storage/
│   └── app/
│       └── public/
│           └── ocr/                            # OCR images storage
├── .env                                        # Environment config
├── .env.example                                # Environment template
├── README_PARKIR.md                            # Main documentation
├── INSTRUCTIONS.md                             # Setup instructions
├── PROJECT_STRUCTURE.md                        # This file
└── Parkir_API.postman_collection.json          # Postman collection

```

## 🗄️ Database Schema

### Tables

#### 1. users
```sql
- id: bigint PK
- name: varchar
- email: varchar (unique)
- password: varchar
- role: enum('admin', 'petugas')
- status: boolean
- timestamps
```

#### 2. vehicles
```sql
- id: bigint PK
- plate_number: varchar (unique)
- vehicle_type: enum('motor', 'mobil', 'bus', 'truk')
- owner_name: varchar (nullable)
- timestamps
```

#### 3. tariffs
```sql
- id: bigint PK
- vehicle_type: enum('motor', 'mobil', 'bus', 'truk')
- initial_rate: decimal
- hourly_rate: decimal
- lost_ticket_fee: decimal
- status: boolean
- timestamps
```

#### 4. parking_areas
```sql
- id: bigint PK
- area_name: varchar
- capacity: integer
- vehicle_type: enum('motor', 'mobil', 'bus', 'truk')
- status: boolean
- timestamps
```

#### 5. parking_transactions
```sql
- id: bigint PK
- vehicle_id: FK → vehicles
- area_id: FK → parking_areas
- tariff_id: FK → tariffs
- entry_user_id: FK → users
- exit_user_id: FK → users (nullable)
- entry_time: datetime
- exit_time: datetime (nullable)
- duration_minutes: integer (nullable)
- parking_fee: decimal
- penalty: decimal
- total_fee: decimal
- status: enum('active', 'completed', 'cancelled')
- timestamps
```

#### 6. payments
```sql
- id: bigint PK
- transaction_id: FK → parking_transactions
- payment_method: enum('tunai', 'qris', 'e-wallet')
- amount: decimal
- amount_received: decimal (nullable)
- change: decimal (nullable)
- status: enum('pending', 'paid', 'failed')
- payment_time: datetime (nullable)
- timestamps
```

#### 7. ocr_logs
```sql
- id: bigint PK
- user_id: FK → users
- detected_plate: varchar (nullable)
- confirmed_plate: varchar
- confidence: float (nullable)
- image_path: varchar (nullable)
- timestamps
```

## 🔗 Relationships

### User
- hasMany ParkingTransaction (entry_user_id)
- hasMany ParkingTransaction (exit_user_id)
- hasMany OcrLog

### Vehicle
- hasMany ParkingTransaction
- hasOne activeTransaction

### Tariff
- hasMany ParkingTransaction

### ParkingArea
- hasMany ParkingTransaction
- hasMany activeTransactions

### ParkingTransaction
- belongsTo Vehicle
- belongsTo ParkingArea (area)
- belongsTo Tariff
- belongsTo User (entryUser)
- belongsTo User (exitUser)
- hasOne Payment

### Payment
- belongsTo ParkingTransaction

### OcrLog
- belongsTo User

## 🎯 Controllers Overview

### AuthController
- `login()` - Authenticate user
- `logout()` - Logout user
- `profile()` - Get user profile
- `register()` - Create new user (admin only)

### DashboardController
- `index()` - Get dashboard statistics

### VehicleController (Resource)
- `index()` - List all vehicles
- `store()` - Create vehicle
- `show($id)` - Show vehicle detail
- `update($id)` - Update vehicle
- `destroy($id)` - Delete vehicle

### TariffController (Resource)
- `index()` - List all tariffs
- `store()` - Create tariff
- `show($id)` - Show tariff
- `update($id)` - Update tariff
- `destroy($id)` - Delete tariff

### ParkingAreaController (Resource)
- `index()` - List all areas
- `store()` - Create area
- `show($id)` - Show area detail
- `update($id)` - Update area
- `destroy($id)` - Delete area

### ParkingController
- `checkIn()` - Check-in kendaraan
- `checkOut()` - Check-out kendaraan
- `active()` - List active vehicles
- `history()` - Parking history
- `show($id)` - Transaction detail

### PaymentController
- `store()` - Process payment
- `index()` - Payment history
- `show($id)` - Payment detail

### ReportController
- `daily()` - Daily report
- `monthly()` - Monthly report
- `occupancy()` - Occupancy report

### OcrController
- `scan()` - Scan plate number
- `logs()` - OCR logs

## 🔐 Middleware & Authentication

### Authentication
- Laravel Sanctum untuk token-based auth
- Middleware: `auth:sanctum`
- Token stored di header: `Authorization: Bearer {token}`

### Role Access
- Admin: Full access
- Petugas: Limited access (no tariff/area management)

## 📊 Business Logic

### Check-in Process
1. Validasi input (plate, vehicle_type, area_id)
2. Cek atau buat kendaraan baru
3. Cek transaksi aktif (tidak boleh double check-in)
4. Validasi area (status, kapasitas, jenis kendaraan)
5. Ambil tarif aktif sesuai jenis kendaraan
6. Buat transaksi dengan status 'active'

### Check-out Process
1. Validasi input (plate)
2. Cari kendaraan berdasarkan plat
3. Cari transaksi aktif
4. Set exit_time
5. Hitung durasi dan biaya:
   ```php
   $minutes = $entry->diffInMinutes($exit);
   $hours = max(1, ceil($minutes / 60));
   $fee = $hours * $hourly_rate;
   $total = $fee + $penalty;
   ```
6. Update transaksi (belum completed, menunggu payment)

### Payment Process
1. Validasi transaksi sudah checkout
2. Hitung kembalian (jika tunai)
3. Buat/update payment record
4. Update status transaksi menjadi 'completed'

## 🧪 Testing Checklist

- [ ] Login admin & petugas
- [ ] Dashboard statistics
- [ ] CRUD vehicles
- [ ] CRUD tariffs
- [ ] CRUD parking areas
- [ ] Check-in normal
- [ ] Check-in validations (double, full, wrong type)
- [ ] Check-out normal
- [ ] Check-out with penalty
- [ ] Payment tunai
- [ ] Payment QRIS/e-wallet
- [ ] Daily report
- [ ] Monthly report
- [ ] Occupancy report
- [ ] OCR scan (optional)

## 📈 Performance Considerations

1. **Database Indexes**
   - vehicles.plate_number (unique)
   - users.email (unique)
   - parking_transactions.status
   - parking_transactions.entry_time
   - payments.transaction_id

2. **Eager Loading**
   - Gunakan `with()` untuk menghindari N+1 query
   - Contoh: `ParkingTransaction::with(['vehicle', 'area', 'tariff'])`

3. **Caching**
   - Cache tariff list (jarang berubah)
   - Cache parking area list

## 🚀 Deployment Notes

### Production Checklist
- [ ] Set `APP_ENV=production`
- [ ] Set `APP_DEBUG=false`
- [ ] Generate secure `APP_KEY`
- [ ] Configure proper database credentials
- [ ] Setup CORS for mobile app
- [ ] Configure file storage (S3, etc)
- [ ] Setup queue for OCR processing
- [ ] Configure logging
- [ ] Setup backup strategy
- [ ] SSL certificate for HTTPS

### Environment Variables
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.parkir.com
DB_HOST=production-db-host
DB_DATABASE=db_parkir_prod
# ... other production configs
```

---

**Project Created: December 2026**  
**Laravel Version: 11.x**  
**PHP Version: 8.3+**
