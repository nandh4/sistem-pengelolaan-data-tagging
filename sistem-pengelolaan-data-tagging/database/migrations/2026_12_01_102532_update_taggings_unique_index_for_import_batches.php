<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taggings', function (Blueprint $table) {
            $table->dropUnique('taggings_assignment_admin_unique');

            $table->unique(
                ['assignment_id', 'assigned_to', 'import_batch_id'],
                'taggings_assignment_admin_batch_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('taggings', function (Blueprint $table) {
            $table->dropUnique('taggings_assignment_admin_batch_unique');

            $table->unique(
                ['assignment_id', 'assigned_to'],
                'taggings_assignment_admin_unique'
            );
        });
    }
};
