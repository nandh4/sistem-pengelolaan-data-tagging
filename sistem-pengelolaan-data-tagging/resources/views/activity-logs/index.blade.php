
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Aktivitas | SISTEM PENGELOLAAN DATA TAGGING</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/activity-logs.css') }}">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>

    @php
        $accountUser = auth()->user();
    @endphp

    @include('layouts.sidebar')

    <main class="main-content">

        {{-- TOP BAR --}}
        <div class="top-bar">

            <div class="page-title">
                <h2>Riwayat Aktivitas</h2>
            </div>

            <div class="header-right">

                <div class="update-info">
                    <span class="update-label">Aktivitas terakhir diperbarui</span>

                    <span class="update-date">
                        @if($activityLogs->count())
                            {{ \Carbon\Carbon::parse($activityLogs->first()->created_at)
                                ->setTimezone('Asia/Jakarta')
                                ->format('d F Y, H.i') }} WIB
                        @else
                            Belum tersedia
                        @endif
                    </span>
                </div>

                {{-- PROFILE --}}
                <div class="user-profile-wrapper" id="userProfile">

                    <button type="button"
                        class="user-profile-button"
                        id="profileToggle"
                        aria-expanded="false"
                        aria-controls="userDropdown">

                        <div class="user-avatar">
                            {{ strtoupper(substr($accountUser->name, 0, 1)) }}
                        </div>

                        <div class="user-details">
                            <div class="user-name">{{ $accountUser->name }}</div>
                            <div class="user-username">{{ $accountUser->username }}</div>

                            <span class="user-role">
                                {{ $accountUser->role }}
                            </span>
                        </div>

                        <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                    </button>

                    <div class="user-dropdown" id="userDropdown">

                        <div class="dropdown-header">
                            <strong>{{ $accountUser->name }}</strong>
                            <span>{{ $accountUser->username }}</span>
                        </div>

                        <div class="dropdown-divider"></div>

                        <a href="{{ route('user.settings') }}" class="dropdown-item">
                            <i class="fa-solid fa-gear"></i>
                            <span>Pengaturan Akun</span>
                        </a>

                        <div class="dropdown-divider"></div>

                        <form action="{{ route('logout') }}" method="POST">
                            @csrf

                            <button type="submit" class="dropdown-item2">
                                <i class="fa-solid fa-right-from-bracket"></i>
                                <span>Keluar</span>
                            </button>
                        </form>

                    </div>
                </div>

            </div>
        </div>

        {{-- WELCOME CARD --}}
        <section class="welcome-card">

            <div class="welcome-content">

                <span class="welcome-label">
                    SISTEM PENGELOLAAN DATA TAGGING
                </span>

                <h2>Riwayat Aktivitas</h2>

                <p>
                    Informasi pencatatan aktivitas pengelolaan data tagging,
                    lokasi, dan pengguna
                </p>

            </div>

        </section>

        {{-- FILE CSV AKTIF --}}
        <section class="section">

            <div class="panel activity-filter-panel">

                <div class="activity-filter-heading">
                    <div>
                        <h3>
                            <i class="fa-solid fa-file-csv"></i>
                            File CSV Aktif
                        </h3>

                        <p>
                            Riwayat tagging dan lokasi mengikuti file CSV yang terakhir diimpor.
                        </p>
                    </div>
                </div>

                <div class="activity-actor">

                    <i class="fa-solid fa-file-circle-check"></i>

                    <span>
                        File yang sedang digunakan:

                        <strong>
                            {{ $activeFile ?? 'Belum ada file CSV yang diimpor' }}
                        </strong>
                    </span>

                </div>

            </div>

        </section>

        {{-- RINGKASAN --}}
        <section class="section">

            <div class="section-header">

                <div class="section-title-wrap">
                    <div class="section-accent"></div>

                    <div>
                        <h2 class="section-title">Catatan Aktivitas Sistem</h2>

                        <p class="section-subtitle">
                            Riwayat aktivitas berdasarkan file CSV aktif dan pengelolaan pengguna
                        </p>
                    </div>
                </div>

                <span class="section-note">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    Terbaru
                </span>

            </div>

            <div class="activity-summary">

                <div class="activity-summary-card">
                    <div class="summary-icon blue">
                        <i class="fa-solid fa-list-check"></i>
                    </div>

                    <div>
                        <span>Total Riwayat Ditampilkan</span>
                        <strong>{{ $activityLogs->total() }}</strong>
                    </div>
                </div>

                <div class="activity-summary-card">
                    <div class="summary-icon green">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>

                    <div>
                        <span>Pengguna Aktif</span>
                        <strong>{{ $accountUser->name }}</strong>
                    </div>
                </div>

            </div>

        </section>

        {{-- FILTER DAN PENCARIAN --}}
        <section class="section">

            <div class="panel activity-filter-panel">

                <div class="activity-filter-heading">
                    <div>
                        <h3>
                            <i class="fa-solid fa-filter"></i>
                            Filter Riwayat
                        </h3>

                        <p>
                            Temukan aktivitas berdasarkan kategori, jenis aktivitas, dan urutan waktu.
                        </p>
                    </div>
                </div>

                <form action="{{ route('activity-logs.index') }}"
                    method="GET"
                    class="activity-filter-form">

                    {{-- PENCARIAN --}}
                    <div class="filter-field search-field">

                        <label for="search">Pencarian</label>

                        <div class="search-input-wrapper">
                            <i class="fa-solid fa-magnifying-glass"></i>

                            <input type="text"
                                id="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari nama, username, atau deskripsi...">
                        </div>

                    </div>

                    {{-- KATEGORI --}}
                    <div class="filter-field">

                        <label for="category">Kategori</label>

                        <select name="category" id="category">

                            <option value="">Semua Kategori</option>

                            <option value="tagging"
                                {{ request('category') === 'tagging' ? 'selected' : '' }}>
                                Data Tagging
                            </option>

                            <option value="location"
                                {{ request('category') === 'location' ? 'selected' : '' }}>
                                Perubahan Lokasi
                            </option>

                            @if($isAdmin)
                                <option value="user"
                                    {{ request('category') === 'user' ? 'selected' : '' }}>
                                    Pengguna
                                </option>
                            @endif

                        </select>

                    </div>

                    {{-- JENIS AKTIVITAS --}}
                    <div class="filter-field">

                        <label for="activity">Jenis Aktivitas</label>

                        <select name="activity" id="activity">

                            <option value="">Semua Aktivitas</option>

                            <option value="created"
                                {{ request('activity') === 'created' ? 'selected' : '' }}>
                                Ditambahkan
                            </option>

                            <option value="updated"
                                {{ request('activity') === 'updated' ? 'selected' : '' }}>
                                Diperbarui
                            </option>

                            <option value="deleted"
                                {{ request('activity') === 'deleted' ? 'selected' : '' }}>
                                Dihapus
                            </option>

                            <option value="import"
                                {{ request('activity') === 'import' ? 'selected' : '' }}>
                                Import CSV
                            </option>

                            @if($isAdmin)
                                <option value="password_reset"
                                    {{ request('activity') === 'password_reset' ? 'selected' : '' }}>
                                    Reset Password
                                </option>
                            @endif

                        </select>

                    </div>

                    {{-- PENGURUTAN --}}
                    <div class="filter-field">

                        <label for="sort">Urutan Waktu</label>

                        <select name="sort" id="sort">

                            <option value="desc"
                                {{ request('sort', 'desc') === 'desc' ? 'selected' : '' }}>
                                Terbaru
                            </option>

                            <option value="asc"
                                {{ request('sort') === 'asc' ? 'selected' : '' }}>
                                Terlama
                            </option>

                        </select>

                    </div>

                    {{-- TOMBOL --}}
                    <div class="filter-actions">

                        <button type="submit" class="filter-button">
                            <i class="fa-solid fa-filter"></i>
                            Terapkan
                        </button>

                        <a href="{{ route('activity-logs.index') }}"
                            class="reset-filter-button">
                            <i class="fa-solid fa-rotate-left"></i>
                            Reset
                        </a>

                    </div>

                </form>

            </div>

        </section>

        {{-- DAFTAR RIWAYAT --}}
        <section class="section">

            <div class="section-header">

                <div class="section-title-wrap">

                    <div class="section-accent"></div>

                    <div>
                        <h2 class="section-title">Daftar Riwayat Aktivitas</h2>

                        <p class="section-subtitle">
                            Aktivitas ditampilkan berdasarkan urutan waktu yang dipilih
                        </p>
                    </div>

                </div>

            </div>

            <div class="panel activity-list-panel">

                @forelse($activityLogs as $log)

                    @php
                        $category = $log->subject_type === 'tagging'
                            ? 'Tagging'
                            : 'Pengguna';

                        $activityLabels = [
                            'created' => 'Ditambahkan',
                            'updated' => 'Diperbarui',
                            'deleted' => 'Dihapus',
                            'password_reset' => 'Reset Password',
                            'import' => 'Import CSV',
                        ];

                        $activityLabel = $activityLabels[$log->activity]
                            ?? ucfirst(str_replace('_', ' ', $log->activity));

                        $activityIcons = [
                            'created' => 'fa-plus',
                            'updated' => 'fa-pen',
                            'deleted' => 'fa-trash',
                            'password_reset' => 'fa-key',
                            'import' => 'fa-file-import',
                        ];

                        $activityIcon = $activityIcons[$log->activity]
                            ?? 'fa-clock';

                        $activityColor = [
                            'created' => 'created',
                            'updated' => 'updated',
                            'deleted' => 'deleted',
                            'password_reset' => 'password',
                            'import' => 'created',
                        ][$log->activity] ?? 'updated';

                        $changes = is_array($log->changes)
                            ? $log->changes
                            : json_decode($log->changes ?? '', true);

                        $changes = is_array($changes) ? $changes : [];

                        $isLocation = $log->subject_type === 'tagging'
                            && (
                                str_contains(strtolower($log->description), 'lokasi')
                                || str_contains(strtolower($log->description), 'koordinat')
                                || isset($changes['geotag_latitude'])
                                || isset($changes['geotag_longitude'])
                                || isset($changes['fields']['geotag_latitude'])
                                || isset($changes['fields']['geotag_longitude'])
                            );

                        $sourceFile = $changes['source_file'] ?? null;

                        $fieldLabels = [
                            'assignment_id' => 'Assignment ID',
                            'assignment_status_alias' => 'Status Data',
                            'level_6_full_code' => 'Kode Wilayah',
                            'nama_usaha_bang' => 'Nama Usaha',
                            'nama_kk' => 'Nama Kepala Keluarga',
                            'ada_keluarga_label' => 'Label Keluarga',
                            'ada_bang_usaha_label' => 'Label Bangunan Usaha',
                            'geotag_accuracy' => 'Akurasi Lokasi',
                            'geotag_latitude' => 'Latitude',
                            'geotag_longitude' => 'Longitude',
                            'name' => 'Nama Pengguna',
                            'username' => 'Username',
                            'role' => 'Role',
                            'password' => 'Password',
                        ];
                    @endphp

                    <article class="activity-item">

                        <div class="activity-icon {{ $activityColor }}">
                            <i class="fa-solid {{ $activityIcon }}"></i>
                        </div>

                        <div class="activity-content">

                            <div class="activity-top">

                                <div class="activity-title-wrap">

                                    <h3>{{ $log->description }}</h3>

                                    <div class="activity-badges">

                                        <span class="activity-badge {{ $log->subject_type }}">
                                            {{ $log->activity === 'import'
                                                ? 'Import CSV'
                                                : ($isLocation ? 'Lokasi' : $category) }}
                                        </span>

                                        <span class="activity-badge {{ $activityColor }}">
                                            {{ $activityLabel }}
                                        </span>

                                    </div>

                                </div>

                                <span class="activity-time">
                                    <i class="fa-regular fa-clock"></i>

                                    {{ \Carbon\Carbon::parse($log->created_at)
                                        ->setTimezone('Asia/Jakarta')
                                        ->format('d/m/Y H.i') }} WIB
                                </span>

                            </div>

                            {{-- PELAKU AKTIVITAS --}}
                            <div class="activity-actor">

                                <i class="fa-solid fa-user"></i>

                                <span>
                                    Dilakukan oleh:
                                    <strong>
                                        {{ $log->actor_name ?? 'Pengguna tidak tersedia' }}
                                    </strong>

                                    @if($log->actor_username)
                                        ({{ $log->actor_username }})
                                    @endif
                                </span>

                            </div>

                            {{-- INFORMASI FILE CSV --}}
                            @if($log->subject_type === 'tagging' && $sourceFile)

                                <div class="activity-subject">

                                    <span>
                                        <i class="fa-solid fa-file-csv"></i>
                                        File sumber: <strong>{{ $sourceFile }}</strong>
                                    </span>

                                </div>

                            @endif

                            {{-- INFORMASI DATA --}}
                            <div class="activity-subject">

                                <span>
                                    <i class="fa-solid fa-hashtag"></i>
                                    ID Data: {{ $log->subject_id ?? '-' }}
                                </span>

                                <span>
                                    <i class="fa-solid fa-folder"></i>
                                    {{ $category }}
                                </span>

                            </div>

                            {{-- DETAIL PERUBAHAN --}}
                            @if(!empty($changes))

                                <details class="activity-details">

                                    <summary>
                                        <i class="fa-solid fa-circle-info"></i>
                                        Lihat Detail Perubahan
                                    </summary>

                                    <div class="change-content">

                                        @foreach($changes as $field => $value)

                                            @if($field === 'source_file')
                                                @continue
                                            @endif

                                            @php
                                                $fieldLabel = $fieldLabels[$field]
                                                    ?? ucfirst(str_replace('_', ' ', $field));
                                            @endphp

                                            <div class="change-row">

                                                <strong>{{ $fieldLabel }}</strong>

                                                @if(is_array($value) && (
                                                    array_key_exists('old', $value)
                                                    || array_key_exists('new', $value)
                                                ))

                                                    <div class="change-values">

                                                        @if(array_key_exists('old', $value))
                                                            <div class="old-value">
                                                                <small>Sebelumnya</small>
                                                                <span>
                                                                    {{ is_array($value['old'])
                                                                        ? json_encode($value['old'], JSON_UNESCAPED_UNICODE)
                                                                        : ($value['old'] ?? '-') }}
                                                                </span>
                                                            </div>
                                                        @endif

                                                        @if(array_key_exists('new', $value))
                                                            <div class="new-value">
                                                                <small>Sesudahnya</small>
                                                                <span>
                                                                    {{ is_array($value['new'])
                                                                        ? json_encode($value['new'], JSON_UNESCAPED_UNICODE)
                                                                        : ($value['new'] ?? '-') }}
                                                                </span>
                                                            </div>
                                                        @endif

                                                    </div>

                                                @elseif(is_array($value))

                                                    <span class="change-single-value">
                                                        {{ json_encode($value, JSON_UNESCAPED_UNICODE) }}
                                                    </span>

                                                @else

                                                    <span class="change-single-value">
                                                        {{ $value ?? '-' }}
                                                    </span>

                                                @endif

                                            </div>

                                        @endforeach

                                    </div>

                                </details>

                            @endif

                        </div>

                    </article>

                @empty

                    <div class="activity-empty">

                        <div class="empty-icon">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>

                        <h3>Belum Ada Riwayat Aktivitas</h3>

                        <p>
                            Belum terdapat aktivitas yang sesuai dengan file aktif,
                            pencarian, atau filter yang dipilih.
                        </p>

                        <a href="{{ route('activity-logs.index') }}">
                            Tampilkan Semua Riwayat
                        </a>

                    </div>

                @endforelse

                {{-- PAGINATION --}}
                @if($activityLogs->hasPages())

                    <div class="activity-pagination">
                        {{ $activityLogs->links() }}
                    </div>

                @endif

            </div>

        </section>

    </main>

    @include('layouts.footer')

    {{-- DROPDOWN PROFILE --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const profileToggle = document.getElementById('profileToggle');
            const userDropdown = document.getElementById('userDropdown');

            if (profileToggle && userDropdown) {

                profileToggle.addEventListener('click', function (event) {
                    event.stopPropagation();

                    const isOpen = userDropdown.classList.toggle('show');

                    profileToggle.setAttribute(
                        'aria-expanded',
                        isOpen ? 'true' : 'false'
                    );
                });

                document.addEventListener('click', function (event) {
                    if (!event.target.closest('#userProfile')) {
                        userDropdown.classList.remove('show');
                        profileToggle.setAttribute('aria-expanded', 'false');
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        userDropdown.classList.remove('show');
                        profileToggle.setAttribute('aria-expanded', 'false');
                    }
                });
            }

        });
    </script>

</body>
</html>
