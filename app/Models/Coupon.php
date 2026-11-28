<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['code', 'percent', 'max_uses', 'used_count', 'active'];

    public static function findUsable(string $code): ?self
    {
        $coupon = static::where('code', strtoupper(trim($code)))->where('active', true)->first();

        if (! $coupon) {
            return null;
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            return null;
        }

        return $coupon;
    }
}
