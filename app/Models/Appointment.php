<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference', 'client_id',
        'guest_name',
        'guest_phone', 'staff_id', 'service_id',
        'starts_at', 'ends_at', 'status', 'cancelled_at', 'cancel_reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status' => AppointmentStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment) {
            $appointment->reference ??= strtoupper(Str::random(8));
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(Slot::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /** Name to show for this booking: account user or walk-in guest. */
    public function clientName(): string
    {
        return $this->client?->name ?? $this->guest_name ?? 'Guest';
    }

    public function clientPhone(): ?string
    {
        return $this->client?->phone ?? $this->guest_phone;
    }

    public function isCancellable(): bool
    {
        return $this->status === AppointmentStatus::Confirmed
            && $this->starts_at->isFuture()
            && now()->diffInMinutes($this->starts_at, false) >= 60;
    }
}
