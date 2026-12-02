<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Undian Doorprize — eRAT</title>
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}">
    <style>
        :root { color-scheme: light; }

        body {
            min-height: 100vh;
            color: #0f172a;
            background:
                radial-gradient(circle at 50% 42%, rgba(30, 58, 138, .06), rgba(217, 119, 6, .03) 36%, transparent 70%),
                linear-gradient(180deg, #fff 0%, #f8fafc 58%, #f1f5f9 100%);
            background-attachment: fixed;
        }

        .dp-shell { max-width: 72rem; margin-inline: auto; }

        .dp-header {
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 1px solid #e2e8f0;
            background: rgba(255, 255, 255, .92);
            backdrop-filter: blur(10px);
        }

        .dp-header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: .85rem 0;
        }

        .dp-brand { display: flex; align-items: center; gap: .875rem; min-width: 0; }
        .dp-brand > div { min-width: 0; }

        .dp-logo {
            display: grid;
            flex: 0 0 auto;
            width: 3rem;
            height: 3rem;
            place-items: center;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            color: #1e3a8a;
            background: #fff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .06);
            font-size: 1.5rem;
        }

        .dp-kicker {
            margin: 0;
            font-size: clamp(.875rem, 2.5vw, 1.5rem);
            font-weight: 800;
            letter-spacing: .02em;
            line-height: 1.2;
            text-transform: uppercase;
        }

        .dp-org {
            margin: .125rem 0 0;
            color: #1e3a8a;
            font-size: .6875rem;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .dp-header-actions { display: flex; flex: 0 0 auto; align-items: center; gap: .5rem; }

        .dp-ghost {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .5rem 1rem;
            color: #334155;
            border: 1px solid #e2e8f0;
            border-radius: 99rem;
            background: #fff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
            font-size: .8125rem;
            font-weight: 700;
            text-decoration: none;
        }

        .dp-ghost:hover { color: #1e3a8a; border-color: #cbd5e1; background: #f8fafc; }

        .dp-ghost-icon { padding: .5rem .6rem; }

        /* ---------- Panggung undian ---------- */
        .dp-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .5rem .75rem;
            margin-bottom: 1.5rem;
        }

        .dp-select {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .45rem .5rem .45rem .9rem;
            border: 1px solid #e2e8f0;
            border-radius: 99rem;
            background: #fff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
            font-size: .8125rem;
            font-weight: 700;
        }

        .dp-select > label { margin: 0; color: #64748b; font-size: .6875rem; letter-spacing: .1em; text-transform: uppercase; }

        .dp-select select {
            max-width: 18rem;
            padding: .15rem .35rem;
            color: #1e3a8a;
            border: 0;
            border-radius: .5rem;
            background: transparent;
            font-weight: 800;
        }

        .dp-select select:focus-visible { outline: 2px solid rgba(30, 58, 138, .35); outline-offset: 2px; }

        .dp-select select:disabled { color: #94a3b8; }

        .dp-chip {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .45rem .9rem;
            color: #334155;
            border: 1px solid #e2e8f0;
            border-radius: 99rem;
            background: #fff;
            font-size: .75rem;
            font-weight: 700;
        }

        .dp-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.25rem;
            align-items: start;
        }

        @media (min-width: 992px) {
            .dp-grid { grid-template-columns: minmax(0, 1fr) 21rem; }
            .dp-drum { min-height: 30rem; }
        }

        .dp-drum {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: clamp(2rem, 6vw, 3.5rem) 1.5rem;
            text-align: center;
            border: 2px solid #e2e8f0;
            border-radius: 2rem;
            background:
                linear-gradient(90deg, #1e3a8a, #d97706, #1e3a8a) top center / 10rem .35rem no-repeat,
                rgba(255, 255, 255, .96);
            background-origin: border-box;
            box-shadow:
                0 24px 55px -16px rgba(15, 23, 42, .12),
                0 6px 18px -6px rgba(30, 58, 138, .08);
            transition: border-color .35s ease, box-shadow .35s ease;
        }

        .dp-drum.is-kandidat {
            border-color: rgba(217, 119, 6, .7);
            box-shadow:
                0 30px 70px -12px rgba(217, 119, 6, .28),
                0 0 0 5px rgba(217, 119, 6, .12);
        }

        .dp-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            color: #94a3b8;
            font-size: .6875rem;
            font-weight: 800;
            letter-spacing: .25em;
            text-transform: uppercase;
        }

        .dp-eyebrow::before {
            content: "";
            width: .45rem;
            height: .45rem;
            border-radius: 50%;
            background: #cbd5e1;
        }

        .dp-drum.is-kandidat .dp-eyebrow { color: #b45309; }

        .dp-drum.is-kandidat .dp-eyebrow::before { background: #d97706; box-shadow: 0 0 0 .25rem rgba(217, 119, 6, .16); }

        .dp-drum-name {
            margin: 1rem 0 0;
            font-size: clamp(2rem, 6vw, 4.25rem);
            font-weight: 800;
            line-height: 1.05;
            letter-spacing: -.02em;
            overflow-wrap: anywhere;
        }

        .dp-drum-name.is-kosong {
            color: #cbd5e1;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: clamp(3rem, 9vw, 5.5rem);
            letter-spacing: .08em;
            padding-left: .08em;
        }

        .dp-drum.is-kandidat .dp-drum-name { animation: dp-pop .55s cubic-bezier(.22, 1, .36, 1); text-shadow: 0 8px 28px rgba(217, 119, 6, .22); }

        @keyframes dp-pop {
            0% { transform: scale(.94); opacity: .4; }
            60% { transform: scale(1.03); opacity: 1; }
            100% { transform: scale(1); }
        }

        @media (prefers-reduced-motion: reduce) {
            .dp-drum.is-kandidat .dp-drum-name { animation: none; }
        }

        .dp-drum-meta {
            margin: .75rem 0 0;
            color: #64748b;
            font-size: .875rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
        }

        .dp-drum-hint {
            margin: 1.25rem 0 0;
            padding-top: 1.25rem;
            border-top: 1px solid #f1f5f9;
            color: #94a3b8;
            font-size: .75rem;
        }

        .dp-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; margin-top: 1.75rem; }

        .dp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .6rem;
            padding: .95rem 2.25rem;
            border: 1px solid transparent;
            border-radius: 99rem;
            font-size: 1rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            transition: background-color .2s ease, box-shadow .2s ease, transform .1s ease;
        }

        .dp-btn:active { transform: scale(.98); }

        .dp-btn:disabled { opacity: .45; cursor: not-allowed; }

        .dp-btn-primary {
            color: #fff;
            background: #1e3a8a;
            box-shadow: 0 12px 24px -10px rgba(30, 58, 138, .5);
        }

        .dp-btn-primary:hover:not(:disabled) { background: #172554; }

        .dp-note {
            margin: 1rem 0 0;
            padding: .7rem 1rem;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            border-radius: .875rem;
            background: #eff6ff;
            font-size: .8125rem;
            font-weight: 600;
            text-align: center;
        }

        /* ---------- Panel samping ---------- */
        .dp-panel {
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            background: rgba(255, 255, 255, .92);
            box-shadow: 0 4px 14px -10px rgba(15, 23, 42, .18);
        }

        .dp-panel + .dp-panel { margin-top: 1rem; }

        .dp-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
            padding: .85rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            color: #64748b;
            font-size: .6875rem;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .dp-panel-head span:last-child {
            padding: .1rem .5rem;
            color: #1e3a8a;
            border-radius: 99rem;
            background: #eff6ff;
            font-variant-numeric: tabular-nums;
        }

        .dp-list {
            display: grid;
            gap: .5rem;
            max-height: 18rem;
            padding: .75rem;
            overflow-y: auto;
        }

        .dp-item {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .75rem;
            padding: .6rem .75rem;
            border: 1px solid #f1f5f9;
            border-radius: .875rem;
            background: #fff;
            font-size: .8125rem;
        }

        .dp-badge {
            flex: 0 0 auto;
            padding: .2rem .55rem;
            border-radius: 99rem;
            font-size: .6875rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .dp-badge-hijau { color: #047857; background: #ecfdf5; }
        .dp-badge-abu { color: #64748b; background: #f1f5f9; }
        .dp-badge-emas { color: #b45309; background: #fffbeb; }

        .dp-chips { display: flex; flex-wrap: wrap; gap: .375rem; padding: .75rem; }

        .dp-chips > .dp-empty { flex: 1 1 100%; padding: .75rem 0; }

        .dp-empty { padding: 1.5rem 1rem; color: #94a3b8; font-size: .8125rem; text-align: center; }
        .dp-empty .ti { display: block; margin-bottom: .35rem; font-size: 1.5rem; opacity: .7; }

        .dp-pemenang-nama { color: #0f172a; font-weight: 700; overflow-wrap: anywhere; }
        .dp-pemenang-hadiah { color: #047857; font-size: .75rem; font-weight: 700; }
        .dp-pemenang-nba { color: #94a3b8; font-size: .6875rem; font-variant-numeric: tabular-nums; }

        /* ---------- Peringatan & dialog ---------- */
        .dp-alert {
            margin-bottom: 1rem;
            padding: .8rem 1rem;
            color: #92400e;
            border: 1px solid #fde68a;
            border-radius: .875rem;
            background: #fffbeb;
            font-size: .8125rem;
            font-weight: 600;
        }

        .dp-alert-danger { color: #991b1b; border-color: #fecaca; background: #fef2f2; }

        .dp-dialog .modal-content { border: 0; border-radius: 1.5rem; box-shadow: 0 30px 70px -12px rgba(15, 23, 42, .35); }

        .dp-dialog .dp-dialog-nama {
            font-size: clamp(1.75rem, 4vw, 2.5rem);
            font-weight: 800;
            line-height: 1.1;
            overflow-wrap: anywhere;
        }

        .dp-dialog .dp-dialog-nba { color: #64748b; font-size: .875rem; font-variant-numeric: tabular-nums; }

        @media (max-width: 575.98px) {
            .dp-org { letter-spacing: .1em; }
            .dp-btn { width: 100%; padding-inline: 1.5rem; }
            .dp-select { width: 100%; }
            .dp-select select { max-width: none; flex: 1; }
        }
    </style>
</head>
<body>
    <header class="dp-header">
        <div class="dp-shell px-3 px-md-4">
            <div class="dp-header-inner">
                <div class="dp-brand">
                    <span class="dp-logo" aria-hidden="true"><i class="ti ti-gift"></i></span>
                    <div class="min-w-0">
                        <h1 class="dp-kicker">Undian Doorprize eRAT</h1>
                        <p class="dp-org text-truncate">
                            {{ $rapat === null ? 'Koperasi Kredit Rukun' : 'Koperasi Kredit Rukun · '.$rapat->judul }}
                        </p>
                    </div>
                </div>
                <div class="dp-header-actions">
                    <a href="{{ route('doorprize.index') }}" class="dp-ghost">
                        <i class="ti ti-gift" aria-hidden="true"></i><span class="d-none d-sm-inline">Master Hadiah</span>
                    </a>
                    <button type="button" class="dp-ghost dp-ghost-icon" onclick="toggleDoorprizeFullscreen()" title="Layar penuh">
                        <i class="ti ti-maximize" aria-hidden="true"></i><span class="visually-hidden">Layar penuh</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <main class="dp-shell px-3 px-md-4 py-4 py-md-5">
        <livewire:doorprize-undian />
    </main>

    <script src="{{ asset('vendor/tabler/tabler.min.js') }}"></script>
    <script>
        function toggleDoorprizeFullscreen() {
            if (document.fullscreenElement) {
                document.exitFullscreen();
            } else {
                document.documentElement.requestFullscreen();
            }
        }
    </script>
</body>
</html>
