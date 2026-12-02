<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Izin Akses Data Tagging | SISTEM PENGELOLAAN DATA TAGGING</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tagging/permissions.css') }}">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>

    @php
        $accountUser = auth()->user();

        $namaBatch = $batchDisplayName
            ?? ($batch->source_file ?: ($batch->batch_name ?: 'Dataset tanpa nama'));
    @endphp

    @include('layouts.sidebar')

    <main class="main-content">

        {{-- TOP BAR --}}
        <div class="top-bar">

            <div class="page-title"></div>

            <div class="header-right">

                <div class="update-info">
                    <span class="update-label">Terakhir diperbarui</span>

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
                            <span class="user-name">{{ $accountUser->name }}</span>
                            <span class="user-username">{{ $accountUser->username }}</span>
                            <span class="user-role">{{ ucfirst($accountUser->role) }}</span>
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

        {{-- NOTIFIKASI BERHASIL --}}
        @if (session('success'))
            <div class="alert alert-success toast-alert">
                <i class="fa-solid fa-circle-check"></i>

                <span>{{ session('success') }}</span>

                <button type="button"
                    class="alert-close"
                    aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

        {{-- NOTIFIKASI ERROR --}}
        @if (session('error'))
            <div class="alert alert-error toast-alert">
                <i class="fa-solid fa-circle-exclamation"></i>

                <span>{{ session('error') }}</span>

                <button type="button"
                    class="alert-close"
                    aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error toast-alert">
                <i class="fa-solid fa-circle-exclamation"></i>

                <div>
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>

                <button type="button"
                    class="alert-close"
                    aria-label="Tutup notifikasi">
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

                <h2>Izin Akses Data Tagging</h2>

                <p>
                    Kelola hak akses admin lain untuk melihat dan membantu
                    mengelola seluruh data tagging dalam dataset yang kamu miliki
                </p>

            </div>

        </section>

        {{-- PENGATURAN HAK AKSES --}}
        <section class="section">

            <div class="section-header">
                <div class="section-title-wrap">

                    <div class="section-accent"></div>

                    <div>
                        <h2 class="section-title">Pengaturan Hak Akses</h2>

                        <p class="section-subtitle">
                            Atur admin yang diperbolehkan mengelola data dalam dataset ini
                        </p>
                    </div>

                </div>
            </div>

            <div class="permission-container">

                {{-- INFORMASI BATCH --}}
                <div class="permission-header">

                    <div class="permission-icon">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>

                    <div>
                        <h3>Informasi Dataset</h3>

                        <p>
                            Dataset yang akan diberikan akses pengelolaannya
                        </p>
                    </div>

                </div>

                <div class="permission-info">

                    <div class="permission-info-item">
                        <span>Nama Dataset</span>
                        <strong>{{ $namaBatch }}</strong>
                    </div>

                    <div class="permission-info-item">
                        <span>Admin Pemilik Dataset</span>
                        <strong>
                            {{ $batch->owner->name ?? 'Admin tidak tersedia' }}
                        </strong>
                    </div>

                    <div class="permission-info-item">
                        <span>Total Data dalam Dataset</span>
                        <strong>
                            {{ number_format($batch->taggings_count ?? 0, 0, ',', '.') }} Data
                        </strong>
                    </div>

                    <div class="permission-info-item">
                        <span>Total Admin yang Diberi Izin</span>
                        <strong>{{ $permissions->count() }} Admin</strong>
                    </div>

                </div>

                {{-- FORM MEMBERIKAN IZIN --}}
                <div class="permission-section-title">
                    <h4>Berikan Izin kepada Admin Lain</h4>
                </div>

                @if ($admins->count() > 0)

                    <form action="{{ route('tagging.permissions.store', $batch->id) }}"
                        method="POST"
                        class="permission-form">

                        @csrf

                        <div class="permission-form-group">

                            <label for="permitted_user_id">
                                Pilih Admin
                            </label>

                            <select name="permitted_user_id"
                                id="permitted_user_id"
                                required>

                                <option value="">-- Pilih Admin --</option>

                                @foreach ($admins as $admin)

                                    @if (!$permissions->contains('permitted_user_id', $admin->id))

                                        <option value="{{ $admin->id }}"
                                            {{ old('permitted_user_id') == $admin->id ? 'selected' : '' }}>
                                            {{ $admin->name }} ({{ $admin->username }})
                                        </option>

                                    @endif

                                @endforeach

                            </select>

                        </div>

                        <button type="submit" class="permission-button">
                            <i class="fa-solid fa-user-plus"></i>
                            Berikan Izin
                        </button>

                    </form>

                    @if ($admins->every(fn ($admin) => $permissions->contains('permitted_user_id', $admin->id)))
                        <div class="permission-note">
                            <i class="fa-solid fa-circle-info"></i>

                            <span>
                                Semua admin lain sudah memiliki izin untuk dataset ini
                            </span>
                        </div>
                    @endif

                @else

                    <div class="permission-empty">
                        <i class="fa-solid fa-users"></i>

                        <span>
                            Belum ada admin lain yang dapat diberikan izin
                        </span>
                    </div>

                @endif

                {{-- DAFTAR ADMIN YANG DIBERI IZIN --}}
                <div class="permission-section-title">
                    <h4>Daftar Admin yang Memiliki Izin</h4>
                </div>

                <div class="permission-table-wrapper">

                    <table class="permission-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Admin</th>
                                <th>Username</th>
                                <th>Status Izin</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse ($permissions as $index => $permission)

                                <tr>

                                    <td>{{ $index + 1 }}</td>

                                    <td>
                                        <strong>
                                            {{ $permission->permittedUser->name ?? 'Admin tidak tersedia' }}
                                        </strong>
                                    </td>

                                    <td>
                                        {{ $permission->permittedUser->username ?? '-' }}
                                    </td>

                                    <td>
                                        <span class="permission-status">
                                            <i class="fa-solid fa-circle-check"></i>
                                            Memiliki Izin
                                        </span>
                                    </td>

                                    <td>

                                        <form action="{{ route(
                                            'tagging.permissions.destroy',
                                            [
                                                'batch' => $batch->id,
                                                'permission' => $permission->id
                                            ]
                                        ) }}"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin mencabut izin admin ini untuk seluruh dataset?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="permission-revoke">
                                                <i class="fa-solid fa-user-minus"></i>
                                                Cabut Izin
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="5">
                                        <div class="permission-empty">
                                            <i class="fa-solid fa-user-lock"></i>

                                            <span>
                                                Belum ada admin lain yang diberikan izin
                                            </span>
                                        </div>
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                {{-- CATATAN --}}
                <div class="permission-note">
                    <i class="fa-solid fa-circle-info"></i>

                    <span>
                        Izin yang diberikan berlaku untuk seluruh data tagging
                        dalam dataset ini, bukan hanya satu data, admin yang
                        diberikan izin dapat melihat, mengedit, dan menghapus
                        seluruh data dalam dataset selama dataset masih aktif,
                        setelah dataset diarsipkan, data hanya dapat dilihat dan
                        diekspor tanpa dapat diedit atau dihapus, kepemilikan
                        data tetap berada pada admin awal dan setiap perubahan
                        tetap mencatat akun admin yang benar-benar melakukan tindakan
                    </span>
                </div>

                {{-- TOMBOL KEMBALI --}}
                <div class="permission-actions">

                    <a href="{{ route('tagging.index') }}"
                        class="permission-button">

                        <i class="fa-solid fa-arrow-left"></i>
                        Kembali

                    </a>

                </div>

            </div>

        </section>

    </main>

    @include('layouts.footer')

    {{-- DROPDOWN PROFILE DAN NOTIFIKASI --}}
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

            // Tombol tutup notifikasi
            document.querySelectorAll('.alert-close').forEach(function (button) {
                button.addEventListener('click', function () {
                    const alert = button.closest('.toast-alert');

                    if (alert) {
                        alert.remove();
                    }
                });
            });

            // Notifikasi menghilang otomatis
            document.querySelectorAll('.toast-alert').forEach(function (alert) {
                setTimeout(function () {
                    alert.classList.add('hide');

                    setTimeout(function () {
                        alert.remove();
                    }, 400);

                }, 5000);
            });

        });
    </script>

</body>
</html>
