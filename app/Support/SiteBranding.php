<?php

namespace App\Support;

use App\Models\MainSiteData;
use Illuminate\Support\Facades\Storage;

class SiteBranding
{
    public static function resolve(string $key): ?string
    {
        $path = MainSiteData::getValue($key);
        if (is_array($path)) {
            $path = array_values(array_filter($path))[0] ?? null;
        }
        if (! is_string($path) || trim($path) === '') {
            return null;
        }
        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }
        $path = ltrim($path, '/');
        if (is_file(public_path($path))) {
            return asset($path);
        }
        $storagePath = preg_replace('~^storage/~', '', $path);
        if (Storage::disk('public')->exists($storagePath)) {
            return asset('storage/'.$storagePath);
        }

        return null;
    }

    public static function asset(string $key = 'site_icon'): string
    {
        return static::resolve($key)
            ?? static::resolve($key === 'site_favicon' ? 'site_icon' : 'site_favicon')
            ?? asset('images/site-icon.svg');
    }
}
