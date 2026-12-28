# Last Hope Roleplay - Whitelist (Vercel)

## Deploy ke Vercel

1. Upload folder ini ke GitHub (repo baru)
2. Buka https://vercel.com → Import Project → pilih repo
3. Di Environment Variables, isi:

```
DB_HOST = IP atau hostname MySQL Server Ryzen
DB_USER = username mysql
DB_PASS = password mysql
DB_NAME = nama database
DB_PORT = 3306
```

4. Deploy

## Penting
- Database MySQL harus **boleh diakses dari luar** (remote MySQL)
- Kalau DB_HOST = localhost → **tidak akan jalan** di Vercel
- Pakai IP publik / hostname Server Ryzen
- User MySQL harus boleh login dari `%` atau IP Vercel (bukan hanya localhost)

## Lokal test
```
npm install
cp .env.example .env.local
# edit .env.local
npm run dev
```
