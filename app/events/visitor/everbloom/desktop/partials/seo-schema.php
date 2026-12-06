<?php

/**
 * EverBloom Technical SEO & Structured Data (JSON-LD) Helpers
 * Supports Event, EducationEvent, Product, ItemList, BreadcrumbList, FAQPage, Article, WebPage.
 */
if (!function_exists('eb_abs_url')) {
    function eb_abs_url(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return rtrim((string) SITE_URL, '/') . '/';
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        return rtrim((string) SITE_URL, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('eb_plain_text')) {
    function eb_plain_text(?string $html, int $maxLength = 300): string
    {
        $text = strip_tags(html_entity_decode((string) $html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = preg_replace('/\s+/', ' ', trim($text));
        if ($maxLength > 0 && mb_strlen($text, 'UTF-8') > $maxLength) {
            $cut = mb_substr($text, 0, $maxLength, 'UTF-8');
            $spacePos = mb_strrpos($cut, ' ', 0, 'UTF-8');
            if ($spacePos !== false && $spacePos > (int) ($maxLength * 0.6)) {
                $cut = mb_substr($cut, 0, $spacePos, 'UTF-8');
            }
            $text = rtrim($cut, " \t\n\r\0\x0B.,;:") . '...';
        }
        return $text;
    }
}

if (!function_exists('eb_render_json_ld')) {
    function eb_render_json_ld(array $schema): void
    {
        if (empty($schema)) {
            return;
        }
        $json = json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if ($json !== false) {
            echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
        }
    }
}

if (!function_exists('eb_breadcrumb_schema')) {
    function eb_breadcrumb_schema(array $items): array
    {
        $listItems = [];
        $pos = 1;
        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));
            if ($name === '') {
                continue;
            }
            $entry = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => $name,
            ];
            if ($url !== '') {
                $entry['item'] = eb_abs_url($url);
            }
            $listItems[] = $entry;
        }
        if (empty($listItems)) {
            return [];
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }
}

if (!function_exists('eb_event_schema')) {
    function eb_event_schema(array $ev, string $canonicalUrl): array
    {
        $title = ucwords(trim((string) ($ev['event_title'] ?? '')));
        if ($title === '') {
            return [];
        }

        $startDateRaw = (string) ($ev['event_start_date'] ?? '');
        $startTimeRaw = (string) ($ev['event_start_time'] ?? '');
        $endTimeRaw = (string) ($ev['event_end_time'] ?? '');
        $hasDate = ($startDateRaw !== '' && $startDateRaw !== '0000-00-00');

        $startIso = null;
        $endIso = null;
        if ($hasDate) {
            $startTimeNorm = ($startTimeRaw !== '' && $startTimeRaw !== '00:00:00') ? $startTimeRaw : '10:00:00';
            $startIso = date('c', strtotime($startDateRaw . ' ' . $startTimeNorm));
            if ($endTimeRaw !== '' && $endTimeRaw !== '00:00:00') {
                $endIso = date('c', strtotime($startDateRaw . ' ' . $endTimeRaw));
            } else {
                $endIso = date('c', strtotime($startDateRaw . ' ' . $startTimeNorm . ' +3 hours'));
            }
        }

        $images = [];
        if (!empty($ev['event_image'])) {
            $images[] = eb_abs_url((string) $ev['event_image']);
        }
        if (!empty($ev['event_gallery'])) {
            $gal = json_decode((string) $ev['event_gallery'], true);
            if (is_array($gal)) {
                foreach ($gal as $g) {
                    if (!empty($g['path'])) {
                        $images[] = eb_abs_url((string) $g['path']);
                    }
                }
            }
        }
        $images = array_values(array_unique($images));

        $locationName = trim((string) ($ev['event_location'] ?? ''));
        $isOnline = stripos($locationName, 'online') !== false;

        $price = (float) ($ev['inventory_price'] ?? 0);
        if ($price <= 0) {
            $price = (float) ($ev['inventory_mrp'] ?? 0);
        }
        $currency = !empty($ev['inventory_currency']) ? strtoupper((string) $ev['inventory_currency']) : 'INR';
        $stock = isset($ev['inventory_current_stock']) ? (int) $ev['inventory_current_stock'] : 0;
        $inStock = isset($ev['inventory_in_stock']) ? ((int) $ev['inventory_in_stock'] > 0) : true;
        $availability = ($inStock && ($stock === 0 || $stock > 0)) ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut';
        if (isset($ev['inventory_in_stock']) && (int) $ev['inventory_in_stock'] === 0 && $stock <= 0) {
            $availability = 'https://schema.org/SoldOut';
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $title,
            'description' => eb_plain_text($ev['event_description'] ?? $ev['event_highlight'] ?? $title, 320),
            'url' => eb_abs_url($canonicalUrl),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => $isOnline
                ? 'https://schema.org/OnlineEventAttendanceMode'
                : 'https://schema.org/OfflineEventAttendanceMode',
            'organizer' => [
                '@type' => 'Organization',
                'name' => defined('SITE_NAME') ? SITE_NAME : 'EverBloom',
                'url' => rtrim((string) SITE_URL, '/') . '/',
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => eb_abs_url($canonicalUrl),
                'price' => number_format($price, 2, '.', ''),
                'priceCurrency' => $currency,
                'availability' => $availability,
                'validFrom' => date('c', strtotime('-7 days')),
            ],
        ];

        if (!empty($images)) {
            $schema['image'] = $images;
        }
        if ($startIso !== null) {
            $schema['startDate'] = $startIso;
        }
        if ($endIso !== null) {
            $schema['endDate'] = $endIso;
        }
        if ($locationName !== '') {
            $schema['location'] = $isOnline
                ? ['@type' => 'VirtualLocation', 'url' => eb_abs_url($canonicalUrl)]
                : [
                    '@type' => 'Place',
                    'name' => $locationName,
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => $locationName,
                        'addressCountry' => 'IN',
                    ],
                ];
        } else {
            $schema['location'] = [
                '@type' => 'Place',
                'name' => defined('SITE_NAME') ? SITE_NAME : 'Studio Venue',
                'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'IN'],
            ];
        }

        return $schema;
    }
}

if (!function_exists('eb_item_list_schema')) {
    function eb_item_list_schema(array $items, string $listName = 'Workshops & Events'): array
    {
        if (empty($items)) {
            return [];
        }
        $elements = [];
        $pos = 1;
        foreach (array_slice($items, 0, 24) as $item) {
            $title = trim((string) ($item['event_title'] ?? $item['product_title'] ?? $item['title'] ?? ''));
            $url = trim((string) ($item['link_url'] ?? $item['url'] ?? ''));
            $img = trim((string) ($item['event_image'] ?? $item['product_image'] ?? $item['image'] ?? ''));
            if ($title === '' || $url === '') {
                continue;
            }
            $node = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'url' => eb_abs_url($url),
                'name' => ucwords($title),
            ];
            if ($img !== '') {
                $node['image'] = eb_abs_url($img);
            }
            $elements[] = $node;
        }
        if (empty($elements)) {
            return [];
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => $listName,
            'numberOfItems' => count($elements),
            'itemListElement' => $elements,
        ];
    }
}

if (!function_exists('eb_faq_schema')) {
    function eb_faq_schema(array $faqs): array
    {
        $entities = [];
        foreach ($faqs as $faq) {
            $q = trim((string) ($faq['q'] ?? ''));
            $a = trim((string) ($faq['a'] ?? ''));
            if ($q === '' || $a === '') {
                continue;
            }
            $entities[] = [
                '@type' => 'Question',
                'name' => $q,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $a,
                ],
            ];
        }
        if (empty($entities)) {
            return [];
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }
}
