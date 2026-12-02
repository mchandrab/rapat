<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Undangan {{ $peserta->anggota?->nama ?? '—' }} - eRAT</title>
    @if ($publik ?? false)
        <meta name="robots" content="noindex, nofollow">
    @endif
    @include('layouts.partials.theme-init')
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/erat.css') }}?v={{ filemtime(public_path('css/erat.css')) }}">
    <style>
        /* D-054: surat undangan formal satu lembar F4 215 x 330 mm. */
        body.surat-halaman {
            margin: 0;
            background: #e9edf2;
            color: #111;
            font-family: "Times New Roman", Times, serif;
        }

        .surat-bingkai {
            padding: 8mm 4mm;
        }

        .surat-lembar {
            box-sizing: border-box;
            width: min(215mm, 100%);
            min-height: 330mm;
            margin: 0 auto;
            padding: 18mm 18mm 16mm;
            background: #fff;
            box-shadow: 0 1mm 4mm rgba(24, 36, 51, 0.18);
            font-size: 11pt;
            line-height: 1.45;
        }

        .surat-lembar p {
            margin: 0 0 3mm;
        }

        .surat-kop {
            display: flex;
            align-items: center;
            gap: 4mm;
        }

        .surat-logo {
            flex: 0 0 auto;
            width: 16mm;
            height: 16mm;
            object-fit: contain;
        }

        .surat-kop-teks {
            flex: 1 1 auto;
            text-align: center;
            line-height: 1.25;
        }

        .surat-kop-nama {
            font-size: 17pt;
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        .surat-kop-kecil {
            font-size: 8.5pt;
        }

        .surat-garis {
            margin-top: 2.5mm;
            border-top: 2.4pt solid #111;
            border-bottom: 0.8pt solid #111;
            height: 1.6mm;
        }

        .surat-meta {
            display: grid;
            grid-template-columns: 20mm 3mm 1fr;
            margin-top: 6mm;
        }

        .surat-tujuan {
            margin-top: 6mm;
        }

        .surat-tujuan p {
            margin-bottom: 0;
        }

        .surat-nama {
            font-weight: 700;
        }

        .surat-jadwal {
            width: 100%;
            margin: 0 0 3mm;
            border-collapse: collapse;
        }

        .surat-jadwal th {
            width: 34mm;
            padding: 0.6mm 0;
            text-align: left;
            vertical-align: top;
            font-weight: 400;
        }

        .surat-jadwal td {
            padding: 0.6mm 0;
            vertical-align: top;
        }

        .surat-jadwal td.kolom {
            width: 3mm;
        }

        .surat-alamat {
            margin-top: 0.5mm;
        }

        .surat-agenda {
            margin: 0 0 3mm;
            padding-left: 6mm;
        }

        .surat-agenda li {
            margin-bottom: 1.5mm;
            padding-left: 1mm;
        }

        .surat-kaki {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 10mm;
            margin-top: 8mm;
        }

        .surat-qr {
            flex: 0 0 36mm;
        }

        .surat-qr svg {
            display: block;
            width: 30mm;
            height: 30mm;
            margin: 0;
        }

        .surat-qr p {
            margin: 1.2mm 0 0;
            font-size: 8pt;
            line-height: 1.3;
            color: #444;
        }

        .surat-kode {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 6.5pt;
            overflow-wrap: break-word;
            word-break: break-all;
        }

        .surat-ttd {
            flex: 0 0 70mm;
            text-align: left;
        }

        .surat-ttd p {
            margin: 0;
        }

        .surat-ruang-ttd {
            height: 20mm;
        }

        .surat-ttd-nama {
            font-weight: 700;
            text-decoration: underline;
        }

        .surat-aksi {
            max-width: 215mm;
            margin: 4mm auto 0;
            display: flex;
            gap: 2mm;
        }

        @media (max-width: 640px) {
            .surat-lembar {
                min-height: 0;
                padding: 8mm;
                font-size: 10pt;
            }

            .surat-kop-nama {
                font-size: 12pt;
            }

            .surat-logo {
                width: 11mm;
                height: 11mm;
            }

            .surat-kaki {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media print {
            @page {
                size: 215mm 330mm;
                margin: 0;
            }

            body.surat-halaman {
                background: #fff;
            }

            .surat-bingkai {
                padding: 0;
            }

            .surat-lembar {
                width: 215mm;
                min-height: 330mm;
                margin: 0;
                box-shadow: none;
            }

            .surat-kaki {
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body class="surat-halaman">
@php
    $rapat = $peserta->rapat;
    $anggota = $peserta->anggota;
    $kop = config('undangan.kop');
    $tanggal = $rapat?->tgl_rapat?->locale('id');
    $penandatangan = config('undangan.penandatangan');
@endphp
<div class="surat-bingkai">
    <div class="surat-lembar">
        <div class="surat-kop">
            <img src="{{ asset($kop['logo_kiri']) }}" alt="" class="surat-logo">
            <div class="surat-kop-teks">
                <div class="surat-kop-nama">{{ $kop['nama'] }}</div>
                <div class="surat-kop-kecil">{{ $kop['badan_hukum'] }} {{ $kop['identitas'] }}</div>
                <div class="surat-kop-kecil">{{ $kop['alamat'] }}</div>
                <div class="surat-kop-kecil">{{ $kop['wilayah'] }}</div>
                <div class="surat-kop-kecil">{{ $kop['kontak'] }}</div>
            </div>
            <img src="{{ asset($kop['logo_kanan']) }}" alt="" class="surat-logo">
        </div>
        <div class="surat-garis"></div>

        <div class="surat-meta">
            @if (filled(config('undangan.nomor_surat')))
                <span>Nomor</span><span>:</span><span>{{ config('undangan.nomor_surat') }}</span>
            @endif
            @if (filled(config('undangan.lampiran')))
                <span>Lampiran</span><span>:</span><span>{{ config('undangan.lampiran') }}</span>
            @endif
            <span>Perihal</span><span>:</span><span>Undangan {{ $rapat?->judul ?? 'Rapat Anggota' }}</span>
        </div>

        <div class="surat-tujuan">
            <p>Kepada Yth. Anggota Koperasi Kredit Rukun</p>
            <p class="surat-nama">{{ $anggota?->nama ?? '—' }} <span class="fw-normal">NBA {{ $anggota?->nbaTampil() ?? '—' }}</span></p>
            <p>di tempat</p>
        </div>

        <p class="mt-4">Dengan hormat,</p>

        <p>
            Sehubungan dengan akan berakhirnya tahun buku berjalan dan pentingnya perencanaan strategis
            organisasi ke depan, pengurus mengundang seluruh anggota untuk hadir dalam
            <strong>{{ $rapat?->judul ?? 'Rapat Anggota' }}</strong> yang akan dilaksanakan pada:
        </p>

        <table class="surat-jadwal">
            <tbody>
            <tr>
                <th>Hari / Tanggal</th>
                <td class="kolom">:</td>
                <td>{{ $tanggal?->translatedFormat('l, d F Y') ?? '—' }}</td>
            </tr>
            <tr>
                <th>Waktu</th>
                <td class="kolom">:</td>
                <td>{{ $rapat?->labelJamAcara() ?? '—' }}</td>
            </tr>
            <tr>
                <th>Tempat</th>
                <td class="kolom">:</td>
                <td>
                    {{ $rapat?->lokasi ?? '—' }}
                    @if (filled($rapat?->alamat_lokasi))
                        <div class="surat-alamat">{{ $rapat->alamat_lokasi }}</div>
                    @endif
                </td>
            </tr>
            </tbody>
        </table>

        <p>Acara :</p>
        <ol class="surat-agenda">
            @foreach (config('undangan.agenda') as $acara)
                <li>{{ $acara }}</li>
            @endforeach
        </ol>

        @if (filled($rapat?->catatan_undangan))
            <p>{!! nl2br(e($rapat->catatan_undangan)) !!}</p>
        @endif

        <p>
            Mengingat pentingnya agenda yang akan dibahas dan diputuskan bersama demi kemajuan koperasi,
            kami sangat mengharapkan kehadiran Bapak/Ibu/Saudara/i tepat pada waktunya.
        </p>

        <p>
            Demikian surat undangan ini kami sampaikan. Atas perhatian dan kehadirannya, kami ucapkan
            terima kasih.
        </p>

        <div class="surat-kaki">
            <div class="surat-qr">
                <div>{!! $qr !!}</div>
                <p>Tunjukkan QR ini di pintu masuk presensi.</p>
                <p class="surat-kode">Kode cadangan: {{ $token }}</p>
            </div>
            <div class="surat-ttd">
                <p>{{ config('undangan.kota') }}, {{ $tanggal?->translatedFormat('d F Y') ?? '—' }}</p>
                <p>Hormat kami</p>
                <p>{{ $penandatangan['jabatan'] }}</p>
                <div class="surat-ruang-ttd"></div>
                <p class="surat-ttd-nama">{{ $penandatangan['nama'] }}</p>
                <p>{{ $penandatangan['peran'] }}</p>
            </div>
        </div>
    </div>

    @unless ($publik ?? false)
        <div class="surat-aksi d-print-none">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="ti ti-printer me-1"></i>Cetak undangan
            </button>
            <a href="{{ url()->previous() }}" class="btn btn-link">Kembali</a>
        </div>
    @endunless
</div>
@if ($cetakOtomatis ?? false)
    <script>window.addEventListener('load', () => window.print());</script>
@endif
</body>
</html>
