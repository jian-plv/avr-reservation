<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    public const STATUS_PENDING = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_CHECKED_OUT = 'Checked_Out';
    public const STATUS_RETURNED = 'Returned';
    public const STATUS_CANCELLED = 'Cancelled';
    public const STATUS_REJECTED = 'Rejected';

    public const STATUSES = [
        self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_CHECKED_OUT,
        self::STATUS_RETURNED, self::STATUS_CANCELLED, self::STATUS_REJECTED,
    ];

    /** Statuses that still "hold" the item for their time slot. */
    public const ACTIVE_STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_CHECKED_OUT];

    protected $fillable = [
        'user_id', 'item_id', 'section_name', 'quantity', 'res_date', 'start_time', 'end_time',
        'purpose', 'status', 'condition_notes', 'rejection_reason',
        'reviewed_by', 'checked_out_by', 'returned_by', 'checked_out_at', 'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'res_date' => 'date',
            'quantity' => 'integer',
            'checked_out_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(FacilityEquipment::class, 'item_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /**
     * Reservations for $itemId on $date whose time range overlaps [$start, $end).
     *
     * Two ranges overlap when each starts before the other ends:
     *     existing.start < new.end  AND  existing.end > new.start
     * Strict comparisons mean back-to-back bookings (09:00-10:00 then 10:00-11:00) are NOT conflicts,
     * while partial overlaps (09:30-10:30) and containment (08:00-12:00 around 09:00-10:00) are.
     * Times must be passed as H:i:s so string comparison matches the TIME column.
     */
    public function scopeOverlapping(Builder $query, int $itemId, string $date, string $start, string $end): Builder
    {
        return $query->where('item_id', $itemId)
            ->whereDate('res_date', $date)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);
    }

    public function getTimeRangeAttribute(): string
    {
        return Carbon::parse($this->start_time)->format('g:i A').' – '.Carbon::parse($this->end_time)->format('g:i A');
    }
}
