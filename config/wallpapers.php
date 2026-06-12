<?php

/**
 * Predefined chat wallpapers.
 *
 * Each wallpaper carries the CSS used to paint the chat background plus a
 * bubble colour scheme so message bubbles stay readable against it
 * (auto-contrast). `css` is applied to the background element's `background`
 * style; bubble colours are Tailwind-free inline values consumed by the
 * frontend. Keys are stored in conversation_participants.wallpaper.
 *
 * Custom uploads are NOT listed here — they are stored as a path and use the
 * `__upload__` bubble scheme defined in the frontend (translucent bubbles over
 * the photo for readability).
 */

return [
    'default' => [
        'key'        => 'default',
        'label'      => 'Default',
        'css'        => '#f3f4f6', // gray-100
        'bubble'     => [
            'own'      => ['bg' => '#2563eb', 'text' => '#ffffff'], // blue-600
            'received' => ['bg' => '#ffffff', 'text' => '#111827'], // white / gray-900
            'meta'     => '#9ca3af',
        ],
    ],
    'emerald' => [
        'key'    => 'emerald',
        'label'  => 'Emerald',
        'css'    => 'linear-gradient(135deg, #064e3b 0%, #10b981 100%)',
        'bubble' => [
            'own'      => ['bg' => '#065f46', 'text' => '#ffffff'],
            'received' => ['bg' => '#ffffff', 'text' => '#111827'],
            'meta'     => '#d1fae5',
        ],
    ],
    'sunset' => [
        'key'    => 'sunset',
        'label'  => 'Sunset',
        'css'    => 'linear-gradient(135deg, #7c2d12 0%, #f97316 60%, #fbbf24 100%)',
        'bubble' => [
            'own'      => ['bg' => '#9a3412', 'text' => '#ffffff'],
            'received' => ['bg' => '#ffffff', 'text' => '#111827'],
            'meta'     => '#fed7aa',
        ],
    ],
    'ocean' => [
        'key'    => 'ocean',
        'label'  => 'Ocean',
        'css'    => 'linear-gradient(135deg, #0c4a6e 0%, #0ea5e9 100%)',
        'bubble' => [
            'own'      => ['bg' => '#075985', 'text' => '#ffffff'],
            'received' => ['bg' => '#ffffff', 'text' => '#111827'],
            'meta'     => '#bae6fd',
        ],
    ],
    'midnight' => [
        'key'    => 'midnight',
        'label'  => 'Midnight',
        'css'    => 'linear-gradient(135deg, #0f172a 0%, #334155 100%)',
        'bubble' => [
            'own'      => ['bg' => '#2563eb', 'text' => '#ffffff'],
            'received' => ['bg' => '#1e293b', 'text' => '#f1f5f9'],
            'meta'     => '#94a3b8',
        ],
    ],
    'rose' => [
        'key'    => 'rose',
        'label'  => 'Rose',
        'css'    => 'linear-gradient(135deg, #831843 0%, #ec4899 100%)',
        'bubble' => [
            'own'      => ['bg' => '#9d174d', 'text' => '#ffffff'],
            'received' => ['bg' => '#ffffff', 'text' => '#111827'],
            'meta'     => '#fbcfe8',
        ],
    ],
    'graphite' => [
        'key'    => 'graphite',
        'label'  => 'Graphite',
        'css'    => '#e5e7eb',
        'bubble' => [
            'own'      => ['bg' => '#374151', 'text' => '#ffffff'],
            'received' => ['bg' => '#ffffff', 'text' => '#111827'],
            'meta'     => '#6b7280',
        ],
    ],
];
