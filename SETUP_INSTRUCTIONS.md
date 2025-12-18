# 🚀 Instruksi Setup Aplikasi Jurnal

## 📋 Langkah-langkah Setup

### 1. **Setup Database**
Jalankan file SQL berikut di phpMyAdmin atau MySQL command line:

#### Untuk Database Baru:
```sql
-- Jalankan file: install_database.sql
```

#### Untuk Database yang Sudah Ada (Pilih salah satu):

**Opsi 1 - Minimal Update (Recommended):**
```sql
-- Jalankan file: minimal_update.sql
```

**Opsi 2 - Step by Step:**
```sql
-- Jalankan file: step_by_step_update.sql (jalankan setiap step secara terpisah)
```

**Opsi 3 - Manual (jika ada error):**
```sql
-- Jalankan satu per satu:
ALTER TABLE `users` ADD COLUMN `status` varchar(20) DEFAULT 'active';
ALTER TABLE `users` ADD COLUMN `full_name` varchar(100) DEFAULT NULL;
ALTER TABLE `users` ADD COLUMN `email` varchar(100) DEFAULT NULL;
UPDATE `users` SET `status` = 'active' WHERE `status` IS NULL;
```

### 2. **Konfigurasi Database**
Pastikan file `includes/config_simple.php` memiliki konfigurasi database yang benar:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'Db_jurnal');
```

### 3. **Setup Direktori**
Pastikan direktori berikut ada dan memiliki permission write:
- `uploads/` - untuk file upload
- `uploads/projects/` - untuk dokumen proyek
- `logs/` - untuk log aktivitas

### 4. **Login Default**
Setelah setup database, gunakan kredensial berikut:
- **Username**: `admin`
- **Password**: `admin123`

## 🔧 Troubleshooting

### Error: "Table doesn't exist"
- Pastikan sudah menjalankan file SQL setup
- Cek nama database di konfigurasi

### Error: "Unknown column"
- Jalankan file `update_existing_tables.sql`
- Pastikan semua kolom sudah ditambahkan

### Error: "Permission denied"
- Set permission 755 untuk direktori uploads dan logs
- Pastikan web server bisa menulis ke direktori tersebut

## 📁 Struktur File yang Diperbaiki

### ✅ **Keamanan yang Diperbaiki:**
1. **Prepared Statements** - Mencegah SQL Injection
2. **CSRF Protection** - Token keamanan di form
3. **Input Validation** - Validasi semua input
4. **File Upload Security** - Validasi tipe dan ukuran file
5. **Session Security** - Timeout dan validasi session

### ✅ **Fitur Baru yang Ditambahkan:**
1. **Audit Trail** - Log semua aktivitas
2. **Notification System** - Notifikasi real-time
3. **File Management** - Upload dokumen yang aman
4. **Client Management** - Manajemen klien
5. **Project Tracking** - Tracking proyek yang lebih detail

### ✅ **Database Schema Baru:**
- `users` - Data pengguna dengan kolom lengkap
- `clients` - Data klien
- `projects` - Data proyek (menggantikan proyek)
- `project_documents` - Dokumen proyek
- `project_approvals` - Persetujuan proyek
- `audit_logs` - Log aktivitas
- `notifications` - Notifikasi sistem

## 🎯 Fitur yang Masih Perlu Dikembangkan

### 🔄 **Yang Perlu Diperbaiki:**
1. **Responsive Design** - Mobile compatibility
2. **Search & Filter** - Pencarian proyek
3. **Export Reports** - Export ke PDF/Excel
4. **Email Notifications** - Notifikasi via email
5. **Dashboard Analytics** - Grafik dan statistik

### 📱 **UI/UX Improvements:**
1. **Loading States** - Loading indicators
2. **Error Handling** - Error messages yang lebih baik
3. **Form Validation** - Validasi real-time
4. **Accessibility** - ARIA labels dan keyboard navigation

## 🚀 Cara Menjalankan

1. **Setup Database** - Jalankan file SQL
2. **Konfigurasi** - Update config file
3. **Upload Files** - Upload ke web server
4. **Set Permissions** - Set permission direktori
5. **Test Login** - Login dengan admin/admin123

## 📞 Support

Jika ada masalah, cek:
1. Error logs di direktori `logs/`
2. PHP error logs
3. Database connection
4. File permissions

---
**© 2024 Aplikasi Jurnal - Sistem Manajemen Proyek**
