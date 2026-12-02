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
        /* Undangan siap cetak: satu lembar 165 x 105 mm (16,5 x 10,5 cm). */
        .undangan-halaman {
            margin: 0;
            background: #e9edf2;
            color: #182433;
        }

        .undangan-bingkai {
            padding: 8mm 4mm;
        }

        .undangan-lembar {
            box-sizing: border-box;
            width: min(165mm, 100%);
            min-height: 105mm;
            margin: 0 auto;
            padding: 5mm 6mm;
            display: flex;
            flex-direction: column;
            background: #fff;
            border-radius: 2mm;
            box-shadow: 0 1mm 4mm rgba(24, 36, 51, 0.18);
        }

        .undangan-kepala {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 4mm;
            padding-bottom: 1.6mm;
            border-bottom: 0.5mm solid #0f766e;
        }

        .undangan-kepala h1 {
            margin: 0;
            font-size: 4mm;
            line-height: 1.15;
            font-weight: 700;
            letter-spacing: -0.01em;
        }

        .undangan-kepala p {
            margin: 0.4mm 0 0;
            font-size: 2.5mm;
            color: #52606d;
        }

        .undangan-kepala span {
            flex: 0 0 auto;
            font-size: 2.4mm;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #0f766e;
        }

        .undangan-isi {
            display: flex;
            gap: 4mm;
            flex: 1;
            padding-top: 2.5mm;
        }

        .undangan-data {
            flex: 1 1 auto;
            min-width: 0;
        }

        .undangan-data table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 2.6mm;
            line-height: 1.35;
        }

        .undangan-data th {
            width: 25mm;
            padding: 0.5mm 0;
            text-align: left;
            vertical-align: top;
            font-weight: 500;
            color: #667382;
            white-space: normal;
            overflow-wrap: break-word;
        }

        .undangan-data td {
            padding: 0.5mm 0;
            vertical-align: top;
            font-weight: 600;
            white-space: normal;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        .undangan-data a {
            color: #0f766e;
            text-decoration: underline;
        }

        .undangan-qr {
            flex: 0 0 47mm;
            text-align: center;
        }

        .qr-undangan svg {
            display: block;
            width: 42mm;
            height: 42mm;
            margin: 0 auto;
        }

        .undangan-qr p {
            margin: 1.5mm 0 0;
            font-size: 2.3mm;
            line-height: 1.3;
            color: #52606d;
        }

        .undangan-qr .undangan-kode {
            margin-top: 0.8mm;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 2mm;
            overflow-wrap: break-word;
            word-break: break-all;
        }

        .undangan-catatan {
            margin-top: 2mm;
            padding: 1.6mm 2mm;
            background: #f4f7f6;
            border-radius: 1.2mm;
            font-size: 2.2mm;
            line-height: 1.35;
            color: #374151;
        }

        .undangan-catatan b {
            display: block;
            font-size: 2mm;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #667382;
        }

        .undangan-aksi {
            max-width: 165mm;
            margin: 4mm auto 0;
            display: flex;
            gap: 2mm;
        }

        @media (max-width: 560px) {
            .undangan-isi {
                flex-direction: column;
                align-items: stretch;
            }

            .undangan-data {
                width: 100%;
            }

            .undangan-qr {
                flex-basis: auto;
            }
        }

        @media print {
            @page {
                size: 165mm 105mm;
                margin: 0;
            }

            .undangan-halaman {
                background: #fff;
            }

            .undangan-bingkai {
                padding: 0;
            }

            .undangan-lembar {
                width: 165mm;
                height: 105mm;
                margin: 0;
                border-radius: 0;
                box-shadow: none;
                page-break-after: avoid;
            }

            .undangan-isi {
                flex-direction: row;
                align-items: stretch;
            }

            .undangan-qr {
                flex-basis: 47mm;
            }
        }
    </style>
</head>

<body class="undangan-halaman">
<div class="undangan-bingkai">
    <div class="undangan-lembar">
        <div class="undangan-kepala">
            <div>
                <h1>Koperasi Kredit Rukun</h1>
                <p>Undangan {{ $peserta->rapat?->judul ?? 'Rapat Anggota' }}</p>
            </div>
            <span>eRAT</span>
        </div>

        <div class="undangan-isi">
            <div class="undangan-data">
                <table>
                    <tbody>
                    <tr>
                        <th>Nama anggota</th>
                        <td>{{ $peserta->anggota?->nama ?? '—' }}</td>
                    </tr>
                    <tr>
                        <th>NBA</th>
                        <td class="font-monospace">{{ $peserta->anggota?->nbaTampil() ?? '—' }}</td>
                    </tr>
                    <tr>
                        <th>Jenis anggota</th>
                        <td>{{ $peserta->anggota?->labelJenis() ?? '—' }}</td>
                    </tr>
                    <tr>
                        <th>Rapat</th>
                        <td>{{ $peserta->rapat?->judul ?? '—' }}</td>
                    </tr>
                    <tr>
                        <th>Hari/Tanggal</th>
                        <td>{{ $peserta->rapat?->labelHariTanggal() ?? '—' }}</td>
                    </tr>
                    <tr>
                        <th>Jam</th>
                        <td>{{ $peserta->rapat?->labelJamAcara() ?? '—' }}</td>
                    </tr>
                    <tr>
                        <th>Lokasi</th>
                        <td>{{ $peserta->rapat?->lokasi ?? '—' }}</td>
                    </tr>
                    <tr>
                        <th>Alamat</th>
                        <td>{{ $peserta->rapat?->alamat_lokasi ?? '—' }}</td>
                    </tr>
                    @if ($peserta->rapat?->tautan_google_maps)
                        <tr>
                            <th>Peta</th>
                            <td>
                                <a href="{{ $peserta->rapat->tautan_google_maps }}" target="_blank" rel="noopener noreferrer">Klik di sini</a>
                            </td>
                        </tr>
                    @endif
                    </tbody>
                </table>
            </div>

            <div class="undangan-qr">
                <div class="qr-undangan">{!! $qr !!}</div>
                <p>Tunjukkan QR ini di pintu masuk presensi.</p>
                <p class="undangan-kode">Kode cadangan: {{ $token }}</p>
            </div>
        </div>

        @if (filled($peserta->rapat?->catatan_undangan))
            <div class="undangan-catatan">
                <b>Catatan</b>
                {!! nl2br(e($peserta->rapat->catatan_undangan)) !!}
            </div>
        @endif
    </div>

    @unless ($publik ?? false)
        <div class="undangan-aksi d-print-none">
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
