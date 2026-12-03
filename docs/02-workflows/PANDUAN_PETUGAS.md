# PANDUAN PETUGAS — Satu Halaman per Role

> **Status:** Panduan aktif, diperbarui 3 Desember 2026. Ditulis untuk petugas lapangan; alur lengkap ada di `ALUR_PROSES_SEMUA_ROLE.md`.

## Sebelum hari-H

- Pastikan HP/laptop terhubung internet dan waktu perangkat benar (transport dihitung dari jam server, bukan jam HP).
- Admin membuka **Manajemen Rapat**, mengisi parameter, lalu **Siapkan Peserta**. Daftar hadiah disiapkan lewat menu **Doorprize**.
- Helpdesk menyelesaikan verifikasi; hanya peserta **Verified** yang punya QR.
- Keuangan mencatat kas awal tiap Scanner. Scanner menekan **Saya sudah menerima kas** sebelum memindai apa pun.
- Uji sekali: scan satu peserta uji, lalu koreksi bila perlu (koreksi diaudit).
- Uji kamera QR sekali di laptop: jalankan `php artisan serve`, buka `http://localhost:8000/scan`, izinkan kamera. Alternatif: `http://rapat.localhost` setelah menekan **Apache → Reload** di Laragon. Kamera hanya aktif di `localhost` atau HTTPS, **tidak** di `http://rapat.test`.

## Admin

| Ingin | Buka |
|---|---|
| Menyiapkan rapat, Tanggal Acuan Saldo, dan parameter | **Manajemen Rapat** |
| Melihat seluruh peserta | **Anggota & Undangan** |
| Memantau kas dan menutup kas | **Kas Scanner**, **Presensi & Bukti** |
| Melihat kuorum | **Kuorum** |
| Input, koreksi, impor SHU dan membuka cek publik | **SHU** |
| Menyiapkan hadiah | **Doorprize** (`/doorprize`) |
| Memilih hadiah dan mengundi | **Doorprize** → **Buka Halaman Undian** (`/doorprize/undian`) |
| Mengunduh rekap | **Laporan** → pilih rapat → **Ekspor XLSX** |
| Menelusuri baris rinci dan mengekspornya | **Laporan** → **Presensi** / **Anggota Diundang** / **Kas & Transport** / **Doorprize** (cari nama/NBA, filter, **Ekspor XLSX** per tabel) |
| Melihat jejak aktivitas | **Audit** |
| Mengatur CAPTCHA dan WhatsApp | **Pengaturan** → **Integrasi** |
| Menghapus semua data (mulai dari nol) | **Pengaturan** → **Aplikasi** - ketik `HAPUS SEMUA DATA` |
| Mengelola akun petugas | **Pengaturan** → **Pengguna** |

Catatan: parameter rapat terkunci saat status **Berlangsung**. Perubahan hanya lewat koreksi teraudit.

## Helpdesk

1. **Anggota & Undangan** → cari NBA (boleh dengan atau tanpa titik).
2. Periksa hasil kelayakan. **Tidak Layak** tetap boleh diberi undangan, tetapi wajib alasan.
3. Tetapkan **Verified**, lalu **Cetak** atau **Kirim WhatsApp**.
4. Setiap kirim/cetak tercatat di **Riwayat Undangan**; laporan per petugas ada di **Laporan**, dan daftar anggota diundang per baris ada di **Laporan** → **Anggota Diundang**.

Helpdesk tidak dapat melakukan presensi dan tidak dapat membuka kas, foto/TTE, SHU, atau doorprize. Setelah menyelesaikan masalah verifikasi/undangan, arahkan peserta kembali ke Scanner.
Informasi jadwal, status, dan kriteria kelayakan tersedia baca-saja di Dashboard. Pada Data Anggota, Helpdesk dapat mengoreksi nomor WhatsApp, email, jenis anggota, status keanggotaan, dan alamat; kolom lain tetap baca-saja dan semua perubahan diaudit. Helpdesk tidak dapat mengubah parameter rapat (D-050).

## Scanner

Pada HP, semua menu Scanner berada di **Bottom Navigation Bar**: **Dashboard**, **Kas Saya**, **Scan QR**, dan **Akun**. Setiap menu membuka halamannya sendiri; **Kas Saya** menampilkan kas dan riwayat pembayaran, sedangkan pemindaian dilakukan di **Scan QR**.

1. Buka **Scan QR** di HP. Berikan izin kamera satu kali; kamera yang sama tetap aktif untuk scan berikutnya dan foto peserta. Bila QR tidak terbaca, ketik beberapa **digit terakhir Nomor Buku Anggota** (mis. `004` untuk `020006.000.000.004`); daftar **peserta Verified** yang cocok muncul di bawah kolom dan cukup diketuk. Nomor 15 digit penuh juga tetap diterima.
2. Arahkan kamera ke QR undangan. Cocokkan popup data anggota—nama, Nomor Buku Anggota, jenis, status anggota, dan status Verified—dengan orang yang hadir.
3. Bila data sesuai, lanjutkan ke foto dan tanda tangan. Tekan **Ambil foto dari kamera aktif**, lalu minta peserta menggambar tanda tangan di layar.
4. Simpan presensi. Setelah berhasil, resi tampil langsung pada tahap akhir; serahkan uang hanya setelah respons sukses.
5. Jika muncul peringatan **Kas menipis**, lanjutkan sampai kas habis; jangan meminjam kas Scanner lain. Jika saldo tidak cukup, scan ditolak dan peserta diarahkan ke Scanner lain.
6. **Rapat Mode Presensi 2x (Datang-Pulang):** pilih tab **1. Datang** untuk data anggota + foto/TTE (uang belum diserahkan), lalu tab **2. Pulang & Bayar** saat peserta pulang. Uang diambil dari kas Scanner yang mencatat pulang.
7. Lihat **Ringkasan Kuorum** di Dashboard Scanner. Angka hadir, target, populasi, persentase, dan kekurangan diperbarui otomatis setiap 10 detik.
8. **Kebijakan koneksi** ada di halaman **Akun**: aplikasi berjalan online saja dan pemindaian berhenti total saat koneksi putus (D-032).

Papan untuk layar umum tersedia di `/papan-kuorum`. Halaman ini dapat dibuka tanpa login dan hanya menampilkan angka agregat, bukan nama/NBA peserta.

## Keuangan

1. **Alokasi & Monitor** → catat kas awal per akun Scanner. Satu Scanner satu alokasi per rapat; tidak ada top-up atau transfer.
2. Pantau sisa kas. Bila Scanner diganti, tutup kas lama lebih dulu; saldo tidak dipindahkan.
3. **Presensi & Bukti** untuk memeriksa foto dan tanda tangan (hanya Admin dan Keuangan).
4. **Rekonsiliasi** setelah acara: hitung uang fisik bersama Scanner, isi **sisa fisik**, lalu **Tutup kas**. Selisih bukan nol wajib diberi alasan.
5. **Laporan** → rekap presensi, kas, dan kuorum; **Ekspor XLSX** untuk arsip. Rinci per baris ada di **Laporan** → **Presensi** dan **Kas & Transport**.
6. Dashboard menampilkan jadwal, mode, dan konfigurasi transport secara baca-saja. Data master anggota tetap tidak dapat dibuka.

Keuangan tidak dapat mengubah SHU, doorprize, atau parameter rapat.

## Kalau ada masalah

| Gejala | Tindakan |
|---|---|
| Scan ditolak "kas belum diterima" | Scanner menekan **Saya sudah menerima kas** di **Kas Saya** |
| Scan ditolak "kas tidak cukup" | Catat di kertas, arahkan ke Keuangan; jangan memindai peserta lain sebagai pengganti |
| QR tidak terbaca | Ketik beberapa digit terakhir Nomor Buku Anggota (mis. `004`) lalu ketuk nama pada daftar; hanya peserta Verified pada rapat ini yang ditawarkan |
| Anggota Nonaktif | Undangan tidak dapat dipakai; arahkan ke Helpdesk untuk verifikasi status |
| Halaman lambat | Laporkan ke Admin; jalankan `php artisan erat:benchmark` untuk mengukur |
| Data perlu dipulihkan | Hentikan input, hubungi Admin teknis; jangan menjalankan restore sendiri |
