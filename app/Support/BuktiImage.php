<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class BuktiImage
{
    public static function dataUri(?string $path, int $max = 160): ?string
    {
        if (!$path || !Storage::disk('public')->exists($path)) return null;

        $raw = Storage::disk('public')->get($path);
        $img = @imagecreatefromstring($raw);
        if (!$img) return null;

        $w = imagesx($img);
        $h = imagesy($img);
        if (max($w, $h) > $max) {
            $img = imagescale($img, $w >= $h ? $max : (int) round($w * $max / $h), $w >= $h ? (int) round($h * $max / $w) : $max);
        }

        ob_start();
        imagejpeg($img, null, 75);
        $jpg = ob_get_clean();
        imagedestroy($img);

        return 'data:image/jpeg;base64,' . base64_encode($jpg);
    }

    public static function fullPath(?string $path): ?string
    {
        return ($path && Storage::disk('public')->exists($path))
            ? Storage::disk('public')->path($path) : null;
    }
}