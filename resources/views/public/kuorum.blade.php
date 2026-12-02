<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Monitoring Kuorum Publik eRAT — Koperasi Kredit Rukun</title>
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/kuorum-publik.css') }}?v={{ filemtime(public_path('css/kuorum-publik.css')) }}">
    <script>
        // Tema papan kuorum: default biru terang, pilihan disimpan lokal.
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
<body class="kq-halaman">
    <livewire:kuorum-ringkas />

    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
    <script>
        // Confetti sekali saat kuorum terpenuhi; angka tetap dari server.
        (() => {
            const papan = document.querySelector('.kq-kartu.is-terpenuhi');
            if (!papan || typeof window.confetti !== 'function') return;
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            window.confetti({
                particleCount: 70, spread: 75, origin: { y: 0.55 },
                colors: ['#10B981', '#38BDF8', '#2563EB', '#FFFFFF'],
                disableForReducedMotion: true,
            });
            const toast = papan.querySelector('[data-erat-toast]');
            if (toast) {
                toast.hidden = false;
                setTimeout(() => { toast.hidden = true; }, 4000);
            }
        })();
    </script>
</body>
</html>
