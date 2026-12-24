# AquaCare — Platform Monitoring dan Pelaporan Air Bersih

> **Tugas Besar Pengembangan Perangkat Lunak (PPL) — Kelompok A-C**
> Mendukung pencapaian *Sustainable Development Goals* (SDGs) Poin ke-6: **Air Bersih dan Sanitasi Layak** (Target 6.1 & 6.b).

---

## 👥 Tim Pengembang

| No | NIM | Nama | Peran | Modul / PBI yang Dipegang |
|:--:|:---:|:---|:---|:---|
| 1 | `102022400119` | **Arrival Sudrajat** | Project Manager & Fullstack Dev | Fitur Dasar (FD-01–03), PBI-02, PBI-11, PBI-18 |
| 2 | `102022430001` | **Fathir Aulia Helmi** | Fullstack Developer | PBI-07, PBI-09, PBI-16 |
| 3 | `102022400084` | **Muhammad Fadhlan Setyawan** | Fullstack Developer & UI/UX | PBI-01, PBI-10, PBI-12 |
| 4 | `102022400318` | **Rafli M Fauzan** | Fullstack Developer | PBI-06, PBI-08, PBI-14 |
| 5 | `102022400076` | **Raqieza Walloaz** | Fullstack Developer | PBI-13, PBI-15, PBI-17 |
| 6 | `102022400090` | **Krisna Arenko Malik** | Fullstack Developer | PBI-03, PBI-04, PBI-05 |

---

## 📖 Deskripsi Produk

**AquaCare** adalah platform berbasis web untuk monitoring kondisi air bersih dan pelaporan permasalahan air secara terpadu. Sistem ini menghubungkan tiga pihak: **Warga**, **Petugas Lapangan**, dan **Admin/Pengelola**.

### Permasalahan yang Diselesaikan:
- Pelaporan masalah air (keruh, berbau, kebocoran pipa, aliran mati) yang sebelumnya manual melalui telepon/WhatsApp tanpa pencatatan terstruktur.
- Tidak adanya transparansi status penanganan dan tindak lanjut laporan bagi warga.
- Belum adanya pencatatan hasil uji kualitas air (pH, kekeruhan, TDS, suhu, sisa klor) yang terintegrasi dengan standar baku mutu resmi.
- Pengambilan keputusan operasional dan pemeliharaan sumber air yang belum berbasis data.

### Solusi Utama:
1. **Portal Warga**: Pengajuan laporan masalah air (deskripsi, foto, geolokasi), pemantauan status penanganan, edukasi kualitas air, dan survei kepuasan layanan.
2. **Panel Petugas**: Akses tugas pemeriksaan lapangan, pencatatan parameter kualitas air, dan pembaruan progres perbaikan dengan bukti foto.
3. **Panel Administrator**: Verifikasi dan penugasan laporan, pengaturan standar baku mutu air berversi, manajemen master data titik air, penjadwalan pemeriksaan rutin, notifikasi otomatis status air *Tidak Layak*, serta visualisasi statistik.

---

## 🛠️ Kebutuhan Teknis & Tech Stack

Sesuai dengan Spesifikasi Kebutuhan Teknis (Tabel 5 Proposal):
- **Backend**: Laravel 12 (PHP 8.2+)
- **Frontend**: Blade Templating + Tailwind CSS
- **Pustaka Ikon & Font**: Font Awesome 6 + Plus Jakarta Sans
- **Peta & GIS**: LeafletJS + OpenStreetMap
- **Database**: SQLite (Environment Development) / MySQL (Production)
- **Testing**: PHPUnit / Pest Framework

---

## 🚀 Panduan Menjalankan Proyek

### 1. Kloning dan Instalasi Dependensi
```bash
git clone https://github.com/TugasBesar-PPL/Kelompok-A-C-AquaCare.git
cd Kelompok-A-C-AquaCare
composer install
```

### 2. Konfigurasi Lingkungan (.env)
Salin berkas `.env.example` menjadi `.env` dan buat *application key*:
```bash
cp .env.example .env
php artisan key:generate
```

### 3. Migrasi & Seeding Database
Jalankan migrasi basis data beserta *seeder* data awal pengujian:
```bash
php artisan migrate:fresh --seed
```

### 4. Menjalankan Server Lokal
```bash
php artisan serve
```
Buka browser pada alamat: **`http://127.0.0.1:8000`**

---

## 🔐 Akun Uji Coba Default (Demo Credentials)

| Peran (Role) | Email | Password | Akses Cepat |
|---|---|---|---|
| **Admin** | `admin@aquacare.id` | `password123` | `/quick-login/admin` |
| **Petugas** | `budi@aquacare.id` | `password123` | `/quick-login/petugas` |
| **Warga** | `siti@gmail.com` | `password123` | `/quick-login/warga` |

---

## 📋 Pembagian Modul & Product Backlog Item (PBI)

### Fitur Dasar Keamanan (Mandatori Proposal)
- **FD-01**: Autentikasi Pengguna Masuk & Keluar (Sesi aman 2 jam, *auto-lock* 15 menit jika 5x gagal login).
- **FD-02**: Registrasi Akun Warga Baru.
- **FD-03**: Manajemen Akun Petugas & Hak Akses Peran oleh Administrator.

### Rincian 18 Product Backlog Item (PBI)
| ID | Nama PBI | PIC | Target Sprint | Status di Branch `main` |
|:---:|:---|:---:|:---:|:---:|
| **PBI-01** | Manajemen Data Titik Sumber Air | Fadhlan | Sprint 1 | ✅ Terintegrasi (CRUD & Form Request) |
| **PBI-02** | Dashboard Ringkasan Kondisi Air | Arrival | Sprint 2 | ✅ Terintegrasi (Dashboard & API Summary) |
| **PBI-03** | Input Hasil Pengukuran Kualitas Air | Krisna | Sprint 1 | ⏳ Proses Integrasi |
| **PBI-04** | Penentuan Status Kelayakan Otomatis | Krisna | Sprint 2 | ⏳ Menyusul Sprint 2 |
| **PBI-05** | Riwayat dan Grafik Tren Kualitas Air | Krisna | Sprint 1 | ⏳ Proses Integrasi |
| **PBI-06** | Pengajuan dan Pelacakan Laporan Masalah Air | Fauzan | Sprint 1 | ⏳ Proses Integrasi |
| **PBI-07** | Verifikasi dan Penugasan Laporan | Fathir | Sprint 1 | ⏳ Proses Integrasi |
| **PBI-08** | Pembaruan Progres Penanganan Laporan | Fauzan | Sprint 2 | ⏳ Menyusul Sprint 2 |
| **PBI-09** | Penjadwalan Pemeriksaan Rutin | Fathir | Sprint 1 | ⏳ Proses Integrasi |
| **PBI-10** | Peta Sebaran Titik Air (Leaflet) | Fadhlan | Sprint 2 | ⏳ Menyusul Sprint 2 |
| **PBI-11** | Notifikasi Peringatan Air Tidak Layak | Arrival | Sprint 2 | ✅ Terintegrasi (Alert Otomatis & Read Filter) |
| **PBI-12** | Pengumuman dan Edukasi Air Bersih | Fadhlan | Sprint 1 | ✅ Terintegrasi (Portal Warga & Admin) |
| **PBI-13** | Ekspor Laporan Kualitas Air (PDF/Excel) | Raqie | Sprint 2 | ✅ Terintegrasi (Pratinjau, PDF & XLSX) |
| **PBI-14** | Statistik Laporan Warga | Fauzan | Sprint 2 | ✅ Terintegrasi (Filter Periode, Grafik & Tabel) |
| **PBI-15** | Penilaian Kepuasan Layanan Warga | Raqie | Sprint 2 | ✅ Terintegrasi (Rating Warga & Ringkasan Admin) |
| **PBI-16** | Prioritas dan Pencarian Laporan | Fathir | Sprint 2 | ⏳ Menyusul Sprint 2 |
| **PBI-17** | Log Aktivitas Sistem (*Audit Trail*) | Raqie | Sprint 1 | ✅ Terintegrasi (Web View & JSON API) |
| **PBI-18** | Pengaturan Standar Baku Mutu Parameter Air | Arrival | Sprint 1 | ✅ Terintegrasi (Versioned Limits) |

---

## 🗺️ Peta Navigasi & Endpoint Utama

| Kategori | Halaman / Fitur | URL / Endpoint | Hak Akses |
|---|---|---|---|
| **Autentikasi** | Halaman Masuk | `/login` | Publik |
| | Registrasi Warga | `/register` | Publik |
| **Dashboard** | Ringkasan Kondisi Air | `/dashboard` | Admin |
| | API Ringkasan & Pengukuran Terbaru | `/dashboard/summary`, `/dashboard/latest-measurements` | Admin |
| **Notifikasi** | Peringatan Air Tidak Layak | `/notifications`, `/notifications/{id}/read` | Admin |
| **Data Induk** | Kelola Titik Sumber Air | `/admin/water-points` | Admin |
| | Formulir Tambah Titik Air | `/admin/water-points/create` | Admin |
| **Regulasi** | Standar Baku Mutu Air | `/admin/water-standards` | Admin |
| | Informasi Baku Mutu | `/water-standards` | Petugas & Warga |
| **Pengguna** | Kelola Akun & Hak Akses | `/admin/users` | Admin |
| **Konten** | Kelola Pengumuman & Edukasi | `/admin/announcements` | Admin |
| **Warga** | Portal Informasi & Edukasi | `/edukasi` | Publik / Warga |
| | Kirim Penilaian Kepuasan (PBI-15) | `POST /reports/{id}/rating` | Warga |
| **Evaluasi & Audit** | Ringkasan Kepuasan Warga (PBI-15) | `GET /reports/ratings` | Admin |
| | Statistik Laporan Warga (PBI-14) | `/admin/report-statistics` | Admin |
| | API Statistik Laporan Warga (PBI-14) | `GET /admin/reports/statistics` | Admin |
| | Pratinjau & Ekspor Kualitas Air (PBI-13) | `/exports/water-quality/preview`, `/exports/water-quality` | Admin |
| | Log Aktivitas Sistem (PBI-17) | `/admin/audit-logs`, `/api/audit-logs` | Admin |
| **REST API** | API Titik Sumber Air | `/api/water-points` | Authorized |
| | API Pengumuman | `/api/announcements` | Authorized |
| | API Baku Mutu Air | `/water-standards` | Authorized |

---

## 🧪 Pengujian Sistem (Automated Tests)

Semua fungsionalitas utama diuji menggunakan automated feature tests untuk memastikan integritas logika bisnis:
```bash
php artisan test
```

*Dokumentasi implementasi teknis perorangan Fadhlan dapat dilihat pada [README_Fadhlan.md](README_Fadhlan.md).*
