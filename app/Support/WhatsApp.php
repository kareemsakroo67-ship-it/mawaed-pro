<?php

namespace App\Support;

/** Build wa.me click-to-chat links with a pre-filled message. Free, no API. */
class WhatsApp
{
    /** Normalize an Egyptian phone to international digits (010... -> 2010...). */
    public static function number(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '20'.substr($digits, 1);
        }

        return $digits ?: null;
    }

    public static function link(?string $phone, string $message): ?string
    {
        $number = static::number($phone);

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null;
    }
}
