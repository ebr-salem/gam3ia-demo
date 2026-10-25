<?php

namespace App\Models;

use App\Enums\EducationStage;
use App\Enums\EligibilityStatus;
use App\Enums\Gender;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'family_id',
    'death_certificate_id',
    'name',
    'national_id',
    'gender',
    'education_stage',
    'status',
    'status_reason',
    'status_changed_at',
    'status_changed_by',
    'birth_date',
])]
class Child extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'education_stage' => EducationStage::class,
            'status' => EligibilityStatus::class,
            'birth_date' => 'date',
            'status_changed_at' => 'datetime',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function deathCertificate(): BelongsTo
    {
        return $this->belongsTo(DeathCertificate::class);
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    public function isEligible(): bool
    {
        return $this->status === EligibilityStatus::Eligible;
    }
}
