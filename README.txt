LAST HOPE ROLEPLAY - Website Whitelist Karakter
================================================

Alur:
1. DAFTAR  → insert ke tabel `whitelist` (nama karakter)
2. LOGIN   → cek tabel `accounts` (pName + pPassword)
3. Dashboard setelah login / daftar

Setup:
1. Upload semua file ke hosting
2. Edit config.php (DB_HOST, DB_USER, DB_PASS, DB_NAME)
3. Jalankan di phpMyAdmin jika kolom belum ada:

   ALTER TABLE whitelist ADD COLUMN phone_number BIGINT NOT NULL DEFAULT 0;
   ALTER TABLE whitelist ADD COLUMN ip VARCHAR(45) NOT NULL DEFAULT '';

Catatan:
- Login memakai password yang sama dengan password akun di dalam game
- Password di accounts dicek case-insensitive (sesuai server)
- Format nama: Nama_Nama
