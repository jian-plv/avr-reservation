<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceBlackout extends Model
{
    protected $fillable = ['item_id', 'start_date', 'end_date', 'reason', 'created_by'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(FacilityEquipment::class, 'item_id');
    }

    /** Blackouts that cover $date for the given item (including school-wide ones with no item). */
    public function scopeCovering(Builder $query, int $itemId, string $date): Builder
    {
        return $query
            ->where(fn (Builder $q) => $q->whereNull('item_id')->orWhere('item_id', $itemId))
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date);
    }
}
