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
    'email-signature-generator' => [
        'slug'        => 'email-signature-generator',
        'path'        => '/tools/email-signature-generator/',
        'name'        => 'HTML Email Signature Builder',
        'short_desc'  => 'Gmail & Outlook-safe HTML email signatures',
        'icon'        => 'fas fa-id-badge',
        'badge'       => 'Free Tool',
        'title'       => 'Free HTML Email Signature Generator for Gmail & Outlook | Aleya',
        'description' => 'Build professional, email-client-safe HTML email signatures with your logo, role, social links, and CTA button. Copy directly into Gmail, Outlook, or Apple Mail.',
        'keywords'    => 'html email signature generator, free email signature builder, gmail signature maker, outlook html signature, business email signature',
        'tag'         => 'Free Branding Tool',
        'h1'          => 'Free HTML Email Signature Builder.',
        'hero_lead'   => 'Design clean, responsive, table-based HTML email signatures that render reliably in Gmail, Outlook, and Apple Mail—with one-click rich copy and raw HTML export.',
        'cta_label'   => 'Build Email Signature',
        'features'    => [
            '3 Email-Safe Inline-Table Layouts (Modern Classic, Minimalist & Executive Card)',
            'Custom Brand Accent Color, Logo URL & Local Image Preview',
            'Optional Call-to-Action Button with Automatic Short Link Support',
            'One-Click Copy Visual Signature (Gmail/Outlook) & Copy HTML Source',
        ],
        'howto'       => [
            ['name' => 'Choose Your Signature Layout', 'text' => 'Pick Modern Classic, Minimalist Horizontal, or Executive Card and set your brand accent color.'],
            ['name' => 'Enter Contact & Company Details', 'text' => 'Fill in your full name, job title, company name, phone, email, website, and optional office address.'],
            ['name' => 'Add Logo, Socials & CTA Button', 'text' => 'Paste your public brand logo URL, add social profile links, and configure an optional booking or package CTA button.'],
            ['name' => 'Copy into Gmail or Outlook', 'text' => 'Click Copy Visual Signature to paste directly into Gmail/Outlook settings, or Copy HTML Code for CRM templates.'],
        ],
        'faqs'        => [
            [
                'q' => 'Will this email signature work in Gmail, Outlook, and Apple Mail?',
                'a' => 'Yes. The generator outputs classic inline-styled HTML tables without external CSS classes or JavaScript, which is the standard required by Gmail, Microsoft Outlook, and Apple Mail.',
            ],
            [
                'q' => 'Why should I use a hosted Logo URL instead of a local file for email signatures?',
                'a' => 'Most email clients block base64 data-URI images for security. Hosting your logo at a public HTTPS URL ensures recipients see your logo cleanly in every inbox.',
            ],
            [
                'q' => 'How do I paste the visual signature into Gmail?',
                'a' => 'Click Copy Visual Signature, open Gmail Settings → See all settings → General → Signature, click inside the signature editor, and press Ctrl+V (or Cmd+V on Mac).',
            ],
        ],
    ],
    'roas-cpl-calculator' => [
        'slug'        => 'roas-cpl-calculator',
        'path'        => '/tools/roas-cpl-calculator/',
        'name'        => 'Campaign ROAS & CPL Calculator',
        'short_desc'  => 'Calculate ROAS, CPL, CAC, ROI & break-even metrics',
        'icon'        => 'fas fa-chart-line',
        'badge'       => 'Free Tool',
        'title'       => 'Free Campaign ROAS, CPL & Ad ROI Calculator | Aleya Tools',
        'description' => 'Calculate Return on Ad Spend (ROAS), Cost Per Lead (CPL), Customer Acquisition Cost (CAC), CPC, CTR, Net Profit, and Break-Even ROAS for Meta and Google Ads.',
        'keywords'    => 'roas calculator, cpl calculator, cost per lead calculator, ad roi calculator, cac calculator, break even roas',
        'tag'         => 'Free Performance Marketing Tool',
        'h1'          => 'Free Campaign ROAS & CPL Calculator.',
        'hero_lead'   => 'Measure true paid-ad profitability across your entire funnel—from impressions and clicks to leads, closed bookings, net profit, and break-even ROAS.',
        'cta_label'   => 'Open ROAS Calculator',
        'features'    => [
            'Multi-Currency Support: INR (₹), USD ($), EUR (€), GBP (£) & AED',
            'Full-Funnel KPIs: ROAS (x & %), CPL, CAC, CPC, CTR & Close Rate',
            'Gross Margin & Break-Even ROAS / Max Sustainable CPL Analysis',
            'Quick Channel Presets & One-Click Copy Summary Report for Clients',
        ],
        'howto'       => [
            ['name' => 'Select Currency & Channel Preset', 'text' => 'Choose INR, USD, EUR, GBP, or AED and optionally load a Meta Lead Ads, Google Search, or Travel Funnel benchmark.'],
            ['name' => 'Enter Ad Spend & Traffic Numbers', 'text' => 'Input your total ad spend, impressions, clicks, and total leads generated.'],
            ['name' => 'Add Conversion & Margin Data', 'text' => 'Enter closed sales/bookings, average deal value, and your gross profit margin percentage.'],
            ['name' => 'Review Funnel Health & Share', 'text' => 'Inspect your ROAS, CPL, CAC, and Break-Even ROAS, then click Copy Summary Report to share with your team or client.'],
        ],
        'faqs'        => [
            [
                'q' => 'What is the difference between ROAS and Net ROI?',
                'a' => 'ROAS (Return on Ad Spend) divides gross revenue by ad spend (for example, 4.0x), while Net ROI accounts for your gross profit margin minus ad spend to show true profitability.',
            ],
            [
                'q' => 'How is Break-Even ROAS calculated?',
                'a' => 'Break-Even ROAS equals 1 divided by your Gross Profit Margin (as a decimal). If your margin is 25%, you need at least 4.0x ROAS on ad spend to break even.',
            ],
            [
                'q' => 'What is a good CPL and Lead-to-Booking rate for travel agencies?',
                'a' => 'Depending on domestic vs. international packages, travel agencies typically target a 15%–25% click-to-lead conversion rate and evaluate CPL directly against average booking margin.',
            ],
        ],
    ],
    'whatsapp-template-formatter' => [
        'slug'        => 'whatsapp-template-formatter',
        'path'        => '/tools/whatsapp-template-formatter/',
        'name'        => 'WhatsApp Broadcast Formatter',
        'short_desc'  => 'Rich WhatsApp formatting, {{1}} variables & Meta preview',
        'icon'        => 'fab fa-whatsapp',
        'badge'       => 'Free Tool',
        'title'       => 'Free WhatsApp Broadcast & Meta Template Formatter | Aleya',
        'description' => 'Format WhatsApp broadcast messages with bold, italic, strikethrough, monospace, {{1}} Meta API variables, CTA buttons, live mobile bubble preview, and policy checks.',
        'keywords'    => 'whatsapp template formatter, whatsapp bold italic generator, meta whatsapp business template preview, whatsapp broadcast message formatter',
        'tag'         => 'Free WhatsApp Marketing Tool',
        'h1'          => 'Free WhatsApp Broadcast Template Formatter.',
        'hero_lead'   => 'Draft, format, and preview high-converting WhatsApp broadcasts and Meta Business API templates with live {{1}} variable substitution, CTA buttons, and approval checks.',
        'cta_label'   => 'Format WhatsApp Template',
        'features'    => [
            'One-Click Formatting Toolbar: *Bold*, _Italic_, ~Strikethrough~, Monospace & Bullets',
            'Meta WhatsApp Business API {{1}} Variable Builder & Live Sample Preview',
            'Optional Header, Footer & Auto-Shortened CTA Website Button Preview',
            'Built-In Meta Policy & Character Limit Compliance Checklist',
        ],
        'howto'       => [
            ['name' => 'Pick a Category or Starter Template', 'text' => 'Choose Marketing, Utility, or Authentication, or load a ready-made broadcast template.'],
            ['name' => 'Format Body & Add {{1}} Variables', 'text' => 'Use the formatting toolbar for bold/italic/bullets and insert sequential {{1}}, {{2}} placeholders with sample values.'],
            ['name' => 'Configure Header, Footer & CTA Button', 'text' => 'Add an optional header, opt-out footer, or call-to-action button with an auto-shortened link.'],
            ['name' => 'Verify & Copy for Broadcast', 'text' => 'Check the Meta compliance status, then copy the formatted message text or Meta JSON payload.'],
        ],
        'faqs'        => [
            [
                'q' => 'How do WhatsApp bold, italic, and strikethrough shortcuts work?',
                'a' => 'Wrap text with *asterisks* for bold, _underscores_ for italic, ~tildes~ for strikethrough, and ```triple backticks``` for monospace—our toolbar inserts these automatically.',
            ],
            [
                'q' => 'Why does Meta reject WhatsApp Business templates with {{1}} variables?',
                'a' => 'Meta requires variables to be sequentially numbered ({{1}}, {{2}}, {{3}}), never placed at the very start or end without surrounding text, and kept within 1,024 body characters.',
            ],
            [
                'q' => 'Can I test how my broadcast looks before sending to customers?',
                'a' => 'Yes. The live WhatsApp chat bubble preview renders your exact bold/italic styling, replaced sample variables, footer, and CTA buttons in real time.',
            ],
        ],
    ],
    'whatsapp-link-generator' => [
        'slug'        => 'whatsapp-link-generator',
        'path'        => '/tools/whatsapp-link-generator/',
        'name'        => 'WhatsApp Link Generator',
        'short_desc'  => 'Instant click-to-chat wa.me links, short URLs & embed',
        'icon'        => 'fas fa-comments',
        'badge'       => 'Free Tool',
        'title'       => 'Free WhatsApp Link Generator with Pre-Filled Message | Aleya',
        'description' => 'Create free WhatsApp click-to-chat links with custom pre-filled messages, compact short URLs, website chat button HTML, and instant QR Code Studio handoff.',
        'keywords'    => 'whatsapp link generator, wa.me link generator, whatsapp click to chat link, custom whatsapp message link, whatsapp short link',
        'tag'         => 'Free Lead Capture Tool',
        'h1'          => 'Free WhatsApp Click-to-Chat Link Generator.',
        'hero_lead'   => 'Let prospects message your sales or support team in one tap without saving your phone number—complete with pre-filled welcome text, compact short URLs, and QR export.',
        'cta_label'   => 'Create WhatsApp Link',
        'features'    => [
            'Country Code + Phone Number Builder with Pre-Filled Welcome Message',
            'Ready-Made Quick Message Templates for Sales, Travel & Support',
            'Auto-Shortened Clean Link + HTML Website Button Embed Snippet',
            'One-Click Handoff to QR Code Studio for Flyers & Storefronts',
        ],
        'howto'       => [
            ['name' => 'Enter Country Code & WhatsApp Number', 'text' => 'Provide your WhatsApp or WhatsApp Business phone number without spaces or symbols.'],
            ['name' => 'Write a Pre-Filled Greeting', 'text' => 'Type a custom welcome message or pick a starter prompt so you immediately know where the lead came from.'],
            ['name' => 'Generate Your Short Chat Link', 'text' => 'Automatically create a clean short link alongside the standard wa.me URL for Instagram bios, ads, and SMS.'],
            ['name' => 'Share, Embed, or Create a QR Code', 'text' => 'Copy the link, copy the HTML button snippet for your website, or open it directly in QR Code Studio.'],
        ],
        'faqs'        => [
            [
                'q' => 'Does a WhatsApp click-to-chat link work on both mobile and WhatsApp Web?',
                'a' => 'Yes. Opening the generated link launches the WhatsApp mobile app on iOS/Android and opens WhatsApp Web or Desktop on computers.',
            ],
            [
                'q' => 'Why shorten a wa.me link before putting it in Instagram bio or ads?',
                'a' => 'Long pre-filled messages create messy URL-encoded strings (%20). Shortening turns your chat link into a clean, trustworthy URL that converts better and scans faster as a QR code.',
            ],
            [
                'q' => 'Can I turn my WhatsApp link into a branded QR code?',
                'a' => 'Yes. Click Create QR Code in Studio to send your WhatsApp link straight into the QR Code Generator with your logo.',
            ],
        ],
    ],
    'url-shortener' => [
        'slug'        => 'url-shortener',
        'path'        => '/tools/url-shortener/',
        'name'        => 'URL Shortener',
        'short_desc'  => 'Clean short links with optional custom slugs & QR handoff',
        'icon'        => 'fas fa-link',
        'badge'       => 'Free Tool',
        'title'       => 'Free URL Shortener & Custom Short Link Generator | Aleya',
        'description' => 'Shorten long website, Google Maps, payment, and UTM campaign URLs into clean, fast-redirecting short links with optional custom slugs and instant QR code generation.',
        'keywords'    => 'url shortener, free link shortener, custom short url generator, shorten long url, branded short link',
        'tag'         => 'Free Link Management Tool',
        'h1'          => 'Free URL Shortener & Custom Link Tool.',
        'hero_lead'   => 'Turn bulky website, Google Maps, booking, and UTM campaign links into clean, memorable short URLs with optional custom slugs and one-click QR code creation.',
        'cta_label'   => 'Shorten a URL',
        'features'    => [
            'Instant 301 Redirect Short Links with Optional Custom Slugs',
            'Automatic URL Validation & Character Reduction Summary',
            'Local Session History to Re-Copy or Open Recent Short Links',
            'One-Click Handoff to QR Code Studio with Your Brand Logo',
        ],
        'howto'       => [
            ['name' => 'Paste Your Long URL', 'text' => 'Enter or paste any destination URL such as a landing page, Google Review link, itinerary, or UTM campaign URL.'],
            ['name' => 'Add an Optional Custom Slug', 'text' => 'Leave blank for an automatic compact code, or type a memorable custom slug for your brand or offer.'],
            ['name' => 'Generate & Copy Your Short Link', 'text' => 'Click Shorten URL to generate your final short link and copy it to your clipboard in one click.'],
            ['name' => 'Convert to a Branded QR Code', 'text' => 'Click Create QR Code to open your shortened link directly in QR Code Studio for print flyers and standees.'],
        ],
        'faqs'        => [
            [
                'q' => 'Do short links created here expire?',
                'a' => 'No. Short links created through Aleya Tools remain active with permanent 301 redirection so your flyers, bios, and WhatsApp broadcasts keep working.',
            ],
            [
                'q' => 'Can I customize the slug of my shortened URL?',
                'a' => 'Yes. Enter any custom alphanumeric slug (letters, numbers, hyphens, or underscores) in the optional slug field before clicking Shorten URL.',
            ],
            [
                'q' => 'Is there a character limit for destination URLs?',
                'a' => 'Destination URLs up to 255 characters can be shortened directly. All query parameters such as UTM tracking tags are preserved on redirect.',
            ],
        ],
    ],
    'upi-payment-qr-generator' => [
        'slug'        => 'upi-payment-qr-generator',
        'path'        => '/tools/upi-payment-qr-generator/',
        'name'        => 'UPI Payment QR Generator',
        'short_desc'  => 'Branded UPI counter standee & QR in PNG/PDF',
        'icon'        => 'fas fa-indian-rupee-sign',
        'badge'       => 'Free Tool',
        'title'       => 'Free UPI Payment QR Code & Standee Generator | Aleya Tools',
        'description' => 'Create a branded UPI payment QR code and printable counter card for Google Pay, PhonePe, Paytm, and BHIM. Add your business logo, fixed or open amount, and export PNG/PDF.',
        'keywords'    => 'upi qr code generator, upi payment qr maker, gpay phonepe qr standee, free upi qr pdf generator, bhim upi qr code',
        'tag'         => 'Free Payment Collection Tool',
        'h1'          => 'Free UPI Payment QR & Counter Card Generator.',
        'hero_lead'   => 'Collect instant UPI payments across Google Pay, PhonePe, Paytm, and BHIM—customize a branded counter card with your business logo, optional fixed amount, and print-ready PNG/PDF exports.',
        'cta_label'   => 'Create UPI QR Card',
        'features'    => [
            'Compatible with Google Pay, PhonePe, Paytm, BHIM & All UPI Apps',
            'Supports Open Customer-Entered Amounts or Fixed-Amount Invoices',
            'Brand Logo Upload, 4 Counter Card Themes & Aleya Credit Footer',
            'Exports 1600×2260px High-Res PNG & Print-Ready A5/A4 PDF',
        ],
        'howto'       => [
            ['name' => 'Enter Business Name & UPI ID', 'text' => 'Type your registered merchant or business UPI ID (for example, yourname@okaxis) and display name.'],
            ['name' => 'Set Fixed Amount or Open Pay', 'text' => 'Leave the amount blank for open counter payments, or enter a fixed INR amount and payment note.'],
            ['name' => 'Upload Logo & Pick Card Theme', 'text' => 'Optionally upload your business logo and select Aleya Teal, BHIM Navy, Dark Slate, or Crimson.'],
            ['name' => 'Download & Print Counter Card', 'text' => 'Export your UPI payment card as a High-Res PNG or Print-Ready A5 standee / A4 poster PDF.'],
        ],
        'faqs'        => [
            [
                'q' => 'Does this UPI QR code work with Google Pay, PhonePe, and Paytm?',
                'a' => 'Yes. It encodes the official NPCI UPI URI scheme (upi://pay?pa=...&pn=...&cu=INR), which is supported natively by every Indian UPI app including GPay, PhonePe, Paytm, BHIM, and bank apps.',
            ],
            [
                'q' => 'Can customers enter their own amount when scanning?',
                'a' => 'Yes. Leave the Fixed Amount field blank (or keep Open Amount selected) so customers can type any amount in their UPI app after scanning.',
            ],
            [
                'q' => 'Does Aleya store my UPI ID or charge transaction fees?',
                'a' => 'No. The UPI QR payload is generated locally in your browser and payments settle directly into your linked bank account with zero intermediary fees.',
            ],
        ],
    ],
    'gst-margin-calculator' => [
        'slug'        => 'gst-margin-calculator',
        'path'        => '/tools/gst-margin-calculator/',
        'name'        => 'GST & Profit Margin Calculator',
        'short_desc'  => 'Markup, profit margin, CGST/SGST & IGST breakdowns',
        'icon'        => 'fas fa-percent',
        'badge'       => 'Free Tool',
        'title'       => 'Free GST & Profit Margin Calculator (CGST, SGST, IGST) | Aleya',
        'description' => 'Calculate exclusive or inclusive GST (5%, 12%, 18%, 28%), CGST + SGST vs IGST split, markup percentage, net profit, and gross margin for quotes and invoices.',
        'keywords'    => 'gst calculator india, profit margin calculator, markup vs margin calculator, cgst sgst igst calculator, tour package gst calculator',
        'tag'         => 'Free Pricing & Tax Tool',
        'h1'          => 'Free GST & Profit Margin Calculator.',
        'hero_lead'   => 'Price products, service retainers, and travel packages accurately—compute exclusive or inclusive GST (CGST+SGST / IGST), markup vs. profit margin, and net take-home profit.',
        'cta_label'   => 'Open GST Calculator',
        'features'    => [
            'Supports Forward Pricing (Cost + Markup) and Reverse Margin Calculation',
            'Exclusive & Inclusive GST Modes Across 5%, 12%, 18%, 28% & Custom Slabs',
            'Instant Intra-State (CGST + SGST) vs. Inter-State (IGST) Tax Split',
            'Shows Net Profit, True Profit Margin %, Effective Markup % & Copy Breakdown',
        ],
        'howto'       => [
            ['name' => 'Choose Pricing Direction', 'text' => 'Pick Forward (Cost + Markup %) to set a client quote, or Reverse (Selling Price) to audit your existing margin.'],
            ['name' => 'Enter Cost, Markup & Discount', 'text' => 'Input your base cost price, desired markup or final selling price, and any customer discount percentage.'],
            ['name' => 'Select GST Slab & Supply Type', 'text' => 'Pick 5%, 12%, 18%, 28%, or a custom rate, toggle Exclusive vs. Inclusive GST, and choose CGST+SGST or IGST.'],
            ['name' => 'Review & Copy Quote Breakdown', 'text' => 'Check Net Profit, Margin %, and Final Client Total, then click Copy Breakdown to paste into proposals or billing.'],
        ],
        'faqs'        => [
            [
                'q' => 'What is the difference between Markup % and Profit Margin %?',
                'a' => 'Markup is profit divided by cost price, while Profit Margin is profit divided by pre-tax selling price. For example, a 25% markup on ₹1,000 yields ₹250 profit, which is a 20% profit margin.',
            ],
            [
                'q' => 'When should I use CGST + SGST vs. IGST?',
                'a' => 'Use CGST + SGST (split 50/50) when billing a client in the same state as your business registration, and IGST when billing a client in a different state.',
            ],
            [
                'q' => 'How does Inclusive GST work when I quote an all-in price?',
                'a' => 'In Inclusive mode, GST is extracted from your total selling price using Pre-Tax = Total / (1 + GST/100) so you know your exact taxable value and net profit.',
            ],
        ],
    ],
    'invoice-generator' => [
        'slug'        => 'invoice-generator',
        'path'        => '/tools/invoice-generator/',
        'name'        => 'Invoice & Quote PDF Generator',
        'short_desc'  => 'Tax invoices, proforma & quotes with logo & UPI QR',
        'icon'        => 'fas fa-file-invoice-dollar',
        'badge'       => 'Free Tool',
        'title'       => 'Free Invoice & Quotation PDF Generator with Logo & GST | Aleya',
        'description' => 'Create and download clean Tax Invoices, Proforma Invoices, and Quotations in PDF with your company logo, GSTIN, multi-line items, tax split, and optional UPI payment QR.',
        'keywords'    => 'free invoice generator pdf, quotation pdf maker, gst tax invoice generator, proforma invoice generator, business billing tool',
        'tag'         => 'Free Billing & Quotation Tool',
        'h1'          => 'Free Invoice & Quotation PDF Generator.',
        'hero_lead'   => 'Build crisp Tax Invoices, Proforma Invoices, and Client Quotations with your business logo, GSTIN, itemized tax lines, and an optional scannable UPI Pay QR—exportable directly to A4 PDF.',
        'cta_label'   => 'Create Invoice / Quote',
        'features'    => [
            'Switch Between Tax Invoice, Proforma Invoice & Quotation Formats',
            'Dynamic Line Items with Quantity, Rate, Line Tax % & Discount',
            'Multi-Currency Support (INR, USD, EUR, GBP, AED) & GSTIN Fields',
            'Optional Embedded UPI Payment QR Code + One-Click A4 PDF Export',
        ],
        'howto'       => [
            ['name' => 'Select Document Type & Currency', 'text' => 'Choose Tax Invoice, Proforma Invoice, or Quotation, set invoice number/dates, and pick your billing currency.'],
            ['name' => 'Add Your Brand Logo & Billing Details', 'text' => 'Upload your company logo and fill in From (Business Name, GSTIN, Address) and Bill To client details.'],
            ['name' => 'Add Line Items, Discount & UPI QR', 'text' => 'Enter itemized services or packages, adjust tax mode (CGST+SGST, IGST, or Single Tax), and optionally embed a UPI Pay QR.'],
            ['name' => 'Download Print-Ready A4 PDF', 'text' => 'Preview the live A4 document on the right and click Download PDF to save a crisp file ready to send to clients.'],
        ],
        'faqs'        => [
            [
                'q' => 'Can I use this tool for both Quotations and GST Tax Invoices?',
                'a' => 'Yes. Simply toggle the document type at the top between Tax Invoice, Proforma Invoice, and Quotation—the PDF title and layout adapt automatically.',
            ],
            [
                'q' => 'Can I include a UPI QR code directly on my invoice PDF?',
                'a' => 'Yes. Enable Embed UPI Payment QR and enter your UPI ID; the invoice automatically generates a scannable QR code pre-filled with the Grand Total amount.',
            ],
            [
                'q' => 'Are my client and invoice details stored on Aleya servers?',
                'a' => 'No. Everything inside the Free Invoice Generator runs locally in your browser and generates the PDF client-side.',
            ],
        ],
    ],
];

$hubSeo = [
    'slug'        => '',
    'path'        => '/tools/',
    'name'        => 'Free Business Growth Tools',
    'title'       => 'Free Business Tools: QR, Shortener, Invoice, GST & WhatsApp | Aleya',
    'description' => 'Explore 11 free business tools by Aleya: QR Code Generator, URL Shortener, UPI Payment QR, GST & Margin Calculator, Invoice PDF Maker, UTM Builder, Review Card, Email Signature & WhatsApp tools.',
    'keywords'    => 'aleya business tools, free qr code generator, url shortener, upi qr generator, gst calculator, invoice pdf generator, utm campaign builder, whatsapp formatter',
    'tag'         => 'Aleya Free Business Tools',
    'h1'          => 'Free Business Growth Tools for Modern Teams.',
    'hero_lead'   => 'Eleven free, no-signup tools to run and grow your business—covering QR codes, short URLs, UPI payment cards, GST & margin pricing, PDF invoices, UTM tracking, Google review cards, email signatures, ROAS math, and WhatsApp.',
    'faqs'        => [
        [
            'q' => 'Do I need an Aleya account to use these free business tools?',
            'a' => 'No. All 11 tools on Aleya Tools—from QR Code Studio, URL Shortener, and UPI Payment QR to GST Calculator, Invoice PDF Generator, UTM Builder, and WhatsApp tools—are 100% free with no sign-up required.',
        ],
        [
            'q' => 'Are the generated QR codes, signatures, and review cards ready for commercial use?',
            'a' => 'Yes. You can export up to 4096px PNG, Vector SVG, and Print-Ready PDF files, inline-table HTML email signatures for Gmail/Outlook, and formatted Meta WhatsApp templates for commercial use.',
        ],
        [
            'q' => 'Do these tools work together for marketing attribution and lead capture?',
            'a' => 'Yes. Build tracked URLs in the UTM Builder or WhatsApp Link Generator, turn them into branded QR codes in QR Code Studio, and measure campaign profitability in the ROAS & CPL Calculator.',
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
