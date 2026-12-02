<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Undian Doorprize eRAT — Koperasi Kredit Rukun</title>
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/doorprize-undian.css') }}?v={{ filemtime(public_path('css/doorprize-undian.css')) }}">
    <script>
        // Tema halaman undian: default biru terang, pilihan disimpan lokal.
        (() => {
            try {
                const tersimpan = localStorage.getItem('erat_doorprize_theme');
                document.documentElement.classList.toggle('gelap', tersimpan === 'gelap');
            } catch (e) { /* tema opsional */ }
        })();

        function eratGantiTema() {
            const gelap = !document.documentElement.classList.contains('gelap');
            document.documentElement.classList.toggle('gelap', gelap);
            try { localStorage.setItem('erat_doorprize_theme', gelap ? 'gelap' : 'terang'); } catch (e) { /* opsional */ }
        }

        function eratLayarPenuh() {
            if (document.fullscreenElement) { document.exitFullscreen(); } else { document.documentElement.requestFullscreen(); }
        }
    </script>
</head>
<body class="dp-halaman">
    <livewire:doorprize-undian />

    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
    <script>
        // Drum berputar: NBA dari server diputar cepat lalu melambat dan berhenti di
        // kandidat yang sudah dipilih server. Yang tampil selalu NBA nyata dari database.
        (() => {
            const kurangiGerak = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const suaraMati = () => document.querySelector('[data-erat-suara-toggle]')?.getAttribute('aria-pressed') === 'false';

            let audio = null;
            const nada = (frekuensi, mulai, durasi, jenis = 'triangle', volume = 0.08) => {
                if (suaraMati()) return;
                try {
                    audio ??= new (window.AudioContext || window.webkitAudioContext)();
                    const osc = audio.createOscillator();
                    const gain = audio.createGain();
                    osc.type = jenis;
                    osc.frequency.setValueAtTime(frekuensi, audio.currentTime + mulai);
                    gain.gain.setValueAtTime(volume, audio.currentTime + mulai);
                    gain.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + mulai + durasi);
                    osc.connect(gain).connect(audio.destination);
                    osc.start(audio.currentTime + mulai);
                    osc.stop(audio.currentTime + mulai + durasi + 0.02);
                } catch (e) { /* audio opsional */ }
            };

            const tick = (pitch = 520) => nada(pitch, 0, 0.05, 'triangle', 0.06);
            const fanfare = () => [523.25, 659.25, 783.99, 1046.5].forEach((f, i) => nada(f, i * 0.09, 0.5, 'sine', 0.12));

            const hujanConfetti = () => {
                if (typeof window.confetti !== 'function' || kurangiGerak()) return;
                window.confetti({
                    particleCount: 60, spread: 68, origin: { y: 0.58 }, scalar: 0.92,
                    colors: ['#38BDF8', '#2563EB', '#FFFFFF', '#93C5FD'],
                    disableForReducedMotion: true,
                });
            };

            document.querySelector('[data-erat-suara-toggle]')?.addEventListener('click', (e) => {
                const aktif = e.currentTarget.getAttribute('aria-pressed') !== 'false';
                e.currentTarget.setAttribute('aria-pressed', aktif ? 'false' : 'true');
                if (aktif === false) tick(620);
            });

            const komponen = () => {
                const akar = document.querySelector('[wire\\:id]');
                return akar ? window.Livewire.find(akar.getAttribute('wire:id')) : null;
            };

            let berputar = false;
            async function mulai() {
                const drum = document.querySelector('[data-erat-drum]');
                if (!drum || berputar || drum.dataset.boleh !== '1') return;
                berputar = true;

                const ba = drum.querySelector('[data-erat-drum-ba]');
                const nama = drum.querySelector('[data-erat-drum-namalabel]');
                const status = drum.querySelector('[data-erat-status]');
                const label = document.querySelector('[data-erat-mulai-label]');
                const tombol = document.querySelector('[data-erat-mulai]');
                if (label) label.textContent = 'Berhenti';
                if (status) { status.textContent = 'Mengundi…'; status.className = 'dp-status is-mengundi'; }
                drum.classList.add('is-berputar');
                if (nama) nama.textContent = '';

                let bahan = [];
                try {
                    bahan = await komponen()?.call('bahanPutaran') ?? [];
                } catch (err) { bahan = []; }
                if (!Array.isArray(bahan) || bahan.length === 0) bahan = [drum.dataset.eratDrumNba || 'NBA-••••'];

                const total = kurangiGerak() ? 8 : 30;
                for (let i = 0; i < total; i++) {
                    if (ba) ba.textContent = bahan[i % bahan.length];
                    tick(520);
                    await new Promise((r) => setTimeout(r, 55));
                }

                // Perlambatan dramatis lalu kunci kandidat dari server.
                for (const jeda of [95, 130, 180, 250, 340, 460]) {
                    if (ba) ba.textContent = bahan[Math.floor(Math.random() * bahan.length)];
                    tick(440);
                    await new Promise((r) => setTimeout(r, jeda));
                }

                drum.classList.remove('is-berputar');
                try {
                    await komponen()?.call('undi');
                } catch (err) { /* pesan ditangani komponen */ }
                if (tombol) { tombol.removeAttribute('disabled'); tombol.disabled = false; }
                if (label) label.textContent = 'Mulai Undian';
                berputar = false;
            }

            document.addEventListener('click', (e) => { if (e.target.closest('[data-erat-mulai]')) mulai(); });
            document.addEventListener('keydown', (e) => {
                if (e.code !== 'Space' || e.target.closest('input, select, textarea, button')) return;
                if (document.querySelector('[data-erat-mulai]:not([disabled])')) { e.preventDefault(); mulai(); }
            });

            document.addEventListener('livewire:init', () => {
                window.Livewire.on('doorprize-menang', () => { fanfare(); hujanConfetti(); });
            });
        })();

        // Modal Data Pemenang: buka/tutup, unduh CSV, dan salin teks.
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
                const url = URL.createObjectURL(new Blob(['NBA,Nama,Hadiah\n' + csv], { type: 'text/csv;charset=utf-8' }));
                const a = document.createElement('a');
                a.href = url;
                a.download = 'Pemenang_Doorprize_eRAT.csv';
                a.click();
                URL.revokeObjectURL(url);
            });

            document.querySelector('[data-erat-salin]')?.addEventListener('click', async (e) => {
                const teks = baris().map((r, i) => `${i + 1}. ${r[1] ?? ''} - ${r[2] ?? ''} (${r[3] ?? ''})`).join('\n');
                try { await navigator.clipboard.writeText(teks); e.currentTarget.focus(); } catch (err) { /* abaikan */ }
            });
        })();
    </script>
</body>
</html>
