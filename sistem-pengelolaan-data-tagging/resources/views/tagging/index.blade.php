<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Tagging | SISTEM PENGELOLAAN DATA TAGGING</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tagging/index.css') }}">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css"
          rel="stylesheet">


</head>

<body>

    @php
        $accountUser = auth()->user();
        $isAdmin = $accountUser->role === 'admin';

        $activeBatchIds = $importBatches
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        $accessibleOtherAdminIds = $importBatches
            ->filter(function ($batch) use ($accountUser) {
                return isset($batch->user_id)
                    && (int) $batch->user_id !== (int) $accountUser->id;
            })
            ->pluck('user_id')
            ->unique()
            ->values();

        $showAdminFilter = !$isAdmin
            || $accessibleOtherAdminIds->isNotEmpty();

        $adminFilterOptions = $isAdmin
            ? $adminPemilik->whereIn(
                'id',
                collect([$accountUser->id])->merge($accessibleOtherAdminIds)
            )
            : $adminPemilik;

        $selectedBatch = $batchFilter !== null && $batchFilter !== 'all'
            ? $importBatches->firstWhere('id', (int) $batchFilter)
            : null;

        /*
         * Nama default export:
         * - Batch impor: menggunakan nama file CSV asli.
         * - Batch manual: menggunakan nama batch.
         * - Semua batch: menggunakan nama umum.
         */
        $exportDefaultName = 'data-tagging';

        if ($selectedBatch) {
            if (!empty($selectedBatch->source_file)) {
                $exportDefaultName = pathinfo(
                    $selectedBatch->source_file,
                    PATHINFO_FILENAME
                );
            } elseif (!empty($selectedBatch->batch_name)) {
                $exportDefaultName = $selectedBatch->batch_name;
            }
        }
    @endphp

    @include('layouts.sidebar')

    <main class="main-content">

        {{-- TOP BAR --}}
        <div class="top-bar">

            <div class="page-title"></div>

            <div class="header-right">

                <div class="update-info">
                    <span class="update-label">
                        Aktivitas terakhir diperbarui
                    </span>

                    <span class="update-date">
                        @if($lastUpdated)
                            @php
                                \Carbon\Carbon::setLocale('id');
                            @endphp

                            {{ \Carbon\Carbon::parse($lastUpdated)
                                ->setTimezone('Asia/Jakarta')
                                ->translatedFormat('d F Y, H.i') }} WIB
                        @else
                            Belum tersedia
                        @endif
                    </span>
                </div>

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
                            <div class="user-name">
                                {{ $accountUser->name }}
                            </div>

                            <div class="user-username">
                                {{ $accountUser->username }}
                            </div>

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

                        <a href="{{ route('user.settings') }}"
                           class="dropdown-item">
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

        {{-- NOTIFIKASI --}}
        @if(session('success'))
            <div class="alert alert-success toast-alert" role="alert">
                <i class="fa-solid fa-circle-check"></i>
                <span>{{ session('success') }}</span>

                <button type="button" class="alert-close" aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-error toast-alert" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>{{ session('error') }}</span>

                <button type="button" class="alert-close" aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-error toast-alert" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>

                <span>
                    Terdapat kesalahan pada proses sebelumnya, silakan periksa kembali data yang dimasukkan
                </span>

                <button type="button" class="alert-close" aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

        {{-- WELCOME CARD --}}
        <section class="welcome-card">

            <div class="welcome-content">

                <span class="welcome-label">
                    SISTEM PENGELOLAAN DATA TAGGING
                </span>

                <h2>Data Tagging</h2>

                <p>
                    Pengelolaan dan pemantauan data tagging
                </p>

            </div>

        </section>

        {{-- FILTER DATA --}}
        <section class="section">

            <div class="section-header">

                <div class="section-title-wrap">
                    <span class="section-accent"></span>

                    <div>
                        <h2 class="section-title">Filter Data</h2>

                        <p class="section-subtitle">
                            Gunakan pencarian dan filter untuk menemukan data
                        </p>
                    </div>
                </div>

            </div>

            <form action="{{ route('tagging.index') }}"
                  method="GET"
                  class="filter-card">

                <div class="filter-grid">

                    {{-- PENCARIAN --}}
                    <div class="form-group">

                        <label for="search">Pencarian</label>

                        <div class="input-wrapper">
                            <i class="fa-solid fa-magnifying-glass"></i>

                            <input
                                type="text"
                                id="search"
                                name="search"
                                class="form-control"
                                value="{{ request('search') }}"
                                placeholder="Assignment ID, kode wilayah, nama usah..., nama KK"
                            >
                        </div>

                    </div>

                    {{-- KECAMATAN --}}
                    <div class="form-group">

                        <label for="kecamatan">Kecamatan</label>

                        <select name="kecamatan"
                                id="kecamatan"
                                class="form-control">

                            <option value="">Semua Kecamatan</option>

                            @foreach($kecamatans as $kecamatan)
                                <option
                                    value="{{ $kecamatan->kode_wilayah }}"
                                    {{ request('kecamatan') == $kecamatan->kode_wilayah ? 'selected' : '' }}
                                >
                                    {{ $kecamatan->nama_wilayah }}
                                </option>
                            @endforeach

                        </select>

                    </div>

                    {{-- STATUS --}}
                    <div class="form-group">

                        <label for="status">Status</label>

                        <select name="status"
                                id="status"
                                class="form-control">

                            <option value="">Semua Status</option>

                            <option value="APPROVED BY Pengawas"
                                {{ request('status') == 'APPROVED BY Pengawas' ? 'selected' : '' }}>
                                Approved
                            </option>

                            <option value="SUBMITTED BY Pencacah"
                                {{ request('status') == 'SUBMITTED BY Pencacah' ? 'selected' : '' }}>
                                Submitted
                            </option>

                            <option value="REJECTED BY Pengawas"
                                {{ request('status') == 'REJECTED BY Pengawas' ? 'selected' : '' }}>
                                Rejected
                            </option>

                        </select>

                    </div>

                    {{-- LOKASI --}}
                    <div class="form-group">

                        <label for="location">Lokasi</label>

                        <select name="location"
                                id="location"
                                class="form-control">

                            <option value="">Semua Data</option>

                            <option value="ada"
                                {{ request('location') == 'ada' ? 'selected' : '' }}>
                                Dengan Koordinat
                            </option>

                            <option value="tidak"
                                {{ request('location') == 'tidak' ? 'selected' : '' }}>
                                Tanpa Koordinat
                            </option>

                        </select>

                    </div>

                    {{-- NAMA BATCH --}}
                    <div class="form-group batch-filter-group">

                        <label for="batch_id">Dataset</label>

                        <select name="batch_id" id="batch_id">

                             @if(!$isAdmin)

                                <option value="all"
                                    {{ (string) $batchFilter === 'all' ? 'selected' : '' }}>
                                    Semua Dataset
                                </option>

                            @endif

                            @foreach($importBatches as $batch)
                                <option
                                    value="{{ $batch->id }}"
                                    {{ (string) $batchFilter === (string) $batch->id ? 'selected' : '' }}
                                >
                                    {{ $batch->batch_name ?: $batch->source_file ?: 'Dataset tanpa nama' }}
                                    — {{ $batch->admin_name }}
                                    ({{ $batch->is_active ? 'Aktif' : 'Arsip' }})
                                </option>
                            @endforeach

                        </select>

                    </div>

                    {{-- ADMIN PEMILIK --}}
                    @if($showAdminFilter)

                        <div class="form-group">

                            <label for="admin_pemilik">Admin Pemilik</label>

                            <select name="admin_pemilik"
                                    id="admin_pemilik"
                                    class="form-control">

                                <option value="">Semua Admin</option>

                                @foreach($adminFilterOptions as $admin)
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

                </div>

                {{-- TOMBOL FILTER --}}
                <div class="filter-actions">

                    <button type="submit" class="btn-primary">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        Cari Data
                    </button>

                    <a href="{{ route('tagging.index') }}" class="btn-reset">
                        <i class="fa-solid fa-rotate-left"></i>
                        Reset
                    </a>

                </div>

            </form>

        </section>

        {{-- DAFTAR DATA TAGGING --}}
        <section class="section">

            <div class="section-header list-heading">

                <div class="section-title-wrap">
                    <span class="section-accent"></span>

                    <div>
                        <h2 class="section-title">Daftar Data Tagging</h2>

                        <p class="section-subtitle">
                            Data tagging yang tersimpan dalam sistem
                        </p>
                    </div>
                </div>

                <span class="section-note">
                    <i class="fa-solid fa-layer-group"></i>
                    Total Data:
                    {{ number_format($taggings->total(), 0, ',', '.') }}
                </span>

            </div>

            <div class="table-card">

                {{-- TOMBOL EXPORT, IZIN AKSES, DAN TAMBAH --}}
                <div class="table-card-actions">

 {{-- TOMBOL BUAT BATCH MANUAL --}}
@if($isAdmin)
    <button type="button"
            class="btn-manual-batch"
            id="openManualBatchModal">
        <i class="fa-solid fa-folder-plus"></i>
        Buat Dataset
    </button>
@endif

 {{-- TOMBOL IZIN AKSES --}}
@if(
    $isAdmin &&
    $selectedBatch &&
    (int) $selectedBatch->user_id === (int) $accountUser->id &&
    $selectedBatch->is_active
)
    <a href="{{ route('tagging.permissions', $selectedBatch->id) }}"
       class="btn-akses">
        <i class="fa-solid fa-user-shield"></i>
        Izin Akses
    </a>
@endif

                {{-- TOMBOL EXPORT CSV --}}
@if($taggings->total() > 0)

    <button type="button"
            class="btn-export"
            id="exportCsvButton">

        <i class="fa-solid fa-file-csv"></i>
        Export CSV

    </button>

@endif

                    {{-- TOMBOL TAMBAH DATA --}}
                    @if(
                        $isAdmin &&
                        $selectedBatch &&
                        (int) $selectedBatch->user_id === (int) $accountUser->id &&
                        $selectedBatch->is_active
                    )
                        <a href="{{ route('tagging.create') }}" class="btn-add">
                            <i class="fa-solid fa-plus"></i>
                            Tambah Data
                        </a>
                    @endif

                </div>

                {{-- TABEL DATA --}}
                <div class="table-responsive">

                    <table>

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Assignment ID</th>
                                <th>Kode Wilayah</th>
                                <th>Nama Usaha</th>
                                <th>Nama KK</th>
                                <th>Status</th>
                                <th>Keluarga</th>
                                <th>Bangunan Usaha</th>
                                <th>Akurasi</th>
                                <th>Lokasi</th>

                                @if($isAdmin)
                                    <th>Aksi</th>
                                @endif
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($taggings as $index => $data)

                                <tr>

                                    <td class="number-cell">
                                        {{ $taggings->firstItem() + $index }}
                                    </td>

                                    <td>
                                        <span class="code-text">
                                            {{ $data->assignment_id ?? '-' }}
                                        </span>
                                    </td>

                                    <td>
                                        <span class="code-text">
                                            {{ $data->level_6_full_code ?? '-' }}
                                        </span>
                                    </td>

                                    <td>
                                        {{ $data->nama_usaha_bang ?? '-' }}
                                    </td>

                                    <td>
                                        {{ $data->nama_kk ?? '-' }}
                                    </td>

                                    <td>

                                        @if($data->assignment_status_alias === 'APPROVED BY Pengawas')

                                            <span class="status-badge status-approved">
                                                <i class="fa-solid fa-circle-check"></i>
                                                Approved
                                            </span>

                                        @elseif($data->assignment_status_alias === 'SUBMITTED BY Pencacah')

                                            <span class="status-badge status-submitted">
                                                <i class="fa-solid fa-clock"></i>
                                                Submitted
                                            </span>

                                        @elseif($data->assignment_status_alias === 'REJECTED BY Pengawas')

                                            <span class="status-badge status-rejected">
                                                <i class="fa-solid fa-circle-xmark"></i>
                                                Rejected
                                            </span>

                                        @else

                                            <span class="status-badge status-default">
                                                {{ $data->assignment_status_alias ?? '-' }}
                                            </span>

                                        @endif

                                    </td>

                                    <td>
                                        {{ $data->ada_keluarga_label ?? '-' }}
                                    </td>

                                    <td>
                                        {{ $data->ada_bang_usaha_label ?? '-' }}
                                    </td>

                                    <td>
                                        {{ $data->geotag_accuracy ?? '-' }}
                                    </td>

                                    <td>

                                        @if(
                                            $data->geotag_latitude !== null &&
                                            $data->geotag_longitude !== null
                                        )

                                            <span class="location-yes">
                                                <i class="fa-solid fa-location-dot"></i>
                                                Ada
                                            </span>

                                        @else

                                            <span class="location-no">
                                                <i class="fa-solid fa-triangle-exclamation"></i>
                                                Tidak ada
                                            </span>

                                        @endif

                                    </td>

                                    @if($isAdmin)

                                        @php
                                            $isOwner = $data->assigned_to !== null
                                                && (int) $data->assigned_to === (int) auth()->id();

                                            $isActiveBatch = $data->import_batch_id === null
                                                || $activeBatchIds->contains((int) $data->import_batch_id);

                                            $hasPermission = false;

                                            if (!$isOwner && $data->import_batch_id !== null) {
                                                $hasPermission = $importBatches->contains(function ($batch) use ($data, $accountUser) {
                                                    return (int) $batch->id === (int) $data->import_batch_id
                                                        && (int) $batch->user_id !== (int) $accountUser->id;
                                                });
                                            }

                                            $canManage = $isActiveBatch && ($isOwner || $hasPermission);
                                        @endphp

                                        <td>

                                            <div class="action-buttons">

                                                @if($canManage)

                                                    <a href="{{ route('tagging.edit', $data->id) }}"
                                                       class="action-edit"
                                                       title="Edit Data">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </a>

                                                    <form
                                                        action="{{ route('tagging.destroy', $data->id) }}"
                                                        method="POST"
                                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data tagging ini?')"
                                                    >
                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="submit"
                                                                class="action-delete"
                                                                title="Hapus Data">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>

                                                @endif

                                                @if(!$isActiveBatch)

                                                    <span title="Data arsip hanya dapat dilihat"
                                                          style="color: #9aa5b5; padding: 5px 8px;">
                                                        <i class="fa-solid fa-box-archive"></i>
                                                    </span>

                                                @elseif(!$canManage)

                                                    <span title="Tidak memiliki izin pengelolaan"
                                                          style="color: #9aa5b5; padding: 5px 8px;">
                                                        <i class="fa-solid fa-eye"></i>
                                                    </span>

                                                @endif

                                            </div>

                                        </td>

                                    @endif

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="{{ $isAdmin ? 11 : 10 }}">

                                        <div class="empty-data">

                                            <div class="empty-icon">
                                                <i class="fa-solid fa-folder-open"></i>
                                            </div>

                                            <h3>Data Tidak Ditemukan</h3>

                                         

                                        </div>

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                {{-- PAGINATION --}}
                @if($taggings->hasPages())

                    <div class="pagination-area">

                        <div class="pagination-info">
                            Menampilkan
                            <strong>{{ $taggings->firstItem() }}</strong>
                            sampai
                            <strong>{{ $taggings->lastItem() }}</strong>
                            dari
                            <strong>{{ $taggings->total() }}</strong>
                            data
                        </div>

                        <div class="pagination">

                            @if($taggings->onFirstPage())

                                <span class="disabled">
                                    <i class="fa-solid fa-angles-left"></i>
                                </span>

                            @else

                                <a href="{{ $taggings->url(1) }}"
                                   title="Halaman pertama">
                                    <i class="fa-solid fa-angles-left"></i>
                                </a>

                            @endif

                            @if($taggings->onFirstPage())

                                <span class="disabled">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </span>

                            @else

                                <a href="{{ $taggings->previousPageUrl() }}"
                                   title="Halaman sebelumnya">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </a>

                            @endif

                            @foreach(
                                $taggings->getUrlRange(
                                    max(1, $taggings->currentPage() - 2),
                                    min(
                                        $taggings->lastPage(),
                                        $taggings->currentPage() + 2
                                    )
                                ) as $page => $url
                            )

                                @if($page == $taggings->currentPage())

                                    <span class="active">{{ $page }}</span>

                                @else

                                    <a href="{{ $url }}">{{ $page }}</a>

                                @endif

                            @endforeach

                            @if($taggings->hasMorePages())

                                <a href="{{ $taggings->nextPageUrl() }}"
                                   title="Halaman berikutnya">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </a>

                            @else

                                <span class="disabled">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </span>

                            @endif

                            @if($taggings->currentPage() == $taggings->lastPage())

                                <span class="disabled">
                                    <i class="fa-solid fa-angles-right"></i>
                                </span>

                            @else

                                <a href="{{ $taggings->url($taggings->lastPage()) }}"
                                   title="Halaman terakhir">
                                    <i class="fa-solid fa-angles-right"></i>
                                </a>

                            @endif

                        </div>

                    </div>

                @endif

            </div>

        </section>

    </main>

    {{-- MODAL BUAT BATCH MANUAL --}}
    @if($isAdmin)
        <div class="manual-batch-modal"
             id="manualBatchModal"
             aria-hidden="true">

            <div class="manual-batch-dialog"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="manualBatchTitle">

                <div class="manual-batch-header">

                    <div class="manual-batch-heading">

                        <div class="manual-batch-icon">
                            <i class="fa-solid fa-folder-plus"></i>
                        </div>

                        <div>
                            <h3 id="manualBatchTitle">Buat Dataset</h3>

                            <p>Buat kumpulan data tagging baru tanpa mengimpor CSV</p>
                        </div>

                    </div>

                    <button type="button"
                            class="manual-batch-close"
                            id="closeManualBatchModal"
                            aria-label="Tutup modal">
                        <i class="fa-solid fa-xmark"></i>
                    </button>

                </div>

                <form action="{{ route('tagging.batches.manual') }}"
                      method="POST">

                    @csrf

                    <div class="manual-batch-form-group">

                        <label for="batch_name">Nama Dataset</label>

                        <input
                            type="text"
                            name="batch_name"
                            id="batch_name"
                            maxlength="255"
                            placeholder="Contoh: Pendataan Kecamatan Ilir Barat"
                            value="{{ old('batch_name') }}"
                            required
                        >

                        @error('batch_name')
                            <small style="display:block;color:#dc3545;margin-top:6px">
                                {{ $message }}
                            </small>
                        @enderror

                    </div>

                    <div class="manual-batch-info">
                        <i class="fa-solid fa-circle-info"></i>

                        <span>
                            Dataset akan menjadi dataset aktif baru, dataset aktif sebelumnya akan otomatis diarsipkan, data dalam dataset sebelumnya tetap tersimpan
                        </span>
                    </div>

                    <div class="manual-batch-actions">

                        <button type="button"
                                class="manual-batch-cancel"
                                id="cancelManualBatch">
                            Batal
                        </button>

                        <button type="submit"
                                class="manual-batch-submit">
                            <i class="fa-solid fa-folder-plus"></i>
                            Buat Dataset
                        </button>

                    </div>

                </form>

            </div>

        </div>
    @endif

    @include('layouts.footer')

{{-- TOM SELECT --}}
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const batchSelect = document.getElementById('batch_id');

        if (batchSelect && typeof TomSelect !== 'undefined') {

            if (!batchSelect.tomselect) {

                new TomSelect(batchSelect, {
                    create: false,
                    allowEmptyOption: true,
                    searchField: ['text'],
                    placeholder: 'Pilih dataset...',
                    maxOptions: null,

                    // Pindahkan dropdown langsung ke body.
                    dropdownParent: 'body',

                    render: {
                        no_results: function () {
                            return '<div class="no-results">Dataset tidak ditemukan</div>';
                        }
                    }
                });

            }

        }

    });
</script>
    {{-- MODAL BATCH MANUAL --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const modal = document.getElementById('manualBatchModal');
            const openButton = document.getElementById('openManualBatchModal');
            const closeButton = document.getElementById('closeManualBatchModal');
            const cancelButton = document.getElementById('cancelManualBatch');
            const nameInput = document.getElementById('batch_name');

            if (!modal) {
                return;
            }

            function openModal() {
                modal.classList.add('show');
                modal.setAttribute('aria-hidden', 'false');

                setTimeout(function () {
                    if (nameInput) {
                        nameInput.focus();
                    }
                }, 100);
            }

            function closeModal() {
                modal.classList.remove('show');
                modal.setAttribute('aria-hidden', 'true');
            }

            if (openButton) {
                openButton.addEventListener('click', openModal);
            }

            if (closeButton) {
                closeButton.addEventListener('click', closeModal);
            }

            if (cancelButton) {
                cancelButton.addEventListener('click', closeModal);
            }

            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && modal.classList.contains('show')) {
                    closeModal();
                }
            });

            // Buka kembali modal jika validasi nama batch gagal
            @if($errors->has('batch_name'))
                openModal();
            @endif

        });
    </script>

    {{-- EXPORT CSV MENGGUNAKAN POPUP BAWAAN BROWSER --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const exportButton = document.getElementById('exportCsvButton');

            if (!exportButton) {
                return;
            }

            // Nama file otomatis berdasarkan batch yang dipilih.
            const defaultFilename = @json($exportDefaultName);

            function sanitizeFilename(value) {

                let filename = (value || '').trim();

                // Hilangkan ekstensi .csv jika sudah ada.
                filename = filename.replace(/\.csv$/i, '').trim();

                // Ganti karakter yang tidak diperbolehkan pada nama file.
                filename = filename.replace(/[\\/:*?"<>|]/g, '_');

                // Hilangkan titik dan spasi di awal maupun akhir.
                filename = filename.replace(/^[\s.]+|[\s.]+$/g, '');

                return filename || 'data-tagging';
            }

            exportButton.addEventListener('click', async function () {

                const filename = sanitizeFilename(defaultFilename);
                const finalFilename = filename + '.csv';

                let fileHandle = null;

                /*
                 * Tampilkan popup Save As bawaan browser.
                 * Fitur ini didukung Chrome dan Edge pada HTTPS atau localhost.
                 */
                if (typeof window.showSaveFilePicker === 'function') {

                    try {

                        const pickerPromise = window.showSaveFilePicker({
                            suggestedName: finalFilename,

                            types: [
                                {
                                    description: 'File CSV',
                                    accept: {
                                        'text/csv': ['.csv']
                                    }
                                }
                            ]
                        });

                        fileHandle = await pickerPromise;

                    } catch (error) {

                        // Pengguna membatalkan popup penyimpanan.
                        if (error.name === 'AbortError') {
                            return;
                        }

                        console.error('Save File Picker error:', error);

                        // Jika fitur gagal, gunakan unduhan biasa.
                        fileHandle = null;
                    }

                }

                exportButton.disabled = true;

                const originalButtonContent = exportButton.innerHTML;

                exportButton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';

                try {

                    /*
                     * Ambil seluruh filter dari URL halaman saat ini.
                     * Parameter halaman pagination tidak perlu ikut diekspor.
                     */
                    const params = new URLSearchParams(window.location.search);

                    params.delete('page');

                    // Kirim nama file ke controller export.
                    params.set('filename', filename);

                    const exportUrl = new URL(
                        @json(route('tagging.export')),
                        window.location.origin
                    );

                    exportUrl.search = params.toString();

                    const response = await fetch(exportUrl.toString(), {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'text/csv'
                        }
                    });

                    if (!response.ok) {
                        throw new Error(
                            'Export gagal, status server: ' + response.status
                        );
                    }

                    const contentType = response.headers.get('content-type') || '';

                    if (!contentType.toLowerCase().includes('text/csv')) {
                        throw new Error(
                            'Server tidak mengirimkan file CSV'
                        );
                    }

                    const blob = await response.blob();

                    if (fileHandle) {

                        // Simpan file ke folder yang dipilih pengguna.
                        const writable = await fileHandle.createWritable();

                        await writable.write(blob);

                        await writable.close();

                    } else {

                        /*
                         * Fallback jika browser tidak mendukung
                         * popup pemilihan lokasi penyimpanan.
                         */
                        const objectUrl = URL.createObjectURL(blob);

                        const downloadLink = document.createElement('a');

                        downloadLink.href = objectUrl;
                        downloadLink.download = finalFilename;

                        document.body.appendChild(downloadLink);

                        downloadLink.click();

                        downloadLink.remove();

                        setTimeout(function () {
                            URL.revokeObjectURL(objectUrl);
                        }, 1000);

                    }

                } catch (error) {

                    console.error('Export CSV error:', error);

                    alert(
                        error.message ||
                        'Terjadi kesalahan saat mengekspor data CSV'
                    );

                } finally {

                    exportButton.disabled = false;
                    exportButton.innerHTML = originalButtonContent;

                }

            });

        });
    </script>

    {{-- DROPDOWN PROFIL --}}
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

                        profileToggle.setAttribute(
                            'aria-expanded',
                            'false'
                        );
                    }

                });

                document.addEventListener('keydown', function (event) {

                    if (event.key === 'Escape') {
                        userDropdown.classList.remove('show');

                        profileToggle.setAttribute(
                            'aria-expanded',
                            'false'
                        );
                    }

                });

            }

        });
    </script>

    {{-- AUTO HIDE NOTIFIKASI --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const notifications = document.querySelectorAll('.toast-alert');

            notifications.forEach(function (alert) {

                function closeNotification() {
                    if (alert.classList.contains('is-hiding')) {
                        return;
                    }

                    alert.classList.add('is-hiding');

                    setTimeout(function () {
                        alert.remove();
                    }, 400);
                }

                setTimeout(closeNotification, 3000);

                const closeButton = alert.querySelector('.alert-close');

                if (closeButton) {
                    closeButton.addEventListener('click', closeNotification);
                }

            });

        });
    </script>

</body>
</html>