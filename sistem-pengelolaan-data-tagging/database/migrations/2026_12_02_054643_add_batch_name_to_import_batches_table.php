
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            $table->string('batch_name')
                ->nullable()
                ->after('source_file');
        });

        // Mengisi nama batch lama dari nama file CSV.
        DB::table('import_batches')
            ->whereNotNull('source_file')
            ->update([
                'batch_name' => DB::raw('source_file'),
            ]);
    }

    public function down(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            $table->dropColumn('batch_name');
        });
    }
};
