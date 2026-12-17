<?php

namespace App\Libraries;

class ContactLinks
{
    public static function telHref(?string $phone): ?string
    {
        $clean = preg_replace('/[^0-9+]/', '', (string) $phone);
        if ($clean === null || $clean === '') {
            return null;
        }

        return 'tel:' . $clean;
    }

    public static function whatsappHref(?string $phone, string $message = ''): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '92' . substr($digits, 1);
        }

        $url = 'https://wa.me/' . $digits;
        if ($message !== '') {
            $url .= '?text=' . rawurlencode($message);
        }

        return $url;
    }
}
