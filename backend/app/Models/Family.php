<?php

namespace App\Models;

use App\Enums\EligibilityStatus;
use App\Enums\FamilyCondition;
use App\Enums\Program;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'program',
    'mother_name',
    'national_id',
    'pension_amount',
    'family_condition',
    'phone',
    'is_guardian',
    'guardian_name',
    'guardian_national_id',
    'guardian_phone',
    'status',
    'address',
    'notes',
])]
class Family extends Model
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
            'program' => Program::class,
            'family_condition' => FamilyCondition::class,
            'status' => EligibilityStatus::class,
            'is_guardian' => 'boolean',
            'pension_amount' => 'decimal:2',
        ];
    }

    /** @return HasMany<Child> */
    public function children(): HasMany
    {
        return $this->hasMany(Child::class);
    }

    /** @return HasMany<Child> */
    public function eligibleChildren(): HasMany
    {
        return $this->children()->where('status', EligibilityStatus::Eligible->value);
    }

    /** @return HasMany<DeathCertificate> */
    public function deathCertificates(): HasMany
    {
        return $this->hasMany(DeathCertificate::class);
    }

    protected function guardianDisplayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->is_guardian
            ? $this->mother_name
            : ($this->guardian_name ?: $this->mother_name));
    }

    protected function eligibleChildrenCount(): Attribute
    {
        return Attribute::get(fn (): int => $this->children
            ->where('status', EligibilityStatus::Eligible)
            ->count());
    }

    public function isEligible(): bool
    {
        return $this->status === EligibilityStatus::Eligible;
    }
}
