<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sidik foto (SHA-1 isi file) agar foto yang sama persis bisa dikenali sebagai laporan ganda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('photo_hash', 40)->nullable()->after('photo_path')->index();
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['photo_hash']);
            $table->dropColumn('photo_hash');
        });
    }
};
