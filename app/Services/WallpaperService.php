<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WallpaperService
{
    /**
     * Resolve a stored wallpaper value (a predefined key or an upload path)
     * into a full descriptor the frontend can render: background CSS, bubble
     * colour scheme, and an image URL for uploads.
     */
    public function resolve(?string $value): array
    {
        $predefined = config('wallpapers');

        // Predefined key (or null → default).
        if ($value === null || isset($predefined[$value])) {
            $entry = $predefined[$value] ?? $predefined['default'];

            return [
                'key'       => $entry['key'],
                'type'      => 'predefined',
                'css'       => $entry['css'],
                'image_url' => null,
                'bubble'    => $entry['bubble'],
            ];
        }

        // Otherwise it's an uploaded file path. Translucent bubbles keep text
        // readable over an arbitrary photo (auto-contrast for custom images).
        return [
            'key'       => $value,
            'type'      => 'upload',
            'css'       => null,
            'image_url' => Storage::disk('public')->url($value),
            'bubble'    => [
                'own'      => ['bg' => 'rgba(37,99,235,0.92)',  'text' => '#ffffff'],
                'received' => ['bg' => 'rgba(255,255,255,0.92)', 'text' => '#111827'],
                'meta'     => '#e5e7eb',
            ],
        ];
    }

    /**
     * Store an uploaded wallpaper image and return its disk path. Removes the
     * caller's previous custom upload (if any) so old files don't accumulate.
     */
    public function store(UploadedFile $file, ?string $previousValue = null): string
    {
        if ($previousValue && $this->isUploadPath($previousValue)) {
            Storage::disk('public')->delete($previousValue);
        }

        return $file->store('wallpapers', 'public');
    }

    /**
     * Delete a stored custom upload if the given value is an upload path.
     */
    public function deleteIfUpload(?string $value): void
    {
        if ($value && $this->isUploadPath($value)) {
            Storage::disk('public')->delete($value);
        }
    }

    /**
     * The full predefined catalogue, for the picker UI.
     */
    public function catalog(): array
    {
        return array_values(config('wallpapers'));
    }

    private function isUploadPath(?string $value): bool
    {
        return $value !== null
            && !isset(config('wallpapers')[$value])
            && Str::startsWith($value, 'wallpapers/');
    }
}
