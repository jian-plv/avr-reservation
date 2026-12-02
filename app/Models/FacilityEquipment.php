<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacilityEquipment extends Model
{
    protected $table = 'facilities_equipment';

    public const CATEGORY_ROOM = 'Room';
    public const CATEGORY_SCIENCE = 'Science_Apparatus';
    public const CATEGORY_ICT = 'ICT_Gear';
    public const CATEGORIES = [self::CATEGORY_ROOM, self::CATEGORY_SCIENCE, self::CATEGORY_ICT];

    public const STATUS_AVAILABLE = 'Available';
    public const STATUS_MAINTENANCE = 'Maintenance';
    public const STATUS_RETIRED = 'Retired';
    public const STATUSES = [self::STATUS_AVAILABLE, self::STATUS_MAINTENANCE, self::STATUS_RETIRED];

    protected $fillable = ['item_name', 'category', 'total_qty', 'available_qty', 'status'];

    protected function casts(): array
    {
        return ['total_qty' => 'integer', 'available_qty' => 'integer'];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'item_id');
    }

    public function blackouts(): HasMany
    {
        return $this->hasMany(MaintenanceBlackout::class, 'item_id');
    }

    public function scopeBookable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AVAILABLE);
    }

    public function isBookable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    public function isRoom(): bool
    {
        return $this->category === self::CATEGORY_ROOM;
    }

    public function getCategoryLabelAttribute(): string
    {
        return str_replace('_', ' ', $this->category);
    }
}
