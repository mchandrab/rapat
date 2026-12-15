# TESTING — Strategi dan Kasus Uji

> **Status:** Strategi aktif, diperbarui 15 Desember 2026. Kasus sampai D-055 telah diimplementasikan; UAT manusia tetap wajib.

**Lintasan acuan:** `DECISION_LOG.md` → `BUSINESS_RULES.md` → `PRD.md` → alur & izin → desain teknis → pengujian. Jika ada pertentangan, jangan menebak: catat konflik dan minta keputusan sebelum coding.

## Standar
PHPUnit; SQLite memory untuk unit/feature; migration dan query sudah dijalankan pada MySQL `erat_rukun` (30 Oktober 2026), validasi beban penuh tetap pada UAT. Uji normal, batas, dan serangan/pelanggaran izin. Test service sebelum implementasi; regression test untuk setiap bug.

**Verifikasi 7 Desember 2026:** 334 tes hijau (1.552 asersi). Laporan presensi diperbaiki agar tidak mencampur kehadiran dengan uang: kartu rekap kini "Presensi per petugas" berisi datang / pulang / belum pulang (Mode 2x) dan satu baris "Rp… dibayar" yang diambil dari `transport_pembayaran`, bukan nominal terkunci. Halaman rinci presensi menambah kolom "Dibayar Oleh", menampilkan "Belum pulang" selama rapat berjalan dan "Hangus (Rp0)" hanya setelah rapat Selesai/Dibatalkan, serta menampilkan tanda tangan sebagai gambar dan foto lewat modal (berkas yang tidak ada di disk tidak ditautkan). Ekspor XLSX memakai angka yang sama. Mode 1x tidak berubah angkanya (uang keluar saat scan), hanya kolom pulang/filter pulang yang disembunyikan. Perbaikan delay foto presensi: pratinjau foto dari blob lokal HP (bukan unduhan ulang dari server), tanda tangan dikirim satu kali saat Simpan (bukan per goresan), tombol foto terkunci selama unggahan dengan progress dan tombol Batalkan/Unggah ulang, query pembayaran terakhir dibatasi lima baris, dan `sisa()` kas dihitung sekali per render. Susulan bug Simpan Presensi: tombol Simpan sempat tidak terhubung ke aksi simpan (tidak ada handler klik, `submit` form memang tidak pernah terjadi) sehingga tidak ada data tersimpan; kini satu jalur simpan lewat klik `#tombolPresensi` yang mengirim tanda tangan sekali, dengan jalur cadangan tanpa tanda tangan untuk Mode Presensi 2x tahap Pulang, dan tes penjaga `test_tombol_simpan_presensi_terhubung_ke_aksi_scan`. Cakupan sebelumnya meliputi submenu laporan rinci per tabel (presensi, undangan, kas, doorprize) dengan cari/filter/ekspor per bagian, laporan Anggota Diundang satu baris per anggota (hanya yang diundang/Verified), kategori anggota dan pengecualian undian doorprize (D-053), jenis undangan cetak biasa/formal per rapat (D-054), tanggal acuan saldo per rapat, penghapusan `rapat.tahun_acuan`, proporsional sampai tanggal acuan, penolakan anggota yang bergabung setelah tanggal acuan, hitung ulang peserta Pending, whitelist lima kolom Helpdesk beserta audit, tampilan jenis anggota, urutan NBA, isi pesan WhatsApp, undangan digital publik `/u/{token}`, dan Riwayat Undangan per anggota. Migration sampai D-054 telah diterapkan pada MySQL lokal; Tahun Buku SHU tetap utuh.

**Verifikasi 15 Desember 2026:** 335 tes hijau (1.560 asersi). Riwayat Undangan tidak lagi mengelompokkan aksi per anggota: satu baris per aksi kirim/cetak, urut `waktu_aksi` terbaru (tie-breaker `id`), 25 baris per halaman dengan paginasi offset, badge total aksi, dan index `waktu_aksi` pada `log_undangan` (migration diterapkan pada MySQL lokal). Batas diam-diam 500 aksi dihapus; tes `test_riwayat_undangan_menampilkan_satu_baris_per_aksi_dengan_paginasi_offset` menjaga halaman 1/halaman 2.

**Verifikasi 15 Desember 2026 (lanjutan):** 338 tes hijau (1.591 asersi). Halaman **Presensi & Bukti** kini memakai paginasi offset 25 baris, urut `datang_at` terbaru (tie-breaker `id`), badge total peserta, dan index `datang_at` pada `presensi`. Halaman **SHU** sudah memakai paginasi offset 50 baris dengan filter tahun buku; query kini eager-load `anggota` (menghapus N+1) dan urut deterministik `anggota.nama` + `shu.id`; tes `test_halaman_presensi_memakai_paginasi_offset_terbaru_dulu` dan `test_halaman_shu_memakai_paginasi_offset_dan_mempertahankan_tahun_buku` menjaga halaman 1/2. Halaman **Audit** tidak lagi memotong `limit(100)`/`limit(50)`: log audit dan riwayat pencarian SHU masing-masing memakai paginasi offset 25 baris dengan parameter halaman terpisah (`audit_page`, `shu_page`), badge total entri/pencarian, dan hanya memilih kolom yang tampil (JSON `sebelum`/`sesudah` tidak ikut dimuat); tes `test_halaman_audit_memakai_paginasi_offset_terpisah_untuk_audit_dan_cek_shu` menjaga keduanya. Migration index diterapkan pada MySQL lokal.

**Verifikasi 15 Desember 2026 (D-055):** 339 tes hijau (1.593 asersi) dan Pint untuk seluruh berkas yang diubah bersih. Tanda tangan anggota dihapus dari alur presensi: `PresensiScan::catat()` tidak lagi menerima/menyimpan tanda tangan, komponen `presensi-scan` tanpa canvas/tombol TTD, `Presensi::buktiAda()` hanya foto, rute `presensi.bukti` jenis `tte` -> 404, halaman Presensi & Bukti dan laporan rinci tanpa kolom/tautan tanda tangan; foto tetap wajib dan privat. Kolom `tte_path` dan berkas `tte.png` lama diarsipkan tanpa migration penghapus dan tidak ditampilkan/diakses; tes `test_tte_arsip_tidak_dapat_diakses_atau_ditampilkan` dan `test_scan_berhasil_tanpa_tanda_tangan` menjaga perilaku ini.

## Matriks kasus prioritas
| ID | Skenario | Hasil diharapkan |
|---|---|---|
| T-NBA-01 | Simpan `020006000010339` | Tersimpan 15 digit, UI `020006.000.010.339` |
| T-NBA-02 | Impor NBA sama di tahun berbeda | Update master, tidak menambah anggota |
| T-NBA-03 | Impor salah format/duplikat | Error per baris; tidak merusak data valid |
| T-NBA-04 | Cari dengan/ tanpa titik | Anggota yang sama ditemukan |
| T-KEL-01 | Acuan 31 Oktober, masuk Oktober, tarif Rp25rb/bulan, saldo Rp25rb | Minimum proporsional Rp25rb; komponen simpanan memenuhi |
| T-KEL-02 | Mode A saldo cukup, kolektibilitas lebih tinggi dari batas | Tidak Layak |
| T-KEL-03 | Mode B saldo cukup dan pinjaman lancar | Layak |
| T-KEL-04 | Status anggota Nonaktif tetapi parameter finansial memenuhi | Hasil penilaian tidak memasukkan status Aktif; scan tetap diblokir |
| T-KEL-05 | Saldo master diimpor ulang | Snapshot verifikasi lama tetap |
| T-RPT-01 | Tier potongan bolong (1–30 lalu 32–60) | Ditolak saat simpan |
| T-RPT-02 | Tier pertama mulai menit 2 | Ditolak saat simpan |
| T-VER-01 | Pending → Verified | Token unik untuk rapat terbit sekali |
| T-VER-02 | Tidak Layak → Verified tanpa alasan | Ditolak |
| T-VER-03 | Token anggota sama rapat lain | Berbeda dan tidak berlaku silang |
| T-UND-01 | Cetak lalu kirim WA | Dua log petugas/metode terpisah |
| T-UND-02 | Cetak ulang | QR tetap sama untuk rapat tersebut |
| T-UND-03 | WA gagal | Status gagal, jangan menyatakan diterima |
| T-UND-04 | Isi pesan WA | Salam + nama/NBA + jenis anggota (Biasa/Luar Biasa), judul rapat, hari/tanggal, jam acara, lokasi, alamat, tautan `/u/{token}`, tautan `/cek-shu` |
| T-UND-05 | Buka `/u/{token}` tanpa login | 200 untuk token valid; 404 untuk token salah; hanya peserta pemilik token, tanpa tombol cetak |
| T-UND-06 | Riwayat Undangan anggota dengan beberapa aksi | Satu baris per aksi kirim/cetak, urut waktu terbaru; halaman berisi 25 baris dengan paginasi offset dan total aksi |
| T-UND-07 | Catatan ketentuan rapat diisi Admin | Tampil di undangan digital dan cetak; satu baris menjadi satu poin; kosong berarti bagian catatan tidak tampil |
| T-UND-08 | Rapat berjenis undangan `formal` | Undangan cetak memakai surat resmi F4 satu halaman; halaman digital `/u/{token}` tetap kartu; cetak massal Admin menghasilkan satu halaman per peserta; nilai asing ditolak saat simpan (D-054) |
| T-UND-09 | Rapat berjenis undangan `biasa` (bawaan) | Undangan cetak memakai kartu 16,5 × 10,5 cm seperti sebelumnya (D-054) |
| T-SCAN-01 | QR valid Verified anggota Aktif | Terima sesuai mode & kas |
| T-SCAN-02 | Anggota Nonaktif setelah undangan | Blokir scan |
| T-SCAN-03 | Scan/pembayaran berulang | Tidak menggandakan presensi maupun kas keluar |
| T-SCAN-04 | Jam mulai 08:00 toleransi 60, datang 09:00 & 09:01 | 09:00 tanpa potongan; 09:01 tier mulai menit ke-1 |
| T-SCAN-05 | Jam presensi 07:00, acara 08:00 | Ambang keterlambatan tetap berdasarkan 08:00 |
| T-SCAN-06 | Transport menjadi Rp0 karena hangus | Presensi tetap tercatat, tanpa baris pembayaran, kas tidak berkurang |
| T-SCAN-06b | Datang melewati menit akhir tier terakhir | Memakai potongan tier terakhir, tidak kembali ke nominal penuh; menjadi Rp0 bila potongan tier terakhir ≥ nominal dasar |
| T-SCAN-07 | Presensi sebelum Admin membuka presensi | Ditolak dengan pesan presensi belum dibuka |
| T-SCAN-08 | Scan tanpa foto | Ditolak; tidak ada presensi dan tidak ada berkas tersimpan |
| T-SCAN-10 | Scan lengkap dengan foto (tanpa tanda tangan) | Berkas foto ada di disk privat; `foto_path` tidak ikut serialisasi; `tte_path` NULL dan tidak ada berkas `tte.png` |
| T-SCAN-12 | Pencarian digit terakhir NBA | Mengetik `339` memunculkan daftar nama peserta rapat beserta NBA; mengetuk nama membuka verifikasi; akhiran yang tidak ada tidak menampilkan baris pilihan; peserta Pending tidak pernah muncul |
| T-SCAN-13 | Enam pembayaran transport terakhir pada layar pindai | Hanya lima pembayaran terbaru yang di-query dan ditampilkan; saldo kas tetap sesuai BR-009 |
| T-SCAN-14 | Tombol Simpan Presensi benar-benar menyimpan | Satu klik mengirim satu request dan mencatat presensi (foto privat); tanpa foto muncul pesan wajib; tahap Pulang Mode 2x tetap tersimpan tanpa foto; tidak ada pengiriman tanda tangan (D-055) |
| T-PULANG-01 | Mode 2x: scan datang | Presensi tercatat, nominal terkunci, `pulang_at` dan `kode_resi` kosong, tidak ada baris `transport_pembayaran`, kas tidak dipakai |
| T-PULANG-02 | Mode 2x: scan datang dua kali | Ditolak dengan pesan mengarahkan ke tab Pulang; presensi tetap satu |
| T-PULANG-03 | Mode 2x: pulang oleh Scanner berbeda | Pembayaran memotong kas Scanner pencatat pulang, resi terbit, audit `pulang` |
| T-PULANG-04 | Mode 2x: pulang dua kali | Penolakan kedua; pembayaran tetap satu |
| T-PULANG-05 | Mode 2x: pulang sebelum datang | Ditolak, tidak ada pembayaran |
| T-PULANG-06 | Mode 2x: kas Scanner pulang tidak cukup | `pulang_at` tetap kosong dan tidak ada pembayaran |
| T-PULANG-07 | Mode 1x: pindai pulang | Ditolak; Mode Presensi 1x tidak punya presensi pulang |
| T-PULANG-08 | Mode 2x: peserta belum pulang | Kuorum tetap menghitungnya hadir |
| T-PULANG-09 | Mode 2x: komponen Livewire | Tab Datang/Pulang tampil; simpan mode pulang membayar dan mengisi `pulang_at` |
| T-RESI-01 | Scanner pembayar membuka resi | Tampil kode resi, nama, NBA, nominal, waktu, dan tombol cetak |
| T-RESI-02 | Admin dan Keuangan membuka resi | Boleh (audit kas & transport) |
| T-RESI-03 | Scanner lain atau Helpdesk membuka resi | 403 |
| T-RESI-04 | Tamu membuka tautan resi | Diarahkan ke login |
| T-RESI-05 | Kode resi tidak dikenal | 404, bukan halaman kosong |
| T-BUKTI-01 | Admin dan Keuangan membuka foto | Berkas foto tersaji dari disk privat, isi sesuai; jenis `tte` selalu 404 dan arsip tanda tangan lama tidak ditampilkan (D-055) |
| T-BUKTI-02 | Helpdesk atau Scanner membuka bukti | 403 |
| T-BUKTI-03 | Tamu membuka bukti | Diarahkan ke login |
| T-BUKTI-04 | Jenis bukti tidak dikenal | 404 |
| T-BUKTI-05 | Berkas bukti hilang dari disk | 404, bukan error server |
| T-BUKTI-06 | Halaman daftar presensi | Nama, nominal, dan tautan bukti tampil; Helpdesk 403 |
| T-QR-01 | Admin dan Helpdesk membuka undangan peserta Verified | Halaman berisi nama, NBA, QR, dan kode cadangan |
| T-QR-02 | Scanner atau Keuangan membuka undangan | 403 |
| T-QR-03 | Peserta belum Verified dibuka undangannya | 404, tidak ada QR |
| T-QR-04 | Dua peserta berbeda | QR berbeda, token masing-masing |
| T-QR-05 | Halaman pindai | Kontrol kamera dan kolom Nomor Buku Anggota sama-sama ada |
| T-KAS-09 | Ambang peringatan kosong | Dipakai 5 × nominal dasar transport |
| T-KAS-10 | Sisa kas di bawah ambang | Banner "Kas menipis" di Kas Saya dan badge di Kas Scanner; scan tetap boleh |
| T-KAS-11 | Alokasi baru sebelum dikonfirmasi | Status `menunggu`, `diterima_pada` kosong; scan ditolak dengan pesan konfirmasi terima kas |
| T-KAS-12 | Scanner menekan konfirmasi terima | Status jadi `aktif`, `diterima_pada` terisi, audit `terima_kas`; konfirmasi kedua dan konfirmasi kas Scanner lain ditolak |
| T-REKON-01 | Tutup kas tanpa selisih | Status `ditutup`, `sisa_fisik` tersimpan, `ditutup_oleh`/`ditutup_pada` terisi, audit `tutup_kas` |
| T-REKON-02 | Selisih tanpa catatan | Ditolak; kas tetap terbuka |
| T-REKON-03 | Selisih dengan catatan | Tersimpan beserta `catatan_selisih`, audit memuat `selisih` negatif dan alasannya |
| T-REKON-04 | Tutup dua kali / scan setelah ditutup | Penutupan kedua ditolak; scan setelah kas ditutup ditolak |
| T-REKON-05 | Halaman Rekonsiliasi | Keuangan 200 (kas, sisa seharusnya, tombol Tutup kas); Admin/Helpdesk/Scanner 403; POST tutup oleh Scanner 403 |
| T-LAP-01 | Halaman Laporan sebagai Admin | Semua bagian tampil (kuorum, peserta, undangan, presensi, kas, SHU, doorprize) dengan angka dari tabel nyata |
| T-LAP-02 | Halaman Laporan sebagai Keuangan | Hanya presensi, kas, dan kuorum; SHU, peserta, undangan, dan doorprize tidak dikirim |
| T-LAP-03 | Halaman Laporan sebagai Helpdesk | Hanya peserta dan undangan; kas, presensi, SHU, dan doorprize tidak dikirim |
| T-LAP-04 | Scanner membuka Laporan atau ekspornya | 403 |
| T-LAP-05 | Pemilih rapat `?rapat=` | Rapat lama menampilkan datanya sendiri, bukan data rapat terbaru |
| T-LAP-06 | Ekspor XLSX Admin | Nama berkas memakai nama rapat; isinya memuat semua bagian dan nominal yang sama dengan halaman |
| T-LAP-07 | Ekspor XLSX Keuangan | Berkas hanya memuat bagian yang boleh dibaca Keuangan |
| T-LAP-08 | Admin membuka keempat halaman rinci | Presensi, undangan, kas, dan doorprize menampilkan baris nyata dan angka sesuai tabel |
| T-LAP-09 | Halaman rinci dibatasi role | Keuangan presensi & kas (undangan/doorprize 403); Helpdesk hanya undangan; Scanner 403 termasuk ekspor rinci |
| T-LAP-10 | Bagian rinci tak dikenal (`/laporan/shu`) | 404, bukan error server |
| T-LAP-11 | Cari nama atau potongan NBA di halaman rinci | Hanya baris yang cocok tampil; digit tanpa titik tetap menemukan anggota |
| T-LAP-12 | Filter halaman rinci | Presensi sudah/belum pulang, undangan WhatsApp/Cetak, doorprize menang/gugur menyaring baris yang sesuai |
| T-LAP-13 | Ekspor rinci satu bagian | Nama berkas `<bagian>-<rapat>-<tanggal>.xlsx`; hanya kolom bagian itu, angka sama dengan halaman |
| T-LAP-14 | Submenu laporan di sidebar | Admin keempat bagian, Keuangan presensi & kas, Helpdesk undangan; Scanner tanpa submenu |
| T-LAP-15 | Laporan Anggota Diundang | Hanya peserta yang punya riwayat undangan atau berstatus Verified; satu baris per anggota dengan aksi terakhir, kirim/cetak ulang tidak menggandakan baris |
| T-LAP-16 | Mode Presensi 2x: transport terkunci vs uang dibayar | Rekap menghitung datang / pulang / belum pulang per petugas; total uang diambil dari `transport_pembayaran` (hanya yang sudah pulang), bukan dari nominal terkunci; rinci menampilkan "Belum pulang" selama rapat berjalan dan "Hangus (Rp0)" setelah Selesai/Dibatalkan; kolom "Dibayar Oleh" berisi Scanner pencatat pulang. Mode 1x tetap memakai nominal yang dibayar saat scan dan tidak menampilkan kolom pulang |
| T-LAP-17 | Bukti pada laporan rinci presensi | Kolom tanda tangan dihapus (D-055); foto dibuka lewat satu modal yang alamatnya diisi saat tombol ditekan; berkas yang hilang di disk menampilkan "-" tanpa tautan 404 |
| T-OPS-01 | `erat:backup` pada koneksi non-MySQL | Ditolak dengan pesan jelas, tidak menulis berkas |
| T-OPS-02 | Retensi cadangan | Hanya berkas `erat-`/`media-` lebih tua dari batas yang dihapus; berkas lain tetap |
| T-OPS-03 | `erat:benchmark` | Mengukur kuorum dan laporan; gagal bila belum ada rapat atau kuorum melewati 10 detik |
| T-OPS-04 | Jadwal cadangan | `schedule:list` memuat `erat:backup` harian bersama `cek-shu:purge` |
| T-OFF-01 | Halaman pindai saat offline | Peringatan merah **Koneksi terputus** ada, tombol Catat Presensi dinonaktifkan lewat `navigator.onLine`, teks merujuk D-032 |
| T-OFF-02 | Kebijakan koneksi di halaman Akun | Kartu **Kebijakan koneksi** hanya tampil untuk Scanner, menjelaskan aplikasi online saja dan antrean offline tidak dipakai, tidak menyebut O-002 |
| T-OFF-03 | Role lain membuka Akun | Admin, Helpdesk, dan Keuangan tidak melihat kartu **Kebijakan koneksi** |
| T-INT-01 | Halaman Integrasi | Admin 200; Helpdesk/Scanner/Keuangan 403; tamu diarahkan ke login |
| T-INT-02 | Simpan secret CAPTCHA | Tersimpan sebagai ciphertext, tidak tampil lagi di halaman, versi naik |
| T-INT-03 | Simpan dengan secret kosong | Secret lama dipertahankan, site key berubah, versi tetap |
| T-INT-04 | Nonaktifkan | Aktif jadi false, secret terhapus, versi naik |
| T-INT-05 | Uji CAPTCHA | Memanggil siteverify dengan secret asli; lolos → `diterima_api`, ditolak → `gagal` dan error; tanpa secret tidak memanggil vendor |
| T-INT-06 | Simpan dan uji Fonnte | Simpan tidak mengirim apa pun; uji wajib konfirmasi, sukses → `diterima_api`, ditolak vendor → `gagal` |
| T-INT-07 | Kirim undangan WhatsApp | Fonnte aktif → `diterima_api` + id pesan; belum aktif atau tanpa nomor HP → `gagal` tanpa panggilan HTTP; status Verified tidak berubah |
| T-KUO-01 | Populasi 101 anggota biasa, persen 50, tambahan 1 | Target 51; populasi 100 juga 51 |
| T-KUO-02 | Campuran biasa, luar biasa, dan biasa nonaktif | Hanya biasa aktif masuk populasi dan pembilang |
| T-KUO-03 | Presensi anggota luar biasa | Hadir kuorum tidak bertambah; dihitung terpisah |
| T-KUO-04 | Uji batas target | Satu di bawah target belum sah; presensi yang mencapai target langsung sah |
| T-KUO-05 | Basis `terverifikasi` | Hanya peserta Verified yang jadi populasi |
| T-KUO-06 | Presensi dari rapat lain | Tidak menambah kuorum rapat ini |
| T-KUO-07 | Halaman `/kuorum` | Admin dan Keuangan 200; Helpdesk dan Scanner 403 |
| T-KUO-08 | Publik membuka `/papan-kuorum` tanpa login | 200; angka hadir, target, populasi, persentase, dan status sama dengan `Kuorum`; nama/NBA/nominal/baris individu tidak tampil |
| T-KUO-09 | `/papan-kuorum` saat belum ada rapat | Menampilkan keadaan kosong tanpa error |
| T-KUO-10 | Dashboard Scanner dan Admin | Ringkasan kuorum tampil pada Scanner dan tidak disisipkan ke bagian Admin |
| T-SHU-01 | Impor SHU satu anggota | Baris tersimpan dengan komponen dan total = saham + pinjaman; audit `buat` |
| T-SHU-02 | Impor ulang tahun buku sama | Baris diperbarui, tidak duplikat, audit `ubah` |
| T-SHU-03 | Impor tahun buku berbeda | Dua baris terpisah, tahun lama tidak tertimpa |
| T-SHU-04 | NBA belum ada di master anggota | Baris itu ditolak, baris lain tetap masuk |
| T-SHU-05 | Nominal bukan angka | Baris ditolak; sel kosong dianggap 0 |
| T-SHU-06 | Judul kolom kurang / berkas kosong | Ditolak sebelum menyimpan |
| T-SHU-07 | Hak akses SHU | Admin 200; Helpdesk, Keuangan, Scanner 403; tamu diarahkan ke login |
| T-SHU-08 | Buka cek publik | `shu_publik.aktif` benar, pembuka dan waktu tercatat, audit `buka` |
| T-SHU-09 | Buka tanpa data / tutup saat belum dibuka | Ditolak dengan pesan, tidak menulis baris |
| T-SHU-11 | Admin input SHU manual memakai NBA dengan/tanpa titik | Baris anggota–tahun buku dibuat dan audit `buat` beralasan `input manual` |
| T-SHU-12 | Input manual NBA tidak dikenal atau kombinasi ganda | Ditolak; tidak ada duplikat SHU |
| T-SHU-13 | Admin mengoreksi dua komponen SHU dengan alasan | Nilai berubah; audit menyimpan nilai sebelum/sesudah dan alasan |
| T-SHU-14 | Koreksi tanpa alasan cukup atau tanpa perubahan nominal | Ditolak; tidak ada audit koreksi |
| T-SHU-15 | Role selain Admin memanggil input/koreksi langsung | 403; data tidak berubah |
| T-SHU-10 | Tutup cek publik & unduh template | `aktif` jadi false + `ditutup_at`, audit `tutup`; template `.xlsx` terunduh |
| T-DP-01 | Kandidat undian | Hanya peserta yang punya presensi pada rapat itu |
| T-DP-02 | Peserta sudah menang atau gugur | Tidak pernah muncul lagi di undian berikutnya |
| T-DP-03 | Konfirmasi "masih ada" untuk hadiah terpilih | Baris `menang` menyimpan hadiah, snapshot nama, Admin, dan audit; sisa terhitung berkurang satu |
| T-DP-04 | Konfirmasi "sudah pulang" | Baris `gugur` tersimpan tetapi tidak mengurangi sisa hadiah |
| T-DP-05 | Sisa hadiah | Sisa = jumlah awal − pemenang sah; kolom jumlah awal tidak berubah |
| T-DP-06 | Hak akses doorprize | Admin 200; Helpdesk, Keuangan, Scanner 403; tamu diarahkan ke login |
| T-DP-07 | Gerbang dan komponen undian | Verifikasi hanya boleh setelah presensi dibuka; Berlangsung boleh; Draf/Selesai/Dibatalkan ditolak; wajib memilih hadiah tersedia; batal tidak menyimpan |
| T-DP-08 | CRUD hadiah | Nama, jumlah, keterangan tersimpan dan diaudit; tidak ada field urutan |
| T-DP-09 | Hadiah habis | Hilang dari pilihan aktif, tampil di bagian Habis dan laporan |
| T-DP-10 | Satu peserta satu hadiah | Pemenang/gugur tidak dapat dipilih lagi untuk hadiah lain |
| T-DP-11 | Ubah jumlah setelah undian | Boleh jika jumlah ≥ pemenang; nilai lebih kecil ditolak |
| T-DP-12 | Hapus hadiah dengan hasil | Ditolak; hadiah tanpa hasil dapat dihapus dan diaudit |
| T-DP-13 | Dua request pemenang terakhir bersamaan | Lock dan transaksi mencegah pemenang melebihi jumlah |
| T-DP-14 | Migrasi hasil lama | Semua hasil tetap ada dan terhubung ke hadiah arsip tanpa kehilangan audit |
| T-DP-15 | Pemisahan halaman D-046 | `/doorprize` memuat master hadiah tanpa tab di Manajemen Rapat; `/doorprize/undian` memuat layar undian khusus; keduanya hanya Admin |
| T-KAT-01 | Kandidat undian berkategori bukan `anggota` | Manajemen, pengurus, dan pengawas yang hadir tidak pernah muncul sebagai kandidat; hanya kategori `anggota` (D-053) |
| T-KAT-02 | Memutuskan pemenang kategori bukan `anggota` lewat request langsung | Ditolak server; tidak ada baris hasil tersimpan |
| T-KAT-03 | `kategori_anggota` pada impor XLSX | Nilai valid tersimpan; sel kosong mempertahankan kategori lama; nilai asing ditolak |
| T-KAS-01 | Satu Scanner satu rapat diberi kas dua kali | Pemberian kedua ditolak |
| T-KAS-02 | Kas 1jt, 10× bayar 100rb | Saldo 0 dan transaksi berikutnya ditolak |
| T-KAS-03 | Kas 75rb dan nominal 100rb | Presensi yang memerlukan bayar ditolak; tidak ada utang transport |
| T-KAS-04 | Dua request bersamaan atas kas sama | Lock/transaction cegah saldo minus |
| T-KAS-05 | Penutupan kas | Kas awal − terbayar = sisa seharusnya; bandingkan sisa fisik |
| T-KAS-06 | Scanner A mencoba memakai kas B | 403/ditolak |
| T-KAS-07 | Offline tanpa otorisasi | Tidak ada pembayaran tunai yang ditandai berhasil |
| T-KAS-08 | Konfirmasi terima kas | Hanya pemilik kas; sekali per alokasi; tercatat `terima_kas` |
| T-SHU-01 | Keuangan mencoba impor SHU | 403 |
| T-SHU-02 | Admin mengelola SHU | Berhasil dan diaudit |
| T-RAPAT-01 | Rapat Berlangsung ubah parameter | Ditolak meski request dimanipulasi |
| T-RAPAT-02 | Tanggal Acuan Saldo diubah | Tanggal tersimpan dan tidak setelah tanggal rapat |
| T-RAPAT-03 | Transisi status tidak berurutan atau tier tumpang tindih | Ditolak; status dan tier tersimpan tidak berubah |
| T-RAPAT-04 | Migration periode rapat | `tahun_acuan` terhapus tanpa mengubah Tanggal Acuan Saldo; Tahun Buku SHU tidak berubah |
| T-RAPAT-05 | Penempatan jadwal | Jam mulai presensi, jam mulai acara, dan jam selesai tampil pada Informasi Umum, bukan tab Presensi |
| T-RAPAT-06 | Alamat lengkap lokasi | Wajib pada penyimpanan form; tersimpan, tampil pada ringkasan dan undangan; data lama tetap dapat dimigrasikan dengan nilai kosong |
| T-RESET-01 | Helpdesk/Scanner/Keuangan membuka atau memanggil reset | 403; data tidak berubah |
| T-RESET-02 | Frasa konfirmasi salah (huruf kecil) | Ditolak dengan pesan; rapat, anggota, dan audit tetap ada |
| T-RESET-03 | Admin mengirim `HAPUS SEMUA DATA` | Semua tabel bisnis dan audit kosong, hanya akun Admin dibuat ulang, berkas `presensi` terhapus, Admin keluar ke halaman masuk |
| T-RESET-04 | Buka halaman Pengaturan Aplikasi | Jumlah data yang akan dihapus tampil per jenis |
| T-USER-01 | Helpdesk/Scanner/Keuangan membuka menu Pengguna | 403; tidak ada akun berubah |
| T-USER-02 | Admin menambah akun Scanner | Akun tampil di daftar, sandi tersimpan ter-hash, baris audit `buat` muncul tanpa sandi |
| T-USER-03 | Admin mengosongkan kolom sandi saat mengubah akun | Sandi lama tetap berlaku; nama/role berubah |
| T-USER-04 | Admin mencoba menghapus atau menurunkan role akun sendiri | Ditolak dengan pesan; akun tetap Admin |
| T-USER-05 | Admin menghapus akun petugas lain tanpa riwayat | Akun hilang dari daftar dan tidak bisa login; audit `hapus` tercatat |
| T-USER-06 | Login dengan username huruf besar/kecil | Username dinormalisasi ke huruf kecil dan login berhasil; login memakai email ditolak |
| T-USER-07 | Admin membuat username ganda atau karakter tidak valid | Ditolak; tidak ada akun atau audit baru |
| T-USER-08 | Admin menghapus Scanner yang memiliki kas tanpa pembayaran | Ditolak dengan pesan; akun dan kas tetap ada; audit hapus tidak dibuat |
| T-USER-09 | Admin menghapus Scanner yang memiliki kas dan pembayaran | Ditolak tanpa error 500; akun, kas, dan pembayaran tetap ada; audit hapus tidak dibuat |
| T-USER-10 | Admin menonaktifkan lalu mengaktifkan akun lain | Status berubah, remember token dibatalkan saat nonaktif, dan kedua aksi tercatat di audit |
| T-USER-11 | Akun nonaktif mencoba login atau memakai sesi lama | Login ditolak generik; sesi lama dihentikan dan diarahkan ke halaman masuk |
| T-USER-12 | Admin mencoba menonaktifkan akun sendiri | Ditolak; minimal satu Admin aktif tetap tersedia |
| T-KAS-13 | Keuangan mengalokasikan kas kepada Scanner nonaktif | Ditolak; tidak ada kas baru terbentuk |
| T-PRES-ROLE-01 | Helpdesk mencoba membuka/mengirim aksi presensi | 403; tidak ada presensi, pembayaran, atau audit presensi terbentuk (D-036) |
| T-ROLE-01 | Helpdesk, Scanner, dan Keuangan membuka Dashboard | Masing-masing hanya melihat ringkasan rapat sesuai tugas; tidak ada form atau aksi perubahan parameter |
| T-ROLE-02 | Helpdesk mengubah master anggota / Keuangan membuka master anggota | Hanya lima kolom D-050 berubah dan diaudit; kolom lain tidak berubah; Keuangan mendapat 403 |
| T-NAV-01 | Sidebar Admin dirender | Span Utama, Operasional, Pelaporan, Sistem berurutan; hanya ada satu tautan Pengaturan tanpa submenu vertikal |
| T-NAV-02 | Halaman Pengguna, Integrasi, dan Aplikasi | Ketiganya memuat navbar horizontal `nav-overflow` mode pills yang sama dan menandai route aktif; Scanner/Keuangan tidak melihat Pengaturan |
| T-SEC-01 | Helpdesk buka foto presensi | 403 |

## Batas pengujian otomatis
Mode Presensi 2x diuji di T-PULANG-01..09 (`tests/Feature/PresensiPulangTest.php`, D-034). Offline diuji di T-OFF-01..03 (D-032); ambang saldo (D-025) dan konfirmasi penerimaan kas (D-026) masuk `KasTest`. Kamera, layar acara doorprize, beban HTTP bersamaan pada MySQL produksi, integrasi provider nyata, scheduler produksi, serta alur petugas pada perangkat hari-H tetap memerlukan UAT manusia.


### Pengujian retensi Cek SHU publik
| T-SHU-LOG-01 | Pencarian mencapai endpoint | Log dicatat (NBA, tahun buku, IP/sumber, waktu, hasil), tanpa nominal SHU |
| T-SHU-LOG-02 | Log berusia >14 hari | Command purge menghapus log tersebut |
| T-SHU-LOG-03 | Log belum 14 hari | Tetap tersimpan, dengan boundary test cutoff |
| T-SHU-LOG-04 | Command purge berulang / log banyak | Idempoten, proses bertahap dan tidak membebani database |
| T-SHU-LOG-05 | Purge dijalankan | Record `shu`, audit koreksi Admin, dan data per tahun buku tetap utuh; akses log non-Admin ditolak |
| T-SHU-LOG-06 | CAPTCHA salah / rate limit | Request ditolak sebelum query SHU dan dicatat sesuai kebijakan pencatatan |


## TEST-INT — Konfigurasi Integrasi (v2.2)
- TEST-INT-01: Admin menyimpan CAPTCHA site key + secret dan Fonnte token di halaman **Pengaturan → Integrasi**; perubahan langsung dipakai tanpa mengubah `.env`.
- TEST-INT-02: Helpdesk/Scanner/Keuangan serta akses tanpa login mendapat 403/redirect sesuai kebijakan pada seluruh route konfigurasi/tes.
- TEST-INT-03: DB tidak mengandung secret plaintext; endpoint detail tidak mengungkap secret; log/exception/audit tidak memuat token; edit dengan input kosong mempertahankan credential lama.
- TEST-INT-04: CAPTCHA mati/tidak lengkap/gagal jaringan => lookup SHU tidak melakukan query nominal, mengembalikan pesan aman; CAPTCHA benar diuji server-side (mock response). Retensi log tetap 14 hari.
- TEST-INT-05: Simpan Fonnte tidak mengirim apa pun. Uji kirim perlu nomor dan konfirmasi; mock provider dipanggil satu kali, status request diterima tidak otomatis ditulis delivered.
- TEST-INT-06: Rotasi credential menaikkan version, audit hanya metadata dan operasi berhasil atomik; failure mempertahankan versi terdahulu. Konfigurasi dibaca langsung dari database tanpa cache aplikasi.
