<?php

namespace App\Http\Controllers;

use App\Models\Tagging;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // =====================================================
        // QUERY DATA TAGGING BERDASARKAN HAK AKSES
        // DAN BATCH YANG SEDANG AKTIF
        // =====================================================

        $user = auth()->user();

        $taggingQuery = Tagging::query();

        // Hanya mengambil data dari batch aktif.
        $taggingQuery->whereIn('import_batch_id', function ($query) {
            $query->select('id')
                ->from('import_batches')
                ->where('is_active', true);
        });

        // Operator dapat melihat seluruh batch aktif.
        if ($user->role !== 'operator') {

            // Admin hanya melihat data miliknya sendiri
            // dan data admin lain yang memberikan izin.
            $taggingQuery->where(function ($query) use ($user) {

                $query->where('assigned_to', $user->id)

                    ->orWhereHas('permissions', function ($permission) use ($user) {

                        $permission->where(
                            'permitted_user_id',
                            $user->id
                        );

                    });

            });
        }

        // =====================================================
        // STATISTIK UTAMA
        // =====================================================

        $totalData = (clone $taggingQuery)->count();

        $totalUser = User::count();

        $withLocation = (clone $taggingQuery)
            ->whereNotNull('geotag_latitude')
            ->whereNotNull('geotag_longitude')
            ->count();

        $withoutLocation = $totalData - $withLocation;

        $approved = (clone $taggingQuery)
            ->where(
                'assignment_status_alias',
                'APPROVED BY Pengawas'
            )
            ->count();

        $submitted = (clone $taggingQuery)
            ->where(
                'assignment_status_alias',
                'SUBMITTED BY Pencacah'
            )
            ->count();

        $rejected = (clone $taggingQuery)
            ->where(
                'assignment_status_alias',
                'REJECTED BY Pengawas'
            )
            ->count();

        // =====================================================
        // PERSENTASE
        // =====================================================

        $locationPercent = $totalData > 0
            ? round(($withLocation / $totalData) * 100, 1)
            : 0;

        $approvedPercent = $totalData > 0
            ? round(($approved / $totalData) * 100, 1)
            : 0;

        $submittedPercent = $totalData > 0
            ? round(($submitted / $totalData) * 100, 1)
            : 0;

        $rejectedPercent = $totalData > 0
            ? round(($rejected / $totalData) * 100, 1)
            : 0;

        // =====================================================
        // DATA PER KECAMATAN
        // =====================================================

        $kecamatans = Wilayah::where(
            'tingkat',
            'kecamatan'
        )
            ->orderBy('nama_wilayah')
            ->get();

        $dataPerKecamatan = [];

        foreach ($kecamatans as $kecamatan) {

            $jumlah = (clone $taggingQuery)
                ->where(
                    'level_6_full_code',
                    'like',
                    $kecamatan->kode_wilayah . '%'
                )
                ->count();

            $dataPerKecamatan[] = [
                'kode' => $kecamatan->kode_wilayah,
                'nama' => $kecamatan->nama_wilayah,
                'jumlah' => $jumlah,
            ];
        }

        // =====================================================
        // URUTKAN DATA KECAMATAN
        // =====================================================

        usort(
            $dataPerKecamatan,
            function ($a, $b) {
                return $b['jumlah'] <=> $a['jumlah'];
            }
        );

        // =====================================================
        // DATA UNTUK MINI MAP
        // =====================================================

        $mapData = (clone $taggingQuery)
            ->whereNotNull('geotag_latitude')
            ->whereNotNull('geotag_longitude')
            ->get([
                'id',
                'assignment_id',
                'assignment_status_alias',
                'level_6_full_code',
                'nama_usaha_bang',
                'nama_kk',
                'geotag_accuracy',
                'geotag_latitude',
                'geotag_longitude',
            ]);

        // =====================================================
        // DATA TERAKHIR DIPERBARUI
        // =====================================================

        // Aktivitas tambah, edit, atau hapus data tagging.
        $lastUpdatedTagging = DB::table('tagging_activities')
            ->max('created_at');

        // Aktivitas pengelolaan akun pengguna.
        $lastUpdatedUser = DB::table('user_activities')
            ->max('created_at');

        // Aktivitas pemberian dan pencabutan izin.
        $lastUpdatedPermission = DB::table('activity_logs')
            ->where('subject_type', 'tagging')
            ->whereIn('activity', [
                'permission_granted',
                'permission_revoked',
            ])
            ->max('created_at');

        // Aktivitas pembuatan dataset manual.
        $datasetActivityQuery = DB::table('activity_logs')
            ->where('subject_type', 'tagging')
            ->where('activity', 'created_dataset');

        // Operator dapat melihat aktivitas seluruh dataset.
        // Admin hanya melihat dataset miliknya atau yang
        // dibagikan kepadanya.
        if ($user->role !== 'operator') {
            $datasetActivityQuery->where(function ($query) use ($user) {

                $query->where(
                    'actor_id',
                    $user->id
                )

                ->orWhereIn('import_batch_id', function ($permissionQuery) use ($user) {
                    $permissionQuery->select('import_batch_id')
                        ->from('import_batch_permissions')
                        ->where('permitted_user_id', $user->id);
                });

            });
        }

        $lastUpdatedDataset = $datasetActivityQuery
            ->max('created_at');

        // Mengambil waktu aktivitas terbaru.
        $lastUpdated = collect([
            $lastUpdatedTagging,
            $lastUpdatedUser,
            $lastUpdatedPermission,
            $lastUpdatedDataset,
        ])->filter()->max();

        // =====================================================
        // KIRIM DATA KE DASHBOARD
        // =====================================================

        return view('dashboard', compact(
            'totalData',
            'totalUser',
            'withLocation',
            'withoutLocation',
            'approved',
            'submitted',
            'rejected',
            'locationPercent',
            'approvedPercent',
            'submittedPercent',
            'rejectedPercent',
            'dataPerKecamatan',
            'mapData',
            'lastUpdated'
        ));
    }
}
