# DECISION LOG — Keputusan Resmi

> **Status:** Sumber keputusan aktif, diperbarui 15 Desember 2026. Keputusan terbaru menggantikan butir lama jika dinyatakan eksplisit.

**Lintasan acuan:** `DECISION_LOG.md` → `BUSINESS_RULES.md` → `PRD.md` → alur & izin → desain teknis → pengujian. Jika ada pertentangan, jangan menebak: catat konflik dan minta keputusan sebelum coding.

| ID | Status | Keputusan | Dampak |
|---|---|---|---|
| D-001 | FINAL | Hanya Admin, Helpdesk, Scanner, Keuangan yang login; anggota tidak login | Hak akses |
| D-002 | FINAL | SHU tetap ada dan dikelola Admin; Keuangan tidak mengelola SHU | SHU |
| D-003 | FINAL | Mode A: simpanan wajib & kolektibilitas; Mode B: simpanan wajib & pinjaman wajib lancar; status Aktif bukan syarat kelayakan | Kelayakan |
| D-004 | FINAL | Layak/Tidak Layak otomatis; keputusan Verified petugas menerbitkan token QR unik per anggota per rapat; Tidak Layak boleh Verified disertai alasan | Verifikasi |
| D-005 | FINAL | Verifikasi layanan tatap muka H-30 sampai H-7 umumnya, undangan dikirim WA atau dicetak; petugas & waktu semua pengiriman/cetak dicatat serta dilaporkan | Undangan |
| D-006 | FINAL | Tambah `tgl_ja`, `tgl_keluar`; status Nonaktif (keluar koperasi) memblokir presensi walau sudah menerima QR | Master & pintu |
| D-007 | FINAL | NBA 15 digit string `020006000010339`; UI format `020006.000.010.339` | Master & impor |
| D-008 | DIGANTIKAN D-051 | Simpanan wajib input semula saldo per 31 Desember Tahun Acuan; D-051 membuat tanggal acuan dapat diatur per rapat | Kelayakan |
| D-009 | FINAL | Master saldo diperbarui/impor ulang untuk tahun buku berikutnya; snapshot verifikasi/rapat lama tak diubah | Implikasi data |
| D-010 | FINAL | Pengaturan kelayakan fleksibel per rapat, dikunci saat Berlangsung | Pengaturan |
| D-011 | FINAL | Hybrid: jam mulai presensi berbeda dari jam mulai acara; Admin berwenang membuka proses presensi | Alur jadwal |
| D-012 | FINAL | Toleransi tidak dipotong: menit kena potongan = max(0, menit terlambat terhadap jam acara - toleransi); 09:01 terhadap 08:00 + 60 menit = 1 menit terkena tier | Transport |
| D-013 | FINAL | Aturan transport diatur Admin; Keuangan alokasi/monitoring/rekonsiliasi; Scanner menyerahkan transport | Izin |
| D-014 | FINAL | Kas bukan per meja: alokasi awal per user Scanner, sekali per rapat; tidak ada top-up, tambah kas, atau transfer | Kas |
| D-015 | FINAL | Peringatan sisa kas menipis; jika tidak cukup untuk transport, tolak scan/presensi yang memerlukan pembayaran, arahkan anggota ke Scanner lain; tidak ada hasil presensi sukses dengan status 'transport belum dibayar' | Presensi & kas |
| D-016 | FINAL | Mode Presensi 1x dan Mode Presensi 2x (Datang–Pulang) | Penamaan |
| D-017 | FINAL | Data verifikasi dipisah per rapat dari master anggota | Skema |

| D-018 | FINAL | Log **pencarian SHU publik** disimpan selama **14 hari**; pembersihan otomatis setiap hari. Tidak berlaku untuk data SHU per tahun buku atau audit perubahan SHU oleh Admin. | Privasi, skema, operasional, uji |

## Keputusan masih terbuka
| ID | Status | Pertanyaan yang perlu diputuskan |
|---|---|---|
| O-002 | SELESAI (D-032) | Presensi saat koneksi hilang: hanya antrean sementara tanpa konfirmasi masuk, atau operasional dihentikan sampai tersambung? Jangan menganggap pembayaran offline diperbolehkan. |
| O-008 | SELESAI (D-033) | Batas masa minimum proporsional, jika anggota mulai sebelum tahun buku, pada tanggal 31 Desember, atau data `tgl_ja` tidak lengkap. Usulan: hitung bulan masuk secara inklusif, dibatasi 12 bulan. |

Setiap keputusan berikutnya diberi ID, tanggal, alasan, dan daftar berkas yang wajib diperbarui.


## D-021 — Presensi dibuka sebelum acara [FINAL, 30 Oktober 2026]
- Status rapat **tidak** bertambah. Saat presensi dibuka lebih awal, status tetap `Verifikasi`; yang aktif adalah penanda `presensi_dibuka_at` + `dibuka_oleh`.
- Hanya **Admin** yang boleh membuka presensi, dan hanya saat rapat `Verifikasi`. Membuka presensi tidak mengunci parameter (BR-002 tetap: kunci saat Berlangsung).
- Gerbang scan: presensi sudah dibuka **dan** rapat belum `Selesai`/`Dibatalkan`.
- Verifikasi susulan tetap boleh selama rapat belum `Berlangsung`; peserta yang baru Verified langsung dapat dipindai.
- Setiap presensi menyimpan nominalnya sendiri, sehingga perubahan tier hanya memengaruhi scan berikutnya.
- Keputusan ini menutup **O-005**. Berkas yang wajib diperbarui: `docs/01-business/BUSINESS_RULES.md`, `docs/03-technical/DATABASE_SCHEMA.md`, `docs/05-quality/TESTING.md` (T-SCAN-05), `docs/04-development/TRACEABILITY_MATRIX.md`, `docs/02-workflows/ALUR_PROSES_SEMUA_ROLE.md`.

## D-023 — Foto dan tanda tangan presensi [FINAL, 30 Oktober 2026; bagian tanda tangan DIGANTIKAN D-055, 15 Desember 2026]
- **Foto peserta** diambil langsung dari kamera perangkat (input `capture="environment"`); bila perangkat tidak mendukung `capture`, browser menampilkan pemilih berkas biasa.
- **Tanda tangan** digambar di layar (canvas) dan dikirim sebagai PNG data URL; bukan foto tanda tangan di kertas.
- Foto dan tanda tangan **wajib** ada sebelum presensi dicatat. Bila salah satu tidak valid, presensi dibatalkan dan tidak ada baris `presensi`, `transport_pembayaran`, atau pengurangan kas.
- Keduanya disimpan di disk **privat** (`storage/app/private/presensi/{tanggal}-{slug-judul-rapat}/{no_anggota}/foto.<ext>` dan `tte.png`), tidak pernah disajikan sebagai URL publik, dan disembunyikan dari serialisasi model.
- **Retensi: disimpan terus tanpa penghapusan.** Tidak ada pembersihan otomatis; penghapusan hanya mungkin melalui tindakan manual yang diaudit, di luar lingkup aplikasi ini.
- Batas: foto maksimal 5 MB; tanda tangan PNG maksimal 2 MB dan wajib berisi PNG asli (magic byte diperiksa server).
- Berkas yang wajib diperbarui: `docs/03-technical/SECURITY_PRIVACY.md`, `docs/03-technical/DATABASE_SCHEMA.md`, `docs/02-workflows/SOP_PRESENSI_DAN_TRANSPORT.md`, `docs/02-workflows/ALUR_PROSES_SEMUA_ROLE.md`, `docs/05-quality/TESTING.md`, `docs/04-development/IMPLEMENTATION_PLAN.md`.
- **Catatan D-055 (15 Desember 2026):** kewajiban tanda tangan anggota dihapus dari presensi; cukup foto peserta. Kolom `presensi.tte_path` dan berkas `tte.png` lama diarsipkan tanpa dihapus dan tidak ditampilkan/diakses.

## D-022 — Transport Rp0 akibat hangus [FINAL, 30 Oktober 2026]
- Presensi **tetap dicatat** walau nominal transport menjadi Rp0 (hangus atau `potongan >= nominal dasar`).
- Tidak dibuat baris `transport_pembayaran`, kas Scanner tidak berkurang, dan pemeriksaan "kas cukup" dilewati karena tidak ada uang yang wajib diserahkan.
- Presensi ditandai **Hangus (Rp0)** beserta tier penyebabnya agar terlihat di laporan.
- Tidak ada status "transport belum dibayar"; larangan BR-009/D-015 tetap berlaku untuk nominal lebih dari nol.
- Keputusan ini menutup **O-003**. Berkas yang wajib diperbarui: `docs/01-business/BUSINESS_RULES.md` (BR-008), `docs/05-quality/TESTING.md` (T-SCAN-06), `docs/04-development/TRACEABILITY_MATRIX.md`.

## D-019 — Pengaturan API CAPTCHA dan Fonnte [FINAL, 29 Oktober 2026]
- Menu **Pengaturan → Integrasi** berisi pengaturan CAPTCHA dan Fonnte WhatsApp, hanya Admin yang dapat melihat/mengubahnya.
- Site key CAPTCHA dapat ditampilkan sesuai fungsi publiknya; secret CAPTCHA dan token API Fonnte disimpan terenkripsi dan hanya tampil dalam keadaan tersamarkan, tidak dikembalikan dalam respons baca.
- Pengubahan key/token tidak memerlukan modifikasi `.env`; `.env` tetap mengelola APP_KEY, database, queue, dan infrastruktur.
- Ada aksi **Uji CAPTCHA** (validasi token challenge nyata) dan **Uji Fonnte** (permintaan pengujian dengan penerima yang dimasukkan Admin dan konfirmasi eksplisit); status hasil tidak boleh membocorkan credential.
- Jika integrasi belum valid/aktif, pengiriman WA ditolak dengan pesan jelas; Cek SHU tidak boleh melewati CAPTCHA secara diam-diam.
- Audit konfigurasi wajib tanpa menyalin rahasia. Rincian kanonik di `docs/03-technical/INTEGRATION_SETTINGS.md`.

## D-020 — Format impor master anggota [FINAL, 29 Oktober 2026]
- Impor master anggota memakai satu berkas **XLSX** dengan baris judul dan satu baris per anggota.
- Kolom `no_anggota` wajib berformat Teks 15 digit. Baris yang terbaca sebagai angka karena nol awal hilang **ditolak** dan dilaporkan dengan nomor barisnya; sistem tidak menambal nomor secara otomatis.
- Baris tidak valid lain juga dilaporkan per baris; baris valid dalam berkas yang sama tetap diimpor dan data lama tidak rusak.
- Anggota dengan NBA yang sama diperbarui, bukan digandakan; anggota lain tidak dihapus (D-009).
- Koreksi nomor anggota dilakukan Admin melalui form master dan tercatat di `log_audit` (BR-001).
- Keputusan ini menutup **O-007**. Berkas yang wajib diperbarui: `docs/03-technical/DATABASE_SCHEMA.md`, `docs/05-quality/TESTING.md` (T-NBA-01..04), `docs/04-development/TRACEABILITY_MATRIX.md`.

## D-024 - RAT ini memakai Mode Presensi 1x [DIGANTIKAN D-034, 31 Oktober 2026]
- RAT memakai **Mode Presensi 1x**: datang, foto, tanda tangan, transport dibayar saat itu juga.
- **Mode Presensi 2x (Datang–Pulang) tidak dikerjakan.** Fase 6 ditandai tidak berlaku, bukan dikerjakan sebagian. Kolom `pulang_at` tetap ada tetapi tidak dipakai.
- Alasan: tidak ada pembayaran di tahap pulang, kuorum dihitung dari kehadiran saat datang, dan tiga hal terberat Mode 2x (pencadangan hak transport, Scanner berbeda saat pulang, pelepasan hak peserta yang tidak pulang) tidak dibutuhkan.
- Bila kelak Mode 2x benar-benar dibutuhkan, wajib keputusan baru; jangan mengaktifkannya diam-diam.
- Keputusan ini menutup **O-001**. Berkas yang wajib diperbarui: `docs/01-business/BUSINESS_RULES.md` (BR-006), `docs/04-development/IMPLEMENTATION_PLAN.md` (Fase 6), `docs/02-workflows/ALUR_PROSES_SEMUA_ROLE.md`.
- **Digantikan D-034 (3 November 2026):** Mode Presensi 2x (Datang-Pulang) dibangun penuh dan boleh dipilih Admin per rapat; Mode Presensi 1x tetap tersedia.

## D-025 — Ambang peringatan kas menipis [FINAL, 31 Oktober 2026]
- Peringatan kas menipis muncul bila `sisa() < batas_peringatan_kas`.
- `batas_peringatan_kas` adalah nominal rupiah per rapat, diatur Admin; nilai bawaannya **5 Ã— `transport_dasar`** saat rapat dibuat.
- Peringatan bersifat **hanya informasi**: tidak memblokir scan. Penolakan tetap memakai aturan "kas tidak cukup untuk nominal transport".
- Alasan memakai nominal, bukan jumlah peserta: yang dihitung tetap uang yang tersedia, dan angkanya bisa disesuaikan bila transport dasar berubah.
- Keputusan ini menutup **O-004**. Berkas yang wajib diperbarui: `docs/01-business/BUSINESS_RULES.md` (BR-009), `docs/03-technical/DATABASE_SCHEMA.md`, `docs/05-quality/TESTING.md`, `docs/02-workflows/SOP_PENGELOLAAN_KAS_RAPAT.md`.

## D-026 — Konfirmasi terima kas dan penggantian Scanner [FINAL, 31 Oktober 2026]
- Scanner **wajib menekan "Saya sudah menerima kas"** sekali per alokasi sebelum boleh memindai. Tanpa konfirmasi, scan ditolak. Waktu konfirmasi disimpan di `diterima_pada` dan diaudit.
- **Penggantian Scanner tidak memindahkan saldo.** Kas lama ditutup (`status=ditutup`, sisa fisik dicatat), sisa uang dikembalikan ke Keuangan dan direkonsiliasi, lalu Scanner baru menerima alokasi sendiri.
- Aturan ini **FINAL**, tetapi pengerjaannya menyatu dengan **Tutup Kas** pada Fase 8; jangan membuat alur ganti Scanner yang mentransfer saldo.
- Keputusan ini menutup **O-006**. Berkas yang wajib diperbarui: `docs/01-business/BUSINESS_RULES.md` (BR-009), `docs/03-technical/DATABASE_SCHEMA.md`, `docs/02-workflows/SOP_PENGELOLAAN_KAS_RAPAT.md`, `docs/04-development/IMPLEMENTATION_PLAN.md` (Fase 8).

## D-027 — Resi transport hanya untuk internal [FINAL, 31 Oktober 2026]
- Resi transport **tidak** dapat diverifikasi publik. Hanya **Scanner yang menyerahkan uang**, **Admin**, dan **Keuangan** yang dapat membukanya; Helpdesk dan Scanner lain ditolak (403).
- Alasan: pemegang resi sudah tahu isi resinya, sedangkan halaman publik baru menambah risiko enumerasi kode dan penyebaran nama serta nominal anggota.
- Bila kelak dibutuhkan verifikasi ringan, bentuknya hanya "resi sah, tanggal, nominal" tanpa nama/NBA, dan wajib rate limiting.
- Keputusan ini menutup butir "verifikasi resi publik" pada `DESIGN_SYSTEM.md`. Berkas yang wajib diperbarui: `docs/03-technical/DESIGN_SYSTEM.md`, `docs/04-development/IMPLEMENTATION_PLAN.md` (5.7), `docs/04-development/TRACEABILITY_MATRIX.md`.

## D-028 — Input SHU lewat impor XLSX [FINAL, 3 November 2026]
- Data SHU **hanya** masuk lewat impor XLSX per tahun buku; tidak ada input satu per satu. Kolom: `no_anggota`, `balas_jasa_saham`, `balas_jasa_pinjaman`.
- Total per anggota dihitung dari kedua komponen dan **tidak** disimpan sebagai kolom terpisah, agar tidak bisa berbeda dari komponennya.
- Impor ulang tahun buku yang sama memperbarui baris `(anggota_id, tahun_buku)`; tahun buku lain dan hasil rapat lama tidak tersentuh. NBA yang belum ada di master anggota ditolak per baris.
- Berkas yang wajib diperbarui: `BUSINESS_RULES.md` (BR-011), `DATABASE_SCHEMA.md`, `IMPLEMENTATION_PLAN.md` (Fase 7b), `TESTING.md` (T-SHU).

## D-029 — Cek SHU publik dibuka lewat tombol Admin [FINAL, 3 November 2026]
- Cek SHU publik **tidak** terikat status rapat (bukan otomatis saat rapat dimulai atau selesai). Admin menekan tombol **Buka cek publik** per tahun buku setelah data final, dan dapat menutupnya kembali. Selama tertutup, pencarian publik tidak dilayani.
- Pencarian publik memakai **NBA + CAPTCHA** saja; tidak ada faktor kedua seperti tanggal lahir. Risiko bahwa CAPTCHA bukan bukti pemilik NBA sudah dicatat di `USER_FLOW.md` dan `PRD.md`.
- Buka cek publik ditolak bila tahun buku tersebut belum punya data SHU.
- Berkas yang wajib diperbarui: `BUSINESS_RULES.md` (BR-011), `DATABASE_SCHEMA.md` (`shu_publik`), `IMPLEMENTATION_PLAN.md` (Fase 7b/7c), `ROLE_PERMISSION_MATRIX.md`, `USER_FLOW.md`.

## D-030 — Doorprize: jumlah pemenang dan konfirmasi kehadiran [DIGANTIKAN D-044]
- Jumlah pemenang disimpan sebagai parameter rapat `jumlah_pemenang_doorprize` (bawaan 10), bukan angka di kode dan bukan diisi saat mengundi.
- Kandidat hanya peserta yang sudah tercatat hadir. Satu peserta punya satu hasil per rapat (`menang` / `gugur`) sehingga tidak bisa menang dua kali dan tidak muncul lagi setelah gugur.
- Karena RAT memakai Mode Presensi 1x (D-024) tidak ada pencatatan pulang, maka status "sudah pulang" ditentukan lewat pop-up konfirmasi saat undian: **masih ada** = menang, **sudah pulang** = gugur. Tidak ada tombol presensi pulang dan tidak ada kolom baru di `presensi`.
- **Catatan D-034 (3 November 2026):** pada Mode Presensi 2x tab/tombol Pulang ada dan mencatat `pulang_at`; pop-up "masih ada / sudah pulang" tetap menjadi pemeriksaan kehadiran manusia, bukan pengganti presensi pulang.
- Undian berjalan satu kandidat per klik **Undi**; penggantian kandidat gugur tidak otomatis.
- Berkas yang wajib diperbarui: `BUSINESS_RULES.md` (BR-011), `DATABASE_SCHEMA.md` (`doorprize_pemenang`, `rapat.jumlah_pemenang_doorprize`), `IMPLEMENTATION_PLAN.md` (Fase 7d), `TESTING.md` (T-DP), `TRACEABILITY_MATRIX.md` (FR-010), `ALUR_PROSES_SEMUA_ROLE.md`.

## D-031 - Penutupan kas dan selisih rekonsiliasi [FINAL, 3 November 2026]
- Kas ditutup oleh **Keuangan** per akun Scanner, bukan per meja. Penutupan mencatat `sisa_fisik` hasil hitung bersama Scanner, `ditutup_oleh`, dan `ditutup_pada`; status menjadi `ditutup` dan tidak berubah lagi.
- Sisa seharusnya = `kas_awal` - pembayaran transport yang tercatat. Selisih = `sisa_fisik` - sisa seharusnya.
- Selisih bukan nol **cukup diberi alasan tertulis dan diaudit**; tidak ada langkah persetujuan Admin dan tidak ada status tambahan. Penutupan ditolak bila selisih bukan nol tanpa alasan.
- Konfirmasi terima kas (D-026) dikerjakan pada fase ini: alokasi baru berstatus `menunggu`, Scanner pemilik menekan sekali, menjadi `aktif`, dan scan ditolak selama masih `menunggu`.
- Berkas yang wajib diperbarui: `BUSINESS_RULES.md` (BR-009), `DATABASE_SCHEMA.md` (`kas_scanner`), `IMPLEMENTATION_PLAN.md` (Fase 8), `TESTING.md` (T-KAS/T-REKON), `TRACEABILITY_MATRIX.md` (FR-008), `SOP_PENGELOLAAN_KAS_RAPAT.md`, `ALUR_PROSES_SEMUA_ROLE.md`.

## D-032 - Koneksi hilang: pemindaian berhenti total [FINAL, 3 November 2026]
- Saat koneksi perangkat putus, **pemindaian dihentikan total**. Tidak ada antrean offline, tidak ada draf presensi, dan tidak ada pencatatan manual sebagai pengganti.
- Scanner melihat peringatan merah di halaman pindai dan tombol **Catat Presensi** menjadi nonaktif; aturan yang sama juga tertulis pada kartu **Kebijakan koneksi** di halaman **Akun** Scanner (sebelumnya halaman Status Koneksi, dihapus karena isinya tidak menyimpan data apa pun dan hanya mengulang peringatan yang sudah tampil di halaman pindai).
- Tidak ada uang yang boleh diserahkan selama offline. Peserta diarahkan ke Scanner lain yang online.
- Alasan: pembayaran tanpa jaminan kas dan status keanggotaan terkini melanggar BR-009/D-015; antrean offline menambah risiko konflik dan duplikat tanpa manfaat yang sepadan untuk kegiatan rapat.
- Keputusan ini menutup **O-002** dan menggugurkan Fase 9 (offline/sinkron) menjadi **tidak dikerjakan**. Berkas yang wajib diperbarui: `BUSINESS_RULES.md` (BR-006), `OFFLINE_SYNC_POLICY.md`, `IMPLEMENTATION_PLAN.md` (Fase 9), `TESTING.md` (T-OFF), `TRACEABILITY_MATRIX.md` (FR-012), `ALUR_PROSES_SEMUA_ROLE.md`, `PANDUAN_PETUGAS.md`.

## D-033 - Kasus tepi minimum proporsional [FINAL, 3 November 2026]
- `tgl_ja` kosong atau tidak lengkap **tidak** diberi keringanan: peserta dinilai **Tidak Layak** dengan alasan `Tanggal jadi anggota belum lengkap`, dan Helpdesk wajib melengkapi data lebih dulu.
- Ketentuan anggota setelah akhir tahun ini digantikan D-051: anggota yang bergabung setelah tanggal acuan saldo dinilai Tidak Layak.
- Bulan berjalan dihitung **inklusif** dan dibatasi 12 bulan; minimum proporsional tidak pernah melebihi minimum tahunan rapat (D-008).
- Keputusan ini menutup **O-008**. Berkas yang wajib diperbarui: `BUSINESS_RULES.md` (BR-003), `TESTING.md` (T-KEL), `TRACEABILITY_MATRIX.md`, `DATABASE_SCHEMA.md` (catatan snapshot minimum).

## D-034 - Mode Presensi 2x (Datang–Pulang) dipakai untuk semua agenda [FINAL, 3 November 2026]
- **Menggantikan D-024.** Aplikasi dipakai untuk seluruh agenda rapat, bukan hanya RAT. Mode Presensi 2x (Datang–Pulang) dibangun penuh dan boleh dipilih Admin per rapat; Mode Presensi 1x tetap tersedia.
- **Kedatangan:** peserta dipindai, foto + tanda tangan wajib, nominal transport dihitung server lalu **dikunci**. Tidak ada uang diserahkan dan kas Scanner tidak dipakai saat datang.
- **Kepulangan:** peserta dipindai lagi dan hanya membutuhkan QR atau Nomor Buku Anggota (tanpa foto/tanda tangan). Uang transport diambil dari kas **Scanner yang mencatat pulang**, boleh berbeda dari Scanner pencatat datang. Resi terbit saat pulang.
- **Catatan D-055 (15 Desember 2026):** kewajiban tanda tangan pada kedatangan dihapus; cukup foto peserta. Tahap pulang tetap tanpa foto.
- Kepulangan dan pembayaran berhasil **bersama atau tidak sama sekali**; satu pembayaran per peserta. Bila kas Scanner tidak cukup, kepulangan tidak tercatat dan peserta diarahkan ke Scanner lain.
- **Datang tetapi tidak pernah pulang:** tetap dihitung hadir untuk kuorum, hak transportnya **hangus** dan tidak dibayarkan. Pemindaian pulang masih dapat dilakukan sampai Admin menetapkan rapat **Selesai** atau **Dibatalkan**.
- Doorprize tetap memakai popup "masih ada / sudah pulang" sebagai pemeriksaan kehadiran manusia; pemenang yang gugur tidak boleh ikut undian berikutnya. Tidak ada pengecualian "hadir menurut pembawa acara, tetap dibayar".
- Alasan: kebutuhan nyata seluruh agenda rapat, dan pembayaran di akhir mencegah uang keluar untuk peserta yang tidak menyelesaikan acara.
- Berkas yang wajib diperbarui: `BUSINESS_RULES.md` (BR-006, BR-007, BR-009, BR-011), `PRD.md`, `ALUR_PROSES_SEMUA_ROLE.md`, `USER_FLOW.md`, `ARCHITECTURE.md`, `DATABASE_SCHEMA.md`, `DATA_DICTIONARY.md`, `SOP_PRESENSI_DAN_TRANSPORT.md`, `SOP_PENGELOLAAN_KAS_RAPAT.md`, `ACCEPTANCE_CRITERIA.md`, `IMPLEMENTATION_PLAN.md` (Fase 6), `TESTING.md` (T-PULANG), `TRACEABILITY_MATRIX.md` (FR-006), `UAT_SCENARIOS.md`, `PANDUAN_PETUGAS.md`.

## D-035 - Manajemen pengguna oleh Admin [FINAL, 4 November 2026]
- Halaman **Pengaturan - Pengguna** hanya untuk Admin: daftar akun, tambah, ubah nama/username/role, ganti sandi, dan hapus akun (identitas login diperbarui oleh D-041).
- Role tetap **empat** pilihan (`admin`, `helpdesk`, `scanner`, `keuangan`) memakai kolom `users.role` + middleware `EnsureRole`; **tanpa** Spatie Permission dan tanpa role buatan sendiri. Anggota koperasi tetap bukan akun login.
- Pengaman: Admin tidak dapat menghapus atau menurunkan role akun sendiri, dan sistem menolak bila akan tersisa nol akun Admin. Sandi baru minimal 8 karakter dan disimpan ter-hash.
- Setiap tambah/ubah/hapus akun dicatat di `log_audit` tanpa nilai sandi.
- Penghapusan hanya boleh untuk akun yang belum memiliki riwayat operasional. Akun yang sudah terkait verifikasi, undangan, kas, presensi, pembayaran, SHU, doorprize, pengaturan, rapat, atau audit ditolak agar identitas petugas dan arsip tetap utuh. Reset total D-037 tetap menjadi satu-satunya pengecualian.
- **Reset total** (Pengaturan Aplikasi) kini hanya membuat ulang akun Admin; akun petugas lain dibuat lagi lewat menu Pengguna.
- Alasan: akun petugas tidak boleh bergantung pada seeder atau `php artisan tinker` saat aplikasi dipakai.
- Berkas yang wajib diperbarui: `ALUR_PROSES_SEMUA_ROLE.md` (bab 2 dan 10), `PANDUAN_PETUGAS.md`, `TESTING.md` (T-USER), `PRD.md`, `ARCHITECTURE.md`.

## D-036 - Helpdesk tidak dapat melakukan presensi [FINAL, 4 November 2026]
- Helpdesk **tidak dapat mencatat, mengubah, membatalkan, atau mengoreksi presensi** dalam keadaan apa pun.
- Presensi datang/pulang hanya dilakukan Scanner melalui QR undangan atau Nomor Buku Anggota yang diketik, keduanya melewati validasi server yang sama. Masalah identitas, status anggota, atau verifikasi ditangani Helpdesk sebelum peserta kembali ke Scanner.
- Tidak ada fitur "presensi manual darurat Helpdesk". Gangguan koneksi tetap mengikuti D-032: pemindaian berhenti total dan tidak diganti catatan manual.
- Berkas yang wajib diperbarui: `BUSINESS_RULES.md`, `PRD.md`, `ROLE_PERMISSION_MATRIX.md`, `USER_FLOW.md`, `TESTING.md`, `ACCEPTANCE_CRITERIA.md`.

## D-037 - Reset total adalah pengecualian eksplisit untuk arsip [FINAL, 4 November 2026]
- Dalam operasi normal, `log_audit`, pembayaran, dan bukti presensi tetap append-only/tidak dapat dihapus lewat CRUD biasa.
- Aksi Admin **Pengaturan Aplikasi → Hapus semua data** adalah prosedur destruktif khusus untuk memulai aplikasi dari nol. Setelah frasa konfirmasi tepat, aksi ini boleh menghapus seluruh data bisnis, `log_audit`, akun selain Admin, sesi/cache, dan berkas foto/TTE.
- Reset total tidak boleh tersamar sebagai koreksi data dan harus tetap dilindungi role Admin, frasa konfirmasi, transaksi database, serta logout setelah selesai.

## D-038 - Input dan koreksi SHU manual [FINAL, 4 November 2026]
- Menggantikan butir BR-011 lama yang hanya mengizinkan impor XLSX. Admin dapat input satu anggota secara manual dan mengoreksi dua komponen SHU.
- NBA harus sudah ada di master anggota dan kombinasi anggota–tahun buku tetap unik. Koreksi wajib alasan minimal 10 karakter serta audit nilai sebelum/sesudah.
- Impor XLSX tetap tersedia untuk data banyak; input manual bukan akses bagi Keuangan atau role lain.

## D-039 - Akses baca role sesuai tugas [FINAL, 4 November 2026]
- Helpdesk dapat mencari/melihat data anggota yang diperlukan untuk kelayakan, verifikasi, dan undangan. Larangan mengubah master pada keputusan ini **digantikan sebagian oleh D-050** untuk lima kolom pelayanan; kolom lain tetap Admin-only.
- Keuangan tidak mendapat halaman master anggota; identitas anggota hanya terlihat dalam presensi, bukti, dan laporan yang memang menjadi tugas Keuangan.
- Informasi rapat untuk role selain Admin bersifat baca-saja dan dibatasi menurut tugas: Helpdesk melihat jadwal/status/kriteria kelayakan; Scanner melihat jadwal/status/mode dan status gerbang presensi; Keuangan melihat jadwal/status/mode dan konfigurasi transport.
- Tidak ada role selain Admin yang mendapat route pengaturan atau aksi perubahan parameter rapat.

## D-040 - Pengelompokan navigasi dan navbar Pengaturan [FINAL, 4 November 2026]
- Sidebar dibagi dalam span kerja yang singkat: Utama, Operasional/Pelayanan/Kas & Transport, Pelaporan, dan Sistem sesuai role.
- Untuk Admin, sidebar hanya menampilkan satu menu **Pengaturan** di bagian Sistem. Di dalam seluruh halaman Pengaturan tersedia satu navbar horizontal `nav-overflow` mode pills berisi **Pengguna**, **Integrasi**, dan **Aplikasi**. Tidak ada submenu vertikal/collapse di sidebar.
- Perubahan navigasi tidak mengubah otorisasi route; pembatasan server tetap menjadi sumber kebenaran.

## D-041 - Login petugas memakai username [FINAL, 4 November 2026]
- Petugas login dengan `username`, bukan email. Username unik, disimpan huruf kecil, panjang 3–50 karakter, dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda minus.
- Manajemen Pengguna membuat dan mengubah username; audit menyimpan username dan tidak memakai email sebagai identitas akun.
- Migrasi mempertahankan email lama sebagai kolom nullable untuk kompatibilitas data, tetapi email tidak digunakan pada form login, manajemen pengguna, autentikasi, atau akun baru.
- Akun awal setelah reset memakai username `admin` dan sandi awal `password`. Akun lama memperoleh username dari bagian sebelum `@`; benturan ditangani dengan akhiran ID.

## D-042 - Status aktif/nonaktif akun petugas [FINAL, 4 November 2026]
- Admin dapat mengaktifkan atau menonaktifkan akun petugas. Nonaktif adalah pilihan untuk menghentikan akses tanpa menghapus identitas dan riwayat operasional.
- Akun nonaktif tidak dapat login, sesi yang masih terbuka dihentikan pada request berikutnya, remember token dibatalkan, dan akun tidak dapat dipilih untuk alokasi kas baru.
- Admin tidak dapat menonaktifkan akun sendiri dan minimal satu Admin aktif harus tetap tersedia. Setiap perubahan status dicatat di `log_audit` tanpa sandi.
- Pengaktifan kembali memakai username, role, dan sandi yang sama kecuali Admin mengubahnya secara terpisah.

## D-043 - Tahun acuan rapat [FINAL, 4 November 2026]
- Aplikasi dipakai untuk semua jenis rapat, sehingga `Tahun Buku` bukan identitas rapat. Pada data rapat, istilah tersebut diganti menjadi **Tahun Acuan** dan dipindahkan dari Informasi Umum ke Kriteria Kelayakan.
- Tahun Acuan menentukan tahun periode kelayakan. Ketentuan tanggal acuan otomatis 31 Desember digantikan D-051; Admin memilih tanggal acuan saldo dalam tahun tersebut. Nama, jenis, dan tanggal pelaksanaan tetap menjadi identitas rapat.
- Data rapat lama dimigrasikan tanpa kehilangan nilai. Header, dashboard, laporan, dan ekspor memakai nama rapat; tidak lagi memaksakan label “RAT Tahun Buku”.
- Kolom `tahun_buku` pada SHU, saklar SHU publik, dan log pencarian SHU **tetap** karena SHU memang dikelola per tahun buku dan tidak bergantung pada rapat.
- **Digantikan D-052 (7 November 2026):** Tahun Acuan rapat dihapus karena sudah terwakili penuh oleh Tanggal Acuan Saldo. Tahun Buku SHU tetap ada.

## D-044 - Doorprize berbasis daftar hadiah [FINAL, 4 November 2026]
- **Menggantikan D-030.** Admin menyiapkan hadiah per rapat dengan data minimal `nama`, `jumlah`, dan `keterangan` opsional. Tidak ada urutan hadiah dan tidak ada lagi parameter jumlah pemenang pada rapat.
- Halaman undian menyediakan pilihan hadiah yang masih tersedia. Admin memilih hadiah lalu mengundi satu kandidat dari peserta hadir yang belum pernah menang atau gugur pada rapat itu.
- Undian hanya boleh dijalankan saat rapat berstatus **Verifikasi dan presensi sudah dibuka**, atau saat status **Berlangsung**. Status Draf, Selesai, dan Dibatalkan ditolak oleh server.
- Satu peserta hanya boleh memperoleh satu hadiah. Konfirmasi **masih ada** mencatat kemenangan untuk hadiah terpilih; **sudah pulang** mencatat gugur dan tidak mengurangi sisa hadiah.
- `jumlah` menyimpan stok awal dan tidak dikurangi. Sisa dihitung sebagai `jumlah - jumlah pemenang sah`. Saat sisa nol, hadiah otomatis tidak dapat dipilih, berpindah ke daftar **Habis**, tetapi tetap terlihat dalam hasil dan laporan.
- Daftar hadiah tetap dapat diubah. Jumlah tidak boleh lebih kecil daripada pemenang yang sudah tercatat; hadiah yang sudah memiliki hasil undian tidak boleh dihapus. Nama hadiah disalin ke snapshot hasil agar perubahan berikutnya tidak mengubah arsip kemenangan.
- Penetapan pemenang memakai transaksi dan penguncian database agar request bersamaan tidak melebihi jumlah hadiah. Semua perubahan hadiah dan hasil undian diaudit.

## D-045 - Jadwal dan alamat rapat pada Informasi Umum [FINAL, 4 November 2026]
- Jam mulai presensi, jam mulai acara, dan jam selesai ditempatkan pada tab **Informasi Umum**, bukan tab Presensi. Pemindahan UI tidak mengubah fungsi ketiga nilai tersebut.
- Data lokasi dipisahkan menjadi **Nama Lokasi Rapat** dan **Alamat Lengkap Lokasi Rapat**. Alamat lengkap wajib diisi saat Admin menyimpan pengaturan rapat baru atau memperbarui rapat lama.
- Migration menambah kolom alamat secara nullable agar data lama tidak rusak. Alamat ditampilkan pada ringkasan rapat dan undangan setelah diisi.

## D-046 - Pemisahan master hadiah dan layar undian [FINAL, 5 November 2026]
- Master hadiah dikelola langsung pada menu **Doorprize** di `/doorprize`, bukan sebagai tab Manajemen Rapat.
- Proses undian memakai halaman khusus `/doorprize/undian` dengan tampilan minimalis untuk layar acara. Halaman master menyediakan tombol menuju halaman undian dan halaman undian menyediakan jalan kembali ke master.
- Desain contoh `.data/undian_doorprize_minimalis.html` menjadi acuan visual, tetapi peserta tetap berasal dari presensi database, pemenang tetap dipilih server-side, dan konfirmasi **masih ada/sudah pulang** serta seluruh pengaman D-044 tidak boleh diganti oleh data atau pengacakan lokal browser.

## D-047 - Kedatangan setelah tier terakhir memakai potongan tier terakhir [FINAL, 5 November 2026]
- Acuan keterlambatan tetap jam mulai acara setelah toleransi (D-012). Tier dicari berdasarkan rentang menit; sebelumnya, kedatangan yang melewati `menit_akhir` tier terakhir tidak menemukan tier sehingga potongannya nol dan transport dibayar **penuh**.
- Mulai sekarang, kedatangan setelah menit akhir tier terakhir memakai potongan tier terakhir. Penalti tidak pernah kembali ke nol; bila potongan tier terakhir sudah mencapai nominal dasar, nominal menjadi Rp0 (hangus, D-022).
- Kas tidak memengaruhi keputusan ini: kas hanya menentukan apakah Scanner sanggup membayar nominal lebih dari nol. Nominal Rp0 tidak membuat baris pembayaran dan tidak mengurangi kas.
- Berkas yang diperbarui: `docs/01-business/BUSINESS_RULES.md` (BR-008), `docs/03-technical/DESIGN_SYSTEM.md`, `docs/05-quality/TESTING.md` (T-SCAN-06b).

## D-048 - Tautan titik lokasi Google Maps [FINAL, 6 November 2026]
- Manajemen Rapat menyediakan tautan titik lokasi Google Maps opsional selain nama dan alamat lengkap lokasi.
- Tautan wajib HTTPS dan berasal dari domain Google Maps. Jika diisi, tautan ditampilkan pada ringkasan rapat, undangan cetak digital, dan pesan WhatsApp undangan.
- Kolom database nullable agar rapat lama tetap kompatibel.

## D-049 - Anggota tanpa pinjaman pada kriteria Mode B [FINAL, 6 November 2026]
- Data tetap memakai dua nilai `pinjaman_lancar` tanpa menambah status ketiga.
- Nilai `ya/true` berarti pinjaman lancar **atau anggota tidak memiliki pinjaman**. Nilai `tidak/false` hanya berarti anggota memiliki pinjaman tidak lancar/bermasalah.
- Kolektibilitas `0` berarti anggota tidak memiliki pinjaman; kolektibilitas `1–5` tetap menunjukkan kualitas pinjaman. Pada Mode A, nilai `0` memenuhi batas kolektibilitas.
- Pada Mode B, anggota tanpa pinjaman memenuhi kriteria pinjaman. Template impor dan form anggota wajib menjelaskan arti gabungan tersebut.

## D-050 - Koreksi terbatas master anggota oleh Helpdesk [FINAL, 7 November 2026]
- **Menggantikan sebagian D-039.** Helpdesk boleh mengubah tepat lima kolom master anggota: nomor WhatsApp, email, jenis anggota, status keanggotaan, dan alamat. Kolom lain tetap terlihat sebagai input nonaktif dan hanya dapat diubah Admin.
- Pembatasan wajib diterapkan di server, bukan hanya UI. Request Helpdesk yang menyertakan NBA, nama, tanggal keanggotaan, simpanan, kolektibilitas, atau status pinjaman tidak boleh mengubah kolom tersebut.
- Setiap perubahan dicatat pada `log_audit` dengan aktor serta nilai sebelum/sesudah.
- Jenis dan status anggota adalah kondisi master terkini yang dipakai langsung oleh kuorum dan gerbang presensi. Perubahan `luar_biasa` menjadi `biasa` dapat menambah basis/hadir kuorum; status Nonaktif memblokir presensi. Snapshot kelayakan tidak berubah otomatis; aksi **Siapkan Peserta** menghitung ulang peserta Pending sesuai D-051.

## D-051 - Tanggal acuan saldo per rapat [FINAL, 7 November 2026]
- **Menggantikan bagian D-008/D-043 yang memaksa 31 Desember.** Admin memilih Tanggal Acuan Saldo untuk setiap rapat dan tanggal tidak boleh setelah tanggal rapat. D-052 kemudian menghapus Tahun Acuan yang redundan.
- `simpanan_wajib` pada master adalah saldo pada Tanggal Acuan Saldo yang dipilih, bukan selalu saldo 31 Desember.
- Bila proporsional aktif, jumlah bulan dihitung inklusif dari Januari atau bulan menjadi anggota (mana yang lebih akhir) sampai bulan Tanggal Acuan Saldo, maksimal 12 bulan dan tetap dibatasi minimum tahunan.
- Anggota yang bergabung setelah Tanggal Acuan Saldo dinilai **Tidak Layak**, bukan diberi minimum Rp0. Tanggal kosong tetap Tidak Layak sesuai D-033.
- Tanggal acuan, saldo, minimum, dan konfigurasi disimpan pada snapshot peserta. Perubahan konfigurasi tidak menghitung ulang secara otomatis; Admin harus menekan **Siapkan Peserta**. Tindakan tersebut menghitung ulang peserta Pending, sedangkan Verified/Rejected dilewati agar keputusan tidak berubah.
- Nilai awal rapat baru memakai akhir bulan terakhir yang telah selesai agar saldo dan periode kewajiban sebanding.

## D-052 - Hapus Tahun Acuan rapat [FINAL, 7 November 2026]
- **Menggantikan D-043.** Kolom dan input `tahun_acuan` pada rapat dihapus karena tahun sudah terkandung dalam `tanggal_acuan_saldo`.
- Seluruh perhitungan, tampilan, snapshot baru, dan dokumentasi rapat hanya memakai Tanggal Acuan Saldo. Data tanggal yang sudah ada tidak berubah saat migration menghapus kolom tahun.
- Tahun Buku pada modul SHU tetap dipertahankan karena merupakan identitas periode SHU yang terpisah dari rapat.

## D-053 - Kategori anggota dan pengecualian doorprize [FINAL, 2 Desember 2026]
- Kolom `anggota.kategori_anggota` memisahkan **anggota**, **manajemen**, **pengurus**, dan **pengawas**. Satu nilai per orang dan terpisah dari `jenis_anggota` (biasa/luar_biasa). Bawaan `anggota`; seluruh data lama otomatis menjadi `anggota`.
- Admin dan Helpdesk boleh mengubah kategori; perubahannya masuk `log_audit` seperti kolom pelayanan lain.
- Kuorum, SHU, dan transport tidak berubah. Kuorum tetap hanya menghitung anggota `jenis_anggota = biasa` yang aktif.
- Undian doorprize hanya mengikutkan peserta berkategori `anggota`. Manajemen, pengurus, dan pengawas tetap boleh hadir dan diverifikasi, tetapi tidak pernah menjadi kandidat undian dan ditolak server bila dipaksa lewat request langsung.
- Impor XLSX memuat kolom opsional `kategori_anggota`; sel kosong mempertahankan kategori lama agar impor dengan template lama tidak menurunkan pengurus menjadi anggota.

## D-054 - Jenis undangan cetak per rapat [FINAL, 2 Desember 2026]
- Setiap rapat memiliki `jenis_undangan` **biasa** (kartu 16,5 x 10,5 cm, bawaan) atau **formal** (surat resmi satu lembar F4 215 x 330 mm). Pilihan disimpan pada rapat dan berlaku untuk semua undangan rapat itu.
- Undangan formal memuat kop dua logo, nomor/lampiran/perihal, alamat tujuan, isi surat, jadwal, daftar acara, penutup, blok tanda tangan, dan QR presensi 30 mm. QR tetap berasal dari token rapat yang sama sehingga tidak ada token kedua.
- Tata letak mengikuti contoh `desain_undangan_formal.pdf`: kertas F4 215 x 330 mm, margin 20 mm, badan surat Times New Roman 12 pt rata kanan-kiri, nama koperasi pada kop 18 pt, data pendukung kop 11 pt, tanda tangan di kiri, QR di kanan, dan catatan rapat di bagian bawah setelah blok tanda tangan.
- Halaman digital `/u/{token}` tetap memakai kartu biasa agar nyaman dibaca di ponsel; format formal hanya untuk cetak.
- Nomor surat, lampiran, daftar acara, dan penandatangan untuk sementara **statis** di `config/undangan.php`. Nomor surat bawaan kosong sehingga barisnya tidak dicetak sampai diisi. Akan dibuat dinamis pada fase berikutnya.
- Kedua format tetap mencetak QR 42 mm (biasa) atau 30 mm (formal) dan tetap dicatat pada `log_undangan` sebagai aksi cetak (BR-005).

## D-055 - Tanda tangan anggota dihapus dari presensi [FINAL, 15 Desember 2026]
- **Menggantikan bagian tanda tangan pada D-023** dan seluruh rujukan kewajiban tanda tangan presensi pada D-024/D-034, BR-006/BR-007, PRD, serta dokumen alur, teknis, dan pengujian: tanda tangan anggota tidak lagi diambil, divalidasi, disimpan, atau ditampilkan.
- Presensi cukup memerlukan **foto peserta** dari kamera perangkat untuk kedatangan Mode Presensi 1x maupun Mode Presensi 2x. Foto tetap wajib, disimpan privat di `presensi/{tanggal}-{slug-judul-rapat}/{no_anggota}/foto.<ext>`, permanen tanpa penghapusan otomatis, dan hanya dapat dibuka Admin & Keuangan. Bila foto tidak ada/tidak valid, presensi dibatalkan.
- Alasan: coretan tangan sulit dicocokkan, memperlambat antrean (terutama lansia), menambah data pribadi yang harus diamankan, dan nilai buktinya kecil dibanding foto wajah; foto + QR pribadi + waktu + petugas + pembayaran transport dianggap bukti yang cukup.
- **Arsip data lama:** kolom `presensi.tte_path` dan berkas `tte.png` lama tetap disimpan apa adanya tanpa migration penghapus. Presensi baru mengisi `tte_path` NULL; `tte_path` tetap `$hidden` pada model. Data/berkas lama tidak ditampilkan di UI, tidak dapat diakses lewat rute `presensi.bukti` (jenis `tte` -> 404), dan tidak dihapus otomatis; reset total D-037 tetap menghapus folder `presensi` sebagai pengecualian eksplisit.
- Blok tanda tangan surat undangan formal (D-054) dan tanda tangan signoff UAT bukan bagian dari keputusan ini dan tetap berlaku.
- Berkas yang wajib diperbarui: `AGENTS.md`, `docs/01-business/BUSINESS_RULES.md`, `docs/01-business/PRD.md`, `docs/02-workflows/ALUR_PROSES_SEMUA_ROLE.md`, `docs/02-workflows/PANDUAN_PETUGAS.md`, `docs/02-workflows/ROLE_PERMISSION_MATRIX.md`, `docs/02-workflows/SOP_PRESENSI_DAN_TRANSPORT.md`, `docs/02-workflows/USER_FLOW.md`, `docs/03-technical/ARCHITECTURE.md`, `docs/03-technical/DATABASE_SCHEMA.md`, `docs/03-technical/SECURITY_PRIVACY.md`, `docs/04-development/IMPLEMENTATION_PLAN.md`, `docs/04-development/TRACEABILITY_MATRIX.md`, `docs/05-quality/TESTING.md`, `docs/05-quality/ACCEPTANCE_CRITERIA.md`, `docs/05-quality/UAT_SCENARIOS.md`.

## D-056 - Layout aplikasi memakai Tabler vertical floating [FINAL, 15 Desember 2026]
- **Menggantikan** bagian "Fondasi visual terpadu" pada `docs/03-technical/DESIGN_SYSTEM.md` yang menyebut topbar ringkas, kartu berbayangan lembut, dan Dashboard Scanner bergaya Material 3. Riwayat keputusan lama tidak dihapus.
- Seluruh layar aplikasi (Admin, Helpdesk, Scanner, Keuangan) memakai satu shell Tabler **vertical floating**: atribut `data-bs-navbar-position="vertical"` dan `data-bs-navbar-style="floating"` pada `<html>`, sidebar 16rem yang melayang dengan jarak 0,5rem dari tepi, lebar konten `container-xl`, dan tanpa topbar terpisah. Menu pengguna serta tombol tema berpindah ke kaki sidebar (`.navbar-footer`), dan judul rapat aktif menjadi baris pertama menu.
- **Dashboard Scanner dan Kas Saya tidak lagi memakai pola Material 3.** Keduanya memakai komponen Tabler biasa: kartu metrik `card` + `subheader`, `progress`, `datagrid`, tabel `card-table`, `alert`, dan tombol `btn-lg` (tombol aksi Scanner diperbesar agar tetap nyaman ditekan saat mengantre). Seluruh kelas `erat-m3-*` beserta token `--m3-*` dihapus dari `public/css/erat.css`.
- `public/css/erat.css` hanya menyimpan yang tidak disediakan Tabler: font Inter, tautan lewati-ke-konten, merek sidebar, pengelompokan menu, kamera QR (`erat-qr-reader`/`erat-viewfinder`), wizard presensi (`erat-flow*`, `erat-photo-*`, `erat-sheet*`, `erat-nba-*`), tiket resi (`erat-ticket`), dan Bottom Navigation Bar mobile (`erat-bottom-nav*`). Override kartu/tombol/form/tabel/alert/badge, bayangan kustom, serta aturan tema gelap manual dibuang karena sudah ditangani Tabler.
- Judul halaman (`page-header`) kembali tampil pada HP/tablet; hanya halaman `Scan QR` yang menyembunyikannya karena wizard punya bilah tahap sendiri.
- Layar acara (`/doorprize/undian`), papan kuorum publik (`/papan-kuorum`), dan dokumen cetak (undangan formal/biasa, resi, undangan massal) tetap memakai gayanya sendiri karena bukan layar aplikasi: panggung proyektor dan kertas A4 membutuhkan tata letak yang tidak disediakan Tabler.
- Struktur DOM sidebar mengikuti pola resmi Tabler: `<aside class="navbar navbar-vertical navbar-expand-lg">` → `<div class="container-fluid">` berisi toggler, `.navbar-brand`, `.navbar-footer`, lalu `nav#sidebar-menu`. `.navbar-footer` diletakkan sebelum collapse agar di mobile tetap di baris atas dan di desktop dipindahkan Tabler ke dasar sidebar. Aturan Tabler menumpuk kolom melalui `> [class^='container']`, sehingga `erat.css` tidak memuat override susun kolom sendiri.
- Alasan: satu sistem desain Tabler yang dipakai apa adanya memudahkan pemeliharaan dan upgrade Tabler, menghapus ratusan baris CSS tandingan, serta menyamakan tampilan ponsel dan desktop tanpa dua bahasa visual berbeda.
- Berkas yang berubah: `resources/views/layouts/app.blade.php`, `resources/views/layouts/partials/user-menu.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/scanner/kas-saya.blade.php`, `resources/views/auth/login.blade.php`, `public/css/erat.css`, dan `docs/03-technical/DESIGN_SYSTEM.md`.

## D-057 - Navigasi mobile memakai menu collapse Tabler [FINAL, 16 Desember 2026]
- **Menggantikan** aturan Bottom Navigation Bar mobile (`erat-bottom-nav*`) pada D-056; riwayat keputusan lama tidak dihapus.
- Pada layar di bawah breakpoint `lg` (<992 px), seluruh menu role (Admin, Helpdesk, Scanner, Keuangan) dibuka lewat tombol hamburger `.navbar-toggler` di header mobile yang mengendalikan collapse `#sidebar-menu` dengan mekanisme Bootstrap/Tabler yang sudah ada. Bottom Navigation Bar, seluruh kelas `erat-bottom-nav*`, dan padding bawah body untuk bottom bar dihapus.
- Menu mobile menampilkan seluruh pengelompokan menu, menu aktif, dan submenu Laporan sesuai `config/menu.php` per role; tidak ada menu khusus Scanner. Pada desktop (≥992 px) sidebar vertical floating tetap tampil dan tombol hamburger disembunyikan Tabler.
- Alasan: satu pola navigasi Tabler yang sama untuk mobile dan desktop, menghapus CSS dan markup tandingan, serta menu mobile lengkap dengan pengelompokannya.
- Berkas yang berubah: `resources/views/layouts/app.blade.php`, `public/css/erat.css`, `tests/Feature/RoleAccessTest.php`, `tests/Feature/ThemeTest.php`, `docs/03-technical/DESIGN_SYSTEM.md`, `docs/04-development/IMPLEMENTATION_PLAN.md`, `docs/02-workflows/PANDUAN_PETUGAS.md`.
