<?php

namespace App\Models;

use App\Enums\Program;
use App\Enums\SheetStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'program',
    'month',
    'year',
    'disbursement_date',
    'status',
    'created_by',
    'finalized_at',
    'notes',
])]
class DisbursementSheet extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'program' => Program::class,
            'status' => SheetStatus::class,
            'disbursement_date' => 'date',
            'finalized_at' => 'datetime',
            'month' => 'integer',
            'year' => 'integer',
        ];
    }

    /** @return HasMany<DisbursementSheetItem> */
    public function items(): HasMany
    {
        return $this->hasMany(DisbursementSheetItem::class, 'sheet_id')->orderBy('serial');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isDraft(): bool
    {
        return $this->status === SheetStatus::Draft;
    }

    public function isFinalized(): bool
    {
        return $this->status === SheetStatus::Finalized;
    }
}
