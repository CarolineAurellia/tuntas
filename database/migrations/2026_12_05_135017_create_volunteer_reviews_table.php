<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penilaian awal relawan pada laporan Menunggu dicek (PRD bagian 6). Keputusan akhir tetap di petugas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('verdict'); // layak | tidak_layak
            $table->string('reason')->nullable(); // alasan tidak layak (kunci REJECT_REASONS)
            $table->string('suggested_category')->nullable(); // koreksi kategori jika AI salah
            $table->string('duplicate_code')->nullable(); // kemungkinan duplikat dari laporan lain
            $table->text('note')->nullable();
            $table->boolean('agreed_by_officer')->nullable(); // diisi saat petugas memutuskan
            $table->timestamps();

            $table->unique(['report_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_reviews');
    }
};
