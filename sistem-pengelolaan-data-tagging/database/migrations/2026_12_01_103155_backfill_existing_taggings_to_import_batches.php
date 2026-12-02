<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {

            // Pastikan jumlah data lama sesuai kondisi database.
            $jumlahDataLama = DB::table('taggings')
                ->where('source_file', 'data-tagging-20261123_103240.csv')
                ->whereNull('assigned_to')
                ->whereNull('created_by')
                ->whereNull('import_batch_id')
                ->count();

            if ($jumlahDataLama !== 101) {
                throw new RuntimeException(
                    "Jumlah data lama tidak sesuai. Ditemukan {$jumlahDataLama} data, seharusnya 101."
                );
            }

            // Buat batch arsip untuk CSV lama milik Admin 1.
            $waktuDataLama = DB::table('taggings')
                ->where('source_file', 'data-tagging-20261123_103240.csv')
                ->min('created_at');

            $batchLamaId = DB::table('import_batches')->insertGetId([
                'user_id' => 1,
                'source_file' => 'data-tagging-20261123_103240.csv',
                'total_rows' => 101,
                'imported_rows' => 101,
                'skipped_rows' => 0,
                'is_active' => false,
                'created_at' => $waktuDataLama ?? now(),
                'updated_at' => now(),
            ]);

            // Hubungkan 101 data lama ke Admin 1.
            DB::table('taggings')
                ->where('source_file', 'data-tagging-20261123_103240.csv')
                ->whereNull('assigned_to')
                ->update([
                    'assigned_to' => 1,
                    'created_by' => 1,
                    'import_batch_id' => $batchLamaId,
                ]);

            // Hubungkan 100 data CSV baru Admin 1 ke batch nomor 1.
            DB::table('taggings')
                ->where('source_file', 'Tagging_1671_sampel.csv')
                ->where('assigned_to', 1)
                ->whereNull('import_batch_id')
                ->update([
                    'import_batch_id' => 1,
                ]);

            // Hubungkan 100 data CSV Admin 5 ke batch nomor 2.
            DB::table('taggings')
                ->where('source_file', 'Tagging_1671_sampel.csv')
                ->where('assigned_to', 5)
                ->whereNull('import_batch_id')
                ->update([
                    'import_batch_id' => 2,
                ]);
        });
    }

    public function down(): void
    {
        DB::transaction(function () {

            // Lepaskan hubungan batch data Admin 1.
            DB::table('taggings')
                ->where('import_batch_id', 1)
                ->update(['import_batch_id' => null]);

            // Lepaskan hubungan batch data Admin 5.
            DB::table('taggings')
                ->where('import_batch_id', 2)
                ->update(['import_batch_id' => null]);

            // Kembalikan kepemilikan data CSV lama.
            DB::table('taggings')
                ->where('source_file', 'data-tagging-20261123_103240.csv')
                ->where('import_batch_id', '!=', null)
                ->update([
                    'assigned_to' => null,
                    'created_by' => null,
                    'import_batch_id' => null,
                ]);

            // Hapus batch arsip lama yang dibuat migration ini.
            DB::table('import_batches')
                ->where('user_id', 1)
                ->where('source_file', 'data-tagging-20261123_103240.csv')
                ->delete();
        });
    }
};
