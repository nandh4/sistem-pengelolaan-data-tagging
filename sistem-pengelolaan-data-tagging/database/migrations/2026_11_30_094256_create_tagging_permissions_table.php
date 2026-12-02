
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagging_permissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tagging_id')
                ->constrained('taggings')
                ->cascadeOnDelete();

            $table->foreignId('owner_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('permitted_user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique([
                'tagging_id',
                'permitted_user_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagging_permissions');
    }
};
