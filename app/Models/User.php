<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\FileStorage;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'locked_until' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function internDetail(): HasOne
    {
        return $this->hasOne(InternDetail::class);
    }

    public function createdJobOpenings(): HasMany
    {
        return $this->hasMany(JobOpening::class, 'created_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'applicant_id');
    }

    public function reviewedApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'reviewed_by');
    }

    public function createdUsers(): HasMany
    {
        return $this->hasMany(self::class, 'created_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function otpCodes(): HasMany
    {
        return $this->hasMany(OtpCode::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function siteContents(): HasMany
    {
        return $this->hasMany(SiteContent::class, 'updated_by');
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isMagang(): bool
    {
        return $this->role === 'magang';
    }

    public function isKaryawan(): bool
    {
        return $this->role === 'karyawan';
    }

    public function avatarUrl(): ?string
    {
        return FileStorage::publicUrl($this->avatar_path);
    }

    public function hasCompleteApplicantProfile(): bool
    {
        if (! in_array($this->role, ['magang', 'karyawan'], true)) {
            return false;
        }

        $this->loadMissing('profile');

        if ($this->profile === null) {
            return false;
        }

        foreach ([
            $this->profile->full_name,
            $this->profile->nik_encrypted,
            $this->profile->phone_encrypted,
            $this->profile->birth_place,
            $this->profile->birth_date,
            $this->profile->address,
            $this->profile->last_education,
        ] as $value) {
            if (! filled($value)) {
                return false;
            }
        }

        return true;
    }

    public function hasRequiredApplicantDocuments(): bool
    {
        if (! in_array($this->role, ['magang', 'karyawan'], true)) {
            return false;
        }

        $this->loadMissing('profile');

        if ($this->profile === null) {
            return false;
        }

        $documents = $this->profile->careerProfileData()['docs'] ?? [];
        $requiredTypes = $this->isMagang()
            ? ['cv', 'proposal_magang', 'ktp']
            : ['cv', 'ktp'];

        foreach ($requiredTypes as $documentType) {
            $path = $documents[$documentType]['file_path'] ?? null;

            if (! is_string($path) || ! Storage::disk('local')->exists($path)) {
                return false;
            }
        }

        return true;
    }
}
