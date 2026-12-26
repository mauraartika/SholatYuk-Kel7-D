<style>
    .sy-bottom-nav {
        position: fixed;
        bottom: 16px;
        left: 50%;
        transform: translateX(-50%);
        width: min(460px, calc(100% - 28px));
        display: flex;
        justify-content: space-around;
        align-items: center;
        padding: 8px 10px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(10px);
        border: 1px solid #d5e0d5;
        border-radius: 40px;
        box-shadow: 0 12px 35px rgba(30, 50, 38, 0.12);
        z-index: 50;
        font-family: 'DM Sans', sans-serif;
    }

    .sy-bottom-nav a {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 3px;
        color: #78847c;
        font-size: 11px;
        font-weight: 700;
        padding: 6px 12px;
        border-radius: 20px;
        transition: 0.2s;
        text-decoration: none;
    }

    .sy-bottom-nav a svg {
        width: 21px;
        height: 21px;
    }

    .sy-bottom-nav a.active {
        color: #315c46;
        background: #edf3ed;
    }

    @media (min-width: 769px) {
        .sy-bottom-nav {
            display: none;
        }
    }

    @media (max-width: 768px) {
        body {
            padding-bottom: 95px !important;
        }
    }
</style>

<nav class="sy-bottom-nav" aria-label="Navigasi bawah">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round">
            <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z" />
        </svg>
        Beranda
    </a>

    <a href="{{ route('masjid-terdekat.index') }}"
        class="{{ request()->routeIs('masjid-terdekat.*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round">
            <path d="m9 4-6 2v14l6-2 6 2 6-2V4l-6 2z" />
            <path d="M9 4v14M15 6v14" />
        </svg>
        Masjid
    </a>

    <a href="{{ route('arah-kiblat') }}" class="{{ request()->routeIs('arah-kiblat') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round">
            <circle cx="12" cy="12" r="10" />
            <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" />
        </svg>
        Kiblat
    </a>

    <a href="{{ route('leaderboard') }}"
        class="sy-community-link {{ request()->routeIs('leaderboard', 'teman.*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round">
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2 20c0-3.5 3-6 7-6s7 2.5 7 6" />
            <circle cx="17" cy="9" r="2.5" />
            <path d="M17 14c2.8 0 5 1.8 5 4.5" />
        </svg>

        <span class="sy-unread-badge" id="community-unread-badge-mobile" style="display: none;"
            aria-label="Notifikasi belum dibaca">
        </span>

        Komunitas
    </a>
</nav>

@vite('resources/js/app.js')
@include('partials.sunnah-reminder')
