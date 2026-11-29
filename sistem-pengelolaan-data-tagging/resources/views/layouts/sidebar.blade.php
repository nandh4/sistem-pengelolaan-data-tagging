
<link rel="stylesheet" href="{{ asset('css/layout/sidebar.css') }}">

{{-- TOMBOL HAMBURGER MOBILE --}}
<button
    type="button"
    class="mobile-sidebar-toggle"
    id="mobileSidebarToggle"
    aria-label="Buka Sidebar"
    aria-controls="sidebar"
    aria-expanded="false"
>
    <i class="fas fa-bars"></i>
</button>

{{-- SIDEBAR --}}
<aside class="sidebar" id="sidebar">

    {{-- DEKORASI SIDEBAR --}}
    <div class="sidebar-decoration sidebar-decoration-one"></div>
    <div class="sidebar-decoration sidebar-decoration-two"></div>
    <div class="sidebar-decoration sidebar-decoration-three"></div>
    <div class="sidebar-decoration sidebar-decoration-four"></div>
    <div class="sidebar-decoration sidebar-decoration-five"></div>

    {{-- HEADER SIDEBAR --}}
    <div class="sidebar-header">

        <button
            type="button"
            class="sidebar-toggle"
            id="sidebarToggle"
            title="Tutup Sidebar"
            aria-label="Tutup Sidebar"
            aria-expanded="true"
        >
            <i class="fas fa-bars"></i>
        </button>

        {{-- LOGO DAN IDENTITAS APLIKASI --}}
        <div class="sidebar-brand">

            <div class="brand-icon">
                <img
                    src="{{ asset('images/logo-tagging.png') }}"
                    alt="Logo Data Tagging BPS"
                >
            </div>

            <div class="brand-text">
                <h2>
                    SISTEM PENGELOLAAN<br>
                    DATA TAGGING
                </h2>

                <p>
                    Badan Pusat Statistik<br>
                    Provinsi Sumatera Selatan
                </p>
            </div>

        </div>
    </div>

    {{-- JUDUL MENU --}}
    <div class="menu-title">
        <span>MENU UTAMA</span>
    </div>

    {{-- MENU SIDEBAR --}}
    <nav class="sidebar-menu">

        {{-- DASHBOARD --}}
        <a
            href="{{ route('dashboard') }}"
            class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"
            title="Dashboard"
        >
            <span class="menu-icon">
                <i class="fas fa-home"></i>
            </span>
            <span class="menu-text">Dashboard</span>
        </a>

        {{-- DATA TAGGING --}}
        <a
            href="{{ route('tagging.index') }}"
            class="{{ request()->routeIs('tagging.index', 'tagging.create', 'tagging.edit') ? 'active' : '' }}"
            title="Data Tagging"
        >
            <span class="menu-icon">
                <i class="fas fa-database"></i>
            </span>
            <span class="menu-text">Data Tagging</span>
        </a>

        {{-- LIHAT PETA --}}
        <a
            href="{{ route('tagging.map') }}"
            class="{{ request()->routeIs('tagging.map') ? 'active' : '' }}"
            title="Lihat Peta"
        >
            <span class="menu-icon">
                <i class="fas fa-map-marked-alt"></i>
            </span>
            <span class="menu-text">Lihat Peta</span>
        </a>


        {{-- MENU KHUSUS ADMIN --}}
        @if(auth()->user()->role === 'admin')

            {{-- KELOLA AKUN USER --}}
            <a
                href="{{ route('user.index') }}"
                class="{{ request()->routeIs('user.index', 'user.create', 'user.edit', 'user.reset-pw') ? 'active' : '' }}"
                title="Kelola User"
            >
                <span class="menu-icon">
                    <i class="fas fa-user"></i>
                </span>
                <span class="menu-text">Kelola Akun User</span>
            </a>

            {{-- IMPORT CSV --}}
            <a
                href="{{ route('tagging.import') }}"
                class="{{ request()->routeIs('tagging.import') ? 'active' : '' }}"
                title="Import CSV"
            >
                <span class="menu-icon">
                    <i class="fas fa-file-import"></i>
                </span>
                <span class="menu-text">Import CSV</span>
            </a>

        @endif

         {{-- RIWAYAT AKTIVITAS --}}
        <a
            href="{{ route('activity-logs.index') }}"
            class="{{ request()->routeIs('activity-logs.*') ? 'active' : '' }}"
            title="Riwayat Aktivitas"
        >
            <span class="menu-icon">
                <i class="fas fa-history"></i>
            </span>
            <span class="menu-text">Riwayat Aktivitas</span>
        </a>

    </nav>

</aside>

{{-- JAVASCRIPT SIDEBAR --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    const sidebar = document.getElementById('sidebar');
    const desktopToggle = document.getElementById('sidebarToggle');
    const mobileToggle = document.getElementById('mobileSidebarToggle');

    if (!sidebar || !desktopToggle || !mobileToggle) {
        return;
    }

    function isMobile() {
        return window.matchMedia('(max-width: 700px)').matches;
    }

    function updateSidebar(isClosed) {

        document.body.classList.toggle('sidebar-closed', isClosed);

        desktopToggle.setAttribute(
            'aria-expanded',
            String(!isClosed)
        );

        desktopToggle.setAttribute(
            'aria-label',
            isClosed ? 'Buka Sidebar' : 'Tutup Sidebar'
        );

        desktopToggle.setAttribute(
            'title',
            isClosed ? 'Buka Sidebar' : 'Tutup Sidebar'
        );

        mobileToggle.setAttribute(
            'aria-expanded',
            String(!isClosed)
        );

        mobileToggle.setAttribute(
            'aria-label',
            isClosed ? 'Buka Sidebar' : 'Tutup Sidebar'
        );

        // Ikon selalu hamburger.
        desktopToggle.innerHTML = '<i class="fas fa-bars"></i>';
        mobileToggle.innerHTML = '<i class="fas fa-bars"></i>';
    }

    // Kondisi awal.
    updateSidebar(isMobile());

    // Tombol hamburger di sidebar.
    desktopToggle.addEventListener('click', function () {

        const isClosed = document.body.classList.contains('sidebar-closed');

        updateSidebar(!isClosed);
    });

    // Tombol hamburger mobile cadangan.
    mobileToggle.addEventListener('click', function () {

        const isClosed = document.body.classList.contains('sidebar-closed');

        updateSidebar(!isClosed);
    });

    // Tutup sidebar dengan Escape.
    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            updateSidebar(true);
        }

    });

    // Sesuaikan dengan ukuran layar.
    window.addEventListener('resize', function () {

        if (isMobile()) {
            updateSidebar(true);
        } else {
            updateSidebar(false);
        }

    });

});
</script>
