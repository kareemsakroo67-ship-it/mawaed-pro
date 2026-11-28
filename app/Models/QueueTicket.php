<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class QueueTicket extends Model
{
    public const STATUSES = ['waiting', 'called', 'done', 'no_show', 'cancelled'];

    protected $fillable = [
        'reference', 'number', 'guest_name', 'guest_phone',
        'service_id', 'staff_id', 'status', 'called_at',
    ];

    protected $casts = ['called_at' => 'datetime'];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    public static function nextNumber(): int
    {
        return (int) static::today()->max('number') + 1;
    }

    public static function makeReference(): string
    {
        do {
            $ref = Str::upper(Str::random(8));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    /** The ticket currently at the counter today, if any. */
    public static function nowServing(): ?self
    {
        return static::today()->where('status', 'called')->latest('called_at')->first();
    }

    /** How many waiting tickets are ahead of this one. */
    public function position(): int
    {
        if ($this->status !== 'waiting') {
            return 0;
        }

        return static::today()->where('status', 'waiting')->where('number', '<', $this->number)->count();
    }
}
