<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Aktivitas | SISTEM PENGELOLAAN DATA TAGGING</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/activity-logs.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    {{-- TOM SELECT --}}
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css"
        rel="stylesheet">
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
            </div>

            <div class="header-right">
                <div class="update-info">
                    <span class="update-label">Aktivitas terakhir diperbarui</span>

                    <span class="update-date">
                     @if($activityLogs->count())
    {{ \Carbon\Carbon::parse($activityLogs->first()->created_at)
        ->setTimezone('Asia/Jakarta')
        ->locale('id')
        ->translatedFormat('d F Y, H.i') }} WIB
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
                            <span class="user-role">{{ $accountUser->role }}</span>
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

        {{-- WELCOME --}}
        <section class="welcome-card">
            <div class="welcome-content">
                <span class="welcome-label">SISTEM PENGELOLAAN DATA TAGGING</span>
                <h2>Riwayat Aktivitas</h2>
                <p>Informasi pencatatan aktivitas pengelolaan data tagging, lokasi, dan pengguna</p>
            </div>
        </section>

        {{-- MAIN CONTENT --}}
        <section class="section activity-page-section">

            {{-- BATCH AKTIF --}}
            <div class="activity-form-container activity-file-container">

                <div class="activity-form-header">
                    <div class="activity-form-title">
                        <div class="activity-form-title-icon">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>

                        <div>
                            <h3>Dataset Aktif</h3>
                            <p>Informasi dataset yang sedang digunakan sebagai sumber data tagging</p>
                        </div>
                    </div>
                </div>

                <div class="activity-data-section">
                    <div class="activity-section-heading">
                        <div class="activity-section-number">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>

                        <div>
                            <h4>Informasi Dataset</h4>
                        </div>
                    </div>

                    <div class="activity-file-info">
                        <div class="activity-file-icon">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>

                        <div class="activity-file-detail">
                            <span class="activity-file-label">Dataset yang sedang digunakan</span>
                            <strong>{{ $activeFile ?? 'Belum ada dataset aktif' }}</strong>
                        </div>

                        @if($activeFile)
                            <span class="activity-file-status">
                                <i class="fa-solid fa-circle-check"></i>
                                Aktif
                            </span>
                        @endif
                    </div>

                    <div class="activity-status-note">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>Riwayat aktivitas ditampilkan berdasarkan hak akses pengguna terhadap data tagging</span>
                    </div>
                </div>
            </div>

            {{-- SUMMARY --}}
            <div class="activity-form-container activity-summary-container">

                <div class="activity-form-header">
                    <div class="activity-form-title">
                        <div class="activity-form-title-icon">
                            <i class="fa-solid fa-chart-column"></i>
                        </div>

                        <div>
                            <h3>Catatan Aktivitas Sistem</h3>
                            <p>Ringkasan aktivitas pengelolaan data tagging, lokasi, dan akun pengguna sesuai hak akses</p>
                        </div>
                    </div>

                    <span class="activity-required-info">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                        Terbaru
                    </span>
                </div>

                <div class="activity-summary-grid">

                    <div class="activity-summary-card">
                        <div class="activity-summary-icon blue">
                            <i class="fa-solid fa-list-check"></i>
                        </div>

                        <div class="activity-summary-content">
                            <span>Total Riwayat Ditampilkan</span>
                            <strong>{{ $activityLogs->total() }}</strong>
                            <small>Catatan aktivitas</small>
                        </div>
                    </div>

                    <div class="activity-summary-card">
                        <div class="activity-summary-icon green">
                            <i class="fa-solid fa-user-shield"></i>
                        </div>

                        <div class="activity-summary-content">
                            <span>Pengguna Saat Ini</span>
                            <strong class="activity-user-summary">{{ $accountUser->name }}</strong>
                            <small>{{ ucfirst($accountUser->role) }}</small>
                        </div>
                    </div>

                </div>
            </div>

            {{-- FILTER --}}
            <div class="activity-form-container activity-filter-container">

                <div class="activity-form-header">
                    <div class="activity-form-title">
                        <div class="activity-form-title-icon">
                            <i class="fa-solid fa-filter"></i>
                        </div>

                        <div>
                            <h3>Filter</h3>
                            <p>Gunakan pencarian dan filter untuk menemukan riwayat aktivitas</p>
                        </div>
                    </div>
                </div>

                <div class="activity-data-section">

                    <form action="{{ route('activity-logs.index') }}"
                        method="GET"
                        class="activity-filter-form">

                        <div class="activity-form-grid">

                            {{-- SEARCH --}}
                            <div class="activity-form-group full-width">
                                <label for="search">Pencarian</label>

                                <div class="activity-input-icon">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                    <input type="text"
                                        id="search"
                                        name="search"
                                        value="{{ request('search') }}"
                                        placeholder="Cari nama, username, nama dataset, atau deskripsi...">
                                </div>
                            </div>

                            {{-- CATEGORY --}}
                            <div class="activity-form-group">
                                <label for="category">Kategori</label>

                                <select name="category" id="category">
                                    <option value="">Semua Kategori</option>

                                    <option value="tagging" {{ request('category') === 'tagging' ? 'selected' : '' }}>
                                        Data Tagging
                                    </option>

                                    <option value="location" {{ request('category') === 'location' ? 'selected' : '' }}>
                                        Perubahan Lokasi
                                    </option>

                                    @if($isAdmin)
                                        <option value="user" {{ request('category') === 'user' ? 'selected' : '' }}>
                                            Pengguna
                                        </option>
                                    @endif
                                </select>
                            </div>

                            {{-- ACTIVITY --}}
                            <div class="activity-form-group">
                                <label for="activity">Jenis Aktivitas</label>

                                <select name="activity" id="activity">
                                    <option value="">Semua Aktivitas</option>

                                    <option value="created" {{ request('activity') === 'created' ? 'selected' : '' }}>
                                        Ditambahkan
                                    </option>

                                    <option value="updated" {{ request('activity') === 'updated' ? 'selected' : '' }}>
                                        Diperbarui
                                    </option>

                                    <option value="deleted" {{ request('activity') === 'deleted' ? 'selected' : '' }}>
                                        Dihapus
                                    </option>

                                    <option value="import" {{ request('activity') === 'import' ? 'selected' : '' }}>
                                        Import CSV
                                    </option>

                                    @if($isAdmin)
                                        <option value="password_reset" {{ request('activity') === 'password_reset' ? 'selected' : '' }}>
                                            Reset Password
                                        </option>
                                    @endif
                                </select>
                            </div>

                            {{-- SORT --}}
                            <div class="activity-form-group">
                                <label for="sort">Urutan Waktu</label>

                                <select name="sort" id="sort">
                                    <option value="desc" {{ request('sort', 'desc') === 'desc' ? 'selected' : '' }}>
                                        Terbaru
                                    </option>

                                    <option value="asc" {{ request('sort') === 'asc' ? 'selected' : '' }}>
                                        Terlama
                                    </option>
                                </select>
                            </div>

                       {{-- ADMIN PEMILIK: KHUSUS OPERATOR --}}
@if(!$isAdmin)
    <div class="activity-form-group">
        <label for="admin_pemilik">Admin Pemilik</label>

        <select name="admin_pemilik" id="admin_pemilik">
            <option value="">Semua Admin</option>

            @foreach($adminPemilik as $admin)
                <option
                    value="{{ $admin->id }}"
                    {{ request('admin_pemilik') == $admin->id ? 'selected' : '' }}
                >
                    {{ $admin->name }}
                </option>
            @endforeach
        </select>
    </div>
@endif
                            {{-- DATASET --}}
                            <div class="activity-form-group">
                                <label for="batch_id">Dataset</label>

                                <select name="batch_id" id="batch_id">
                                    <option value="">Semua Dataset</option>

                                    @foreach($importBatches as $batch)
                                        <option
                                            value="{{ $batch->id }}"
                                            {{ (string) $batchFilter === (string) $batch->id ? 'selected' : '' }}
                                        >
                                            {{ $batch->batch_name ?: ($batch->source_file ?: 'Dataset tanpa nama') }}

                                            @if(!$isAdmin && $batch->owner_name)
                                                — {{ $batch->owner_name }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                        </div>

                        {{-- BUTTONS --}}
                        <div class="activity-form-buttons">
                            <button type="submit" class="activity-button activity-apply">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                Cari Aktivitas
                            </button>

                            <a href="{{ route('activity-logs.index') }}" class="activity-button activity-reset">
                                <i class="fa-solid fa-rotate-left"></i>
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- ACTIVITY LIST --}}
            <div class="activity-form-container activity-list-container">

                <div class="activity-form-header">
                    <div class="activity-form-title">
                        <div class="activity-form-title-icon">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>

                        <div>
                            <h3>Daftar Riwayat Aktivitas</h3>
                        </div>
                    </div>

                    <span class="activity-required-info">
                        <i class="fa-solid fa-history"></i>
                        {{ $activityLogs->total() }} catatan
                    </span>
                </div>

                <div class="activity-data-section">

                    <div class="activity-section-heading">
                        <div class="activity-section-number">
                            <i class="fa-solid fa-list"></i>
                        </div>

                        <div>
                            <h4>Catatan Aktivitas</h4>
                            <p>Informasi pengguna, jenis aktivitas, dataset, data terkait, dan detail perubahan</p>
                        </div>
                    </div>

                    <div class="activity-log-list">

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

                                $activityIcon = $activityIcons[$log->activity] ?? 'fa-clock';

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

                                $sourceFile = $changes['source_file']
                                    ?? $log->batch_source_file
                                    ?? null;

                                $batchName = $log->batch_name
                                    ?: ($changes['batch_name'] ?? null);

                                $batchName = $batchName
                                    ?: ($log->batch_source_file ?? null);

                                $batchName = $batchName
                                    ?: ($sourceFile ?? null);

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

                            <article class="activity-log-card">

                                <div class="activity-log-indicator {{ $activityColor }}">
                                    <i class="fa-solid {{ $activityIcon }}"></i>
                                </div>

                                <div class="activity-log-body">

                                    {{-- HEADER --}}
                                    <div class="activity-log-header">

                                        <div class="activity-log-heading">
                                            <h3>{{ $log->description }}</h3>

                                            <div class="activity-log-badges">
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

                                        <span class="activity-log-time">
                                            <i class="fa-regular fa-clock"></i>
                                            {{ \Carbon\Carbon::parse($log->created_at)->setTimezone('Asia/Jakarta')->format('d/m/Y H.i') }} WIB
                                        </span>
                                    </div>

                                    {{-- ACTOR --}}
                                    <div class="activity-log-information">
                                        <div class="activity-log-info-item">
                                            <i class="fa-solid fa-user"></i>

                                            <span>
                                                Oleh:
                                                <strong>{{ $log->actor_name ?? 'Pengguna tidak tersedia' }}</strong>

                                                @if($log->actor_username)
                                                    ({{ $log->actor_username }})
                                                @endif
                                            </span>
                                        </div>
                                    </div>

                                    {{-- BATCH --}}
                                    @if($log->subject_type === 'tagging' && $batchName)
                                        <div class="activity-log-information">
                                            <div class="activity-log-info-item">
                                                <i class="fa-solid fa-layer-group"></i>

                                                <span>
                                                    Dataset:
                                                    <strong>{{ $batchName }}</strong>
                                                </span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- FILE SUMBER CSV --}}
                                    @if($log->subject_type === 'tagging' && $sourceFile)
                                        <div class="activity-log-information">
                                            <div class="activity-log-info-item">
                                                <i class="fa-solid fa-file-csv"></i>

                                                <span>
                                                    File sumber:
                                                    <strong>{{ $sourceFile }}</strong>
                                                </span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- SUBJECT --}}
                                    <div class="activity-log-information activity-subject-info">
                                        <div class="activity-log-info-item">
                                            <i class="fa-solid fa-hashtag"></i>
                                            <span>ID Data: {{ $log->subject_id ?? '-' }}</span>
                                        </div>

                                        <div class="activity-log-info-item">
                                            <i class="fa-solid fa-folder"></i>
                                            <span>{{ $category }}</span>
                                        </div>
                                    </div>

                                    {{-- CHANGES --}}
                                    @if(!empty($changes))
                                        <details class="activity-change-details">
                                            <summary>
                                                <i class="fa-solid fa-circle-info"></i>
                                                <span>Lihat Detail Perubahan</span>
                                                <i class="fa-solid fa-chevron-down activity-details-arrow"></i>
                                            </summary>

                                            <div class="activity-change-content">

                                                @foreach($changes as $field => $value)

                                                    @if(in_array($field, [
                                                        'source_file',
                                                        'batch_name',
                                                        'import_batch_id',
                                                        'batch_id'
                                                    ]))
                                                        @continue
                                                    @endif

                                                    @php
                                                        $fieldLabel = $fieldLabels[$field]
                                                            ?? ucfirst(str_replace('_', ' ', $field));
                                                    @endphp

                                                    <div class="activity-change-row">
                                                        <strong class="activity-change-label">
                                                            {{ $fieldLabel }}
                                                        </strong>

                                                        @if(is_array($value) && (
                                                            array_key_exists('old', $value)
                                                            || array_key_exists('new', $value)
                                                        ))

                                                            <div class="activity-change-values">

                                                                @if(array_key_exists('old', $value))
                                                                    <div class="activity-change-value old">
                                                                        <small>Sebelum</small>
                                                                        <span>
                                                                            {{ is_array($value['old'])
                                                                                ? json_encode($value['old'], JSON_UNESCAPED_UNICODE)
                                                                                : ($value['old'] ?? '-') }}
                                                                        </span>
                                                                    </div>
                                                                @endif

                                                                @if(array_key_exists('new', $value))
                                                                    <div class="activity-change-value new">
                                                                        <small>Sesudah</small>
                                                                        <span>
                                                                            {{ is_array($value['new'])
                                                                                ? json_encode($value['new'], JSON_UNESCAPED_UNICODE)
                                                                                : ($value['new'] ?? '-') }}
                                                                        </span>
                                                                    </div>
                                                                @endif

                                                            </div>

                                                        @elseif(is_array($value))

                                                            <span class="activity-change-single">
                                                                {{ json_encode($value, JSON_UNESCAPED_UNICODE) }}
                                                            </span>

                                                        @else

                                                            <span class="activity-change-single">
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
                                <div class="activity-empty-icon">
                                    <i class="fa-solid fa-clock-rotate-left"></i>
                                </div>

                                <h3>Riwayat Aktivitas Tidak Ditemukan</h3>
                            </div>

                        @endforelse

                    </div>

                    {{-- PAGINATION --}}
                    @if($activityLogs->hasPages())
                        <div class="pagination-area">
                            <div class="pagination-info">
                                Menampilkan
                                <strong>{{ $activityLogs->firstItem() }}</strong>
                                sampai
                                <strong>{{ $activityLogs->lastItem() }}</strong>
                                dari
                                <strong>{{ $activityLogs->total() }}</strong>
                                data
                            </div>

                            <div class="pagination">

                                {{-- HALAMAN PERTAMA --}}
                                @if($activityLogs->onFirstPage())
                                    <span class="disabled">
                                        <i class="fa-solid fa-angles-left"></i>
                                    </span>
                                @else
                                    <a href="{{ $activityLogs->url(1) }}" title="Halaman pertama">
                                        <i class="fa-solid fa-angles-left"></i>
                                    </a>
                                @endif

                                {{-- HALAMAN SEBELUMNYA --}}
                                @if($activityLogs->onFirstPage())
                                    <span class="disabled">
                                        <i class="fa-solid fa-chevron-left"></i>
                                    </span>
                                @else
                                    <a href="{{ $activityLogs->previousPageUrl() }}" title="Halaman sebelumnya">
                                        <i class="fa-solid fa-chevron-left"></i>
                                    </a>
                                @endif

                                {{-- NOMOR HALAMAN --}}
                                @foreach(
                                    $activityLogs->getUrlRange(
                                        max(1, $activityLogs->currentPage() - 2),
                                        min($activityLogs->lastPage(), $activityLogs->currentPage() + 2)
                                    ) as $page => $url
                                )
                                    @if($page == $activityLogs->currentPage())
                                        <span class="active">{{ $page }}</span>
                                    @else
                                        <a href="{{ $url }}">{{ $page }}</a>
                                    @endif
                                @endforeach

                                {{-- HALAMAN BERIKUTNYA --}}
                                @if($activityLogs->hasMorePages())
                                    <a href="{{ $activityLogs->nextPageUrl() }}" title="Halaman berikutnya">
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </a>
                                @else
                                    <span class="disabled">
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </span>
                                @endif

                                {{-- HALAMAN TERAKHIR --}}
                                @if($activityLogs->currentPage() == $activityLogs->lastPage())
                                    <span class="disabled">
                                        <i class="fa-solid fa-angles-right"></i>
                                    </span>
                                @else
                                    <a href="{{ $activityLogs->url($activityLogs->lastPage()) }}" title="Halaman terakhir">
                                        <i class="fa-solid fa-angles-right"></i>
                                    </a>
                                @endif

                            </div>
                        </div>
                    @endif

                </div>
            </div>

        </section>

    </main>

    @include('layouts.footer')

    {{-- TOM SELECT --}}
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>

    {{-- PROFILE DROPDOWN DAN FILTER BATCH --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            // PROFILE DROPDOWN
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

            // FILTER DATASET
            const batchSelect = document.getElementById('batch_id');

            if (batchSelect && typeof TomSelect !== 'undefined' && !batchSelect.tomselect) {
                new TomSelect(batchSelect, {
                    create: false,
                    allowEmptyOption: true,
                    searchField: ['text'],
                    placeholder: 'Pilih dataset...',
                    maxOptions: null,
                    dropdownParent: 'body',

                    render: {
                        no_results: function () {
                            return '<div class="no-results">Dataset tidak ditemukan</div>';
                        }
                    }
                });
            }
        });
    </script>

</body>
</html>
