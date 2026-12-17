<li class="nav-item dropup">
    <a href="#" class="nav-link d-flex align-items-center gap-2 py-1" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Menu pengguna">
        <span class="avatar avatar-sm bg-primary-lt text-primary fw-bold">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
        <span class="nav-link-title lh-1">
            <span class="d-block">{{ auth()->user()->name }}</span>
            <span class="d-block small text-secondary">{{ ucfirst(auth()->user()->role) }}</span>
        </span>
    </a>
    <div class="dropdown-menu">
        <div class="dropdown-header text-secondary">Masuk sebagai {{ ucfirst(auth()->user()->role) }}</div>
        <div class="dropdown-item">
            <label class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" data-theme-toggle>
                <span class="form-check-label" data-theme-label>Tema terang</span>
            </label>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="dropdown-item"><i class="ti ti-logout me-2"></i>Keluar</button>
        </form>
    </div>
</li>
