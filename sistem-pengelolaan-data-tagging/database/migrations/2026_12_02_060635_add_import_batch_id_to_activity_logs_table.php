
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('import_batch_id')
                ->nullable()
                ->after('subject_id');

            $table->index('import_batch_id');
        });

        // Memindahkan ID batch dari JSON changes ke kolom khusus.
        // Mendukung format lama import_batch_id dan batch_id.
        DB::statement("
            UPDATE activity_logs
            SET import_batch_id = COALESCE(
                NULLIF(
                    CAST(
                        JSON_UNQUOTE(
                            JSON_EXTRACT(changes, '$.import_batch_id')
                        ) AS UNSIGNED
                    ),
                    0
                ),
                NULLIF(
                    CAST(
                        JSON_UNQUOTE(
                            JSON_EXTRACT(changes, '$.batch_id')
                        ) AS UNSIGNED
                    ),
                    0
                )
            )
            WHERE changes IS NOT NULL
        ");
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['import_batch_id']);
            $table->dropColumn('import_batch_id');
        });
    }
};
