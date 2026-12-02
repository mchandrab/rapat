<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Undian Doorprize — eRAT</title>
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/erat.css') }}?v={{ filemtime(public_path('css/erat.css')) }}">
</head>
<body class="dp-halaman">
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
                    <button type="button" class="dp-ghost dp-ghost-icon" data-erat-suara-toggle aria-pressed="true" title="Suara aktif">
                        <i class="ti ti-volume" aria-hidden="true"></i><span class="visually-hidden">Suara</span>
                    </button>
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
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
    <script>
        function toggleDoorprizeFullscreen() {
            if (document.fullscreenElement) {
                document.exitFullscreen();
            } else {
                document.documentElement.requestFullscreen();
            }
        }

        // Drum berputar: nomor dari server diputar cepat lalu melambat dan berhenti
        // di kandidat yang sudah dipilih server. Angka yang tampil selalu NBA nyata.
        (() => {
            const kurangiGerak = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const suara = () => {
                if (document.querySelector('[data-erat-suara-toggle]')?.getAttribute('aria-pressed') === 'false') return;
                try {
                    const ctx = window.__eratAudio ??= new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.frequency.value = 660;
                    gain.gain.setValueAtTime(0.05, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.09);
                    osc.connect(gain).connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.1);
                } catch (e) { /* audio opsional */ }
            };
            const fanfare = () => {
                if (document.querySelector('[data-erat-suara-toggle]')?.getAttribute('aria-pressed') === 'false') return;
                if (typeof window.confetti !== 'function' || kurangiGerak()) return;
                window.confetti({
                    particleCount: 90, spread: 80, origin: { y: 0.6 },
                    colors: ['#2563EB', '#38BDF8', '#F59E0B', '#FFFFFF'],
                    disableForReducedMotion: true,
                });
            };

            document.querySelector('[data-erat-suara-toggle]')?.addEventListener('click', (e) => {
                const aktif = e.currentTarget.getAttribute('aria-pressed') !== 'false';
                e.currentTarget.setAttribute('aria-pressed', aktif ? 'false' : 'true');
                e.currentTarget.classList.toggle('is-mati', aktif);
            });

            document.addEventListener('click', (e) => {
                if (e.target.closest('[data-erat-mulai]')) mulai();
            });
            document.addEventListener('keydown', (e) => {
                if (e.code !== 'Space' || e.target.closest('input, select, textarea, button')) return;
                const tombol = document.querySelector('[data-erat-mulai]:not([disabled])');
                if (tombol) { e.preventDefault(); mulai(); }
            });

            let berputar = false;
            async function mulai() {
                const drum = document.querySelector('[data-erat-drum]');
                if (!drum || berputar || drum.dataset.boleh !== '1') return;
                berputar = true;

                const nama = drum.querySelector('[data-erat-drum-nama]');
                const meta = drum.querySelector('[data-erat-drum-meta]');
                const label = drum.querySelector('[data-erat-mulai-label]');
                const tombol = drum.querySelector('[data-erat-mulai]');
                if (label) label.textContent = 'MENGUNDI…';
                tombol?.setAttribute('disabled', 'disabled');
                drum.classList.add('is-berputar');

                let bahan = [];
                try {
                    bahan = await window.Livewire.find(drum.closest('[wire\\:id]')?.getAttribute('wire:id')).call('bahanPutaran');
                } catch (err) { bahan = []; }
                if (!Array.isArray(bahan) || bahan.length === 0) bahan = [nama?.dataset.nba || '0000'];
                if (meta) meta.textContent = 'Mengundi…';

                // Putaran visual; kandidat sebenarnya ditentukan server setelah ini.
                const total = kurangiGerak() ? 6 : 26;
                for (let i = 0; i < total; i++) {
                    if (nama) nama.textContent = bahan[i % bahan.length];
                    suara();
                    await new Promise((r) => setTimeout(r, 60 + i * 14));
                }

                drum.classList.remove('is-berputar');
                const komponen = drum.closest('[wire\\:id]');
                try {
                    await window.Livewire.find(komponen.getAttribute('wire:id')).call('undi');
                } catch (err) { /* pesan ditangani komponen */ }
                berputar = false;
            }

            // Confetti & fanfare saat pemenang sah dicatat.
            document.addEventListener('livewire:init', () => {
                window.Livewire.on('doorprize-menang', fanfare);
            });
        })();

        // Modal Data Pemenang: buka/tutup, ekspor CSV, dan salin teks.
        (() => {
            const modal = document.querySelector('[data-erat-modal]');
            if (!modal) return;
            document.addEventListener('click', (e) => {
                if (e.target.closest('[data-erat-data]')) modal.hidden = false;
                if (e.target.closest('[data-erat-modal-tutup]')) modal.hidden = true;
            });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') modal.hidden = true; });

            const baris = () => Array.from(modal.querySelectorAll('[data-erat-tabel] tbody tr'))
                .map((tr) => Array.from(tr.children).map((td) => td.textContent.trim()));

            document.querySelector('[data-erat-csv]')?.addEventListener('click', () => {
                const csv = baris().map((r) => r.map((c) => '"'+c.replace(/"/g, '""')+'"').join(',')).join('\n');
                const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
                const a = document.createElement('a');
                a.href = url;
                a.download = 'pemenang-doorprize.csv';
                a.click();
                URL.revokeObjectURL(url);
            });

            document.querySelector('[data-erat-salin]')?.addEventListener('click', async (e) => {
                const teks = baris().map((r) => r.join(' | ')).join('\n');
                try { await navigator.clipboard.writeText(teks); e.currentTarget.focus(); } catch (err) { /* abaikan */ }
            });
        })();
    </script>
</body>
</html>
