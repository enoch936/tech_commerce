<?php

namespace App\Support;

class Media
{
    public static function url(?string $url, ?int $width = null, string $fit = 'limit'): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }

        if (!str_contains($url, 'res.cloudinary.com/') || !str_contains($url, '/upload/')) {
            return $url;
        }

        $parts = ['f_auto', 'q_auto', 'dpr_auto'];
        if ($width !== null && $width > 0) {
            $parts[] = 'c_' . $fit;
            $parts[] = 'w_' . $width;
        }

        $transform = implode(',', $parts);
        return preg_replace('#/upload/(?!v\d+/)#', '/upload/' . $transform . '/', $url, 1) ?: $url;
    }

    public static function srcset(?string $url, array $widths = [320, 480, 720, 960, 1200], string $fit = 'limit'): string
    {
        $url = trim((string) $url);
        if ($url === '' || !str_contains($url, 'res.cloudinary.com/')) {
            return '';
        }
        $items = [];
        foreach ($widths as $w) {
            $items[] = self::url($url, (int) $w, $fit) . ' ' . (int) $w . 'w';
        }
        return implode(', ', $items);
    }
}
