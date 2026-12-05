<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan menjadi relawan: foto KTP dan swafoto memegang KTP, diperiksa petugas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('district');
            $table->string('motivation', 280)->nullable();
            $table->string('ktp_photo_path');
            $table->string('selfie_photo_path');
            $table->string('status', 20)->default('menunggu'); // menunggu | disetujui | ditolak
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason', 40)->nullable();
            $table->string('reject_note', 280)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
