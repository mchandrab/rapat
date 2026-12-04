<?php

/*
| D-054: isi tetap surat undangan formal. Nilai ini sengaja statis; ubah di sini
| saat nomor surat, lampiran, agenda, atau penandatangan berganti.
*/
return [
    'kop' => [
        'nama' => 'KOPERASI KREDIT RUKUN',
        'badan_hukum' => 'Badan Hukum : 003228/BH/XX/1992',
        'identitas' => 'NIK : 1671050080250 - NIB : 0280010050088',
        'alamat' => 'Jl. Alamsyah Ratu Prawiranegara Komp.BOP Blok C RT.42 RW.13',
        'wilayah' => 'Bukit Lama Ilir Barat Satu Palembang 30139',
        'kontak' => '(0711) 5564275  0811 7871408  ksprukun@gmail.com',
        'logo_kiri' => 'img/undangan/koperasi-indonesia.png',
        'logo_kanan' => 'img/undangan/kkr.png',
    ],

    // Kosongkan agar baris Nomor tidak dicetak.
    'nomor_surat' => '757/KKR-RAK.10/XI/2026',
    'lampiran' => '1 (Satu) Berkas (Draf Proker & RAB)',

    'agenda' => [
        'Pembahasan dan Pengesahan Program Kerja Tahun Buku 2027',
        'Pembahasan dan Pengesahan Rencana Anggaran Belanja (RAB) Tahun Buku 2027',
        'Pembahasan dan Penetapan Logo Organisasi/Koperasi',
        'Pembahasan Persus Pinjaman',
    ],

    // Inisial penyusun surat di kiri bawah (contoh PDF: CH/SO/LI). Kosongkan bila tidak dipakai.
    'inisial' => 'CH/SO/LI',

    'kota' => 'Palembang',
    'penandatangan' => [
        'jabatan' => 'Pengurus Koperasi Kredit Rukun',
        'nama' => 'Lusianus Intarso, S.E',
        'peran' => 'Ketua',
        // Berkas tanda tangan tanpa cap; kosongkan agar ruang tanda tangan dibiarkan kosong.
        'tanda_tangan' => 'img/undangan/ttd-ketua.jpeg',
    ],
];
