<style>
    .sy-topbar {
        position: sticky;
        top: 0;
        z-index: 40;
        height: 76px;
        padding: 0 6%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(8px);
        border-bottom: 1px solid #e4e7df;
        font-family: 'DM Sans', sans-serif;
    }

    .sy-brand {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-weight: 800;
        font-size: 21px;
        color: #315c46;
        text-decoration: none;
    }

    .sy-brand-mark {
        width: 34px;
        height: 34px;
        border-radius: 11px;
        display: grid;
        place-items: center;
        background: #315c46;
        color: #ffffff;
        font-size: 18px;
    }

    .sy-nav-links {
        display: flex;
        align-items: center;
        gap: 28px;
    }

    .sy-nav-links a {
        font-size: 14px;
        font-weight: 600;
        color: #66736a;
        text-decoration: none;
        padding: 8px 12px;
        border-radius: 10px;
        transition: 0.2s ease;
    }

    .sy-nav-links a:hover {
        color: #315c46;
        background: #f2f5f0;
    }

    .sy-nav-links a.active {
        color: #315c46;
        background: #e8eee7;
        font-weight: 700;
    }

    .sy-user-area {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .sy-user-name {
        font-size: 13px;
        font-weight: 600;
        color: #18251e;
    }

    .sy-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #315c46;
        color: #ffffff;
        display: grid;
        place-items: center;
        font-weight: 700;
        font-size: 15px;
        text-decoration: none;
        border: 2px solid #e8eee7;
        transition: transform 0.2s;
    }

    .sy-avatar:hover {
        transform: scale(1.05);
    }

    @media (max-width: 768px) {
        .sy-topbar {
            height: 68px;
            padding: 0 20px;
        }

        .sy-nav-links,
        .sy-user-name {
            display: none;
        }
    }
</style>

<header class="sy-topbar">
    <a href="{{ route('home') }}" class="sy-brand">
        <span class="sy-brand-mark">☾</span>
        <span>SholatYuk.</span>
    </a>

    <nav class="sy-nav-links" aria-label="Navigasi utama">
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">
            Beranda
        </a>
        <a href="{{ route('masjid-terdekat.index') }}"
            class="{{ request()->routeIs('masjid-terdekat.*') ? 'active' : '' }}">
            Masjid Terdekat
        </a>
        <a href="{{ route('arah-kiblat') }}" class="{{ request()->routeIs('arah-kiblat') ? 'active' : '' }}">
            Arah Kiblat
        </a>
        <a href="{{ route('leaderboard') }}"
            class="sy-community-link {{ request()->routeIs('leaderboard', 'teman.*') ? 'active' : '' }}">

            <span>Komunitas</span>

            <span class="sy-unread-badge" id="community-unread-badge-desktop" style="display: none;"
                aria-label="Notifikasi belum dibaca">
            </span>
        </a>
    </nav>

    <div class="sy-user-area">
        @auth
            <span class="sy-user-name">Halo, {{ explode(' ', Auth::user()->name)[0] }}</span>
            <a href="{{ route('profile') }}" class="sy-avatar" title="Pengaturan Profil">
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </a>
        @else
            <a href="{{ route('login') }}" style="font-size:13px;font-weight:700;color:#315c46;">Masuk</a>
        @endauth
    </div>
</header>
