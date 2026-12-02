<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityLogController extends Controller
{
    /**
     * Menampilkan riwayat aktivitas.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->role === 'admin';

        /*
        |--------------------------------------------------------------------------
        | Batch yang Boleh Diakses
        |--------------------------------------------------------------------------
        */

        $accessibleBatchIds = [];

        if ($isAdmin) {
            $accessibleBatchIds = DB::table('import_batches')
                ->leftJoin(
                    'import_batch_permissions',
                    'import_batch_permissions.import_batch_id',
                    '=',
                    'import_batches.id'
                )
                ->where(function ($q) use ($user) {
                    $q->where('import_batches.user_id', $user->id)
                        ->orWhere(
                            'import_batch_permissions.permitted_user_id',
                            $user->id
                        );
                })
                ->distinct()
                ->pluck('import_batches.id')
                ->map(fn ($id) => (int) $id)
                ->toArray();
        }

        /*
        |--------------------------------------------------------------------------
        | Daftar Batch untuk Filter
        |--------------------------------------------------------------------------
        */

        $importBatchesQuery = DB::table('import_batches')
            ->leftJoin(
                'users as batch_owners',
                'import_batches.user_id',
                '=',
                'batch_owners.id'
            )
            ->select(
                'import_batches.id',
                'import_batches.batch_name',
                'import_batches.source_file',
                'batch_owners.name as owner_name'
            );

        if ($isAdmin) {
            if (!empty($accessibleBatchIds)) {
                $importBatchesQuery->whereIn(
                    'import_batches.id',
                    $accessibleBatchIds
                );
            } else {
                $importBatchesQuery->whereRaw('1 = 0');
            }
        }

        $importBatches = $importBatchesQuery
            ->orderByDesc('import_batches.id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Informasi Batch Aktif
        |--------------------------------------------------------------------------
        */

        if ($isAdmin) {
            $activeImport = DB::table('import_batches')
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->latest('id')
                ->first();

            $activeFile = $activeImport
                ? ($activeImport->batch_name
                    ?: $activeImport->source_file
                    ?: 'Batch tanpa nama')
                : null;

        } else {
            $jumlahBatchAktif = DB::table('import_batches')
                ->where('is_active', true)
                ->count();

            $activeFile = $jumlahBatchAktif > 0
                ? $jumlahBatchAktif . ' dataset aktif'
                : null;
        }

        /*
        |--------------------------------------------------------------------------
        | Query Utama Riwayat Aktivitas
        |--------------------------------------------------------------------------
        */

        $query = DB::table('activity_logs')
            ->leftJoin(
                'users',
                'activity_logs.actor_id',
                '=',
                'users.id'
            )
            ->leftJoin(
                'import_batches as activity_batches',
                'activity_logs.import_batch_id',
                '=',
                'activity_batches.id'
            )
            ->select(
                'activity_logs.*',
                'users.name as actor_name',
                'users.username as actor_username',
                'activity_batches.batch_name as batch_name',
                'activity_batches.source_file as batch_source_file'
            );

        /*
        |--------------------------------------------------------------------------
        | Hak Akses Riwayat Aktivitas
        |--------------------------------------------------------------------------
        */

        if ($user->role === 'operator') {

            // Operator dapat melihat seluruh aktivitas tagging.
            $query->where(
                'activity_logs.subject_type',
                'tagging'
            );

        } else {

            $query->where(function ($q) use (
                $user,
                $accessibleBatchIds
            ) {

                /*
                 * Aktivitas tagging yang datanya masih tersedia.
                 */
                $q->where(function ($taggingQuery) use ($user) {

                    $taggingQuery
                        ->where(
                            'activity_logs.subject_type',
                            'tagging'
                        )
                        ->whereIn(
                            'activity_logs.subject_id',
                            function ($subquery) use ($user) {

                                $subquery->select('taggings.id')
                                    ->from('taggings')
                                    ->where(function ($ownership) use ($user) {

                                        $ownership->where(
                                            'taggings.assigned_to',
                                            $user->id
                                        );

                                        // Hak akses dari pemilik dataset
                                        $ownership->orWhereExists(
                                            function ($permission) use ($user) {

                                                $permission
                                                    ->select(DB::raw(1))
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
                                            }
                                        );
                                    });
                            }
                        );
                });

                /*
                 * Aktivitas penghapusan.
                 * Tetap mendukung log lama yang menyimpan ID batch
                 * di dalam kolom changes.
                 */
                $q->orWhere(function ($deletedQuery) use (
                    $user,
                    $accessibleBatchIds
                ) {

                    $deletedQuery
                        ->where(
                            'activity_logs.subject_type',
                            'tagging'
                        )
                        ->where(
                            'activity_logs.activity',
                            'deleted'
                        )
                        ->where(function ($accessQuery) use (
                            $user,
                            $accessibleBatchIds
                        ) {

                            $accessQuery->where(
                                'activity_logs.actor_id',
                                $user->id
                            );

                            if (!empty($accessibleBatchIds)) {

                                $accessQuery->orWhereIn(
                                    'activity_logs.import_batch_id',
                                    $accessibleBatchIds
                                );

                                $accessQuery->orWhereIn(
                                    DB::raw(
                                        "CAST(JSON_UNQUOTE(JSON_EXTRACT(activity_logs.changes, '$.import_batch_id')) AS UNSIGNED)"
                                    ),
                                    $accessibleBatchIds
                                );
                            }
                        });
                });

                /*
                 * Aktivitas import hanya dapat dilihat oleh admin
                 * yang melakukan import.
                 */
                $q->orWhere(function ($importQuery) use ($user) {

                    $importQuery
                        ->where(
                            'activity_logs.subject_type',
                            'tagging'
                        )
                        ->whereNull(
                            'activity_logs.subject_id'
                        )
                        ->where(
                            'activity_logs.activity',
                            'import'
                        )
                        ->where(
                            'activity_logs.actor_id',
                            $user->id
                        );
                });

                /*
                 * Aktivitas pembuatan dataset.
                 * Admin dapat melihat dataset miliknya sendiri
                 * dan dataset lain yang diberikan izin akses.
                 */
                $q->orWhere(function ($datasetQuery) use (
                    $user,
                    $accessibleBatchIds
                ) {
                    $datasetQuery
                        ->where(
                            'activity_logs.subject_type',
                            'tagging'
                        )
                        ->whereNull(
                            'activity_logs.subject_id'
                        )
                        ->where(
                            'activity_logs.activity',
                            'created_dataset'
                        )
                        ->where(function ($accessQuery) use (
                            $user,
                            $accessibleBatchIds
                        ) {
                            $accessQuery->where(
                                'activity_logs.actor_id',
                                $user->id
                            );

                            if (!empty($accessibleBatchIds)) {
                                $accessQuery->orWhereIn(
                                    'activity_logs.import_batch_id',
                                    $accessibleBatchIds
                                );
                            }
                        });
                });

                // Admin tetap dapat melihat aktivitas akun pengguna.
                $q->orWhere(
                    'activity_logs.subject_type',
                    'user'
                );
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Filter Batch
        |--------------------------------------------------------------------------
        */

        $batchFilter = $request->input('batch_id');

        if (
            $batchFilter !== null
            && $batchFilter !== ''
            && is_numeric($batchFilter)
            && $importBatches->contains(
                fn ($batch) => (int) $batch->id === (int) $batchFilter
            )
        ) {
            $batchFilter = (int) $batchFilter;

            $query->where(
                'activity_logs.import_batch_id',
                $batchFilter
            );

        } else {
            $batchFilter = null;
        }

        /*
        |--------------------------------------------------------------------------
        | Filter Kategori
        |--------------------------------------------------------------------------
        */

        if ($request->filled('category')) {

            if ($request->category === 'tagging') {

                $query->where(
                    'activity_logs.subject_type',
                    'tagging'
                );

            } elseif ($request->category === 'user' && $isAdmin) {

                $query->where(
                    'activity_logs.subject_type',
                    'user'
                );

            } elseif ($request->category === 'location') {

                $query->where(
                    'activity_logs.subject_type',
                    'tagging'
                )->where(function ($q) {

                    $q->where(
                        'activity_logs.description',
                        'like',
                        '%lokasi%'
                    )
                    ->orWhere(
                        'activity_logs.description',
                        'like',
                        '%koordinat%'
                    )
                    ->orWhere(
                        'activity_logs.changes',
                        'like',
                        '%geotag_latitude%'
                    )
                    ->orWhere(
                        'activity_logs.changes',
                        'like',
                        '%geotag_longitude%'
                    );
                });
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Filter Jenis Aktivitas
        |--------------------------------------------------------------------------
        */

        if ($request->filled('activity')) {
            $query->where(
                'activity_logs.activity',
                $request->activity
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Pencarian
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where(
                    'activity_logs.description',
                    'like',
                    '%' . $search . '%'
                )
                ->orWhere(
                    'activity_logs.subject_id',
                    'like',
                    '%' . $search . '%'
                )
                ->orWhere(
                    'users.name',
                    'like',
                    '%' . $search . '%'
                )
                ->orWhere(
                    'users.username',
                    'like',
                    '%' . $search . '%'
                )
                ->orWhere(
                    'activity_batches.batch_name',
                    'like',
                    '%' . $search . '%'
                )
                ->orWhere(
                    'activity_batches.source_file',
                    'like',
                    '%' . $search . '%'
                );
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Pengurutan
        |--------------------------------------------------------------------------
        */

        $sort = $request->get('sort', 'desc');

        if (!in_array($sort, ['asc', 'desc'], true)) {
            $sort = 'desc';
        }

        /*
        |--------------------------------------------------------------------------
        | Pagination
        |--------------------------------------------------------------------------
        */

        $activityLogs = $query
            ->orderBy('activity_logs.created_at', $sort)
            ->orderBy('activity_logs.id', $sort)
            ->paginate(15)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Tampilan
        |--------------------------------------------------------------------------
        */

        $adminPemilik = DB::table('users')
            ->where('role', 'admin')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('activity-logs.index', compact(
            'activityLogs',
            'activeFile',
            'isAdmin',
            'importBatches',
            'batchFilter',
            'adminPemilik'
        ));
    }
}
