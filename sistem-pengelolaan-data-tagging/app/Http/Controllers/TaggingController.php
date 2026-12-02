<?php

namespace App\Http\Controllers;

use App\Models\Tagging;
use App\Models\Wilayah;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TaggingController extends Controller
{
    /**
     * Mencatat aktivitas pada tabel lama
     */
    private function recordActivity($tagging, $activity, $description)
    {
        DB::table('tagging_activities')->insert([
            'tagging_id' => $tagging->id,
            'assignment_id' => $tagging->assignment_id,
            'activity' => $activity,
            'description' => $description,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Mencatat aktivitas ke riwayat gabungan sistem
     */
    private function recordUnifiedActivity($tagging, $activity, $description, $changes = null)
    {
        $batch = null;

        if (!empty($tagging->import_batch_id)) {
            $batch = DB::table('import_batches')
                ->where('id', $tagging->import_batch_id)
                ->first();
        }

        $namaBatch = $batch->batch_name
            ?? $tagging->source_file
            ?? 'Dataset tanpa nama';

        $sumberFile = $tagging->source_file;

        $metadata = [
            'batch_name' => $namaBatch,
            'source_file' => $sumberFile,
            'import_batch_id' => $tagging->import_batch_id,
        ];

        $changes = array_merge($metadata, $changes ?? []);

        $deskripsiAktivitas = $description . '. Dataset: ' . $namaBatch;

        if (!empty($sumberFile)) {
            $deskripsiAktivitas .= '. File sumber: ' . $sumberFile;
        }

        DB::table('activity_logs')->insert([
            'actor_id' => auth()->id(),
            'subject_type' => 'tagging',
            'subject_id' => $tagging->id,
            'import_batch_id' => $tagging->import_batch_id,
            'activity' => $activity,
            'description' => $deskripsiAktivitas,
            'changes' => json_encode($changes, JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Memeriksa hak pengelolaan data tagging
     */
    private function canManageTagging(Tagging $tagging): bool
    {
        $user = auth()->user();

        if (!$user || $user->role !== 'admin') {
            return false;
        }

        if ($tagging->import_batch_id === null) {
            return $tagging->assigned_to !== null
                && (int) $tagging->assigned_to === (int) $user->id;
        }

        $batch = DB::table('import_batches')
            ->where('id', $tagging->import_batch_id)
            ->first();

        if (!$batch || !$batch->is_active) {
            return false;
        }

        if ((int) $batch->user_id === (int) $user->id) {
            return true;
        }

        return DB::table('import_batch_permissions')
            ->where('import_batch_id', $batch->id)
            ->where('owner_id', $batch->user_id)
            ->where('permitted_user_id', $user->id)
            ->exists();
    }

    /**
     * Mengatur data tagging yang boleh dilihat pengguna
     */
    private function visibleTaggingsQuery()
    {
        $user = auth()->user();

        if ($user->role === 'operator') {
            return Tagging::query();
        }

        return Tagging::query()
            ->where(function ($query) use ($user) {
                $query->where('assigned_to', $user->id)
                    ->orWhereExists(function ($subquery) use ($user) {
                        $subquery->select(DB::raw(1))
                            ->from('import_batches')
                            ->join(
                                'import_batch_permissions',
                                'import_batch_permissions.import_batch_id',
                                '=',
                                'import_batches.id'
                            )
                            ->whereColumn(
                                'import_batches.id',
                                'taggings.import_batch_id'
                            )
                            ->whereColumn(
                                'import_batch_permissions.owner_id',
                                'import_batches.user_id'
                            )
                            ->where(
                                'import_batch_permissions.permitted_user_id',
                                $user->id
                            );
                    });
            });
    }

    /**
     * Mengambil daftar batch yang boleh dipilih pengguna
     */
    private function availableImportBatches()
    {
        $user = auth()->user();

        $query = DB::table('import_batches')
            ->join('users', 'users.id', '=', 'import_batches.user_id')
            ->select(
                'import_batches.*',
                'users.name as admin_name'
            );

        if ($user->role !== 'operator') {
            $query->where(function ($q) use ($user) {
                $q->where('import_batches.user_id', $user->id)
                    ->orWhereExists(function ($subquery) use ($user) {
                        $subquery->select(DB::raw(1))
                            ->from('import_batch_permissions')
                            ->whereColumn(
                                'import_batch_permissions.import_batch_id',
                                'import_batches.id'
                            )
                            ->whereColumn(
                                'import_batch_permissions.owner_id',
                                'import_batches.user_id'
                            )
                            ->where(
                                'import_batch_permissions.permitted_user_id',
                                $user->id
                            );
                    });
            });
        }

        return $query
            ->orderByDesc('import_batches.created_at')
            ->get();
    }

    /**
     * Menentukan batch yang sedang dipilih
     */
    private function resolveBatchFilter(Request $request, $importBatches)
    {
        $user = auth()->user();

        if ($user->role === 'operator') {
            $defaultBatch = 'all';
        } else {
            $batchAktif = $importBatches->first(function ($batch) use ($user) {
                return (int) $batch->user_id === (int) $user->id
                    && (bool) $batch->is_active;
            });

            $defaultBatch = $batchAktif
                ? (string) $batchAktif->id
                : null;
        }

        if (!$request->filled('batch_id')) {
            return $defaultBatch;
        }

        $selected = (string) $request->batch_id;

        if ($selected === 'all') {
            abort_unless($user->role === 'operator', 403);

            return 'all';
        }

        if (
            ctype_digit($selected)
            && $importBatches->contains(function ($batch) use ($selected) {
                return (int) $batch->id === (int) $selected;
            })
        ) {
            return $selected;
        }

        abort(403, 'Kamu tidak memiliki akses ke batch tersebut');
    }

    /**
     * Menerapkan filter batch pada query
     */
    private function applyBatchFilter($query, $batchFilter)
    {
        if ($batchFilter === 'all' || $batchFilter === null) {
            return $query;
        }

        return $query->where('import_batch_id', $batchFilter);
    }

    /**
     * Menerapkan filter lainnya
     */
    private function applyOtherFilters($query, Request $request)
    {
        if ($request->filled('admin_pemilik')) {
            if ($request->admin_pemilik === 'unassigned') {
                $query->whereNull('assigned_to');
            } elseif (is_numeric($request->admin_pemilik)) {
                $query->where('assigned_to', $request->admin_pemilik);
            }
        }

        if ($request->filled('kecamatan')) {
            $query->where(
                'level_6_full_code',
                'like',
                $request->kecamatan . '%'
            );
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('assignment_id', 'like', '%' . $search . '%')
                    ->orWhere('level_6_full_code', 'like', '%' . $search . '%')
                    ->orWhere('nama_usaha_bang', 'like', '%' . $search . '%')
                    ->orWhere('nama_kk', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where(
                'assignment_status_alias',
                $request->status
            );
        }

        if ($request->location === 'ada') {
            $query->whereNotNull('geotag_latitude')
                ->whereNotNull('geotag_longitude');
        } elseif ($request->location === 'tidak') {
            $query->where(function ($q) {
                $q->whereNull('geotag_latitude')
                    ->orWhereNull('geotag_longitude');
            });
        }

        return $query;
    }

    /**
     * Menampilkan seluruh data tagging
     */
 
/**
 * Menampilkan seluruh data tagging
 */
public function index(Request $request)
{
    $importBatches = $this->availableImportBatches();

    $batchFilter = $this->resolveBatchFilter(
        $request,
        $importBatches
    );

    $query = $this->visibleTaggingsQuery();

    $this->applyBatchFilter($query, $batchFilter);

    $adminPemilik = User::where('role', 'admin')
        ->orderBy('name')
        ->get();

    $visibleTaggingIds = (clone $query)
        ->select('taggings.id');

    $visibleBatchIds = $importBatches
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->toArray();

    if ($batchFilter !== null && $batchFilter !== 'all') {
        $visibleBatchIds = [(int) $batchFilter];
    }

    // =====================================================
    // AKTIVITAS TERAKHIR DIPERBARUI
    // =====================================================

    $lastUpdatedQuery = DB::table('activity_logs')
        ->where('subject_type', 'tagging')
        ->where(function ($q) use (
            $visibleTaggingIds,
            $visibleBatchIds
        ) {

            // Aktivitas tambah dan edit data tagging
            $q->whereIn('subject_id', $visibleTaggingIds);

            // Aktivitas hapus data tagging
            if (!empty($visibleBatchIds)) {
                $q->orWhere(function ($deletedQuery) use ($visibleBatchIds) {
                    $deletedQuery
                        ->where('activity', 'deleted')
                        ->whereIn(
                            DB::raw(
                                "CAST(JSON_UNQUOTE(JSON_EXTRACT(changes, '$.import_batch_id')) AS UNSIGNED)"
                            ),
                            $visibleBatchIds
                        );
                });

                // Aktivitas pembuatan dataset manual
                $q->orWhere(function ($datasetQuery) use ($visibleBatchIds) {
                    $datasetQuery
                        ->where('activity', 'created_dataset')
                        ->whereIn(
                            'import_batch_id',
                            $visibleBatchIds
                        );
                });
            }

            // Aktivitas hapus yang dilakukan pengguna saat ini
            $q->orWhere(function ($deletedQuery) {
                $deletedQuery
                    ->where('activity', 'deleted')
                    ->where('actor_id', auth()->id());
            });
        });

    $lastUpdated = $lastUpdatedQuery
        ->latest('created_at')
        ->value('created_at');

    // =====================================================
    // FILTER DATA TAGGING
    // =====================================================

    $this->applyOtherFilters($query, $request);

    $taggings = $query
        ->with('assignedAdmin')
        ->orderBy('created_at', 'asc')
        ->paginate(20)
        ->withQueryString();

    $kecamatans = Wilayah::where('tingkat', 'kecamatan')
        ->orderBy('nama_wilayah')
        ->get();

    return view('tagging.index', compact(
        'taggings',
        'kecamatans',
        'lastUpdated',
        'adminPemilik',
        'importBatches',
        'batchFilter'
    ));
}


    /**
     * Mengekspor data tagging ke file CSV
     */
 /**
 * Mengekspor data tagging ke file CSV
 */
public function export(Request $request)
{
    $validated = $request->validate([
        'filename' => [
            'nullable',
            'string',
            'max:180',
            'regex:/^[\pL\pN _().-]+$/u',
        ],
    ], [
        'filename.max' => 'Nama file maksimal 180 karakter',
        'filename.regex' => 'Nama file hanya boleh berisi huruf, angka, spasi, titik, kurung, tanda hubung, dan garis bawah',
    ]);

    $importBatches = $this->availableImportBatches();

    $batchFilter = $this->resolveBatchFilter(
        $request,
        $importBatches
    );

    $selectedBatch = null;

    if ($batchFilter !== null && $batchFilter !== 'all') {
        $selectedBatch = $importBatches->first(function ($batch) use ($batchFilter) {
            return (int) $batch->id === (int) $batchFilter;
        });
    }

    if ($selectedBatch) {
        $defaultFilename = $selectedBatch->source_file
            ?: $selectedBatch->batch_name
            ?: 'data-tagging';
    } else {
        $defaultFilename = 'data-tagging';
    }

    $filename = trim($validated['filename'] ?? '');

    if ($filename === '') {
        $filename = $defaultFilename;
    }

    $filename = preg_replace('/\.csv$/i', '', $filename);
    $filename = trim($filename, " .-_");

    if ($filename === '') {
        $filename = 'data-tagging';
    }

    $downloadFilename = $filename . '.csv';

    // Query berdasarkan hak akses pengguna
    $query = $this->visibleTaggingsQuery();

    // Terapkan filter dataset
    $this->applyBatchFilter($query, $batchFilter);

    // Terapkan seluruh filter lainnya
    $this->applyOtherFilters($query, $request);

    /*
    |--------------------------------------------------------------------------
    | CEK KETERSEDIAAN DATA
    |--------------------------------------------------------------------------
    */

    if (!$query->exists()) {
        return redirect()
            ->route('tagging.index', $request->except('page', 'filename'))
            ->with(
                'error',
                'Export CSV tidak dapat dilakukan karena tidak ada data tagging yang tersedia'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | HEADER CSV
    |--------------------------------------------------------------------------
    */

    $header = [
        'assignment_id',
        'assignment_status_alias',
        'level_6_full_code',
        'nama_usaha_bang',
        'nama_kk',
        'ada_keluarga_label',
        'ada_bang_usaha_label',
        'geotag_accuracy',
        'geotag_latitude',
        'geotag_longitude',
    ];

    /*
    |--------------------------------------------------------------------------
    | PROSES EXPORT CSV
    |--------------------------------------------------------------------------
    */

    return response()->streamDownload(function () use ($query, $header) {
        $handle = fopen('php://output', 'w');

        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, $header);

        $taggings = $query
            ->orderBy('created_at', 'asc')
            ->cursor();

        foreach ($taggings as $data) {
            fputcsv($handle, [
                $data->assignment_id,
                $data->assignment_status_alias,
                $data->level_6_full_code,
                $data->nama_usaha_bang,
                $data->nama_kk,
                $data->ada_keluarga_label,
                $data->ada_bang_usaha_label,
                $data->geotag_accuracy,
                $data->geotag_latitude,
                $data->geotag_longitude,
            ]);
        }

        fclose($handle);
    }, $downloadFilename, [
        'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
}

    /**
     * Membuat batch manual tanpa import CSV
     */
 
/**
 * Membuat batch manual tanpa import CSV
 */
public function storeManualBatch(Request $request)
{
    abort_unless(auth()->user()->role === 'admin', 403);

    $validated = $request->validate([
        'batch_name' => 'required|string|max:255',
    ], [
        'batch_name.required' => 'Nama dataset wajib diisi',
        'batch_name.max' => 'Nama dataset maksimal 255 karakter',
    ]);

    $adminId = auth()->id();
    $namaBatch = trim($validated['batch_name']);

    $batchId = DB::transaction(function () use (
        $namaBatch,
        $adminId
    ) {
        // Menonaktifkan dataset aktif sebelumnya milik admin
        DB::table('import_batches')
            ->where('user_id', $adminId)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);

        // Membuat dataset baru
        $batchId = DB::table('import_batches')->insertGetId([
            'user_id' => $adminId,
            'batch_name' => $namaBatch,
            'source_file' => null,
            'total_rows' => 0,
            'imported_rows' => 0,
            'skipped_rows' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Mencatat aktivitas pembuatan dataset
        $now = now();

        DB::table('activity_logs')->insert([
            'actor_id' => $adminId,
            'subject_type' => 'tagging',
            'subject_id' => null,
            'import_batch_id' => $batchId,
            'activity' => 'created_dataset',
            'description' => 'Dataset baru dibuat: ' . $namaBatch,
            'changes' => json_encode([
                'batch_name' => $namaBatch,
                'source_file' => null,
                'import_batch_id' => $batchId,
                'total_rows' => 0,
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $batchId;
    });

    return redirect()
        ->route('tagging.index', ['batch_id' => $batchId])
        ->with(
            'success',
            'Dataset berhasil dibuat dan siap digunakan'
        );
}


    /**
     * Menampilkan form tambah data
     */
    public function create()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $activeBatch = DB::table('import_batches')
            ->where('user_id', auth()->id())
            ->where('is_active', true)
            ->latest('created_at')
            ->first();

        if (!$activeBatch) {
            return redirect()
                ->route('tagging.index')
                ->with(
                    'error',
                    'Buat dataset baru atau impor CSV terlebih dahulu sebelum menambahkan data'
                );
        }

        return view('tagging.create', compact('activeBatch'));
    }

    /**
     * Mengecek apakah Assignment ID sudah digunakan
     * tanpa harus me-refresh halaman
     */
    public function checkAssignmentId(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $request->validate([
            'assignment_id' => 'required|string|max:255',
            'tagging_id' => 'nullable|integer',
        ]);

        $assignmentId = $request->assignment_id;

        if ($request->filled('tagging_id')) {
            $tagging = Tagging::findOrFail($request->tagging_id);

            abort_unless(
                $this->canManageTagging($tagging),
                403,
                'Kamu tidak memiliki izin mengakses data ini'
            );

            $query = Tagging::where('assignment_id', $assignmentId)
                ->where('assigned_to', $tagging->assigned_to)
                ->where('id', '!=', $tagging->id);

            if ($tagging->import_batch_id === null) {
                $query->whereNull('import_batch_id');
            } else {
                $query->where(
                    'import_batch_id',
                    $tagging->import_batch_id
                );
            }
        } else {
            $activeBatch = DB::table('import_batches')
                ->where('user_id', auth()->id())
                ->where('is_active', true)
                ->latest('created_at')
                ->first();

            abort_unless($activeBatch, 403);

            $query = Tagging::where('assignment_id', $assignmentId)
                ->where('import_batch_id', $activeBatch->id);
        }

        $exists = $query->exists();

        return response()->json([
            'exists' => $exists,
            'message' => $exists
                ? 'Assignment ID sudah digunakan'
                : null,
        ]);
    }

    /**
     * Menambahkan data baru ke batch aktif milik admin
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $adminId = auth()->id();

        $activeBatch = DB::table('import_batches')
            ->where('user_id', $adminId)
            ->where('is_active', true)
            ->latest('created_at')
            ->first();

        if (!$activeBatch) {
            return redirect()
                ->route('tagging.index')
                ->with(
                    'error',
                    'Buat dataset baru atau impor CSV terlebih dahulu sebelum menambahkan data'
                );
        }

        $validated = $request->validate([
            'assignment_id' => [
                'required',
                'string',
                'max:255',
                Rule::unique('taggings', 'assignment_id')
                    ->where(function ($query) use ($activeBatch) {
                        $query->where(
                            'import_batch_id',
                            $activeBatch->id
                        );
                    }),
            ],
            'assignment_status_alias' => 'required|string|max:255',
            'level_6_full_code' => 'required|string|max:255',
            'nama_usaha_bang' => 'required|string|max:255',
            'nama_kk' => 'required|string|max:255',
            'ada_keluarga_label' => 'required|string|max:255',
            'ada_bang_usaha_label' => 'required|string|max:255',
            'geotag_accuracy' => 'required|numeric',
            'geotag_latitude' => 'required|numeric',
            'geotag_longitude' => 'required|numeric',
        ], [
            'assignment_id.unique' => 'Assignment ID sudah digunakan',
        ]);

        $validated['source_file'] = $activeBatch->source_file;
        $validated['assigned_to'] = $activeBatch->user_id;
        $validated['created_by'] = $adminId;
        $validated['updated_by'] = null;
        $validated['import_batch_id'] = $activeBatch->id;

        DB::transaction(function () use (
            $validated,
            $activeBatch
        ) {
            $tagging = Tagging::create($validated);

            DB::table('import_batches')
                ->where('id', $activeBatch->id)
                ->increment('total_rows');

            $namaBatch = $activeBatch->batch_name
                ?: $activeBatch->source_file
                ?: 'Batch tanpa nama';

            $this->recordActivity(
                $tagging,
                'created',
                'Data tagging ditambahkan ke dataset: ' . $namaBatch
            );

            $this->recordUnifiedActivity(
                $tagging,
                'created',
                'Data tagging baru ditambahkan ke dataset: ' . $namaBatch,
                [
                    'batch_name' => $namaBatch,
                    'source_file' => $activeBatch->source_file,
                    'import_batch_id' => $activeBatch->id,
                    'new' => $validated,
                ]
            );
        });

        return redirect()
            ->route('tagging.index', [
                'batch_id' => $activeBatch->id,
            ])
            ->with(
                'success',
                'Data tagging berhasil ditambahkan'
            );
    }

    /**
     * Menampilkan form edit data
     */
    public function edit($id)
    {
        $tagging = Tagging::findOrFail($id);

        abort_unless(
            $this->canManageTagging($tagging),
            403,
            'Kamu tidak memiliki izin untuk mengedit data tagging ini'
        );

        $recordLastUpdated = DB::table('tagging_activities')
            ->where('tagging_id', $tagging->id)
            ->latest('created_at')
            ->value('created_at');

        return view('tagging.edit', compact(
            'tagging',
            'recordLastUpdated'
        ));
    }

    /**
     * Memperbarui data tagging
     */
    public function update(Request $request, $id)
    {
        $tagging = Tagging::findOrFail($id);

        abort_unless(
            $this->canManageTagging($tagging),
            403,
            'Kamu tidak memiliki izin untuk mengedit data tagging ini'
        );

        $latitudeLama = $tagging->geotag_latitude;
        $longitudeLama = $tagging->geotag_longitude;

        $dataLama = $tagging->only([
            'assignment_id',
            'assignment_status_alias',
            'level_6_full_code',
            'nama_usaha_bang',
            'nama_kk',
            'ada_keluarga_label',
            'ada_bang_usaha_label',
            'geotag_accuracy',
            'geotag_latitude',
            'geotag_longitude',
        ]);

        $sumberFile = $tagging->source_file
            ?: 'Sumber data tidak tercatat';

        $validated = $request->validate([
            'assignment_id' => [
                'required',
                'string',
                'max:255',
                Rule::unique('taggings', 'assignment_id')
                    ->ignore($tagging->id)
                    ->where(function ($query) use ($tagging) {
                        $query->where('assigned_to', $tagging->assigned_to);

                        if ($tagging->import_batch_id === null) {
                            $query->whereNull('import_batch_id');
                        } else {
                            $query->where(
                                'import_batch_id',
                                $tagging->import_batch_id
                            );
                        }
                    }),
            ],
            'assignment_status_alias' => 'required|string|max:255',
            'level_6_full_code' => 'required|string|max:255',
            'nama_usaha_bang' => 'required|string|max:255',
            'nama_kk' => 'required|string|max:255',
            'ada_keluarga_label' => 'required|string|max:255',
            'ada_bang_usaha_label' => 'required|string|max:255',
            'geotag_accuracy' => 'required|numeric',
            'geotag_latitude' => 'required|numeric',
            'geotag_longitude' => 'required|numeric',
        ], [
            'assignment_id.unique' => 'Assignment ID sudah digunakan',
        ]);

        $koordinatBerubah =
            (float) $latitudeLama !== (float) $validated['geotag_latitude']
            ||
            (float) $longitudeLama !== (float) $validated['geotag_longitude'];

        $tagging->update(array_merge($validated, [
            'updated_by' => auth()->id(),
        ]));

        $changes = [];

        foreach ($validated as $field => $newValue) {
            $oldValue = $dataLama[$field] ?? null;

            if ((string) $oldValue !== (string) $newValue) {
                $changes[$field] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        if (!empty($changes)) {
            if ($koordinatBerubah) {
                $description =
                    'Koordinat lokasi tagging diperbarui ' .
                    'Koordinat sebelumnya: Latitude ' . $latitudeLama .
                    ', Longitude ' . $longitudeLama .
                    '. Koordinat terbaru: Latitude ' . $tagging->geotag_latitude .
                    ', Longitude ' . $tagging->geotag_longitude;
            } else {
                $description = 'Data tagging diperbarui';
            }

            $this->recordUnifiedActivity(
                $tagging,
                'updated',
                $description,
                [
                    'source_file' => $sumberFile,
                    'fields' => $changes,
                ]
            );
        }

        if ($koordinatBerubah) {
            $namaPengguna = auth()->user()->name ?? 'Pengguna';

            $description =
                'Koordinat lokasi tagging diperbarui oleh ' . $namaPengguna .
                '. Koordinat sebelumnya: Latitude ' . $latitudeLama .
                ', Longitude ' . $longitudeLama .
                '. Koordinat terbaru: Latitude ' . $tagging->geotag_latitude .
                ', Longitude ' . $tagging->geotag_longitude;
        } else {
            $description = 'Data tagging diperbarui';
        }

        $this->recordActivity(
            $tagging,
            'updated',
            $description
        );

        return redirect()
            ->route('tagging.index')
            ->with('success', 'Data tagging berhasil diperbarui');
    }

    /**
     * Menghapus data tagging
     */
    public function destroy($id)
    {
        $tagging = Tagging::findOrFail($id);

        abort_unless(
            $this->canManageTagging($tagging),
            403,
            'Kamu tidak memiliki izin untuk menghapus data tagging ini'
        );

        $sumberFile = $tagging->source_file
            ?: 'Sumber data tidak tercatat';

        $dataLama = $tagging->only([
            'assignment_id',
            'assignment_status_alias',
            'level_6_full_code',
            'nama_usaha_bang',
            'nama_kk',
            'ada_keluarga_label',
            'ada_bang_usaha_label',
            'geotag_accuracy',
            'geotag_latitude',
            'geotag_longitude',
        ]);

        $this->recordActivity(
            $tagging,
            'deleted',
            'Data tagging dihapus'
        );

        $this->recordUnifiedActivity(
            $tagging,
            'deleted',
            'Data tagging dihapus',
            [
                'source_file' => $sumberFile,
                'import_batch_id' => $tagging->import_batch_id,
                'assigned_to' => $tagging->assigned_to,
                'old' => $dataLama,
            ]
        );

        $tagging->delete();

        return redirect()
            ->route('tagging.index')
            ->with('success', 'Data tagging berhasil dihapus');
    }

    /**
     * Menampilkan data tagging pada peta
     */
 /**
 * Menampilkan data tagging pada peta
 */
public function map(Request $request)
{
    $accountUser = auth()->user();

    // Mengambil dataset yang boleh diakses pengguna
    $importBatches = $this->availableImportBatches();

    // Menentukan dataset yang dipilih
    $batchFilter = $this->resolveBatchFilter(
        $request,
        $importBatches
    );

    // Query awal berdasarkan hak akses pengguna
    $query = $this->visibleTaggingsQuery();

    $this->applyBatchFilter($query, $batchFilter);

    /*
    |--------------------------------------------------------------------------
    | FILTER ADMIN PEMILIK
    |--------------------------------------------------------------------------
    */

    $showAdminFilter = false;

    if ($accountUser->role === 'operator') {

        // Operator dapat memilih semua admin
        $showAdminFilter = true;

        $adminFilterOptions = User::where('role', 'admin')
            ->orderBy('name')
            ->get(['id', 'name']);

    } else {

        // Admin hanya dapat memilih dirinya sendiri
        // dan pemilik dataset yang memberikan izin akses
        $ownerIds = collect([$accountUser->id])
            ->merge($importBatches->pluck('user_id'))
            ->unique()
            ->values();

        $adminFilterOptions = User::where('role', 'admin')
            ->whereIn('id', $ownerIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        // Filter hanya muncul jika ada admin lain
        // yang datanya dapat diakses
        $showAdminFilter = $adminFilterOptions->count() > 1;
    }

    /*
    |--------------------------------------------------------------------------
    | MENERAPKAN FILTER ADMIN PEMILIK
    |--------------------------------------------------------------------------
    */

    if ($request->filled('admin_pemilik')) {

        $selectedAdmin = $request->admin_pemilik;

        // Pastikan ID admin valid
        abort_unless(
            ctype_digit((string) $selectedAdmin)
            && $adminFilterOptions->contains(function ($admin) use ($selectedAdmin) {
                return (int) $admin->id === (int) $selectedAdmin;
            }),
            403,
            'Kamu tidak memiliki izin mengakses data admin tersebut'
        );

        // Filter berdasarkan pemilik dataset,
        // bukan berdasarkan admin yang menginput data
        $query->where(function ($q) use ($selectedAdmin) {

            // Data yang memiliki dataset
            $q->whereIn(
                'import_batch_id',
                DB::table('import_batches')
                    ->select('id')
                    ->where('user_id', $selectedAdmin)
            )

            // Data lama yang belum memiliki import_batch_id
            ->orWhere(function ($legacyQuery) use ($selectedAdmin) {

                $legacyQuery
                    ->whereNull('import_batch_id')
                    ->where('assigned_to', $selectedAdmin);

            });

        });
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER KECAMATAN DAN PENCARIAN
    |--------------------------------------------------------------------------
    */

    // Hilangkan admin_pemilik dari request sementara
    // agar tidak diterapkan kembali sebagai assigned_to
    $otherFiltersRequest = $request->duplicate();

    $otherFiltersRequest->query->remove('admin_pemilik');

    $this->applyOtherFilters($query, $otherFiltersRequest);

    /*
    |--------------------------------------------------------------------------
    | HANYA DATA YANG MEMILIKI KOORDINAT
    |--------------------------------------------------------------------------
    */

    $query->whereNotNull('geotag_latitude')
        ->whereNotNull('geotag_longitude');

    /*
    |--------------------------------------------------------------------------
    | AMBIL DATA TAGGING
    |--------------------------------------------------------------------------
    */

    $taggings = $query
        ->with('assignedAdmin')
        ->get();

    /*
    |--------------------------------------------------------------------------
    | DAFTAR KECAMATAN
    |--------------------------------------------------------------------------
    */

    $kecamatans = Wilayah::where('tingkat', 'kecamatan')
        ->orderBy('nama_wilayah')
        ->get();

    return view('tagging.map', compact(
        'taggings',
        'kecamatans',
        'importBatches',
        'batchFilter',
        'showAdminFilter',
        'adminFilterOptions'
    ));
}
}
