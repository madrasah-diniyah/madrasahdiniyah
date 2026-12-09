<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    const ROLE_ADMIN = 'admin';
    const ROLE_GURU = 'guru';
    const ROLE_WALI_MURID = 'wali_murid';

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isGuru(): bool
    {
        return $this->role === self::ROLE_GURU;
    }

    public function isWaliMurid(): bool
    {
        return $this->role === self::ROLE_WALI_MURID;
    }

    /** Inisial avatar dari nama akun; gelar (UST., USTZH., dst.) dilewati. "UST. Ahmad Taufik" -> "AT". */
    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY);
        $kata = array_values(array_filter($kata, fn ($k) => ! preg_match('/^(ust|ustz|ustzh|ustadz|ustadzah|kh|ky|h|hj)\.?$/iu', $k)));

        if (! $kata) {
            $kata = [trim((string) $this->name) ?: '?'];
        }

        $inisial = count($kata) > 1
            ? mb_substr($kata[0], 0, 1) . mb_substr($kata[1], 0, 1)
            : mb_substr($kata[0], 0, 2);

        return mb_strtoupper($inisial);
    }

    /** Role "wali_murid" di database = Wali Kelas di tampilan. */
    public function isWaliKelas(): bool
    {
        return $this->role === self::ROLE_WALI_MURID;
    }

    /** Kelas yang menjadi tanggung jawab akun ini (maksimal satu; dijamin UNIQUE di kelas.wali_user_id). */
    public function kelasDitugaskan(): HasOne
    {
        return $this->hasOne(Kelas::class, 'wali_user_id');
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function isActive(): bool
    {
        return $this->status === 'Aktif';
    }
}
