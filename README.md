# RuangSekolah — Portal Akademik SMK 1 (Laravel 11 & 12)

Paket final Laravel untuk proyek **RuangSekolah (SMK 1)** tanpa kebutuhan database MySQL (penyimpanan JSON lokal di `storage/app/ruangsekolah_smk1_data.json`).

## Akun Aktif Siap Pakai
- **Guru**: `budi.santoso@gmail.com` / `guru12345`
- **Siswa 1**: `dimas.pratama@gmail.com` / `siswa1234`
- **Siswa 2**: `nadia.kusuma@gmail.com` / `siswa1234`
- **Orang Tua**: `ratna.dewi@gmail.com` / `ortu12345`

## Cara Pasang
1. Ekstrak `ruangsekolah-smk1-final.zip`.
2. Salin folder `app/`, `bootstrap/`, `resources/`, `routes/`, dan `README.md` ke dalam folder `ruangsekolah-app/` (pilih Replace).
3. Pastikan file `.env` di dalam `ruangsekolah-app/` memiliki:
   ```env
   SESSION_DRIVER=file
   CACHE_STORE=file
   ```
4. Jalankan di terminal:
   ```powershell
   cd ruangsekolah-app
   php artisan optimize:clear
   php artisan serve
   ```
5. Buka `http://127.0.0.1:8000`.
