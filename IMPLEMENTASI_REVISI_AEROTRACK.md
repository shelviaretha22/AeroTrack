# AeroTrack — Revisi Struktur Kerja Sama, Brand, dan Tenant

## Ringkasan perubahan

- Satu Kerja Sama Induk menyimpan banyak Brand.
- Satu Brand menyimpan banyak Tenant.
- Periode kerja sama dan data Berita Acara final disimpan per Tenant.
- Data lama dari `kerja_samas.brand`, tanggal periode, dan dokumen BA dipetakan ke Brand/Tenant saat migration.
- Dashboard Kerja Sama menampilkan Brand dan Tenant secara bertingkat; aksi Detail/Edit/Hapus tetap berada di induk.
- Dashboard Tenant menampilkan mitra, Brand, dan Tenant dengan fitur sorting/pencarian yang telah ada.
- Form Kerja Sama hanya mengelola mitra, tanggal pengajuan, dan PIC Commercial.
- Form Tenant dibagi menjadi Slide Data Brand dan Slide Data Tenant.
- Lokasi dapat dipilih untuk setiap Tenant.
- BA draft dibuat per Tenant, BA final diunggah dan dibuka per Tenant.
- Kontrak dapat dibuat per Tenant dan dapat diakhiri lebih awal dengan tanggal serta alasan.
- Penghapusan induk/brand/tenant ditolak bila ada kontrak atau BA final (penghapusan induk juga ditolak bila ada riwayat aktivasi).

## File yang ditambahkan/diubah

### Migration baru
- `2026_11_29_120000_create_brands_and_extend_tenants.php`
- `2026_11_29_120100_add_early_termination_to_kontraks.php`

### Model
- `Brand.php`
- `KerjaSama.php`
- `Tenant.php`
- `Kontrak.php`

### Controller dan routes
- `KerjaSamaController.php`
- `TenantController.php`
- `LokasiController.php`
- `KontrakController.php`
- `routes/web.php`

### View
- Dashboard dan form Kerja Sama
- Dashboard dan form Tenant (dua slide)
- Detail Brand/Mitra
- Berita Acara per Tenant
- Pilih Lokasi per Tenant
- Form Pengakhiran Kontrak

## Cara memasang ke project utama

1. Backup folder project AeroTrack dan database terlebih dahulu.
2. Ekstrak ZIP ini ke folder sementara.
3. Salin isi folder `AeroTrack-main` ke folder project utama dan izinkan file yang direvisi untuk diganti.
4. Jangan mengganti `.env`, `vendor`, `node_modules`, `storage` milik project utama jika ada.
5. Pastikan `.env` project utama menunjuk ke database `aerotrack`.
6. Jalankan:

```bash
php artisan migrate
php artisan optimize:clear
php artisan serve
```

**Jangan menjalankan `php artisan migrate:fresh`**, karena perintah tersebut menghapus seluruh tabel dan data database.

## Catatan kompatibilitas dan pengujian

ZIP sumber asli tidak menyertakan folder `vendor` dan database runtime. Karena itu pemeriksaan yang dapat dilakukan pada paket ini adalah pemeriksaan sintaks PHP dan pemeriksaan statis file/route. Pengujian runtime Laravel, rendering Blade, migration pada MariaDB, upload PDF, dan alur end-to-end tetap harus dilakukan pada salinan project utama yang memiliki `.env`, `vendor`, serta database lokal.

Migration pertama membuat tabel `brands`, menambahkan relasi dan kolom Tenant, lalu melakukan backfill dari data Kerja Sama lama. Migration kedua menambahkan metadata pengakhiran kontrak. Backup database wajib dilakukan sebelum menjalankan migration.
