<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    public const SLOT_MINUTES = 30;

    protected $fillable = ['name', 'slug', 'description', 'duration_minutes', 'price_egp', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** How many consecutive 30-minute slots this service occupies. */
    public function slotsNeeded(): int
    {
        return max(1, (int) ceil($this->duration_minutes / self::SLOT_MINUTES));
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'staff_service', 'service_id', 'staff_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
