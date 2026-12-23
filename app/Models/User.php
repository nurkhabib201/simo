<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'position',
        'is_active',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** Admin = petugas RO (akses penuh). Kasir = magang SMK/mahasiswa (terbatas). */
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isKasir(): bool { return $this->role === 'kasir'; }
    public function workSchedules(): \Illuminate\Database\Eloquent\Relations\HasMany {
        return $this->hasMany(WorkSchedule::class)->orderBy('day_of_week');
    }
    public function employeeEvaluations(): \Illuminate\Database\Eloquent\Relations\HasMany {
        return $this->hasMany(EmployeeEvaluation::class)->latest('period_start')->latest('id');
    }
    public function eyeExaminations(): \Illuminate\Database\Eloquent\Relations\HasMany {
        return $this->hasMany(EyeExamination::class);
    }
    public function getRoleLabelAttribute(): string {
        return $this->isAdmin() ? 'Admin · Petugas RO' : 'Kasir · Magang';
    }
}
