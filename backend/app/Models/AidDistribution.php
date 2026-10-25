<?php

namespace App\Models;

use App\Enums\AidType;
use App\Enums\SheetStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'aid_type',
    'item_name',
    'unit',
    'distribution_date',
    'default_quantity',
    'status',
    'created_by',
    'notes',
])]
class AidDistribution extends Model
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
            'aid_type' => AidType::class,
            'status' => SheetStatus::class,
            'distribution_date' => 'date',
            'default_quantity' => 'decimal:2',
        ];
    }

    /** @return HasMany<AidDistributionItem> */
    public function items(): HasMany
    {
        return $this->hasMany(AidDistributionItem::class, 'distribution_id')->orderBy('serial');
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
