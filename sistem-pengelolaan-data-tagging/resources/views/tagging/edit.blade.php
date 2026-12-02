<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Data Tagging | SISTEM PENGELOLAAN DATA TAGGING</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tagging/edit.css') }}">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>

    @php
        $accountUser = auth()->user();
    @endphp

    {{-- SIDEBAR --}}
    @include('layouts.sidebar')

    <main class="main-content">

        {{-- TOP BAR --}}
        <div class="top-bar">

            <div class="page-title"></div>

            <div class="header-right">

                {{-- WAKTU PEMBARUAN DATA --}}
                <div class="update-info">
                    <span class="update-label">Terakhir diperbarui</span>

                    <span class="update-date">
                       @if($recordLastUpdated)
                            @php
                                \Carbon\Carbon::setLocale('id');
                            @endphp

                            {{ \Carbon\Carbon::parse($recordLastUpdated)
                                ->setTimezone('Asia/Jakarta')
                                ->translatedFormat('d F Y, H.i') }} WIB
                        @else
                            Belum tersedia
                        @endif
                    </span>
                </div>

                {{-- USER PROFILE --}}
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

        {{-- WELCOME CARD --}}
        <section class="welcome-card">
            <div class="welcome-content">

                <span class="welcome-label">
                    SISTEM PENGELOLAAN DATA TAGGING
                </span>

                <h2>Edit Data Tagging</h2>

                <p>
                    Perbarui informasi data tagging untuk menjaga
                    keakuratan dan kelengkapan data
                </p>

            </div>
        </section>

        {{-- FORM SECTION --}}
        <section class="section">

            <div class="section-header">
                <div class="section-title-wrap">

                    <div class="section-accent"></div>

                    <div>
                        <h2 class="section-title">Form Edit Data</h2>

                        <p class="section-subtitle">
                            Periksa dan sesuaikan informasi data tagging di bawah ini
                        </p>
                    </div>

                </div>
            </div>

            {{-- FORM CONTAINER --}}
            <div class="create-form-container">

                <div class="create-form-header">

                    <div class="create-form-title">

                        <div class="create-form-title-icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>

                        <div>
                            <h3>Informasi Data Tagging</h3>

                            <p>
                                Perubahan informasi akan disimpan ke dalam sistem
                            </p>
                        </div>

                    </div>

                    <div class="required-info">
                        <span class="required">*</span> Wajib diisi
                    </div>

                </div>

             

                {{-- FORM EDIT --}}
<form action="{{ route('tagging.update', $tagging->id) }}"
    method="POST"
    id="editTaggingForm"
    data-check-url="{{ route('tagging.checkAssignmentId') }}"
    data-tagging-id="{{ $tagging->id }}"
    novalidate>

    @csrf
    @method('PUT')

                    {{-- 01. INFORMASI PENUGASAN --}}
                    <div class="data-section">

                        <div class="form-section-heading">

                            <span class="form-section-number">01</span>

                            <div>
                                <h4>Informasi Penugasan</h4>
                        
                            </div>

                        </div>

                        <div class="create-form-grid">

                            <div class="create-form-group">
                                <label for="assignment_id">
                                    Assignment ID <span class="required">*</span>
                                </label>

                                <input type="text"
                                    id="assignment_id"
                                    name="assignment_id"
                                    value="{{ old('assignment_id', $tagging->assignment_id) }}"
                                    placeholder="Masukkan Assignment ID"
                                    required>

                                @error('assignment_id')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="create-form-group">
                                <label for="assignment_status_alias">
                                    Status Penugasan <span class="required">*</span>
                                </label>

                                <select id="assignment_status_alias"
                                    name="assignment_status_alias"
                                    required>

                                    <option value="" disabled
                                        {{ old('assignment_status_alias', $tagging->assignment_status_alias) ? '' : 'selected' }}>
                                        -- Pilih Status --
                                    </option>

                                    <option value="APPROVED BY Pengawas"
                                        {{ old('assignment_status_alias', $tagging->assignment_status_alias) == 'APPROVED BY Pengawas' ? 'selected' : '' }}>
                                        APPROVED BY Pengawas
                                    </option>

                                    <option value="SUBMITTED BY Pencacah"
                                        {{ old('assignment_status_alias', $tagging->assignment_status_alias) == 'SUBMITTED BY Pencacah' ? 'selected' : '' }}>
                                        SUBMITTED BY Pencacah
                                    </option>

                                    <option value="REJECTED BY Pengawas"
                                        {{ old('assignment_status_alias', $tagging->assignment_status_alias) == 'REJECTED BY Pengawas' ? 'selected' : '' }}>
                                        REJECTED BY Pengawas
                                    </option>

                                    {{-- Mempertahankan status lama di luar pilihan --}}
                                    @if (
                                        $tagging->assignment_status_alias &&
                                        !in_array($tagging->assignment_status_alias, [
                                            'APPROVED BY Pengawas',
                                            'SUBMITTED BY Pencacah',
                                            'REJECTED BY Pengawas'
                                        ])
                                    )
                                        <option value="{{ $tagging->assignment_status_alias }}"
                                            {{ old('assignment_status_alias', $tagging->assignment_status_alias) == $tagging->assignment_status_alias ? 'selected' : '' }}>
                                            {{ $tagging->assignment_status_alias }}
                                        </option>
                                    @endif

                                </select>

                                @error('assignment_status_alias')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="create-form-group full-width">
                                <label for="level_6_full_code">
                                    Level 6 Full Code <span class="required">*</span>
                                </label>

                                <input type="text"
                                    id="level_6_full_code"
                                    name="level_6_full_code"
                                    value="{{ old('level_6_full_code', $tagging->level_6_full_code) }}"
                                    placeholder="Masukkan kode wilayah"
                                    required>

                                @error('level_6_full_code')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                        </div>
                    </div>

                    {{-- 02. INFORMASI USAHA DAN KELUARGA --}}
                    <div class="data-section">

                        <div class="form-section-heading">

                            <span class="form-section-number">02</span>

                            <div>
                                <h4>Informasi Usaha dan Keluarga</h4>
                            
                            </div>

                        </div>

                        <div class="create-form-grid">

                            <div class="create-form-group">
                                <label for="nama_usaha_bang">
                                    Nama Usaha / Bangunan <span class="required">*</span>
                                </label>

                                <input type="text"
                                    id="nama_usaha_bang"
                                    name="nama_usaha_bang"
                                    value="{{ old('nama_usaha_bang', $tagging->nama_usaha_bang) }}"
                                    placeholder="Masukkan nama usaha"
                                    required>

                                @error('nama_usaha_bang')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="create-form-group">
                                <label for="nama_kk">
                                    Nama Kepala Keluarga <span class="required">*</span>
                                </label>

                                <input type="text"
                                    id="nama_kk"
                                    name="nama_kk"
                                    value="{{ old('nama_kk', $tagging->nama_kk) }}"
                                    placeholder="Masukkan nama kepala keluarga"
                                    required>

                                @error('nama_kk')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="create-form-group">
                                <label for="ada_keluarga_label">
                                    Ada Keluarga <span class="required">*</span>
                                </label>

                                <input type="text"
                                    id="ada_keluarga_label"
                                    name="ada_keluarga_label"
                                    value="{{ old('ada_keluarga_label', $tagging->ada_keluarga_label) }}"
                                    placeholder="Masukkan informasi keluarga"
                                    required>

                                @error('ada_keluarga_label')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="create-form-group">
                                <label for="ada_bang_usaha_label">
                                    Ada Bangunan Usaha <span class="required">*</span>
                                </label>

                                <input type="text"
                                    id="ada_bang_usaha_label"
                                    name="ada_bang_usaha_label"
                                    value="{{ old('ada_bang_usaha_label', $tagging->ada_bang_usaha_label) }}"
                                    placeholder="Masukkan informasi bangunan usaha"
                                    required>

                                @error('ada_bang_usaha_label')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                        </div>
                    </div>

                    {{-- 03. INFORMASI GEOTAGGING --}}
                    <div class="data-section">

                        <div class="form-section-heading">

                            <span class="form-section-number">03</span>

                            <div>
                                <h4>Informasi Geotagging</h4>
                             
                            </div>

                        </div>

                        <div class="create-form-grid">

                            <div class="create-form-group">
                                <label for="geotag_accuracy">
                                    Geotag Accuracy <span class="required">*</span>
                                </label>

                                <input type="number"
                                    step="any"
                                    min="0"
                                    id="geotag_accuracy"
                                    name="geotag_accuracy"
                                    value="{{ old('geotag_accuracy', $tagging->geotag_accuracy) }}"
                                    placeholder="Masukkan akurasi lokasi"
                                    required>

                                <span class="input-help">
                                    Tingkat akurasi koordinat lokasi
                                </span>

                                @error('geotag_accuracy')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="create-form-group">
                                <label for="geotag_latitude">
                                    Latitude <span class="required">*</span>
                                </label>

                                <input type="number"
                                    step="any"
                                    min="-90"
                                    max="90"
                                    id="geotag_latitude"
                                    name="geotag_latitude"
                                    value="{{ old('geotag_latitude', $tagging->geotag_latitude) }}"
                                    placeholder="Contoh: -3.00937952"
                                    required>

                                @error('geotag_latitude')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="create-form-group">
                                <label for="geotag_longitude">
                                    Longitude <span class="required">*</span>
                                </label>

                                <input type="number"
                                    step="any"
                                    min="-180"
                                    max="180"
                                    id="geotag_longitude"
                                    name="geotag_longitude"
                                    value="{{ old('geotag_longitude', $tagging->geotag_longitude) }}"
                                    placeholder="Contoh: 104.78702540"
                                    required>

                                @error('geotag_longitude')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                        </div>

                        <div class="form-status-note">
                            <i class="fas fa-info-circle"></i>

                            <span>
                                Pastikan koordinat latitude dan longitude sudah benar
                                agar lokasi data tagging dapat ditampilkan secara tepat
                                pada peta
                            </span>
                        </div>

                    </div>

                    {{-- TOMBOL FORM --}}
                    <div class="create-buttons">

                        <a href="{{ route('tagging.index') }}"
                            class="create-button create-back">

                            <i class="fas fa-arrow-left"></i>
                            Kembali
                        </a>

                        <button type="submit"
                            class="create-button create-save"
                            id="submitButton">

                            <i class="fas fa-save"></i>
                            <span>Perbarui Data</span>
                        </button>

                    </div>

                </form>
            </div>
        </section>

    </main>

    {{-- FOOTER --}}
    @include('layouts.footer')

    {{-- JAVASCRIPT --}}
<script>

document.addEventListener('DOMContentLoaded', function () {

    /* =====================================
       DROPDOWN PROFILE
    ===================================== */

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


    /* =====================================
       VALIDASI FORM EDIT
    ===================================== */

    const form = document.getElementById('editTaggingForm');
    const submitButton = document.getElementById('submitButton');
    const assignmentField = document.getElementById('assignment_id');

    if (!form || !submitButton || !assignmentField) {
        return;
    }

    const requiredFields = form.querySelectorAll(
        'input[required], select[required], textarea[required]'
    );

    const originalButtonHTML = submitButton.innerHTML;

    let isSubmitting = false;


    /* =====================================
       FUNGSI MENAMPILKAN ERROR
    ===================================== */

    function showError(field, message) {

        field.classList.add('is-invalid');

        const fieldGroup = field.closest('.create-form-group');

        let error = fieldGroup.querySelector('.client-field-error');

        if (!error) {
            error = document.createElement('span');
            error.className = 'client-field-error';

            field.insertAdjacentElement('afterend', error);
        }

        error.textContent = message;
    }


    /* =====================================
       FUNGSI MENGHAPUS ERROR
    ===================================== */

    function clearError(field) {

        const error = field.closest('.create-form-group')
            .querySelector('.client-field-error');

        if (error) {
            error.remove();
        }

        if (field.checkValidity()) {
            field.classList.remove('is-invalid');
        }
    }


    /* =====================================
       SCROLL KE KOLOM ERROR
    ===================================== */

    function focusError(field) {

        field.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

        setTimeout(function () {
            field.focus({
                preventScroll: true
            });
        }, 400);
    }


    /* =====================================
       ERROR VALIDASI DARI LARAVEL
    ===================================== */

    const serverErrors = form.querySelectorAll('.field-error');

    serverErrors.forEach(function (errorElement) {

        const fieldGroup = errorElement.closest('.create-form-group');

        if (!fieldGroup) return;

        const field = fieldGroup.querySelector(
            'input, select, textarea'
        );

        if (field) {
            field.classList.add('is-invalid');
        }
    });

    if (serverErrors.length > 0) {

        const fieldGroup = serverErrors[0].closest('.create-form-group');

        if (fieldGroup) {

            const field = fieldGroup.querySelector(
                'input, select, textarea'
            );

            if (field) {
                focusError(field);
            }
        }
    }


    /* =====================================
       HAPUS ERROR SAAT INPUT BERUBAH
    ===================================== */

    requiredFields.forEach(function (field) {

        field.addEventListener('input', function () {
            clearError(field);
        });

        field.addEventListener('change', function () {
            clearError(field);
        });

    });


    /* =====================================
       CEK ASSIGNMENT ID KE DATABASE
       TANPA REFRESH HALAMAN
    ===================================== */

    async function checkAssignmentId() {

        const response = await fetch(form.dataset.checkUrl, {

            method: 'POST',

            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': form.querySelector(
                    'input[name="_token"]'
                ).value
            },

            body: JSON.stringify({

                assignment_id: assignmentField.value.trim(),

                tagging_id: form.dataset.taggingId

            })

        });

        if (!response.ok) {
            throw new Error('Gagal memeriksa Assignment ID');
        }

        return await response.json();
    }


    /* =====================================
       VALIDASI SAAT FORM DIKIRIM
    ===================================== */

    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        if (isSubmitting) {
            return;
        }

        let firstInvalid = null;


        /* VALIDASI KOLOM WAJIB */

        requiredFields.forEach(function (field) {

            if (!field.checkValidity()) {

                showError(field, 'Kolom ini wajib diisi');

                if (!firstInvalid) {
                    firstInvalid = field;
                }

            } else {

                clearError(field);

            }

        });


        // Jika ada kolom wajib yang kosong
        if (firstInvalid) {

            focusError(firstInvalid);

            return;
        }


        /* CEK ASSIGNMENT ID */

        submitButton.disabled = true;

        submitButton.innerHTML = `
            <i class="fas fa-spinner fa-spin"></i>
            <span>Memeriksa data...</span>
        `;

        try {

            const result = await checkAssignmentId();

            // Jika Assignment ID sudah digunakan
            if (result.exists) {

                showError(
                    assignmentField,
                    result.message || 'Assignment ID sudah digunakan'
                );

                submitButton.disabled = false;
                submitButton.innerHTML = originalButtonHTML;

                focusError(assignmentField);

                return;
            }


            /* =====================================
               JIKA SEMUA VALID
            ===================================== */

            isSubmitting = true;

            submitButton.innerHTML = `
                <i class="fas fa-spinner fa-spin"></i>
                <span>Menyimpan...</span>
            `;

            // Kirim form secara normal setelah pengecekan berhasil.
            // Tidak memicu submit listener lagi.
            HTMLFormElement.prototype.submit.call(form);

        } catch (error) {

            console.error(error);

            showError(
                assignmentField,
                'Gagal memeriksa Assignment ID, silakan coba lagi'
            );

            submitButton.disabled = false;
            submitButton.innerHTML = originalButtonHTML;

            focusError(assignmentField);

        }

    });

});

</script>

</body>
</html>
