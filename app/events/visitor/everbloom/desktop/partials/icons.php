<?php

/**
 * EverBloom Inline SVG Icon Helper (zero external CDN dependency)
 */
if (!function_exists('eb_icon')) {
    function eb_icon(string $name, string $class = 'eb-icon', string $label = ''): string
    {
        static $paths = [
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
            'bag' => '<path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7V6a3 3 0 0 1 6 0v1"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c1.8-3.6 5-5 8-5s6.2 1.4 8 5"/>',
            'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'close' => '<path d="M18 6 6 18M6 6l12 12"/>',
            'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
            'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
            'chevron-left' => '<path d="m15 6-6 6 6 6"/>',
            'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'arrow-left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'arrow-up-right' => '<path d="M7 17 17 7M8 7h9v9"/>',
            'arrow-down-right' => '<path d="M7 7 17 17M17 8v9H8"/>',
            'calendar' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'map-pin' => '<path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
            'ticket' => '<path d="M3 9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4V9Z"/><path d="M10 7v10"/>',
            'check' => '<path d="m5 13 4 4L19 7"/>',
            'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'minus' => '<path d="M5 12h14"/>',
            'award' => '<circle cx="12" cy="9" r="5"/><path d="m9 13.5-1 7 4-2 4 2-1-7"/>',
            'flower' => '<circle cx="12" cy="12" r="2.5"/><path d="M12 3a3 3 0 0 1 3 3c0 1.5-1.3 2.7-3 3.5C10.3 8.7 9 7.5 9 6a3 3 0 0 1 3-3Zm6.5 4.5a3 3 0 0 1-.8 4.2c-1.3.8-3 .4-4.2-.6.2-1.8 1.1-3.2 2.4-3.9a3 3 0 0 1 2.6.3Zm0 9a3 3 0 0 1-2.6.3c-1.3-.7-2.2-2.1-2.4-3.9 1.2-1 2.9-1.4 4.2-.6a3 3 0 0 1 .8 4.2ZM12 21a3 3 0 0 1-3-3c0-1.5 1.3-2.7 3-3.5 1.7.8 3 2 3 3.5a3 3 0 0 1-3 3Zm-6.5-4.5a3 3 0 0 1 .8-4.2c1.3-.8 3-.4 4.2.6-.2 1.8-1.1 3.2-2.4 3.9a3 3 0 0 1-2.6-.3Zm0-9a3 3 0 0 1 2.6-.3c1.3.7 2.2 2.1 2.4 3.9-1.2 1-2.9 1.4-4.2.6a3 3 0 0 1-.8-4.2Z"/>',
            'sparkles' => '<path d="m12 3 1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6L12 3Z"/><path d="M5 17l.8 2.2L8 20l-2.2.8L5 23l-.8-2.2L2 20l2.2-.8L5 17Z"/>',
            'shield' => '<path d="M12 3 4 6.5V12c0 5 3.5 8.5 8 10 4.5-1.5 8-5 8-10V6.5L12 3Z"/><path d="m9 12 2 2 4-4"/>',
            'whatsapp' => '<path d="M20 11.5A8.5 8.5 0 0 1 7.7 19.1L4 20l1-3.6A8.5 8.5 0 1 1 20 11.5Z"/><path d="M9.5 8.8c.2-.4.4-.4.6-.4h.5c.2 0 .4.1.5.4l.7 1.6c.1.2.1.4 0 .6l-.4.5c-.1.2-.2.3-.1.5.4.8 1.1 1.5 1.9 1.9.2.1.4 0 .5-.1l.6-.5c.2-.1.4-.1.6 0l1.5.7c.3.1.4.3.4.5v.5c0 .5-.5 1-1.2 1.1-.8.1-2.3-.1-4.1-1.5-1.8-1.3-2.9-3.1-3-4-.1-.7.3-1.4.8-1.8Z"/>',
            'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.9.7 2.8a2 2 0 0 1-.4 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.9.6 2.8.7a2 2 0 0 1 1.7 2Z"/>',
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
            'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
            'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
            'apps' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><circle cx="17" cy="17" r="4"/>',
            'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/>',
            'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
            'eye-off' => '<path d="m3 3 18 18M10.6 10.6a3 3 0 0 0 4.2 4.2"/><path d="M9.9 4.2A10.4 10.4 0 0 1 12 4c6.5 0 10 8 10 8a17 17 0 0 1-3.2 4.4M6.6 6.6A17.2 17.2 0 0 0 2 12s3.5 8 10 8a9.8 9.8 0 0 0 4.5-1.1"/>',
            'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
            'alert' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/>',
            'zoom-in' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M11 8v6M8 11h6"/>',
            'zoom-out' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M8 11h6"/>',
            'refresh' => '<path d="M21 12a9 9 0 1 1-2.6-6.4L21 8"/><path d="M21 3v5h-5"/>',
            'quote' => '<path d="M10 11H6a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v6c0 2.5-1.5 4.5-4 5"/><path d="M19 11h-4a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v6c0 2.5-1.5 4.5-4 5"/>',
            'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/>',
            'facebook' => '<path d="M15 3h-3a4 4 0 0 0-4 4v3H5v4h3v7h4v-7h3l1-4h-4V7a1 1 0 0 1 1-1h3V3Z"/>',
            'pinterest' => '<circle cx="12" cy="12" r="9"/><path d="M10.5 19 12 13c-1-.3-1.5-1.3-1.2-2.6.4-1.6 1.9-2.4 3.2-2.4 1.5 0 2.5 1 2.5 2.5 0 2-1.2 3.5-2.7 3.5-.7 0-1.3-.4-1.5-1"/>',
        ];

        $body = $paths[$name] ?? '<circle cx="12" cy="12" r="8"/>';
        $aria = $label !== '' ? ' role="img" aria-label="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '"' : ' aria-hidden="true"';

        return '<svg class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"' . $aria . '>' . $body . '</svg>';
    }
}
