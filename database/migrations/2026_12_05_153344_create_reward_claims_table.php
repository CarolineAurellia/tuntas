<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Klaim hadiah hasil tukar poin: disiapkan petugas, lalu diambil di kantor kecamatan atau dikirim (pulsa).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('reward_id');
            $table->string('reward_name');
            $table->unsignedInteger('cost');
            $table->string('code', 12)->unique();
            $table->string('method', 10); // ambil | pulsa
            $table->string('pickup_district')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('status', 20)->default('disiapkan'); // disiapkan | siap_diambil | selesai | dibatalkan
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'pickup_district']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_claims');
    }
};
