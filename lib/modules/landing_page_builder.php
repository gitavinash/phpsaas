<?php

/**
 * Shared AI Landing Page Builder Library (Schema, AI Generator, Compiler & Exporter)
 * Path: /lib/modules/landing_page_builder.php
 */

require_once __DIR__ . '/chatgpt.php';

if (!function_exists('iswLandingPageTblPrefix')) {
    function iswLandingPageTblPrefix(): string
    {
        return defined('TABLE_PREFIX') ? (string) TABLE_PREFIX : 'isw_';
    }
}

if (!function_exists('iswLandingPageSlugify')) {
    function iswLandingPageSlugify(string $text, string $fallbackPrefix = 'landing-page'): string
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
        $slug = trim((string) $slug, '-');
        return $slug !== '' ? substr($slug, 0, 120) : ($fallbackPrefix . '-' . time());
    }
}

if (!function_exists('iswLandingPageOrigin')) {
    function iswLandingPageOrigin(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($host !== '') {
            return $scheme . '://' . $host;
        }
        if (defined('SITE_URL') && SITE_URL !== '') {
            return rtrim((string) SITE_URL, '/');
        }
        return '';
    }
}

if (!function_exists('iswEnsureLandingPageTables')) {
    /**
     * Self-healing creation of isw_landing_page_theme and isw_landing_page + system theme seeds.
     */
    function iswEnsureLandingPageTables($connection): void
    {
        static $ensured = false;
        if ($ensured || !$connection || !($connection instanceof mysqli)) {
            return;
        }
        $ensured = true;

        $tblPrefix = iswLandingPageTblPrefix();
        $themeTable = $tblPrefix . 'landing_page_theme';
        $pageTable  = $tblPrefix . 'landing_page';

        $sqlTheme = "CREATE TABLE IF NOT EXISTS `{$themeTable}` (
            `lpt_id` INT NOT NULL AUTO_INCREMENT,
            `lpt_site_id` INT NOT NULL DEFAULT 0,
            `lpt_name` VARCHAR(160) NOT NULL,
            `lpt_slug` VARCHAR(160) NOT NULL,
            `lpt_category` VARCHAR(80) NOT NULL DEFAULT 'general',
            `lpt_description` VARCHAR(500) DEFAULT '',
            `lpt_tokens_json` LONGTEXT DEFAULT NULL,
            `lpt_style_prompt` TEXT DEFAULT NULL,
            `lpt_is_system` TINYINT(1) NOT NULL DEFAULT 0,
            `lpt_status` TINYINT(1) NOT NULL DEFAULT 1,
            `lpt_created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `lpt_updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`lpt_id`),
            KEY `idx_lpt_site` (`lpt_site_id`),
            KEY `idx_lpt_slug` (`lpt_slug`),
            KEY `idx_lpt_system` (`lpt_is_system`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        @mysqli_query($connection, $sqlTheme);

        $sqlPage = "CREATE TABLE IF NOT EXISTS `{$pageTable}` (
            `lp_id` INT NOT NULL AUTO_INCREMENT,
            `lp_site_id` INT NOT NULL DEFAULT 0,
            `lp_user_id` INT NOT NULL DEFAULT 0,
            `lp_theme_id` INT NOT NULL DEFAULT 0,
            `lp_title` VARCHAR(255) NOT NULL,
            `lp_slug` VARCHAR(180) NOT NULL,
            `lp_prompt` LONGTEXT DEFAULT NULL,
            `lp_refine_history_json` LONGTEXT DEFAULT NULL,
            `lp_meta_title` VARCHAR(255) DEFAULT '',
            `lp_meta_description` VARCHAR(500) DEFAULT '',
            `lp_html` LONGTEXT DEFAULT NULL,
            `lp_css` LONGTEXT DEFAULT NULL,
            `lp_js` LONGTEXT DEFAULT NULL,
            `lp_theme_snapshot_json` LONGTEXT DEFAULT NULL,
            `lp_web_form_uid` VARCHAR(80) DEFAULT '',
            `lp_ai_model` VARCHAR(80) DEFAULT 'gpt-4o-mini',
            `lp_status` VARCHAR(20) NOT NULL DEFAULT 'draft',
            `lp_views` INT NOT NULL DEFAULT 0,
            `lp_created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `lp_updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`lp_id`),
            KEY `idx_lp_site` (`lp_site_id`),
            KEY `idx_lp_slug` (`lp_slug`),
            KEY `idx_lp_status` (`lp_status`),
            KEY `idx_lp_theme` (`lp_theme_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        @mysqli_query($connection, $sqlPage);

        // Seed starter system themes once
        $chk = @mysqli_query($connection, "SELECT COUNT(*) AS cnt FROM `{$themeTable}` WHERE lpt_is_system = 1");
        $cnt = ($chk && ($r = mysqli_fetch_assoc($chk))) ? (int) ($r['cnt'] ?? 0) : 0;
        if ($cnt === 0) {
            $presets = [
                [
                    'name' => 'SaaS Modern Indigo',
                    'slug' => 'saas-modern-indigo',
                    'category' => 'saas',
                    'description' => 'Crisp dark-indigo hero with glassmorphic feature cards, trust bar, pricing tiers, and clean conversion flow.',
                    'tokens' => [
                        'primary_color' => '#4f46e5',
                        'secondary_color' => '#0f172a',
                        'accent_color' => '#06b6d4',
                        'background_color' => '#ffffff',
                        'surface_color' => '#f8fafc',
                        'text_color' => '#0f172a',
                        'heading_font' => 'Plus Jakarta Sans',
                        'body_font' => 'Inter',
                        'border_radius' => '14px',
                        'layout_style' => 'modern-saas'
                    ],
                    'style_prompt' => 'Use a crisp modern SaaS aesthetic with a bold gradient hero section, subtle grid/glass accents, clean 3-column feature cards, social proof metrics, FAQ accordion, and high-contrast indigo primary CTA buttons.'
                ],
                [
                    'name' => 'Travel & Luxury Escape',
                    'slug' => 'travel-luxury-escape',
                    'category' => 'travel',
                    'description' => 'Warm ivory and deep emerald editorial aesthetic with serif headings, itinerary highlights, and bespoke inquiry section.',
                    'tokens' => [
                        'primary_color' => '#065f46',
                        'secondary_color' => '#1c1917',
                        'accent_color' => '#d97706',
                        'background_color' => '#fafaf9',
                        'surface_color' => '#ffffff',
                        'text_color' => '#1c1917',
                        'heading_font' => 'Playfair Display',
                        'body_font' => 'Inter',
                        'border_radius' => '12px',
                        'layout_style' => 'editorial-luxury'
                    ],
                    'style_prompt' => 'Use an upscale luxury hospitality and travel editorial design with Playfair Display headings, generous whitespace, curated destination/experience cards, testimonial quotes, and warm gold/emerald CTA accents.'
                ],
                [
                    'name' => 'Bold Lead Capture',
                    'slug' => 'bold-lead-capture',
                    'category' => 'leadgen',
                    'description' => 'High-contrast slate and vibrant coral funnel built for ad traffic, above-the-fold lead form, and urgency proof.',
                    'tokens' => [
                        'primary_color' => '#ea580c',
                        'secondary_color' => '#111827',
                        'accent_color' => '#facc15',
                        'background_color' => '#ffffff',
                        'surface_color' => '#f3f4f6',
                        'text_color' => '#111827',
                        'heading_font' => 'Space Grotesk',
                        'body_font' => 'Inter',
                        'border_radius' => '10px',
                        'layout_style' => 'conversion-funnel'
                    ],
                    'style_prompt' => 'Design a high-converting ad landing page with a split hero (strong headline + key bullets on left, lead capture card on right), clear benefit badges, customer reviews, and bold orange CTA buttons.'
                ],
                [
                    'name' => 'Minimal Product Launch',
                    'slug' => 'minimal-product-launch',
                    'category' => 'product',
                    'description' => 'Ultra-clean monochrome bento layout with sharp typography, subtle borders, and interactive spec highlights.',
                    'tokens' => [
                        'primary_color' => '#18181b',
                        'secondary_color' => '#3f3f46',
                        'accent_color' => '#2563eb',
                        'background_color' => '#ffffff',
                        'surface_color' => '#fafafa',
                        'text_color' => '#18181b',
                        'heading_font' => 'Inter',
                        'body_font' => 'Inter',
                        'border_radius' => '16px',
                        'layout_style' => 'minimal-bento'
                    ],
                    'style_prompt' => 'Use an Apple-inspired minimalist product showcase with monochrome typography, clean bento feature grid, subtle 1px borders, ample negative space, and crisp interactive tabs or FAQ toggles.'
                ],
                [
                    'name' => 'Event & Webinar Spotlight',
                    'slug' => 'event-webinar-spotlight',
                    'category' => 'event',
                    'description' => 'Energetic violet & cyan spotlight layout featuring speaker lineup, agenda timeline, and seat-reservation CTA.',
                    'tokens' => [
                        'primary_color' => '#7c3aed',
                        'secondary_color' => '#1e1b4b',
                        'accent_color' => '#22d3ee',
                        'background_color' => '#0f172a',
                        'surface_color' => '#1e293b',
                        'text_color' => '#f8fafc',
                        'heading_font' => 'Outfit',
                        'body_font' => 'Inter',
                        'border_radius' => '14px',
                        'layout_style' => 'dark-spotlight'
                    ],
                    'style_prompt' => 'Build an energetic dark-mode event/webinar landing page with glowing violet-cyan accents, date/time badge, speaker/highlight cards, schedule timeline, and high-contrast registration section.'
                ]
            ];

            foreach ($presets as $p) {
                $name = mysqli_real_escape_string($connection, $p['name']);
                $slug = mysqli_real_escape_string($connection, $p['slug']);
                $cat  = mysqli_real_escape_string($connection, $p['category']);
                $desc = mysqli_real_escape_string($connection, $p['description']);
                $tok  = mysqli_real_escape_string($connection, json_encode($p['tokens'], JSON_UNESCAPED_UNICODE));
                $sp   = mysqli_real_escape_string($connection, $p['style_prompt']);
                @mysqli_query(
                    $connection,
                    "INSERT INTO `{$themeTable}`
                    (lpt_site_id, lpt_name, lpt_slug, lpt_category, lpt_description, lpt_tokens_json, lpt_style_prompt, lpt_is_system, lpt_status)
                    VALUES (0, '{$name}', '{$slug}', '{$cat}', '{$desc}', '{$tok}', '{$sp}', 1, 1)"
                );
            }
        }
    }
}

if (!function_exists('iswLandingPageSiteThemeColor')) {
    function iswLandingPageSiteThemeColor(): string
    {
        $raw = defined('SITE_THEME_COLOUR') ? trim((string) SITE_THEME_COLOUR) : '';
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $raw)) {
            return strtolower($raw);
        }
        if (preg_match('/^#[0-9a-fA-F]{3}$/', $raw)) {
            return strtolower('#' . $raw[1] . $raw[1] . $raw[2] . $raw[2] . $raw[3] . $raw[3]);
        }
        return '#4f46e5';
    }
}

if (!function_exists('iswLandingPageParseTokens')) {
    function iswLandingPageParseTokens($raw): array
    {
        $sitePrimary = iswLandingPageSiteThemeColor();
        $defaults = [
            'primary_color' => $sitePrimary,
            'secondary_color' => '#0f172a',
            'accent_color' => $sitePrimary,
            'background_color' => '#ffffff',
            'surface_color' => '#f8fafc',
            'text_color' => '#0f172a',
            'heading_font' => 'Plus Jakarta Sans',
            'body_font' => 'Inter',
            'border_radius' => '12px',
            'layout_style' => 'modern-saas'
        ];
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_merge($defaults, $decoded);
            }
        } elseif (is_array($raw)) {
            return array_merge($defaults, $raw);
        }
        return $defaults;
    }
}

if (!function_exists('iswLandingPageListThemes')) {
    function iswLandingPageListThemes($connection, int $siteId): array
    {
        iswEnsureLandingPageTables($connection);
        $tblPrefix = iswLandingPageTblPrefix();
        $themeTable = $tblPrefix . 'landing_page_theme';

        $sql = "SELECT * FROM `{$themeTable}`
                WHERE lpt_status = 1 AND (lpt_site_id = {$siteId} OR lpt_is_system = 1)
                ORDER BY lpt_is_system ASC, lpt_id DESC";
        $res = @mysqli_query($connection, $sql);
        $themes = [];
        $sitePrimary = iswLandingPageSiteThemeColor();
        $themes[] = [
            'id' => 0,
            'site_id' => $siteId,
            'name' => 'Site Brand Theme',
            'slug' => 'site-brand-theme',
            'category' => 'brand',
            'description' => 'Uses your active website theme color (' . strtoupper($sitePrimary) . ') for all CTA buttons and primary accents.',
            'tokens' => iswLandingPageParseTokens(['primary_color' => $sitePrimary, 'accent_color' => $sitePrimary]),
            'style_prompt' => 'Use the tenant website primary brand color (' . $sitePrimary . ') for all CTA buttons, links, highlights, and hero accents with clean modern cards and high contrast.',
            'is_system' => true,
            'created_at' => '',
        ];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $themes[] = [
                    'id' => (int) $row['lpt_id'],
                    'site_id' => (int) $row['lpt_site_id'],
                    'name' => (string) $row['lpt_name'],
                    'slug' => (string) $row['lpt_slug'],
                    'category' => (string) $row['lpt_category'],
                    'description' => (string) ($row['lpt_description'] ?? ''),
                    'tokens' => iswLandingPageParseTokens($row['lpt_tokens_json'] ?? ''),
                    'style_prompt' => (string) ($row['lpt_style_prompt'] ?? ''),
                    'is_system' => ((int) $row['lpt_is_system'] === 1),
                    'created_at' => (string) ($row['lpt_created_at'] ?? ''),
                ];
            }
        }
        return $themes;
    }
}

if (!function_exists('iswLandingPageDecodeAiJson')) {
    /**
     * Extract JSON object from AI completion content cleanly.
     */
    function iswLandingPageDecodeAiJson(string $content): ?array
    {
        $trimmed = trim($content);
        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        if (preg_match('/```(?:json)?\s*(\{[\s\S]*\})\s*```/i', $trimmed, $m)) {
            $decoded = json_decode($m[1], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        $first = strpos($trimmed, '{');
        $last  = strrpos($trimmed, '}');
        if ($first !== false && $last !== false && $last > $first) {
            $slice = substr($trimmed, $first, $last - $first + 1);
            $decoded = json_decode($slice, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return null;
    }
}

if (!function_exists('iswLandingPageFormatAiError')) {
    /**
     * Format upstream AI API errors safely:
     * - Never expose platform billing/credit/provider errors when using default key.
     * - Provide clean, actionable messages when using a customer's custom key.
     */
    function iswLandingPageFormatAiError(int $httpCode, string $rawMsg, string $source, int $siteId): array
    {
        @error_log("[LandingPageBuilder] AI error site_id={$siteId} source={$source} http={$httpCode}: {$rawMsg}");

        $lower = strtolower($rawMsg);
        $isQuota = ($httpCode === 429 && (strpos($lower, 'quota') !== false || strpos($lower, 'credit') !== false || strpos($lower, 'billing') !== false))
            || strpos($lower, 'insufficient_quota') !== false
            || strpos($lower, 'no credits') !== false
            || strpos($lower, 'billing') !== false;
        $isInvalidKey = ($httpCode === 401)
            || strpos($lower, 'invalid_api_key') !== false
            || strpos($lower, 'incorrect api key') !== false;
        $isRateLimit = ($httpCode === 429 && !$isQuota) || strpos($lower, 'rate limit') !== false;

        if ($source !== 'custom') {
            if ($isQuota || $isInvalidKey) {
                return [
                    'message' => 'AI generation is temporarily unavailable right now. Please try again shortly, or connect your own AI API key in AI Settings to continue immediately.',
                    'show_key_cta' => true,
                ];
            }
            if ($isRateLimit) {
                return [
                    'message' => 'The AI service is currently busy. Please wait a moment and try again.',
                    'show_key_cta' => false,
                ];
            }
            return [
                'message' => 'Unable to generate your landing page right now. Please try again in a moment.',
                'show_key_cta' => false,
            ];
        }

        // Custom API key mode: give clear, white-label guidance without raw provider URLs
        if ($isQuota) {
            return [
                'message' => 'Your custom AI API key has no remaining credits or reached its usage limit. Please add credits to your AI account, or restore the default key in AI Settings.',
                'show_key_cta' => true,
            ];
        }
        if ($isInvalidKey) {
            return [
                'message' => 'Your custom AI API key appears invalid or expired. Please verify your key in AI Settings.',
                'show_key_cta' => true,
            ];
        }
        if ($isRateLimit) {
            return [
                'message' => 'Your custom AI API key hit a temporary rate limit. Please wait a few seconds and try again.',
                'show_key_cta' => false,
            ];
        }

        $sanitized = preg_replace('/https?:\/\/\S+/i', '', $rawMsg);
        $sanitized = preg_replace('/\bopenai\b/i', 'AI provider', (string) $sanitized);
        $sanitized = trim((string) preg_replace('/\s+/', ' ', (string) $sanitized));

        return [
            'message' => $sanitized !== '' ? $sanitized : "AI request could not be completed (HTTP {$httpCode}). Please check your AI Settings and try again.",
            'show_key_cta' => true,
        ];
    }
}

if (!function_exists('iswGenerateLandingPageWithAI')) {
    /**
     * Call AI Chat Completions via iswResolveChatGptConfig to generate or refine a landing page.
     */
    function iswGenerateLandingPageWithAI($connection, int $siteId, array $params): array
    {
        $resolved = iswResolveChatGptConfig($connection, $siteId);
        $apiKey = trim((string) ($resolved['api_key'] ?? ''));
        $model  = trim((string) ($resolved['model'] ?? 'gpt-4o-mini'));
        $source = (string) ($resolved['source'] ?? 'none');

        if ($apiKey === '') {
            return [
                'ok' => false,
                'error' => 'AI service is not configured yet. Please add an API key in AI Settings.',
                'show_key_cta' => true,
                'source' => $source,
                'model' => $model
            ];
        }

        $mode          = strtolower(trim((string) ($params['mode'] ?? 'generate')));
        $title         = trim((string) ($params['title'] ?? ''));
        $prompt        = trim((string) ($params['prompt'] ?? ''));
        $audience      = trim((string) ($params['audience'] ?? ''));
        $ctaText       = trim((string) ($params['cta_text'] ?? 'Get Started'));
        $brandName     = trim((string) ($params['brand_name'] ?? (defined('SITE_NAME') ? SITE_NAME : 'Our Brand')));
        $sections      = is_array($params['sections'] ?? null) ? $params['sections'] : [];
        $tokens        = iswLandingPageParseTokens($params['tokens'] ?? []);
        $stylePrompt   = trim((string) ($params['style_prompt'] ?? ''));
        $hasWebForm    = !empty($params['web_form_uid']);
        $existingHtml  = (string) ($params['existing_html'] ?? '');
        $existingCss   = (string) ($params['existing_css'] ?? '');
        $existingJs    = (string) ($params['existing_js'] ?? '');
        $refinePrompt  = trim((string) ($params['refine_prompt'] ?? ''));

        $tokensText = json_encode($tokens, JSON_UNESCAPED_UNICODE);
        $sectionsText = !empty($sections) ? implode(', ', $sections) : 'Navbar, Hero, Social Proof, Features/Benefits, How It Works, Testimonials, Pricing/Offer, FAQ, Lead Capture / CTA, Footer';

        $formInstruction = $hasWebForm
            ? "IMPORTANT LEAD FORM REQUIREMENT: Include a dedicated lead capture / inquiry section with id=\"lead-form\" and place the exact token {{WEB_FORM_EMBED}} inside that card/container where the embedded CRM form will render."
            : "Include an attractive interactive CTA / inquiry section (with smooth scroll or interactive modal/form feedback in vanilla JS).";

        $systemMsg = <<<SYS
You are a senior frontend designer and conversion copywriter specializing in high-converting, responsive SaaS & business landing pages.
Return ONLY a valid JSON object (no markdown wrappers) with this exact schema:
{
  "meta_title": "SEO title under 65 chars",
  "meta_description": "SEO meta description under 160 chars",
  "suggested_slug": "kebab-case-slug",
  "html_body": "Semantic HTML5 markup inside <body>...</body> ONLY (no <html>, <head>, <body>, <style>, or <script> tags). Use clean classes, responsive sections, and inline SVG icons where helpful.",
  "css": "Complete responsive CSS using CSS variables derived from the provided theme tokens, mobile-first breakpoints (@media max-width: 900px / 640px), smooth hover states, and clean typography. Do not rely on external CSS frameworks like Bootstrap or Tailwind CDN.",
  "js": "Optional clean vanilla JavaScript for mobile menu toggle, FAQ accordion, smooth scroll, or interactive tabs (no external dependencies, wrap in IIFE).",
  "theme_tokens": {
    "primary_color": "#...",
    "secondary_color": "#...",
    "accent_color": "#...",
    "background_color": "#...",
    "surface_color": "#...",
    "text_color": "#...",
    "heading_font": "...",
    "body_font": "...",
    "border_radius": "12px",
    "layout_style": "..."
  }
}
Rules:
1. Make the page visually polished, modern, responsive, and production-ready with realistic copy (never Lorem Ipsum).
2. Use the provided theme tokens strictly for colors, fonts, and border radius—all primary CTA buttons, primary links, and brand highlights MUST use {$tokens['primary_color']}.
3. Keep CSS self-contained (use modern Flexbox/Grid, box-sizing: border-box, system/Google font stack).
4. Ensure high text-to-background contrast and accessible buttons/links.
5. {$formInstruction}
SYS;

        if ($mode === 'refine' && $refinePrompt !== '' && $existingHtml !== '') {
            $userMsg = <<<USR
Refine the existing landing page based on this user instruction:
"{$refinePrompt}"

Brand Name: {$brandName}
Page Title: {$title}
Active Theme Tokens: {$tokensText}
Theme Style Direction: {$stylePrompt}

Current html_body:
{$existingHtml}

Current css:
{$existingCss}

Current js:
{$existingJs}

Apply the requested changes cleanly while preserving existing layout quality and returning the complete updated JSON object.
USR;
        } else {
            $userMsg = <<<USR
Create a complete, high-converting landing page for:
- Brand / Company Name: {$brandName}
- Page Title / Campaign: {$title}
- Target Audience: {$audience}
- Primary CTA Button Text: {$ctaText}
- Requested Sections: {$sectionsText}
- Business Brief / Prompt: {$prompt}

Theme Design Tokens to follow:
{$tokensText}

Theme Style Guidelines:
{$stylePrompt}
USR;
        }

        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemMsg],
                ['role' => 'user', 'content' => $userMsg],
            ],
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0.65,
            'max_tokens' => 4096,
        ];

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 90);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);

        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErr || $response === false) {
            @error_log("[LandingPageBuilder] cURL error site_id={$siteId} source={$source}: {$curlErr}");
            return [
                'ok' => false,
                'error' => 'Could not connect to the AI service right now. Please try again in a moment.',
                'show_key_cta' => false,
                'source' => $source,
                'model' => $model
            ];
        }

        $decoded = json_decode($response, true);
        if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded)) {
            $rawApiMsg = is_array($decoded) && !empty($decoded['error']['message'])
                ? (string) $decoded['error']['message']
                : "HTTP {$httpCode}";
            $formatted = iswLandingPageFormatAiError($httpCode, $rawApiMsg, $source, $siteId);
            return [
                'ok' => false,
                'error' => $formatted['message'],
                'show_key_cta' => $formatted['show_key_cta'],
                'source' => $source,
                'model' => $model
            ];
        }

        $rawContent = (string) ($decoded['choices'][0]['message']['content'] ?? '');
        $aiJson = iswLandingPageDecodeAiJson($rawContent);

        if (!is_array($aiJson) || empty($aiJson['html_body'])) {
            return [
                'ok' => false,
                'error' => 'AI service returned an unexpected format. Please try again.',
                'source' => $source,
                'model' => $model
            ];
        }

        $outTokens = iswLandingPageParseTokens($aiJson['theme_tokens'] ?? $tokens);

        return [
            'ok' => true,
            'source' => $source,
            'model' => $model,
            'data' => [
                'meta_title' => trim((string) ($aiJson['meta_title'] ?? $title)),
                'meta_description' => trim((string) ($aiJson['meta_description'] ?? '')),
                'suggested_slug' => iswLandingPageSlugify((string) ($aiJson['suggested_slug'] ?? $title)),
                'html' => (string) ($aiJson['html_body'] ?? ''),
                'css' => (string) ($aiJson['css'] ?? ''),
                'js' => (string) ($aiJson['js'] ?? ''),
                'theme_tokens' => $outTokens,
            ]
        ];
    }
}

if (!function_exists('iswLandingPageResolveWebFormEmbed')) {
    function iswLandingPageResolveWebFormEmbed(string $html, string $webFormUid, string $siteOrigin = ''): string
    {
        $uid = trim($webFormUid);
        if ($uid === '') {
            return str_replace('{{WEB_FORM_EMBED}}', '', $html);
        }
        $base = rtrim($siteOrigin !== '' ? $siteOrigin : iswLandingPageOrigin(), '/');
        $src = htmlspecialchars($base . '/form/' . rawurlencode($uid) . '/', ENT_QUOTES, 'UTF-8');
        $embedHtml = '<div class="lpb-webform-embed-wrap" style="width:100%;max-width:640px;margin:0 auto;">'
            . '<iframe src="' . $src . '" title="Lead Capture Form" loading="lazy" '
            . 'style="width:100%;min-height:460px;border:0;border-radius:12px;background:#ffffff;" '
            . 'referrerpolicy="no-referrer-when-downgrade"></iframe>'
            . '</div>';

        if (strpos($html, '{{WEB_FORM_EMBED}}') !== false) {
            return str_replace('{{WEB_FORM_EMBED}}', $embedHtml, $html);
        }

        return $html . "\n<section style=\"padding:48px 16px;\">{$embedHtml}</section>";
    }
}

if (!function_exists('iswLandingPageFontsLink')) {
    function iswLandingPageFontsLink(array $tokens): string
    {
        $allowed = [
            'Inter',
            'Plus Jakarta Sans',
            'Playfair Display',
            'Space Grotesk',
            'Outfit',
            'Poppins',
            'DM Sans',
            'Montserrat',
            'Lora',
            'Manrope'
        ];
        $families = [];
        foreach (['heading_font', 'body_font'] as $k) {
            $font = trim((string) ($tokens[$k] ?? ''));
            if ($font !== '' && in_array($font, $allowed, true)) {
                $families[$font] = 'family=' . str_replace(' ', '+', $font) . ':wght@400;500;600;700;800';
            }
        }
        if (empty($families)) {
            $families['Inter'] = 'family=Inter:wght@400;500;600;700;800';
        }
        return 'https://fonts.googleapis.com/css2?' . implode('&', array_values($families)) . '&display=swap';
    }
}

if (!function_exists('iswCompileStandaloneHtml')) {
    /**
     * Compile a self-contained HTML5 document for download, iframe preview, or live publishing.
     */
    function iswCompileStandaloneHtml(array $page, string $siteOrigin = '', bool $externalAssets = false): string
    {
        $title = htmlspecialchars((string) ($page['lp_meta_title'] ?: ($page['lp_title'] ?? 'Landing Page')), ENT_QUOTES, 'UTF-8');
        $desc  = htmlspecialchars((string) ($page['lp_meta_description'] ?? ''), ENT_QUOTES, 'UTF-8');
        $tokens = iswLandingPageParseTokens($page['lp_theme_snapshot_json'] ?? ($page['theme_tokens'] ?? []));
        $fontsUrl = htmlspecialchars(iswLandingPageFontsLink($tokens), ENT_QUOTES, 'UTF-8');

        $htmlBody = (string) ($page['lp_html'] ?? ($page['html'] ?? ''));
        $css      = (string) ($page['lp_css'] ?? ($page['css'] ?? ''));
        $js       = (string) ($page['lp_js'] ?? ($page['js'] ?? ''));
        $formUid  = (string) ($page['lp_web_form_uid'] ?? ($page['web_form_uid'] ?? ''));

        $renderedBody = iswLandingPageResolveWebFormEmbed($htmlBody, $formUid, $siteOrigin);

        if ($externalAssets) {
            $headAssets = "    <link rel=\"stylesheet\" href=\"./styles.css\">";
            $footAssets = $js !== '' ? "\n    <script src=\"./script.js\" defer></script>" : '';
        } else {
            $headAssets = "    <style>\n{$css}\n    </style>";
            $footAssets = trim($js) !== '' ? "\n    <script>\n{$js}\n    </script>" : '';
        }

        $metaDescTag = $desc !== '' ? "\n    <meta name=\"description\" content=\"{$desc}\">" : '';

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>{$metaDescTag}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{$fontsUrl}" rel="stylesheet">
{$headAssets}
</head>
<body>
{$renderedBody}{$footAssets}
</body>
</html>
HTML;
    }
}

if (!function_exists('iswBuildLandingPageZip')) {
    /**
     * Build a ZIP package (index.html, styles.css, script.js, README.txt) and return temp file path.
     */
    function iswBuildLandingPageZip(array $page, string $siteOrigin = ''): string
    {
        if (!class_exists('ZipArchive')) {
            return '';
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'lpb_zip_');
        if ($tmpFile === false) {
            return '';
        }
        $zipPath = $tmpFile . '.zip';
        @unlink($tmpFile);

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return '';
        }

        $indexHtml = iswCompileStandaloneHtml($page, $siteOrigin, true);
        $css       = (string) ($page['lp_css'] ?? ($page['css'] ?? ''));
        $js        = (string) ($page['lp_js'] ?? ($page['js'] ?? ''));
        $title     = (string) ($page['lp_title'] ?? 'Landing Page');
        $slug      = (string) ($page['lp_slug'] ?? 'landing-page');
        $readme    = "Landing Page Export: {$title}\n"
            . "Slug: {$slug}\n"
            . "Exported At: " . date('Y-m-d H:i:s') . "\n\n"
            . "Files Included:\n"
            . "- index.html : Complete HTML5 landing page markup\n"
            . "- styles.css : Responsive stylesheet & theme variables\n"
            . "- script.js  : Interactive behaviors\n\n"
            . "Deployment:\n"
            . "Upload all files in this folder to any static host (Netlify, Vercel, S3, Apache, Nginx) or edit locally.\n";

        $zip->addFromString('index.html', $indexHtml);
        $zip->addFromString('styles.css', $css);
        $zip->addFromString('script.js', $js);
        $zip->addFromString('README.txt', $readme);
        $zip->close();

        return file_exists($zipPath) ? $zipPath : '';
    }
}
