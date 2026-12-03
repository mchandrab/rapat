<?php

// Satu sumber menu per role. Otorisasi tetap wajib di server melalui middleware.
return [
    'admin' => [
        ['label' => 'Utama', 'items' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'layout-dashboard'],
        ]],
        ['label' => 'Operasional', 'items' => [
            ['label' => 'Anggota & Undangan', 'route' => 'anggota.index', 'icon' => 'users'],
            ['label' => 'Riwayat Undangan', 'route' => 'undangan.index', 'icon' => 'mail-forward'],
            ['label' => 'Manajemen Rapat', 'route' => 'rapat.index', 'icon' => 'calendar-event'],
            ['label' => 'Kas Scanner', 'route' => 'kas.index', 'icon' => 'cash'],
            ['label' => 'Presensi & Bukti', 'route' => 'presensi.index', 'icon' => 'id-badge-2'],
            ['label' => 'Kuorum', 'route' => 'kuorum.index', 'icon' => 'chart-histogram'],
            ['label' => 'SHU', 'route' => 'shu.index', 'icon' => 'report-money'],
            ['label' => 'Doorprize', 'route' => 'doorprize.index', 'icon' => 'gift', 'active' => ['doorprize.*']],
        ]],
        ['label' => 'Pelaporan', 'items' => [
            ['label' => 'Laporan', 'route' => 'laporan.index', 'icon' => 'file-analytics'],
            ['label' => 'Presensi', 'route' => 'laporan.rinci', 'params' => ['bagian' => 'presensi'], 'icon' => 'id-badge-2'],
            ['label' => 'Anggota Diundang', 'route' => 'laporan.rinci', 'params' => ['bagian' => 'undangan'], 'icon' => 'mail-forward'],
            ['label' => 'Kas & Transport', 'route' => 'laporan.rinci', 'params' => ['bagian' => 'kas'], 'icon' => 'cash'],
            ['label' => 'Doorprize', 'route' => 'laporan.rinci', 'params' => ['bagian' => 'doorprize'], 'icon' => 'gift'],
            ['label' => 'Audit', 'route' => 'audit.index', 'icon' => 'shield-check'],
        ]],
        ['label' => 'Sistem', 'items' => [
            [
                'label' => 'Pengaturan',
                'route' => 'pengguna.index',
                'active' => ['pengguna.*', 'integrasi.*', 'pengaturan.aplikasi'],
                'icon' => 'settings',
            ],
        ]],
    ],

    'helpdesk' => [
        ['label' => 'Utama', 'items' => [
            ['label' => 'Ringkasan', 'route' => 'dashboard', 'icon' => 'layout-dashboard'],
        ]],
        ['label' => 'Pelayanan', 'items' => [
            ['label' => 'Anggota & Undangan', 'route' => 'anggota.index', 'icon' => 'users'],
            ['label' => 'Riwayat Undangan', 'route' => 'undangan.index', 'icon' => 'mail-forward'],
        ]],
        ['label' => 'Pelaporan', 'items' => [
            ['label' => 'Laporan', 'route' => 'laporan.index', 'icon' => 'file-analytics'],
            ['label' => 'Anggota Diundang', 'route' => 'laporan.rinci', 'params' => ['bagian' => 'undangan'], 'icon' => 'mail-forward'],
        ]],
    ],

    'scanner' => [
        ['label' => 'Utama', 'items' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'layout-dashboard'],
            ['label' => 'Kas Saya', 'route' => 'kas-saya', 'icon' => 'wallet'],
            ['label' => 'Scan QR', 'route' => 'scan', 'icon' => 'scan'],
            ['label' => 'Akun', 'route' => 'akun', 'icon' => 'user-circle'],
        ]],
    ],

    'keuangan' => [
        ['label' => 'Utama', 'items' => [
            ['label' => 'Dashboard Kas', 'route' => 'dashboard', 'icon' => 'layout-dashboard'],
        ]],
        ['label' => 'Kas & Transport', 'items' => [
            ['label' => 'Alokasi & Monitor', 'route' => 'kas.index', 'icon' => 'cash'],
            ['label' => 'Presensi & Bukti', 'route' => 'presensi.index', 'icon' => 'id-badge-2'],
            ['label' => 'Kuorum', 'route' => 'kuorum.index', 'icon' => 'chart-histogram'],
            ['label' => 'Rekonsiliasi', 'route' => 'rekonsiliasi', 'icon' => 'scale'],
        ]],
        ['label' => 'Pelaporan', 'items' => [
            ['label' => 'Laporan', 'route' => 'laporan.index', 'icon' => 'file-analytics'],
            ['label' => 'Presensi', 'route' => 'laporan.rinci', 'params' => ['bagian' => 'presensi'], 'icon' => 'id-badge-2'],
            ['label' => 'Kas & Transport', 'route' => 'laporan.rinci', 'params' => ['bagian' => 'kas'], 'icon' => 'cash'],
        ]],
    ],
];
