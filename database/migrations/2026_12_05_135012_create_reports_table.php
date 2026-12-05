<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan sampah warga (PRD bagian 7 & 13).
 * Status: menunggu → diverifikasi → diproses → tuntas, atau menunggu → ditolak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // TN-YYYYMMDD-NNNN
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category'); // kunci ReportAnalysisController::CATEGORIES
            $table->text('description')->nullable();
            $table->string('address');
            $table->string('landmark');
            $table->string('kelurahan')->nullable();
            $table->string('district'); // salah satu dari 16 kecamatan Kota Semarang
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('gps_accuracy')->nullable(); // meter
            $table->string('photo_path')->nullable();
            $table->string('context_photo_path')->nullable();
            $table->string('ai_category')->nullable();
            $table->unsignedTinyInteger('ai_confidence')->nullable();
            $table->string('status')->default('menunggu');
            $table->foreignId('duplicate_of_id')->nullable()->constrained('reports')->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reject_reason')->nullable();
            $table->text('reject_note')->nullable();
            $table->string('completion_type')->nullable();
            $table->text('completion_note')->nullable();
            $table->string('proof_path')->nullable();
            $table->unsignedInteger('supports_count')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'district']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
