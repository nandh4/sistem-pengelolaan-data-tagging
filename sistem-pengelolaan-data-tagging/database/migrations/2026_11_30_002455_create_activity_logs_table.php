
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // Pengguna yang melakukan aktivitas
            $table->unsignedBigInteger('actor_id')->nullable();

            // Jenis objek yang mengalami perubahan
            // Contoh: tagging atau user
            $table->string('subject_type');

            // ID objek yang mengalami perubahan
            $table->unsignedBigInteger('subject_id')->nullable();

            // Jenis aktivitas
            // Contoh: created, updated, deleted, password_reset
            $table->string('activity');

            // Keterangan aktivitas
            $table->text('description');

            // Detail perubahan sebelum dan sesudah
            $table->json('changes')->nullable();

            $table->timestamps();

            // Jika akun pelaku dihapus, riwayat tetap tersimpan
            $table->foreign('actor_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            // Mempermudah pencarian riwayat berdasarkan objek
            $table->index(['subject_type', 'subject_id']);

            // Mempermudah pengurutan riwayat berdasarkan waktu
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
