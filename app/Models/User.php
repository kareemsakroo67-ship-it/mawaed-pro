<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'commission_percent'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isStaff(): bool
    {
        return $this->role === Role::Staff;
    }

    public function isClient(): bool
    {
        return $this->role === Role::Client;
    }

    /** Services this staff member can provide. */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'staff_service', 'staff_id', 'service_id');
    }

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class, 'staff_id');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(Slot::class, 'staff_id');
    }

    /** Appointments where this user is the provider. */
    public function staffAppointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'staff_id');
    }

    /** Appointments where this user is the customer. */
    public function clientAppointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'client_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'client_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ClientNote::class, 'client_id');
    }

    public function scopeStaff($query)
    {
        return $query->where('role', Role::Staff->value);
    }
}
