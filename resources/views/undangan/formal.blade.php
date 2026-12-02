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
        /* D-054: surat undangan formal satu lembar F4 215 x 330 mm, mengikuti
           tata letak contoh: margin 20 mm, badan 12 pt rata kanan-kiri. */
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
            padding: 6mm 20mm 12mm;
            background: #fff;
            box-shadow: 0 1mm 4mm rgba(24, 36, 51, 0.18);
            font-size: 12pt;
            line-height: 1.32;
        }

        .surat-lembar p {
            margin: 0;
            text-align: justify;
        }

        /* Satu baris kosong pada contoh = 15,84 pt. */
        .surat-gap {
            margin-top: 5.6mm !important;
        }

        .surat-gap-2 {
            margin-top: 11.2mm !important;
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
        }

        .surat-kop-nama {
            margin: 0;
            font-size: 18pt;
            font-weight: 700;
            line-height: 1.1;
            text-align: center;
        }

        .surat-kop-kecil {
            margin: 0;
            font-size: 11pt;
            line-height: 1.05;
            text-align: center;
        }

        .surat-garis {
            margin: 3mm 0 7mm;
            border-top: 2.4pt solid #111;
            border-bottom: 0.8pt solid #111;
            height: 1.6mm;
        }

        .surat-meta,
        .surat-jadwal {
            border-collapse: collapse;
            margin-left: 7.5mm;
        }

        .surat-meta th,
        .surat-jadwal th {
            padding: 0;
            text-align: left;
            vertical-align: top;
            font-weight: 400;
        }

        .surat-meta td,
        .surat-jadwal td {
            padding: 0;
            vertical-align: top;
        }

        .surat-meta th {
            width: 17.9mm;
        }

        .surat-meta td.kolom,
        .surat-jadwal td.kolom {
            width: 2.2mm;
        }

        .surat-jadwal {
            margin-left: 15mm;
        }

        .surat-jadwal th {
            width: 37.5mm;
        }

        .surat-isi {
            margin-left: 7.5mm !important;
        }

        .surat-tujuan p {
            text-align: left;
        }

        .surat-nama {
            font-weight: 700;
        }

        .surat-agenda {
            margin: 0 0 0 18.7mm;
            padding-left: 3mm;
            line-height: 1.15;
        }

        .surat-agenda li {
            text-align: justify;
        }

        .surat-kaki {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10mm;
            margin-top: 5.6mm;
        }

        .surat-ttd {
            flex: 0 0 90mm;
            margin-left: 7.5mm;
            line-height: 1.15;
        }

        .surat-ttd p {
            text-align: left;
        }

        .surat-ruang-ttd {
            height: 21.7mm;
        }

        .surat-ttd-nama {
            font-weight: 700;
            text-decoration: underline;
        }

        .surat-qr {
            flex: 0 0 36mm;
            text-align: center;
        }

        .surat-qr svg {
            display: block;
            width: 30mm;
            height: 30mm;
            margin: 0 auto;
        }

        .surat-qr p {
            margin: 1.2mm 0 0;
            font-size: 8pt;
            line-height: 1.3;
            color: #444;
            text-align: center;
        }

        .surat-kode {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 6.5pt;
            overflow-wrap: break-word;
            word-break: break-all;
        }

        .surat-catatan {
            margin-top: 6mm;
            line-height: 1.15;
        }

        .surat-inisial {
            margin-top: 6mm;
            font-size: 11pt;
            line-height: 1.05;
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
                font-size: 11pt;
            }

            .surat-kop-nama {
                font-size: 13pt;
            }

            .surat-kop-kecil {
                font-size: 9pt;
            }

            .surat-logo {
                width: 11mm;
                height: 11mm;
            }

            .surat-kaki {
                flex-direction: column;
            }

            .surat-ttd {
                flex: 0 0 auto;
                margin-left: 0;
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
                <p class="surat-kop-nama">{{ $kop['nama'] }}</p>
                <p class="surat-kop-kecil">{{ $kop['badan_hukum'] }} {{ $kop['identitas'] }}</p>
                <p class="surat-kop-kecil">{{ $kop['alamat'] }}</p>
                <p class="surat-kop-kecil">{{ $kop['wilayah'] }}</p>
                <p class="surat-kop-kecil">{{ $kop['kontak'] }}</p>
            </div>
            <img src="{{ asset($kop['logo_kanan']) }}" alt="" class="surat-logo">
        </div>
        <div class="surat-garis"></div>

        <table class="surat-meta">
            <tbody>
            @if (filled(config('undangan.nomor_surat')))
                <tr>
                    <th>Nomor</th>
                    <td class="kolom">:</td>
                    <td>{{ config('undangan.nomor_surat') }}</td>
                </tr>
            @endif
            @if (filled(config('undangan.lampiran')))
                <tr>
                    <th>Lampiran</th>
                    <td class="kolom">:</td>
                    <td>{{ config('undangan.lampiran') }}</td>
                </tr>
            @endif
            <tr>
                <th>Perihal</th>
                <td class="kolom">:</td>
                <td>Undangan {{ $rapat?->judul ?? 'Rapat Anggota' }}</td>
            </tr>
            </tbody>
        </table>

        <div class="surat-tujuan surat-gap-2">
            <p>Kepada Yth. Anggota Koperasi Kredit Rukun</p>
            <p class="surat-nama">{{ $anggota?->nama ?? '—' }} <span class="fw-normal">NBA {{ $anggota?->nbaTampil() ?? '—' }}</span></p>
            <p>Di tempat</p>
        </div>

        <p class="surat-gap">Dengan hormat,</p>

        <p class="surat-isi">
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
                        <br>{{ $rapat->alamat_lokasi }}
                    @endif
                </td>
            </tr>
            <tr>
                <th>Acara</th>
                <td class="kolom">:</td>
                <td></td>
            </tr>
            </tbody>
        </table>

        <ol class="surat-agenda">
            @foreach (config('undangan.agenda') as $acara)
                <li>{{ $acara }}</li>
            @endforeach
        </ol>

        <p class="surat-gap surat-isi">
            Mengingat pentingnya agenda yang akan dibahas dan diputuskan bersama demi kemajuan koperasi,
            kami sangat mengharapkan kehadiran Bapak/Ibu/Saudara/i tepat pada waktunya.
        </p>

        <p class="surat-gap surat-isi">
            Demikian surat undangan ini kami sampaikan. Atas perhatian dan kehadirannya, kami ucapkan
            terima kasih.
        </p>

        <div class="surat-kaki">
            <div class="surat-ttd">
                <p>{{ config('undangan.kota') }}, {{ $tanggal?->translatedFormat('d F Y') ?? '—' }}</p>
                <p>Hormat kami</p>
                <p>{{ $penandatangan['jabatan'] }}</p>
                <div class="surat-ruang-ttd"></div>
                <p class="surat-ttd-nama">{{ $penandatangan['nama'] }}</p>
                <p>{{ $penandatangan['peran'] }}</p>
            </div>
            <div class="surat-qr">
                <div>{!! $qr !!}</div>
                <p>Tunjukkan QR ini di pintu masuk presensi.</p>
                <p class="surat-kode">Kode cadangan: {{ $token }}</p>
            </div>
        </div>

        @if (filled($rapat?->catatan_undangan))
            <div class="surat-catatan">
                {!! nl2br(e($rapat->catatan_undangan)) !!}
            </div>
        @endif

        @if (filled(config('undangan.inisial')))
            <p class="surat-inisial">{{ config('undangan.inisial') }}</p>
        @endif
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
