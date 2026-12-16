<?php
/**
 * SEO Configuration, Metadata, Structured Schema (JSON-LD), How-To & FAQs
 * for Aleya Free Business Tools (/tools/ and dedicated tool sub-pages).
 */

$baseSiteUrl = defined('SITE_URL') ? rtrim((string) SITE_URL, '/') : 'https://aleya.in';
$defaultOgImage = $baseSiteUrl . '/app/aleya/visitor/aleya/desktop/assets/images/aleya_logo.png';

$toolsCatalog = [
    'qr-code-generator' => [
        'slug'        => 'qr-code-generator',
        'path'        => '/tools/qr-code-generator/',
        'name'        => 'QR Code Generator',
        'short_desc'  => 'High-res PNG, SVG & PDF with center brand logo',
        'icon'        => 'fas fa-qrcode',
        'badge'       => 'Free Tool',
        'title'       => 'Free QR Code Generator with Logo & Short Links | Aleya Tools',
        'description' => 'Generate high-resolution custom QR codes with your center brand logo for Google My Business, websites, social media, WhatsApp, Wi-Fi, and vCards in PNG, SVG, and PDF.',
        'keywords'    => 'free qr code generator, qr code with logo, google my business qr code, high resolution qr code svg pdf, website qr code maker',
        'tag'         => 'Free QR Code Studio',
        'h1'          => 'Free High-Quality QR Code Generator with Logo.',
        'hero_lead'   => 'Create print-ready custom QR codes with your center brand logo, custom colors, CTA frames, and clean short links for Google My Business, websites, social media, WhatsApp, Wi-Fi, and vCards.',
        'cta_label'   => 'Open QR Code Generator',
        'features'    => [
            'Google My Business Profile & Direct Review Link Builder',
            'Center Brand Logo Upload with Auto High Error Correction (Level H)',
            'Up to 4096px High-Resolution PNG, Vector SVG & Print-Ready PDF',
            'Website, Social Media, WhatsApp, Phone, Email, Wi-Fi & vCard Payloads',
        ],
        'howto'       => [
            ['name' => 'Choose Your QR Purpose', 'text' => 'Select Google My Business, Website, Social Media, WhatsApp, or Contact & More (Phone, Email, Wi-Fi, vCard, Text).'],
            ['name' => 'Enter Destination & Short Link', 'text' => 'Paste your URL or details. URL-based QR codes automatically generate a compact short link for a cleaner, faster-scanning matrix.'],
            ['name' => 'Upload Brand Logo & Customize', 'text' => 'Upload your center brand logo, pick dot/corner styles, brand colors, and add a call-to-action frame.'],
            ['name' => 'Download High-Resolution Files', 'text' => 'Export your finished QR code as 1024px–4096px PNG, crisp vector SVG, or print-ready PDF.'],
        ],
        'faqs'        => [
            [
                'q' => 'Is the Aleya QR Code Generator completely free for commercial use?',
                'a' => 'Yes. You can generate, customize with your logo, and download unlimited high-resolution PNG, SVG, and PDF QR codes at no cost for flyers, packaging, storefronts, and digital campaigns.',
            ],
            [
                'q' => 'Will adding my brand logo in the center affect QR code scannability?',
                'a' => 'No. Uploading a center logo or selecting a preset icon automatically switches Error Correction to Level H (30% redundancy) and adds clean white halo padding so mobile cameras scan reliably.',
            ],
            [
                'q' => 'Which export format should I choose for printing vs. web?',
                'a' => 'Use Vector SVG or 2048px/4096px PNG for posters, standees, and visiting cards, and 1024px PNG for websites, social posts, and WhatsApp sharing.',
            ],
            [
                'q' => 'Can I generate a direct Google Review QR code from my Place ID?',
                'a' => 'Yes. Under the Google My Business tab, switch to Direct Google Review Builder and enter your Google Place ID to send customers straight to your 5-star review dialog.',
            ],
        ],
    ],
    'utm-builder' => [
        'slug'        => 'utm-builder',
        'path'        => '/tools/utm-builder/',
        'name'        => 'UTM Campaign Builder',
        'short_desc'  => 'Campaign tracking parameters & short links',
        'icon'        => 'fas fa-tags',
        'badge'       => 'Free Tool',
        'title'       => 'Free UTM Builder & Campaign Short Link Generator | Aleya Tools',
        'description' => 'Build clean, GA4-ready UTM tracking URLs for Meta Ads, Google Ads, WhatsApp broadcasts, and email campaigns, then shorten and turn them into QR codes in one click.',
        'keywords'    => 'utm builder, utm link generator, campaign url builder, ga4 utm tracking, meta ads utm builder, whatsapp campaign tracking',
        'tag'         => 'Free Marketing Analytics Tool',
        'h1'          => 'Free UTM Campaign Builder & Short Link Tool.',
        'hero_lead'   => 'Tag every ad, WhatsApp broadcast, bio link, and newsletter with accurate UTM parameters for Google Analytics 4 and CRM attribution—then shorten or send straight to QR Code Studio.',
        'cta_label'   => 'Open UTM Builder',
        'features'    => [
            'One-Click Channel Presets for Meta Ads, Google Ads, WhatsApp, Email & Instagram',
            'Full GA4 Support: utm_source, utm_medium, utm_campaign, utm_content & utm_term',
            'Built-In Short URL Compression for Cleaner Social & WhatsApp Sharing',
            'Direct Handoff to QR Code Studio for Offline-to-Online Print Attribution',
        ],
        'howto'       => [
            ['name' => 'Select a Channel Preset or Enter URL', 'text' => 'Pick Meta Ads, Google Ads, WhatsApp Blast, Email Newsletter, or Instagram Bio and enter your landing page URL.'],
            ['name' => 'Customize UTM Parameters', 'text' => 'Fill in utm_source, utm_medium, utm_campaign, and optional utm_content or utm_term values.'],
            ['name' => 'Shorten or Copy Your Tracking Link', 'text' => 'Copy the full UTM URL directly or shorten it into a compact shareable link.'],
            ['name' => 'Create a Trackable Print QR', 'text' => 'Click Create QR Code in Studio to turn your UTM campaign link into a branded QR code for offline flyers and posters.'],
        ],
        'faqs'        => [
            [
                'q' => 'What are UTM parameters and why do travel agencies and businesses need them?',
                'a' => 'UTM parameters are query tags appended to a URL that tell Google Analytics 4 and your CRM exactly which ad, social channel, or WhatsApp message drove each visitor and lead.',
            ],
            [
                'q' => 'Does shortening a UTM URL keep all tracking parameters intact?',
                'a' => 'Yes. When someone clicks or scans the shortened link, they are redirected with a 301 redirect to the exact full URL containing all your UTM tags.',
            ],
            [
                'q' => 'What naming convention should I follow for UTM tags?',
                'a' => 'Use consistent lowercase words with underscores or hyphens (for example, utm_source=facebook, utm_medium=paid_social, utm_campaign=summer_launch) so analytics reports stay grouped cleanly.',
            ],
        ],
    ],
    'google-review-card' => [
        'slug'        => 'google-review-card',
        'path'        => '/tools/google-review-card/',
        'name'        => 'Google Review Card Maker',
        'short_desc'  => 'Printable 5-star Google counter standee & PDF',
        'icon'        => 'fas fa-star',
        'badge'       => 'Free Tool',
        'title'       => 'Free Printable Google Review Card & QR Standee Maker | Aleya',
        'description' => 'Design and download a printable 5-star Google Review counter card or A5/A4 poster with your business logo, custom theme, and instant QR code in high-res PNG and PDF.',
        'keywords'    => 'google review card generator, google review qr standee, printable review poster pdf, google business review card maker',
        'tag'         => 'Free Reputation Growth Tool',
        'h1'          => 'Free Printable Google Review Card & Standee Maker.',
        'hero_lead'   => 'Turn happy walk-in customers and guests into 5-star Google reviews. Customize a branded counter standee with your logo and review QR code, and export print-ready PNG or A5/A4 PDF.',
        'cta_label'   => 'Create Review Card',
        'features'    => [
            'Supports Direct Google Review Links and Google Place ID Builder',
            'Upload Your Business Logo & Pick from 4 Print-Ready Themes',
            'Auto-Shortened QR Link for Fast Smartphone Camera Scanning',
            'Exports 1600×2260px High-Res PNG & Print-Ready A5 / A4 PDF',
        ],
        'howto'       => [
            ['name' => 'Add Your Business Name & Headline', 'text' => 'Enter your brand name, friendly prompt headline, and call-to-action subtitle.'],
            ['name' => 'Connect Your Google Review Link', 'text' => 'Paste your Google Business Profile / Maps link or enter your Google Place ID to open the 5-star review popup directly.'],
            ['name' => 'Upload Logo & Choose Theme', 'text' => 'Optionally upload your business logo and pick Aleya Teal, Google Classic, Luxury Dark, or Crimson.'],
            ['name' => 'Download & Print for Your Counter', 'text' => 'Export as a High-Res PNG or Print-Ready A5 standee / A4 wall poster PDF.'],
        ],
        'faqs'        => [
            [
                'q' => 'What paper size is best for a reception desk or billing counter?',
                'a' => 'A5 (148 × 210 mm) fits standard acrylic tabletop standees at reception desks, cafés, and travel offices, while A4 (210 × 297 mm) works great for walls and glass doors.',
            ],
            [
                'q' => 'How do I find my Google Place ID for direct 5-star reviews?',
                'a' => 'Search your business in Google Maps Place ID Finder or copy your Google Business Profile "Ask for reviews" link directly into the Google Review URL field.',
            ],
            [
                'q' => 'Can I print the exported Review Card at a local print shop?',
                'a' => 'Yes. The PDF export sizes cleanly to A5 or A4, and the PNG exports at 1600 × 2260 pixels for crisp, sharp printing without pixelation.',
            ],
        ],
    ],
];

$hubSeo = [
    'slug'        => '',
    'path'        => '/tools/',
    'name'        => 'Free Business Growth Tools',
    'title'       => 'Free Business Tools: QR Code Generator, UTM Builder & Review Card | Aleya',
    'description' => 'Explore Aleya’s free online business tools: High-Quality QR Code Generator with logo, UTM Campaign URL Builder, and Printable 5-Star Google Review Card Maker.',
    'keywords'    => 'aleya business tools, free qr code generator, utm campaign builder, google review card maker, travel agency marketing tools',
    'tag'         => 'Aleya Free Business Tools',
    'h1'          => 'Free Business Growth Tools for Modern Teams.',
    'hero_lead'   => 'Everything you need to connect offline customers to your online brand—create branded QR codes, track marketing campaigns with UTM links, and collect 5-star Google reviews.',
    'faqs'        => [
        [
            'q' => 'Do I need an Aleya account to use these free business tools?',
            'a' => 'No. All tools on Aleya Tools—including the QR Code Generator, UTM Builder, and Google Review Card Maker—are free to use without signing up.',
        ],
        [
            'q' => 'Are the generated QR codes and review cards high resolution for print?',
            'a' => 'Yes. QR Code Studio exports up to 4096 × 4096 px PNG, Vector SVG, and Print-Ready PDF, and the Review Card exports 1600 × 2260 px PNG and A5/A4 PDF files.',
        ],
        [
            'q' => 'Do these tools work together for offline marketing attribution?',
            'a' => 'Yes. You can tag a campaign URL inside the UTM Builder, shorten it automatically, and hand it straight to QR Code Studio to measure flyers, standees, and brochures in Google Analytics.',
        ],
    ],
];

$subSlug = isset($urlStructure[1]) ? strtolower(trim((string) $urlStructure[1])) : '';

if ($subSlug === '') {
    $activeToolKey = 'hub';
    $pageSeo = $hubSeo;
    $isTools404 = false;
} elseif (isset($toolsCatalog[$subSlug])) {
    $activeToolKey = $subSlug;
    $pageSeo = $toolsCatalog[$subSlug];
    $isTools404 = false;
} else {
    $activeToolKey = '404';
    $isTools404 = true;
    $pageSeo = [
        'slug'        => $subSlug,
        'path'        => '/tools/',
        'name'        => 'Tool Not Found',
        'title'       => 'Tool Not Found | Aleya Business Tools',
        'description' => 'The requested tool page could not be found. Browse Aleya free business tools including QR Code Generator, UTM Builder, and Google Review Card Maker.',
        'keywords'    => 'aleya tools',
        'tag'         => '404 — Page Not Found',
        'h1'          => 'We could not find that tool.',
        'hero_lead'   => 'Explore our available free business growth tools below.',
        'faqs'        => [],
    ];
}

$canonicalUrl = $baseSiteUrl . $pageSeo['path'];

// Build Structured JSON-LD @graph
$breadcrumbItems = [
    [
        '@type'    => 'ListItem',
        'position' => 1,
        'name'     => 'Home',
        'item'     => $baseSiteUrl . '/',
    ],
    [
        '@type'    => 'ListItem',
        'position' => 2,
        'name'     => 'Tools',
        'item'     => $baseSiteUrl . '/tools/',
    ],
];

if ($activeToolKey !== 'hub' && !$isTools404) {
    $breadcrumbItems[] = [
        '@type'    => 'ListItem',
        'position' => 3,
        'name'     => $pageSeo['name'],
        'item'     => $canonicalUrl,
    ];
}

$schemaGraph = [
    [
        '@type' => 'Organization',
        '@id'   => $baseSiteUrl . '/#organization',
        'name'  => 'Aleya',
        'url'   => $baseSiteUrl . '/',
        'logo'  => $defaultOgImage,
    ],
    [
        '@type'           => 'BreadcrumbList',
        '@id'             => $canonicalUrl . '#breadcrumb',
        'itemListElement' => $breadcrumbItems,
    ],
];

if ($activeToolKey === 'hub') {
    $listElements = [];
    $pos = 1;
    foreach ($toolsCatalog as $toolItem) {
        $listElements[] = [
            '@type'       => 'ListItem',
            'position'    => $pos++,
            'name'        => $toolItem['name'],
            'description' => $toolItem['description'],
            'url'         => $baseSiteUrl . $toolItem['path'],
        ];
    }
    $schemaGraph[] = [
        '@type'       => 'CollectionPage',
        '@id'         => $canonicalUrl . '#webpage',
        'url'         => $canonicalUrl,
        'name'        => $pageSeo['title'],
        'description' => $pageSeo['description'],
        'isPartOf'    => ['@id' => $baseSiteUrl . '/#organization'],
        'mainEntity'  => [
            '@type'           => 'ItemList',
            'itemListElement' => $listElements,
        ],
    ];
} elseif (!$isTools404) {
    $schemaGraph[] = [
        '@type'               => 'WebApplication',
        '@id'                 => $canonicalUrl . '#app',
        'name'                => $pageSeo['name'],
        'url'                 => $canonicalUrl,
        'description'         => $pageSeo['description'],
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem'     => 'Web',
        'browserRequirements' => 'Requires JavaScript',
        'publisher'           => ['@id' => $baseSiteUrl . '/#organization'],
        'featureList'         => $pageSeo['features'],
        'offers'              => [
            '@type'         => 'Offer',
            'price'         => '0',
            'priceCurrency' => 'INR',
        ],
    ];

    if (!empty($pageSeo['howto'])) {
        $steps = [];
        foreach ($pageSeo['howto'] as $idx => $step) {
            $steps[] = [
                '@type'    => 'HowToStep',
                'position' => $idx + 1,
                'name'     => $step['name'],
                'text'     => $step['text'],
            ];
        }
        $schemaGraph[] = [
            '@type' => 'HowTo',
            '@id'   => $canonicalUrl . '#howto',
            'name'  => 'How to use ' . $pageSeo['name'],
            'step'  => $steps,
        ];
    }
}

if (!empty($pageSeo['faqs'])) {
    $faqEntities = [];
    foreach ($pageSeo['faqs'] as $faqItem) {
        $faqEntities[] = [
            '@type'          => 'Question',
            'name'           => $faqItem['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => $faqItem['a'],
            ],
        ];
    }
    $schemaGraph[] = [
        '@type'      => 'FAQPage',
        '@id'        => $canonicalUrl . '#faq',
        'mainEntity' => $faqEntities,
    ];
}

$structuredJsonLd = json_encode(
    [
        '@context' => 'https://schema.org',
        '@graph'   => $schemaGraph,
    ],
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
);
