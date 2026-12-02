
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Menambahkan status aktif atau arsip pada setiap batch
        Schema::table('import_batches', function (Blueprint $table) {
            $table->boolean('is_active')
                ->default(false)
                ->after('skipped_rows');
        });

        // Batch terbaru milik setiap admin menjadi batch aktif
        $latestBatches = DB::table('import_batches')
            ->select('user_id', DB::raw('MAX(id) as latest_id'))
            ->groupBy('user_id')
            ->get();

        foreach ($latestBatches as $batch) {
            DB::table('import_batches')
                ->where('id', $batch->latest_id)
                ->update(['is_active' => true]);
        }

        // Menghubungkan setiap data tagging dengan batch import
        Schema::table('taggings', function (Blueprint $table) {
            $table->foreignId('import_batch_id')
                ->nullable()
                ->after('assigned_to')
                ->constrained('import_batches')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('taggings', function (Blueprint $table) {
            $table->dropForeign(['import_batch_id']);
            $table->dropColumn('import_batch_id');
        });

        Schema::table('import_batches', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
