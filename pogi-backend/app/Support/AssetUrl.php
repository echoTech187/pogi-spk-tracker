<?php

namespace App\Support;

class AssetUrl
{
    /**
     * Return a root-relative asset URL with a filemtime query string for cache busting.
     */
    public static function versioned(string $relativePath): string
    {
        $clean = ltrim($relativePath, '/');
        $fullPath = public_path($clean);
        $ver = is_file($fullPath) ? (string) (@filemtime($fullPath) ?: '1') : '1';

        return '/' . $clean . '?v=' . $ver;
    }
}
