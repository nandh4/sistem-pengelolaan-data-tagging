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

        // Mengambil nama file CSV yang sedang aktif.
        $activeImport = DB::table('active_imports')
            ->latest('id')
            ->first();

        $activeFile = $activeImport
            ? $activeImport->source_file
            : null;

        // Query utama riwayat aktivitas.
        $query = DB::table('activity_logs')
            ->leftJoin(
                'users',
                'activity_logs.actor_id',
                '=',
                'users.id'
            )
            ->select(
                'activity_logs.*',
                'users.name as actor_name',
                'users.username as actor_username'
            );

        // OPERATOR tidak boleh melihat aktivitas pengguna.
        if (!$isAdmin) {
            $query->where(
                'activity_logs.subject_type',
                'tagging'
            );
        }

        // Aktivitas pengguna bersifat global.
        // Aktivitas tagging mengikuti file CSV aktif.
        $query->where(function ($q) use ($activeFile) {

            $q->where(
                'activity_logs.subject_type',
                'user'
            );

            $q->orWhere(function ($taggingQuery) use ($activeFile) {

                $taggingQuery->where(
                    'activity_logs.subject_type',
                    'tagging'
                );

                if ($activeFile) {
                    $taggingQuery->whereRaw(
                        "JSON_UNQUOTE(
                            JSON_EXTRACT(
                                activity_logs.changes,
                                '$.source_file'
                            )
                        ) = ?",
                        [$activeFile]
                    );
                } else {
                    // Belum ada CSV aktif.
                    $taggingQuery->whereRaw('1 = 0');
                }
            });
        });

        // Filter kategori.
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

        // Filter jenis aktivitas.
        if ($request->filled('activity')) {
            $query->where(
                'activity_logs.activity',
                $request->activity
            );
        }

        // Pencarian.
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
                );
            });
        }

        // Pengurutan.
        $sort = $request->get('sort', 'desc');

        if (!in_array($sort, ['asc', 'desc'], true)) {
            $sort = 'desc';
        }

        $activityLogs = $query
            ->orderBy('activity_logs.created_at', $sort)
            ->orderBy('activity_logs.id', $sort)
            ->paginate(15)
            ->withQueryString();

        return view('activity-logs.index', compact(
            'activityLogs',
            'activeFile',
            'isAdmin'
        ));
    }
}
