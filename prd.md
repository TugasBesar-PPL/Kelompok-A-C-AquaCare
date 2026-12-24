PRODUCT REQUIREMENTS DOCUMENT
AquaCare — Platform Monitoring dan Pelaporan Air Bersih
1. Informasi Dokumen
- Produk: AquaCare (Platform Monitoring dan Pelaporan Air Bersih).
- Dokumen: PRD keseluruhan produk, diturunkan dari Proposal Pengembangan Produk AquaCare Kelompok A-C, 10 Oktober 2026.
- Tujuan: menjadi acuan pengembangan aplikasi, integrasi 18 PBI, pengujian, dan instruksi kerja Antigravity.
- Sumber utama kebutuhan: proposal. Detail yang tidak ditentukan proposal ditandai sebagai keputusan teknis yang perlu dikonfirmasi.
2. Ringkasan Produk
AquaCare adalah aplikasi berbasis web untuk monitoring kualitas air bersih dan pelaporan masalah air pada wilayah tertentu. Sistem memiliki tiga aktor: Warga, Petugas Lapangan, dan Admin/Pengelola.

Warga dapat mengajukan laporan masalah air dengan kategori, wilayah, lokasi, deskripsi, dan foto; melacak status serta riwayat tindak lanjut; melihat informasi titik sumber air, riwayat/tren kualitas air, peta sebaran, pengumuman/edukasi; dan memberi penilaian setelah laporan selesai.

Petugas Lapangan dapat menginput hasil pengukuran kualitas air, melihat jadwal pemeriksaan, melihat tugas penanganan, dan memperbarui progres penanganan dengan catatan serta foto bukti.

Admin dapat mengelola titik sumber air, akun dan peran, verifikasi/prioritas/penugasan laporan, jadwal pemeriksaan, baku mutu, pengumuman, notifikasi, dashboard, statistik, ekspor, ringkasan kepuasan, dan log aktivitas.
3. Latar Belakang dan Tujuan
Masalah yang menjadi latar belakang: air keruh, berbau/berwarna, aliran mati/tidak stabil, kebocoran pipa, dan pencemaran sumber air. Pelaporan manual melalui telepon, pesan, grup WhatsApp, atau datang langsung menyebabkan data tersebar, status sulit dilacak, tindak lanjut kurang transparan, dan evaluasi wilayah sulit.

Tujuan:
1. Menyediakan kanal digital pelaporan masalah air.
2. Menyediakan monitoring status laporan dan kondisi air per wilayah.
3. Membantu pengelola memverifikasi, memprioritaskan, dan menindaklanjuti laporan.
4. Menyediakan data dan dashboard statistik untuk evaluasi.
5. Mendukung SDG 6 melalui partisipasi masyarakat dan peningkatan kualitas layanan air bersih.
4. Batasan Produk
- Aplikasi berbasis web, bukan mobile native.
- Data kualitas air diinput manual oleh petugas atau berasal dari laporan warga; belum terhubung langsung dengan sensor IoT.
- Tidak mencakup tagihan, pembayaran, atau pemasangan sambungan air pelanggan.
- Pengujian awal memakai data simulasi/dummy pada cakupan wilayah terbatas.
- Status kelayakan bersifat indikatif untuk monitoring dan tidak menggantikan pengujian laboratorium resmi.
5. Aktor dan Hak Akses
Aktor	Hak akses
Warga	Registrasi/login; mengajukan dan melacak laporan; melihat peta sebaran dan tren kondisi air; membaca pengumuman/edukasi; memberi penilaian kepuasan.
Petugas Lapangan	Input pengukuran kualitas air; melihat jadwal pemeriksaan; melihat tugas; memperbarui status/progres penanganan.
Admin/Pengelola	Kelola titik air, akun petugas dan baku mutu; verifikasi, prioritas, dan penugasan laporan; jadwalkan pemeriksaan; akses dashboard, statistik, notifikasi, log, ekspor, dan ringkasan kepuasan.


6. Fitur Dasar (FD)
FD-01 — Login dan Logout
Pengguna dengan akun terdaftar dapat login. Sistem memeriksa akun, membuat token sesi berlaku 2 jam, lalu mengarahkan pengguna sesuai role. Logout membatalkan token. Akun nonaktif ditolak. Pesan email/password salah bersifat umum. Setelah 5 kali gagal berturut-turut, login dikunci 15 menit.
FD-02 — Registrasi Warga
Warga mendaftar menggunakan nama, email, password, dan konfirmasi password. Email harus unik, password minimal 8 karakter, konfirmasi harus sama, password di-hash, dan role akun yang dibuat selalu Warga.
FD-03 — Manajemen Akun Petugas dan Peran
Admin dapat melihat daftar akun, membuat akun Petugas atau Admin, mengaktifkan/menonaktifkan akun, dan mengubah role. Email harus unik. Admin tidak dapat menonaktifkan akunnya sendiri. Saat akun dinonaktifkan, sesi aktif akun tersebut dibatalkan. Perubahan dicatat ke PBI-17.
7. Product Backlog Item (PBI)
ID	Nama	Kebutuhan utama	PIC proposal
PBI-01	Manajemen Data Titik Sumber Air	Admin CRUD titik: jenis, nama, alamat, wilayah, koordinat, foto.	Fadhlan
PBI-02	Dashboard Ringkasan Kondisi Air	Admin melihat jumlah titik Layak/Waspada/Tidak Layak, laporan masuk/diproses/selesai, notifikasi belum dibaca, grafik status, pengukuran terbaru.	Arrival
PBI-03	Input Hasil Pengukuran Kualitas Air	Petugas mencatat pH, kekeruhan, TDS, suhu, sisa klor per titik dan tanggal; dapat mengaitkan jadwal.	Krisna
PBI-04	Penentuan Status Kelayakan Air Otomatis	Sistem menentukan Layak/Waspada/Tidak Layak dari pengukuran berdasarkan baku mutu dan memperbarui status titik.	Krisna
PBI-05	Riwayat dan Grafik Tren Kualitas Air	Pengguna melihat riwayat, grafik tren parameter, minimum/maksimum/rata-rata dengan filter tanggal.	Krisna
PBI-06	Pengajuan dan Pelacakan Laporan Masalah Air	Warga mengirim laporan keruh/berbau/berasa/tidak mengalir dengan wilayah, lokasi, deskripsi, foto; melacak status dan riwayat.	Fauzan
PBI-07	Verifikasi dan Penugasan Laporan	Admin menerima/menolak laporan dan menugaskan laporan valid ke petugas.	Fathir
PBI-08	Pembaruan Progres Penanganan Laporan	Petugas memperbarui status Diproses/Selesai; catatan wajib dan foto bukti wajib saat Selesai.	Fauzan
PBI-09	Penjadwalan Pemeriksaan Rutin	Admin menjadwalkan pemeriksaan per titik/petugas tanpa bentrok; petugas melihat tugas dan menandai selesai.	Fathir
PBI-10	Peta Sebaran Titik Air	Pengguna melihat marker sesuai status, filter status/wilayah, dan detail singkat.	Fadhlan
PBI-11	Notifikasi Peringatan Air Tidak Layak	Admin menerima notifikasi otomatis saat titik Tidak Layak, filter status baca, tandai telah dibaca.	Arrival
PBI-12	Pengumuman dan Edukasi Air Bersih	Admin CRUD pengumuman/artikel beserta gambar; warga membacanya.	Fadhlan
PBI-13	Ekspor Laporan Kualitas Air	Admin memilih periode/titik, melihat pratinjau, ekspor PDF atau Excel.	Raqie
PBI-14	Statistik Laporan Warga	Admin melihat jumlah laporan dan rata-rata durasi penyelesaian dalam jam, dikelompokkan berdasarkan kategori masalah atau wilayah, dengan filter periode.	Fauzan
PBI-15	Penilaian Kepuasan Warga	Warga memberi rating/komentar pada laporan selesai; admin melihat rata-rata rating dan komentar per periode.	Raqie
PBI-16	Prioritas dan Pencarian Laporan	Admin memberi prioritas Tinggi/Sedang/Rendah pada laporan diterima dan mencari/menyaring laporan.	Fathir
PBI-17	Log Aktivitas Sistem	Admin melihat dan menyaring siapa mengubah apa dan kapan pada data penting.	Raqie
PBI-18	Pengaturan Baku Mutu Parameter Air	Admin melihat/mengubah batas nilai dan batas waspada tiap parameter, tanggal berlaku, dan riwayat versi.	Arrival


8. Alur Bisnis Utama
8.1 Pelaporan dan Penanganan Masalah
1. Warga registrasi/login lalu mengirim laporan dengan kategori, wilayah, lokasi, deskripsi, foto.
2. Sistem menyimpan laporan berstatus Menunggu dan menampilkannya pada daftar verifikasi admin.
3. Admin memverifikasi. Laporan valid diterima, diberi prioritas, dan ditugaskan kepada petugas. Laporan tidak valid ditolak dengan alasan.
4. Petugas menangani laporan lalu memperbarui status Diproses atau Selesai dengan catatan dan foto bukti.
5. Warga memantau status/riwayat dan dapat memberi penilaian setelah laporan selesai.
8.2 Monitoring Kualitas Air
1. Petugas memilih titik sumber air dan tanggal; jadwal pemeriksaan dapat dipilih bila tersedia.
2. Petugas mengisi pH, kekeruhan, TDS, suhu, dan sisa klor.
3. Sistem memvalidasi dan menyimpan pengukuran, membandingkan nilai dengan baku mutu, menentukan status, dan memperbarui status titik.
4. Jika status Tidak Layak, sistem membuat notifikasi untuk admin.
5. Hasil dapat dilihat dalam detail, riwayat, grafik tren, peta, dashboard, dan diekspor.
8.3 Pemeriksaan Rutin
Admin membuat jadwal berdasarkan titik, petugas, tanggal, dan durasi. Sistem menolak jadwal bentrok dan tanggal lampau sesuai ketentuan. Petugas melihat jadwal miliknya dan menandai pemeriksaan selesai.
9. Katalog Endpoint Berdasarkan Proposal
Ref	Operasi	Endpoint/fungsi	Kontrak dan akses
FD-02	POST	/auth/register	Input nama, email, password, konfirmasi_password. Role selalu warga dari server. Email unik, password min. 8 dan di-hash. Publik.
FD-01	POST	/auth/session	Input email/password; output token, role, nama, expires_at. Akun aktif; 5 gagal mengunci 15 menit. Publik.
FD-01	GET	/auth/me	Output id, nama, email, role. Semua login.
FD-01	DELETE	/auth/session	Logout, token dibatalkan. Semua login.
FD-03	POST	/users	Buat akun petugas/admin. Input nama, email, password, role. Email unik. Admin.
FD-03	GET	/users	Query role, is_active; output id, nama, email, role, is_active. Admin.
FD-03	PATCH	/users/:id	Input is_active, role. Admin tidak dapat menonaktifkan diri sendiri; sesi akun nonaktif dibatalkan. Admin.
PBI-01	POST	/water-points	Multipart: jenis, nama, alamat, wilayah, latitude, longitude, foto opsional. Admin.
PBI-01	GET	/water-points	Query wilayah, jenis, status; output data dengan status_terkini dan pengukuran_terakhir. Semua login.
PBI-01	GET	/water-points/:id	Detail titik. Semua login.
PBI-01	PUT	/water-points/:id	Input sama seperti create. Admin.
PBI-01	DELETE	/water-points/:id	Titik yang sudah memiliki pengukuran tidak dapat dihapus. Admin.
PBI-02	GET	/dashboard/summary	Output total_layak, total_waspada, total_tidak_layak, laporan_masuk, laporan_diproses, laporan_selesai, notifikasi_belum_dibaca. Admin.
PBI-02	GET	/dashboard/latest-measurements	Query limit default 10; output water_point_id, nama_titik, tanggal_ukur, status. Admin.
PBI-03	POST	/measurements	Input water_point_id, tanggal_ukur, ph, kekeruhan, tds, suhu, sisa klor, inspection_id opsional. Validasi nilai dan jadwal. Petugas.
PBI-03	GET	/measurements/:id	Detail pengukuran. Petugas dan admin.
PBI-04	GET	/measurements/:id/assessment	Status keseluruhan dan status tiap parameter dibanding baku mutu. Petugas dan admin.
PBI-05	GET	/water-points/:id/measurements	Query from, to, parameter; output riwayat, statistik min/max/rata-rata, data grafik. Semua login.
PBI-06	POST	/reports	Multipart: kategori, wilayah, lokasi, deskripsi, foto. Status awal Menunggu. Warga.
PBI-06	GET	/reports/my	Daftar laporan milik warga login beserta status. Warga.
PBI-06	GET	/reports/:id	Detail dan riwayat; warga hanya laporan miliknya, admin/petugas sesuai kewenangan.
PBI-07	PATCH	/reports/:id/verification	Input keputusan terima/tolak, alasan bila ditolak, petugas_id bila diterima/ditugaskan. Admin.
PBI-08	PATCH	/reports/:id/progress	Input status Diproses/Selesai, catatan wajib, foto bukti wajib saat Selesai. Petugas yang ditugaskan.
PBI-09	POST	/inspections	Input water_point_id, officer_id, tanggal_jadwal, durasi_menit. Validasi bentrok dan tanggal lampau. Admin.
PBI-09	GET	/inspections	Query from, to, officer_id, status. Admin dan petugas.
PBI-09	PATCH	/inspections/:id	Ubah petugas/tanggal/durasi; validasi bentrok dan tanggal lampau. Admin.
PBI-09	PATCH	/inspections/:id/status	Status dijadwalkan/selesai/dibatalkan. Admin atau petugas yang ditugaskan.
PBI-10	GET	/map/water-points	Query status/wilayah; output id, nama, jenis, alamat, wilayah, latitude, longitude, status_terkini, pengukuran_terakhir. Semua login.
PBI-11	Internal	createNotification	Bukan endpoint publik. Input water_point_id, measurement_id, status. Dipanggil PBI-04 saat Tidak Layak.
PBI-11	GET	/notifications	Query is_read; output id, water_point_id, pesan, is_read, created_at. Admin.
PBI-11	PATCH	/notifications/:id/read	Tandai notifikasi dibaca. Admin.
PBI-12	POST	/announcements	Multipart: judul, isi, tipe (pengumuman/edukasi), gambar. Admin.
PBI-12	GET	/announcements	Daftar id, judul, tipe, created_at. Semua login.
PBI-12	GET	/announcements/:id	Detail konten. Semua login.
PBI-12	PUT	/announcements/:id	Ubah konten, input sama create. Admin.
PBI-12	DELETE	/announcements/:id	Hapus konten. Admin.
PBI-13	GET	/exports/water-quality/preview	Query from, to, water_point_id; pratinjau titik, tanggal_ukur, lima parameter, status. Admin.
PBI-13	GET	/exports/water-quality	Query format pdf/xlsx, from, to, water_point_id; output file. Admin.
PBI-14	GET	/admin/report-statistics	Halaman statistik laporan warga dengan filter tanggal awal/akhir dan pengelompokan kategori masalah atau wilayah, serta tabel dan grafik. Admin.
PBI-14	GET	/admin/reports/statistics	Query from dan to opsional berformat YYYY-MM-DD (inklusif berdasarkan tanggal_laporan; to tidak boleh lebih awal dari from), group_by bernilai kategori_masalah atau wilayah (default kategori_masalah). Respons JSON berisi success, message, dan data dengan filters, jumlah (total laporan terfilter), rata_rata_durasi_jam (jam atau null), laporan_selesai_dihitung, grouped (label dan jumlah), dan is_empty. Rata-rata hanya menghitung laporan berstatus Selesai dengan tanggal_laporan dan tanggal_selesai tersedia serta tanggal_selesai tidak lebih awal dari tanggal_laporan. Admin.
PBI-15	POST	/reports/:id/rating	Input rating 1–5, komentar. Laporan harus selesai, milik warga login, hanya sekali. Warga.
PBI-15	GET	/reports/ratings	Query from, to, page; output rata_rata, jumlah, data laporan_id, rating, komentar, created_at. Admin.
PBI-16	GET	/reports	Query status, kategori, prioritas, q, from, to, page; output id, kategori, status, prioritas, created_at. Admin.
PBI-16	PATCH	/reports/:id/priority	Input prioritas tinggi/sedang/rendah; laporan harus berstatus diterima. Admin.
PBI-17	Internal	createAuditLog	Bukan endpoint publik. Input user_id, aksi, entitas, entitas_id. Dipanggil FD-03, PBI-07, PBI-08, PBI-18.
PBI-17	GET	/audit-logs	Query from, to, user_id, aksi, page; output id, user, aksi, entitas, entitas_id, waktu. Admin.
PBI-18	GET	/water-standards	Daftar kode_parameter, nilai_minimum, nilai_maksimum, batas_waspada_min, batas_waspada_maks, tanggal_berlaku. Admin dan petugas.
PBI-18	PUT	/water-standards/:kode	Input nilai_minimum, nilai_maksimum, batas_waspada_min, batas_waspada_maks, tanggal_berlaku. Min < max; batas waspada mencakup rentang; tanggal berlaku tidak lampau; versi lama tersimpan. Admin.
PBI-18	GET	/water-standards/:kode/history	Riwayat versi: versi, nilai_minimum, nilai_maksimum, batas_waspada_min, batas_waspada_maks, tanggal_berlaku, diubah_oleh. Admin.


10. Aturan Bisnis dan Validasi
- Role: Warga, Petugas Lapangan, Admin. Otorisasi wajib di backend, bukan hanya menyembunyikan menu.
- Registrasi publik selalu menghasilkan role Warga. Akun Petugas/Admin dibuat Admin.
- Email unik. Password minimal 8 karakter dan di-hash.
- Sesi berlaku 2 jam; 5 kegagalan login berturut-turut mengunci login 15 menit.
- Foto bukti maksimal 5 MB per berkas, JPG/PNG.
- Koordinat titik harus valid. Titik yang telah memiliki pengukuran tidak dapat dihapus.
- Parameter pengukuran: pH, kekeruhan, TDS, suhu, sisa klor. Nilai divalidasi; skenario memberi contoh pH 0–14.
- Jadwal yang dikaitkan ke pengukuran harus milik petugas, untuk titik yang sama, dan berstatus dijadwalkan.
- Status kualitas: Layak, Waspada, Tidak Layak, ditentukan berdasarkan baku mutu. Proposal tidak menjelaskan formula gabungan secara lengkap; jangan mengarang algoritma.
- Status Tidak Layak memicu notifikasi admin.
- Laporan baru berstatus Menunggu. Laporan tidak valid ditolak dengan alasan; laporan valid diterima dan ditugaskan.
- Petugas memperbarui laporan yang ditugaskan kepadanya. Catatan wajib; foto bukti wajib saat Selesai.
- Jadwal tidak boleh bentrok dan tanggal lampau ditolak sesuai ketentuan.
- Rating hanya untuk laporan selesai milik warga login dan hanya sekali.
- Prioritas hanya dapat diubah pada laporan berstatus diterima.
- Audit log dibuat backend untuk perubahan penting.
- Perubahan baku mutu menyimpan versi lama; nilai minimum < maksimum dan batas waspada mencakup rentang terkait.
11. Detail PBI-17 — Log Aktivitas
User story: Sebagai admin, saya ingin melihat dan menyaring catatan siapa mengubah apa dan kapan pada data penting agar perubahan dapat ditelusuri dan dipertanggungjawabkan.

Fungsi internal createAuditLog (bukan endpoint publik) menerima user_id, aksi, entitas, entitas_id. Dipanggil dari FD-03, PBI-07, PBI-08, dan PBI-18.

Endpoint baca GET /audit-logs menerima query from, to, user_id, aksi, page; output data[] berisi id, user, aksi, entitas, entitas_id, waktu. Akses hanya Admin. PBI-17 berada di Sprint 1, PIC Raqie.

Proposal tidak menetapkan fitur edit/hapus log, field old_value/new_value, retensi, atau desain UI rinci. Jangan jadikan hal-hal tersebut kewajiban tanpa persetujuan tim.
12. Kebutuhan Non-Fungsional
ID	Kategori	Persyaratan
NFR-01	Kinerja	Dashboard, daftar laporan, peta maksimal 3 detik pada koneksi normal untuk data simulasi.
NFR-02	Unggah	Foto maksimal 5 MB/berkas, JPG/PNG, tanpa membuat halaman berhenti merespons.
NFR-03	Autentikasi	Password hash; sesi 2 jam; lock 15 menit setelah 5 kali gagal.
NFR-04	Hak akses	Fitur/data sesuai role; URL langsung tidak boleh melewati otorisasi.
NFR-05	Keamanan	Validasi input dan perlindungan SQL injection, XSS, CSRF.
NFR-06	Privasi	Nama, kontak, lokasi laporan hanya untuk pihak berwenang dan kebutuhan penanganan.
NFR-07	Keandalan	Data tetap utuh saat proses gagal.
NFR-08	Backup	Database dicadangkan berkala.
NFR-09	Integritas	Pengukuran, status kelayakan, riwayat penanganan terlindungi; perubahan penting dicatat beserta waktu di PBI-17.
NFR-10	Usability	Mudah dipahami warga awam; pelaporan beberapa langkah singkat.
NFR-11	Kompatibilitas	Chrome, Firefox, Edge; responsif desktop dan ponsel.
NFR-12	Skalabilitas	Penambahan titik, wilayah, pengguna tanpa perubahan besar struktur.
NFR-13	Maintainability	Kode modular dan version control.
NFR-14	Baku mutu	Mengacu standar baku mutu air minum Indonesia; proposal memberi contoh Permenkes No. 2 Tahun 2023; dapat diperbarui dengan riwayat versi.
NFR-15	Batas penggunaan	Status indikatif, bukan pengganti uji laboratorium resmi.


13. Kebutuhan Teknis dan Arsitektur
Proposal menyebut opsi, bukan pilihan final:
- Frontend: React.js / Vue.js / Blade.
- Backend: Node.js (Express) / Laravel / Python (FastAPI).
- Database: PostgreSQL / MySQL.
- Peta: LeafletJS / OpenStreetMap / Google Maps API.
- Web server/hosting: Nginx / Apache; VPS/Vercel/Heroku/AWS.
- Version control: Git dan GitHub.
Arsitektur konseptual: Browser → frontend web → backend/API dan business logic → database relasional. Backend menangani autentikasi, otorisasi, validasi, unggah berkas, status kualitas air, notifikasi, audit log, dan ekspor.

Instruksi penting untuk Antigravity: periksa repository yang sedang dibuka sebelum coding. Gunakan framework, database, pola routing, autentikasi, struktur folder, komponen UI, dan konvensi yang sudah ada. Jangan membuat project baru atau mengganti stack tanpa persetujuan.
14. Domain Data / Entitas
Entitas domain yang tampak dari proposal: users; water_points; measurements; water_standards beserta riwayat versi; reports; riwayat/progres penanganan; inspections; notifications; announcements; ratings; audit_log.

Rancangan audit_log yang disebut proposal: log_id (PK), user_id (FK), aksi, entitas, entitas_id, waktu.

Gunakan diagram ERD proposal sebagai acuan final atribut dan relasi. Daftar di atas adalah ringkasan domain, bukan pengganti ERD.
15. Antarmuka dan Navigasi
Proposal menyertakan mockup Portal Warga, Petugas Lapangan, Detail Monitoring, dan Dashboard Admin.
- Portal Warga: kirim laporan, lihat status/riwayat, informasi titik/monitoring, peta, edukasi, rating.
- Portal Petugas: daftar tugas penanganan dan pemeriksaan; detail menampilkan deskripsi/foto pelapor dan hasil pengukuran; petugas memperbarui status, catatan, foto bukti.
- Detail Monitoring: status keseluruhan, nilai lima parameter, status per parameter, grafik tren dengan garis baku mutu, tabel riwayat; admin dapat menambah pengukuran/ekspor sesuai hak akses.
- Dashboard Admin: kartu jumlah titik Layak/Waspada/Tidak Layak; laporan masuk/diproses/selesai; notifikasi belum dibaca; laporan terbaru; diagram status; pengukuran terbaru; navigasi modul admin.
Gunakan mockup visual proposal sebagai referensi. Detail design system yang tidak dinyatakan harus mengikuti komponen yang sudah ada dan disepakati tim.
16. Sprint dan Pembagian Pekerjaan
Sprint	Periode	Fokus	PBI dan PIC
Sprint 1	24 Okt–21 Nov 2026	Fondasi: fitur dasar, titik air, input pengukuran dan tren, pelaporan/verifikasi, penjadwalan, edukasi, baku mutu, log.	Fitur dasar Arrival; PBI-18 Arrival; PBI-01 Fadhlan; PBI-12 Fadhlan; PBI-03 Krisna; PBI-05 Krisna; PBI-06 Fauzan; PBI-07 Fathir; PBI-09 Fathir; PBI-17 Raqie.
Sprint 2	22 Nov–20 Des 2026	Status kelayakan, progres penanganan, peta, notifikasi, dashboard, statistik, prioritas, ekspor, kepuasan.	PBI-04 Krisna; PBI-08 Fauzan; PBI-14 Fauzan; PBI-10 Fadhlan; PBI-11 Arrival; PBI-02 Arrival; PBI-16 Fathir; PBI-13 Raqie; PBI-15 Raqie.


Setelah Sprint 2: pengujian akhir, perbaikan bug, dan finalisasi dokumentasi sampai 13 Desember 2026 tanpa menambah PBI baru.

Dependensi proposal:
- Fitur dasar lebih dulu karena semua PBI membutuhkan login dan pembatasan role.
- PBI-18 dan PBI-17 dikerjakan Sprint 1 agar baku mutu awal dan fungsi log tersedia.
- PBI-03 menggunakan stub proses penilaian PBI-04 sampai PBI-04 selesai di Sprint 2.
- PBI-07 bergantung pada PBI-06.
- PBI-11 dipanggil dari PBI-04.
- Kontrak data/fungsi disepakati di awal sprint.
17. Acceptance Criteria Global
- Setiap halaman dan endpoint hanya dapat diakses role berwenang.
- Fitur sesuai user story, alur bisnis, validasi, dan endpoint proposal.
- Data tidak hilang/berubah tidak semestinya saat proses gagal.
- Upload mematuhi batas ukuran dan format.
- Integrasi lintas PBI memakai kontrak yang disepakati PIC terkait.
- UI responsif dan berjalan di Chrome, Firefox, Edge.
- Target NFR-01 diuji pada dashboard, daftar laporan, dan peta.
- Pengujian mencakup alur normal, validasi gagal, akses role salah, data kosong, dan dependensi lintas modul.
18. Ketidaksesuaian yang Perlu Dikonfirmasi
Jangan memperbaiki poin-poin ini secara diam-diam; minta keputusan tim:
1. Table 14 memetakan TSA-01 ke PBI-02, sedangkan Table 13 dan Table 15 menunjukkan manajemen titik sebagai PBI-01.
2. Table 14 menulis LAP-06 dengan referensi PBI-19, padahal daftar PBI hanya sampai PBI-18 dan fitur rating adalah PBI-15.
3. Jadwal Sprint 1 memasukkan PBI-05, tetapi Table 14 memetakan modul riwayat/grafik tren MON-03 ke Sprint 2.
4. Proposal menyebut dua sprint masing-masing tiga minggu, tetapi rentang tanggal tabel perlu dikonfirmasi karena tidak tampak konsisten dengan durasi tersebut.
5. PBI-03 Sprint 1 memerlukan proses penilaian PBI-04 yang baru selesai Sprint 2; proposal menginstruksikan stub sementara.
6. Nama field sisa klor pada hasil teks tabel endpoint perlu dicocokkan dengan ERD/dokumen visual dan kode.
7. Formula penentuan status keseluruhan/per parameter tidak dijelaskan lengkap; minta aturan resmi PIC PBI-04/PBI-18.
19. Definition of Done
- Fitur berjalan sesuai kebutuhan PBI dan hak akses.
- Endpoint mengikuti kontrak proposal atau perubahan yang disetujui.
- Validasi, empty state, error state, dan akses tidak sah ditangani.
- Dependensi lintas PBI diuji bersama PIC terkait.
- Data dummy hanya digunakan untuk pengujian.
- Kode mengikuti struktur dan dependency repository.
- Test utama dan regression test lulus.
- Perubahan diintegrasikan melalui workflow Git/GitHub.
- Dokumentasi dan keputusan teknis diperbarui.
20. Prompt Awal untuk Antigravity
Baca PRD ini secara menyeluruh dan jadikan sebagai sumber kebutuhan utama proyek AquaCare. Sebelum coding, inspeksi repository yang sedang terbuka dan laporkan framework, struktur folder, database, autentikasi, routing, model, migration, komponen UI, serta fitur yang sudah tersedia. Jangan membuat project baru, jangan mengganti stack, dan jangan mengubah fitur di luar scope tanpa persetujuan. Petakan kebutuhan PRD ke kondisi repository, tandai konflik/ketidakjelasan, lalu usulkan rencana implementasi bertahap. Implementasikan hanya PBI yang saya minta secara eksplisit. Pertahankan kontrak endpoint, nama field, role, validasi, dan dependensi sesuai PRD. Bila detail belum ditentukan, tanyakan atau tandai sebagai keputusan yang perlu disepakati, jangan mengarang. Setelah implementasi, jalankan test yang tersedia dan laporkan hasil sebenarnya beserta file yang berubah.
