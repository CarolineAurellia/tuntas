<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: menambahkan kolom sesuai ERD Tuntas bagian 12.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('role')->default('warga')->after('password'); // warga | petugas
            $table->text('nik_encrypted')->nullable()->after('role');
            $table->string('nik_hash')->nullable()->unique()->after('nik_encrypted');
            $table->date('birth_date')->nullable()->after('nik_hash');
            $table->string('gender', 1)->nullable()->after('birth_date'); // L | P
            $table->string('avatar')->nullable()->after('gender');
            $table->integer('points')->default(0)->after('avatar');
            $table->integer('lifetime_points')->default(0)->after('points');
            $table->integer('tier')->default(1)->after('lifetime_points');
            $table->string('verification_level')->default('dasar')->after('tier'); // dasar | lanjutan
            $table->boolean('is_volunteer')->default(false)->after('verification_level');
            $table->decimal('volunteer_accuracy', 5, 2)->nullable()->after('is_volunteer');
            $table->boolean('show_public_profile')->default(false)->after('volunteer_accuracy');
        });
    }

    /**
     * Kembalikan perubahan migrasi.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'role',
                'nik_encrypted',
                'nik_hash',
                'birth_date',
                'gender',
                'avatar',
                'points',
                'lifetime_points',
                'tier',
                'verification_level',
                'is_volunteer',
                'volunteer_accuracy',
                'show_public_profile',
            ]);
        });
    }
};
