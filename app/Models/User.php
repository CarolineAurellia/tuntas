<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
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
])]
#[Hidden(['password', 'remember_token', 'nik_encrypted', 'nik_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Tipe data bawaan atribut (casting).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birth_date' => 'date',
            'password' => 'hashed',
            'points' => 'integer',
            'lifetime_points' => 'integer',
            'tier' => 'integer',
            'is_volunteer' => 'boolean',
            'show_public_profile' => 'boolean',
            'volunteer_accuracy' => 'decimal:2',
        ];
    }

    /**
     * Cek apakah pengguna memiliki peran tertentu.
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Cek apakah pengguna adalah petugas.
     */
    public function isPetugas(): bool
    {
        return $this->role === 'petugas';
    }

    /**
     * Cek apakah pengguna adalah warga.
     */
    public function isWarga(): bool
    {
        return $this->role === 'warga';
    }

    /**
     * Gelar sesuai tier (PRD bagian 5).
     */
    public function tierTitle(): string
    {
        return match ((int) $this->tier) {
            2 => 'Pelapor Aktif',
            3 => 'Penjaga Lingkungan',
            4 => 'Relawan Tuntas',
            default => 'Warga Peduli',
        };
    }

    /**
     * Ambang total poin untuk tier berikutnya, null jika sudah tier tertinggi.
     *
     * @return array{title: string, points: int}|null
     */
    public function nextTier(): ?array
    {
        return match ((int) $this->tier) {
            1 => ['title' => 'Pelapor Aktif', 'points' => 50],
            2 => ['title' => 'Penjaga Lingkungan', 'points' => 150],
            3 => ['title' => 'Relawan Tuntas', 'points' => 300],
            default => null,
        };
    }

    /**
     * Alamat foto profil (hanya untuk pemiliknya), null jika belum ada foto.
     * Nama file ikut di query supaya browser memuat foto baru setelah diganti.
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? route('warga.profil.photo', ['v' => substr(md5($this->avatar), 0, 8)]) : null;
    }
}
