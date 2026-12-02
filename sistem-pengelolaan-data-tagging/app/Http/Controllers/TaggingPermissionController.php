<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Models\ImportBatchPermission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaggingPermissionController extends Controller
{
    private function getBatchDisplayName(ImportBatch $batch): string
    {
        return $batch->source_file
            ?: $batch->batch_name
            ?: 'Dataset tanpa nama';
    }

    private function checkOwner(ImportBatch $batch): void
    {
        abort_unless(
            (int) $batch->user_id === (int) auth()->id(),
            403,
            'Hanya admin pemilik dataset yang dapat mengatur izin'
        );

        abort_unless(
            $batch->is_active,
            403,
            'Izin akses hanya dapat diatur pada dataset yang masih aktif'
        );
    }

    public function index($batchId)
    {
        $batch = ImportBatch::with('owner')
            ->withCount('taggings')
            ->findOrFail($batchId);

        $this->checkOwner($batch);

        $batchDisplayName = $this->getBatchDisplayName($batch);

        $admins = User::where('role', 'admin')
            ->where('id', '!=', auth()->id())
            ->orderBy('name')
            ->get();

        $permissions = ImportBatchPermission::with('permittedUser')
            ->where('import_batch_id', $batch->id)
            ->where('owner_id', auth()->id())
            ->orderBy('created_at')
            ->get();

        $lastUpdated = DB::table('activity_logs')
            ->where('subject_type', 'import_batch')
            ->where('subject_id', $batch->id)
            ->whereIn('activity', [
                'permission_granted',
                'permission_revoked',
            ])
            ->latest('created_at')
            ->value('created_at');

        return view('tagging.permissions', compact(
            'batch',
            'batchDisplayName',
            'admins',
            'permissions',
            'lastUpdated'
        ));
    }

    public function store(Request $request, $batchId)
    {
        $batch = ImportBatch::findOrFail($batchId);

        $this->checkOwner($batch);

        $batchDisplayName = $this->getBatchDisplayName($batch);

        $validated = $request->validate([
            'permitted_user_id' => [
                'required',
                'integer',
                'exists:users,id',
                'different:' . auth()->id(),
            ],
        ]);

        $adminTujuan = User::where(
            'id',
            $validated['permitted_user_id']
        )
            ->where('role', 'admin')
            ->first();

        if (!$adminTujuan) {
            return back()->withErrors([
                'permitted_user_id' => 'Pilih admin lain yang valid',
            ]);
        }

        $sudahDiberiIzin = ImportBatchPermission::where(
            'import_batch_id',
            $batch->id
        )
            ->where('permitted_user_id', $adminTujuan->id)
            ->exists();

        if ($sudahDiberiIzin) {
            return back()->withErrors([
                'permitted_user_id' =>
                    'Admin tersebut sudah memiliki izin untuk dataset ini',
            ]);
        }

        DB::transaction(function () use (
            $batch,
            $adminTujuan,
            $batchDisplayName
        ) {
            ImportBatchPermission::create([
                'import_batch_id' => $batch->id,
                'owner_id' => auth()->id(),
                'permitted_user_id' => $adminTujuan->id,
            ]);

            DB::table('activity_logs')->insert([
                'actor_id' => auth()->id(),
                'subject_type' => 'import_batch',
                'subject_id' => $batch->id,
                'activity' => 'permission_granted',
                'description' =>
                    'Izin pengelolaan batch ' .
                    $batchDisplayName .
                    ' diberikan kepada admin ' .
                    $adminTujuan->name,
                'changes' => json_encode([
                    'import_batch_id' => $batch->id,
                    'batch_name' => $batch->batch_name,
                    'source_file' => $batch->source_file,
                    'display_name' => $batchDisplayName,
                    'permitted_user_id' => $adminTujuan->id,
                    'permitted_user_name' => $adminTujuan->name,
                ], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            'Izin akses seluruh data dalam dataset ' .
            $batchDisplayName .
            ' berhasil diberikan kepada ' .
            $adminTujuan->name
        );
    }

    public function destroy($batchId, $permissionId)
    {
        $batch = ImportBatch::findOrFail($batchId);

        $this->checkOwner($batch);

        $batchDisplayName = $this->getBatchDisplayName($batch);

        $permission = ImportBatchPermission::with('permittedUser')
            ->where('id', $permissionId)
            ->where('import_batch_id', $batch->id)
            ->where('owner_id', auth()->id())
            ->firstOrFail();

        $adminNama = $permission->permittedUser->name
            ?? 'Admin tidak tersedia';

        DB::transaction(function () use (
            $permission,
            $batch,
            $adminNama,
            $batchDisplayName
        ) {
            DB::table('activity_logs')->insert([
                'actor_id' => auth()->id(),
                'subject_type' => 'import_batch',
                'subject_id' => $batch->id,
                'activity' => 'permission_revoked',
                'description' =>
                    'Izin pengelolaan batch ' .
                    $batchDisplayName .
                    ' dicabut dari admin ' .
                    $adminNama,
                'changes' => json_encode([
                    'import_batch_id' => $batch->id,
                    'batch_name' => $batch->batch_name,
                    'source_file' => $batch->source_file,
                    'display_name' => $batchDisplayName,
                    'permitted_user_id' => $permission->permitted_user_id,
                    'permitted_user_name' => $adminNama,
                ], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $permission->delete();
        });

        return back()->with(
            'success',
            'Izin akses seluruh dataset ' .
            $batchDisplayName .
            ' berhasil dicabut dari ' .
            $adminNama
        );
    }
}
