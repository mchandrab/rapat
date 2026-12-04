<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Undangan massal {{ $rapat->judul }} - eRAT</title>
    <meta name="robots" content="noindex, nofollow">
    @include('layouts.partials.theme-init')
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}">
    <style>
        body.massal-halaman {
            margin: 0;
            background: #e9edf2;
        }

        .massal-aksi {
            max-width: 215mm;
            margin: 0 auto;
            padding: 4mm 4mm 0;
            display: flex;
            align-items: center;
            gap: 4mm;
        }

        .massal-berkas iframe {
            display: block;
            width: 100%;
            height: 330mm;
            border: 0;
        }

        @media print {
            body.massal-halaman {
                background: #fff;
            }

            .massal-berkas iframe {
                height: 100vh;
            }
        }
    </style>
</head>

{{--
    D-054: cetak massal = satu halaman surat formal per peserta, tanpa memuat
    seluruh surat sekaligus. Tiap peserta dirender di iframe sendiri; urutannya
    mengikuti NBA. Semua pesertaVerified pada rapat ini, bukan hanya yang tampil
    di halaman tabel, karena tujuannya mencetak semua undangan sekaligus.
--}}
<body class="massal-halaman">
<div class="massal-aksi d-print-none">
    <button type="button" class="btn btn-primary" onclick="document.title = @js($namaBerkas); window.print();">
        <i class="ti ti-file-type-pdf me-1"></i>Cetak {{ $peserta->count() }} undangan
    </button>
    <span class="text-secondary small">Pada dialog cetak pilih tujuan <b>Simpan sebagai PDF</b>.</span>
    @if ($totalVerified > $peserta->count())<span class="text-danger small fw-bold">Peringatan: hanya {{ $peserta->count() }} dari {{ $totalVerified }} peserta Verified yang dimuat (batas 500). Sisanya belum tercetak.</span>@endif
</div>

<div class="massal-berkas">
    @foreach ($peserta as $satu)
        <iframe src="{{ route('undangan.cetak', ['peserta' => $satu]) }}?saja=1" title="Undangan {{ $satu->anggota?->nama }}"></iframe>
    @endforeach
</div>

@if ($cetakOtomatis)
    <script>
        // Tunggu semua iframe selesai memuat sebelum memicu dialog cetak.
        window.addEventListener('load', () => {
            const bingkai = [...document.querySelectorAll('.massal-berkas iframe')];

            Promise.all(bingkai.map((el) => new Promise((selesai) => {
                if (el.contentDocument?.readyState === 'complete') {
                    selesai();
                    return;
                }

                el.addEventListener('load', selesai, { once: true });
            }))).then(() => window.print());
        });
    </script>
@endif
</body>
</html>
