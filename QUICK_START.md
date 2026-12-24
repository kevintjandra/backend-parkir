# 🚀 Quick Start Guide - Backend Parkir

## Prerequisites
- ✅ Laragon (atau XAMPP/WAMP)
- ✅ PHP 8.3+
- ✅ MySQL 5.7+
- ✅ Composer
- ✅ SQLyog (optional, untuk manage database)

## 5-Minute Setup

### 1. Database Setup (SQLyog)
```sql
CREATE DATABASE db_parkir CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Install & Run
```bash
# Install dependencies (jika belum)
composer install

# Copy environment
cp .env.example .env

# Generate key
php artisan key:generate

# Run migrations & seeders
php artisan migrate:fresh --seed

# Create storage link
php artisan storage:link

# Start server
php artisan serve
```

✅ **API Ready at:** `http://localhost:8000/api`

## 🧪 Quick Test

### Test 1: Login (Get Token)
**Endpoint:** `POST /api/login`

**Request:**
```json
{
  "email": "admin@parkir.com",
  "password": "password"
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Login berhasil",
  "data": {
    "user": {
      "id": 1,
      "name": "Admin Parkir",
      "email": "admin@parkir.com",
      "role": "admin"
    },
    "token": "1|xxxxxxxxxxxxxxx",
    "token_type": "Bearer"
  }
}
```

**Copy the token** untuk request selanjutnya!

### Test 2: Get Dashboard
**Endpoint:** `GET /api/dashboard`

**Headers:**
```
Authorization: Bearer {your_token}
Accept: application/json
```

**Expected Response:**
```json
{
  "success": true,
  "data": {
    "summary": {
      "vehicles_entry_today": 0,
      "active_vehicles": 0,
      "today_revenue": 0,
      ...
    },
    "recent_transactions": [],
    ...
  }
}
```

### Test 3: Check-in Kendaraan
**Endpoint:** `POST /api/parking/check-in`

**Headers:**
```
Authorization: Bearer {your_token}
Content-Type: application/json
```

**Request:**
```json
{
  "plate_number": "B1234XYZ",
  "vehicle_type": "motor",
  "area_id": 1,
  "owner_name": "Test User"
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Check-in berhasil",
  "data": {
    "id": 1,
    "vehicle": {...},
    "area": {...},
    "entry_time": "2024-01-15 10:00:00",
    "status": "active"
  }
}
```

### Test 4: Check-out Kendaraan
**Endpoint:** `POST /api/parking/check-out`

**Request:**
```json
{
  "plate_number": "B1234XYZ",
  "penalty": 0
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Check-out berhasil",
  "data": {
    "id": 1,
    "exit_time": "2024-01-15 13:30:00",
    "duration_minutes": 210,
    "parking_fee": 8000,
    "total_fee": 8000,
    "status": "active"
  }
}
```

### Test 5: Process Payment
**Endpoint:** `POST /api/payments`

**Request:**
```json
{
  "transaction_id": 1,
  "payment_method": "tunai",
  "amount_received": 10000
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Pembayaran berhasil",
  "data": {
    "id": 1,
    "amount": 8000,
    "amount_received": 10000,
    "change": 2000,
    "status": "paid"
  }
}
```

## 📱 Test dengan Postman

### Import Collection
1. Open Postman
2. Click **Import**
3. Select file: `Parkir_API.postman_collection.json`
4. Set environment variable:
   - `base_url` = `http://localhost:8000/api`

### Auto-Login
Collection sudah dikonfigurasi untuk:
- ✅ Auto-save token setelah login
- ✅ Auto-inject token ke semua request
- ✅ Organized by feature

### Test Flow
1. **Auth → Login** (akan auto-save token)
2. **Dashboard → Get Dashboard** (test authentication)
3. **Parking → Check-In** (create transaction)
4. **Parking → Check-Out** (calculate fee)
5. **Payments → Process Payment** (complete)

## 🔍 Check Data in Database

### Via SQLyog
```sql
-- Check users
SELECT * FROM users;

-- Check tariffs
SELECT * FROM tariffs;

-- Check parking areas
SELECT * FROM parking_areas;

-- Check active transactions
SELECT * FROM parking_transactions WHERE status = 'active';

-- Check today's revenue
SELECT SUM(amount) as total 
FROM payments 
WHERE DATE(payment_time) = CURDATE() 
AND status = 'paid';
```

## ⚡ Common Commands

### Clear Cache
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

### Reset Database
```bash
php artisan migrate:fresh --seed
```

### View Routes
```bash
php artisan route:list
```

### Check Database Connection
```bash
php artisan migrate:status
```

## 🐛 Troubleshooting

### Error: "Connection refused"
```bash
# Check MySQL is running in Laragon
# Or restart Laragon MySQL service
```

### Error: "Class not found"
```bash
composer dump-autoload
```

### Error: "Permission denied"
```bash
# Windows (run as admin)
icacls storage /grant Everyone:F /T
icacls bootstrap/cache /grant Everyone:F /T
```

### Error: "Token mismatch"
```bash
# Clear cache & restart
php artisan config:clear
php artisan cache:clear
# Restart server
```

## 📊 Default Data After Seeding

### Users (3)
| Email | Password | Role |
|-------|----------|------|
| admin@parkir.com | password | admin |
| petugas1@parkir.com | password | petugas |
| petugas2@parkir.com | password | petugas |

### Tariffs (4)
| Type | Hourly Rate | Lost Ticket Fee |
|------|-------------|-----------------|
| motor | Rp 2.000 | Rp 20.000 |
| mobil | Rp 4.000 | Rp 50.000 |
| bus | Rp 10.000 | Rp 100.000 |
| truk | Rp 8.000 | Rp 80.000 |

### Parking Areas (6)
| Name | Type | Capacity |
|------|------|----------|
| Area Motor A | motor | 50 |
| Area Motor B | motor | 50 |
| Area Mobil A | mobil | 30 |
| Area Mobil B | mobil | 30 |
| Area Bus | bus | 10 |
| Area Truk | truk | 15 |

## ✅ Ready for Mobile Development!

Your API is now ready to integrate with:
- React Native (Expo)
- Flutter
- Kotlin/Swift Native
- Any HTTP client

**Base URL:** `http://localhost:8000/api` (development)  
**Auth:** Bearer Token (Sanctum)  
**Format:** JSON

---

**Happy Coding! 🚗🅿️**

Need help? Check:
- `README_PARKIR.md` - Full documentation
- `INSTRUCTIONS.md` - Detailed setup
- `PROJECT_STRUCTURE.md` - Code structure
- `SUMMARY.md` - Project overview
