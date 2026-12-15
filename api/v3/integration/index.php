<?php

/**
 * V3 Integrations Hub Master API Endpoint
 * Path: /api/v3/integration/index.php
 */

header('Content-Type: application/json');

if (!isset($connection)) {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3);
    if (file_exists($docRoot . '/config.php')) {
        require_once $docRoot . '/config.php';
    }
    if (file_exists($docRoot . '/lib/modules/connection.php')) {
        require_once $docRoot . '/lib/modules/connection.php';
    }
}

$siteId = defined('SITE_ID') ? (int)SITE_ID : 0;

if ($siteId <= 0) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $host = preg_replace('/:\d+$/', '', $host);
    $escapedHost = mysqli_real_escape_string($connection, $host);
    $siteQuery = mysqli_query($connection, "SELECT site_id FROM " . TABLE_PREFIX . "site WHERE site_domain = '{$escapedHost}' OR site_url LIKE '%{$escapedHost}%' LIMIT 1");
    if ($siteQuery && mysqli_num_rows($siteQuery) > 0) {
        $row = mysqli_fetch_assoc($siteQuery);
        $siteId = (int)$row['site_id'];
    }
}

if ($siteId <= 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Active site identifier could not be resolved.'
    ]);
    exit;
}

if (!defined('SITE_ID')) {
    define('SITE_ID', $siteId);
}

if (!defined('LOGIN_CHECK')) {
    $loginCheckPath = (defined('ROOT') ? ROOT : (!empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__, 3))) . '/lib/modules/isLogin.php';
    if (file_exists($loginCheckPath)) {
        define('LOGIN_CHECK', $loginCheckPath);
    }
}

if (defined('LOGIN_CHECK') && file_exists(LOGIN_CHECK)) {
    require_once LOGIN_CHECK;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// --------------------------------------------------------------------------
// Payment Gateway Exclusion List (Only ONE active at a time - excluding UPI)
// --------------------------------------------------------------------------
$paymentGateways = [
    'razorpay'     => 'enable_razorpay',
    'instamojo'    => 'enable_instamojo',
    'sabpaisa'     => 'enable_sabpaisa',
    'phonepe'      => 'enable_phonepe',
    'worldline'    => 'enable_worldline',
    'payu'         => 'enable_payu',
    'phi_commerce' => 'enable_phi_commerce',
    'cashfree'     => 'enable_cashfree'
];

// --------------------------------------------------------------------------
// 1. GET: Fetch List of Installed Plugins with Active Status & Details
// --------------------------------------------------------------------------
if ($method === 'GET') {
    // Read site configuration values
    $configMap = [];
    $cfgRes = mysqli_query($connection, "SELECT site_configuration_key, site_configuration_value 
                                         FROM " . TABLE_PREFIX . "site_configuration 
                                         WHERE site_configuration_site_id = {$siteId} 
                                           AND site_configuration_status = 1");
    if ($cfgRes) {
        while ($r = mysqli_fetch_assoc($cfgRes)) {
            $configMap[$r['site_configuration_key']] = $r['site_configuration_value'];
        }
    }

    // Check if at least 1 WhatsApp device is connected on this site
    $hasConnectedWaDevice = false;
    $waDevQ = @mysqli_query($connection, "SELECT device_phone FROM " . TABLE_PREFIX . "whatsapp_device WHERE device_site_id = {$siteId} AND device_status = 'connected' LIMIT 1");
    if ($waDevQ && $waDevR = mysqli_fetch_assoc($waDevQ)) {
        $hasConnectedWaDevice = true;
        if (empty($configMap['whatsapp_web_phone']) && !empty($waDevR['device_phone'])) {
            $configMap['whatsapp_web_phone'] = $waDevR['device_phone'];
        }
    }

    // Determine currently active single payment gateway
    // Default to razorpay if none explicitly set, or pick the first active
    $activePgFound = null;
    foreach ($paymentGateways as $slug => $key) {
        if (isset($configMap[$key]) && $configMap[$key] === '1') {
            if ($activePgFound === null) {
                $activePgFound = $slug;
            }
        }
    }
    // If no configuration row exists yet, default active to razorpay
    if ($activePgFound === null) {
        $activePgFound = 'razorpay';
    }

    // Check connected Facebook pages
    $fbCount = 0;
    $fbRes = mysqli_query($connection, "SELECT COUNT(*) as cnt FROM " . TABLE_PREFIX . "fb_pages WHERE fb_page_site_id = {$siteId} AND fb_page_status = 1");
    if ($fbRes) {
        $fbRow = mysqli_fetch_assoc($fbRes);
        $fbCount = (int)($fbRow['cnt'] ?? 0);
    }

    // Check Social Video Hub reels count
    $svhCount = 0;
    $svhRes = @mysqli_query($connection, "SELECT COUNT(*) as cnt FROM " . TABLE_PREFIX . "social_proof WHERE sp_site_id = {$siteId} AND sp_status = 1");
    if ($svhRes && ($svhRow = mysqli_fetch_assoc($svhRes))) {
        $svhCount = (int)($svhRow['cnt'] ?? 0);
    }

    // Check AI Landing Page Builder pages count
    $lpCount = 0;
    $lpTblChk = @mysqli_query($connection, "SHOW TABLES LIKE '" . TABLE_PREFIX . "landing_page'");
    if ($lpTblChk && mysqli_num_rows($lpTblChk) > 0) {
        $lpRes = @mysqli_query($connection, "SELECT COUNT(*) as cnt FROM " . TABLE_PREFIX . "landing_page WHERE lp_site_id = {$siteId}");
        if ($lpRes && ($lpRow = mysqli_fetch_assoc($lpRes))) {
            $lpCount = (int)($lpRow['cnt'] ?? 0);
        }
    }

    // Check API/Credential configuration map per plugin
    $pgConfiguredMap = [
        'razorpay'     => !empty($configMap['razorpay_key_id']),
        'instamojo'    => !empty($configMap['instamojo_api_key']),
        'sabpaisa'     => !empty($configMap['sabpaisa_client_code']),
        'phonepe'      => !empty($configMap['phonepe_merchant_id']),
        'worldline'    => !empty($configMap['worldline_merchant_code']),
        'payu'         => !empty($configMap['payu_merchant_key']),
        'phi_commerce' => !empty($configMap['phi_commerce_merchant_id']),
        'cashfree'     => !empty($configMap['cashfree_app_id']),
    ];

    $iconUrlMap = [
        'facebook'         => '/app/dashboard/v3/default/desktop/assets/images/integration/facebook.svg',
        'google_ads'       => '/app/dashboard/v3/default/desktop/assets/images/integration/google_ads.svg',
        'web_forms'        => '/app/dashboard/v3/default/desktop/assets/images/integration/web_forms.svg',
        'whatsapp_web'     => '/app/dashboard/v3/default/desktop/assets/images/integration/whatsapp.svg',
        'smtp'             => '/app/dashboard/v3/default/desktop/assets/images/integration/smtp.svg',
        'razorpay'         => '/app/dashboard/v3/default/desktop/assets/images/integration/razorpay.svg',
        'instamojo'        => '/app/dashboard/v3/default/desktop/assets/images/integration/instamojo.png',
        'sabpaisa'         => '/app/dashboard/v3/default/desktop/assets/images/integration/sabpaisa.png',
        'phonepe'          => '/app/dashboard/v3/default/desktop/assets/images/integration/phonepe.svg',
        'worldline'        => '/app/dashboard/v3/default/desktop/assets/images/integration/worldline.svg',
        'payu'             => '/app/dashboard/v3/default/desktop/assets/images/integration/payu.svg',
        'phi_commerce'     => '/app/dashboard/v3/default/desktop/assets/images/integration/phicommerce.png',
        'cashfree'         => '/app/dashboard/v3/default/desktop/assets/images/integration/cashfree.svg',
        'upi'              => '/app/dashboard/v3/default/desktop/assets/images/integration/upi.svg',
        'webhooks'         => '/app/dashboard/v3/default/desktop/assets/images/integration/webhooks.svg',
        'chatgpt'          => '/app/dashboard/v3/default/desktop/assets/images/integration/chatgpt.svg',
        'social_video_hub'     => '',
        'landing_page_builder' => '',
        'workflows'            => '',
    ];

    $plugins = [
        // Lead Gen & Marketing
        [
            'id'            => 'facebook',
            'slug'          => 'facebook',
            'title'         => 'Facebook Lead Ads',
            'category'      => 'leadgen',
            'category_name' => 'Lead Generation & Ads',
            'description'   => 'Capture real-time traveler inquiries from Facebook & Instagram ad campaigns with automated webhook synchronization.',
            'icon'          => 'facebook',
            'config_url'    => '/dashboard/integration/facebook/',
            'toggle_key'    => 'enable_facebook_lead_ads',
            'is_active'     => ($configMap['enable_facebook_lead_ads'] ?? '1') === '1',
            'status_label'  => $fbCount > 0 ? "Connected ({$fbCount} Pages)" : 'Ready to Connect',
            'is_connected'  => $fbCount > 0,
            'is_configured' => $fbCount > 0 || !empty($configMap['fb_access_token']),
            'features'      => [
                'Instant real-time lead ingestion into CRM',
                'Automated page & form webhook subscription',
                'Adset, campaign, and form attribution tags'
            ]
        ],
        [
            'id'            => 'google_ads',
            'slug'          => 'google_ads',
            'title'         => 'Google Ads & Lead Forms',
            'category'      => 'leadgen',
            'category_name' => 'Lead Generation & Ads',
            'description'   => 'Track offline conversion milestones, ingest Google Search lead extension forms, and calculate campaign ROI.',
            'icon'          => 'google',
            'config_url'    => '/dashboard/integration/google_ads/',
            'toggle_key'    => 'enable_google_ads',
            'is_active'     => ($configMap['enable_google_ads'] ?? '0') === '1',
            'status_label'  => !empty($configMap['google_ads_customer_id']) ? 'Connected' : 'Available',
            'is_connected'  => !empty($configMap['google_ads_customer_id']),
            'is_configured' => !empty($configMap['google_ads_customer_id']),
            'features'      => [
                'GCLID conversion tracking & offline sync',
                'Performance Max form webhook receiver',
                'Multi-channel campaign attribution ROI'
            ]
        ],
        [
            'id'            => 'web_forms',
            'slug'          => 'web_forms',
            'title'         => 'Landing Page Web Forms',
            'category'      => 'leadgen',
            'category_name' => 'Lead Generation & Ads',
            'description'   => 'Build customizable embeddable web lead forms for landing pages with unique URLs and seamless iframe integration.',
            'icon'          => 'web_forms',
            'config_url'    => '/dashboard/integration/web_forms/',
            'toggle_key'    => 'enable_web_forms',
            'is_active'     => ($configMap['enable_web_forms'] ?? '1') === '1',
            'status_label'  => 'Ready to Use',
            'is_connected'  => true,
            'is_configured' => true,
            'features'      => [
                'Unique public URL & 1-click iframe embed snippet',
                'Built-in Google reCAPTCHA v3 spam protection',
                'Customizable lead capture fields'
            ]
        ],
        [
            'id'            => 'social_video_hub',
            'slug'          => 'social_video_hub',
            'title'         => 'Social Video Hub',
            'category'      => 'content',
            'category_name' => 'Content & Media',
            'description'   => 'Showcase shoppable Reels, YouTube Shorts, and testimonial videos linked directly to your pages and offers.',
            'icon'          => 'video',
            'config_url'    => '/dashboard/integration/social_video_hub/',
            'toggle_key'    => 'enable_social_video_hub',
            'is_active'     => ($configMap['enable_social_video_hub'] ?? '0') === '1',
            'status_label'  => $svhCount > 0 ? 'Configured' : (($configMap['enable_social_video_hub'] ?? '0') === '1' ? 'Active' : 'Available'),
            'is_connected'  => $svhCount > 0 || ($configMap['enable_social_video_hub'] ?? '0') === '1',
            'is_configured' => $svhCount > 0,
            'features'      => [
                'Vertical video reels showcase',
                'Direct catalog tagging per video',
                'Publish / Draft workflow with category filtering'
            ]
        ],
        [
            'id'            => 'landing_page_builder',
            'slug'          => 'landing_page_builder',
            'title'         => 'AI Landing Page Builder',
            'category'      => 'content',
            'category_name' => 'Content & Media',
            'description'   => 'Generate responsive landing pages with AI, save reusable themes & outputs, embed CRM web forms, publish live, or export HTML/ZIP.',
            'icon'          => 'landing_page_builder',
            'config_url'    => '/dashboard/integration/landing_page_builder/',
            'toggle_key'    => 'enable_landing_page_builder',
            'is_active'     => ($configMap['enable_landing_page_builder'] ?? '1') === '1',
            'status_label'  => $lpCount > 0 ? "Active ({$lpCount} Pages)" : (($configMap['enable_landing_page_builder'] ?? '1') === '1' ? 'Active' : 'Available'),
            'is_connected'  => $lpCount > 0 || ($configMap['enable_landing_page_builder'] ?? '1') === '1',
            'is_configured' => $lpCount > 0,
            'features'      => [
                'AI-powered landing page generation & iterative refine',
                'Reusable theme presets + custom saved themes',
                '1-click HTML / ZIP download & live /lp/ publishing'
            ]
        ],
        // Messaging
        [
            'id'            => 'whatsapp_web',
            'slug'          => 'whatsapp_web',
            'title'         => 'WhatsApp Web API',
            'category'      => 'messaging',
            'category_name' => 'Messaging & Chat',
            'description'   => 'Connect your existing WhatsApp by scanning a QR code. Sync incoming customer messages directly into CRM.',
            'icon'          => 'whatsapp',
            'config_url'    => '/dashboard/integration/whatsapp_web/',
            'toggle_key'    => 'enable_whatsapp_web_api',
            'is_active'     => ($configMap['enable_whatsapp_web_api'] ?? '0') === '1',
            'status_label'  => !empty($configMap['whatsapp_web_phone']) ? 'Connected (' . $configMap['whatsapp_web_phone'] . ')' : (($configMap['enable_whatsapp_web_api'] ?? '0') === '1' ? 'Ready to Scan' : 'Available'),
            'is_connected'  => $hasConnectedWaDevice || !empty($configMap['whatsapp_web_phone']),
            'is_configured' => $hasConnectedWaDevice || !empty($configMap['whatsapp_web_phone']),
            'has_connected_device' => $hasConnectedWaDevice,
            'features'      => [
                'Scan QR code with existing WhatsApp',
                'Real-time incoming message sync to CRM',
                'Live two-way WhatsApp chat inbox'
            ]
        ],
        [
            'id'            => 'smtp',
            'slug'          => 'smtp',
            'title'         => 'SMTP Email Server',
            'category'      => 'messaging',
            'category_name' => 'Messaging & Email',
            'description'   => 'Route outgoing notifications, invoices, receipts, and team alerts through your authenticated SMTP mail server.',
            'icon'          => 'smtp',
            'config_url'    => '/dashboard/integration/smtp/',
            'toggle_key'    => 'enable_smtp_email',
            'is_active'     => ($configMap['enable_smtp_email'] ?? '1') === '1',
            'status_label'  => !empty($configMap['email_smtp_host']) ? 'Configured' : 'Default Active',
            'is_connected'  => !empty($configMap['email_smtp_host']),
            'is_configured' => !empty($configMap['email_smtp_host']),
            'features'      => [
                'Custom outgoing mail host & TLS/SSL encryption',
                'SPF/DKIM compatible sender identity & reply-to',
                'Instant diagnostic test email dispatcher'
            ]
        ],
        // Single Active Payment Gateways
        [
            'id'            => 'razorpay',
            'slug'          => 'razorpay',
            'title'         => 'Razorpay Gateway',
            'category'      => 'payments',
            'category_name' => 'Payments & Banking',
            'description'   => 'Collect online credit/debit card, netbanking, and EMI payments with automatic invoice generation and booking status updates.',
            'icon'          => 'razorpay',
            'config_url'    => '/dashboard/integration/razorpay/',
            'toggle_key'    => 'enable_razorpay',
            'is_active'     => ($activePgFound === 'razorpay'),
            'status_label'  => ($activePgFound === 'razorpay') ? (!empty($configMap['razorpay_key_id']) ? 'Live' : 'Active') : (!empty($configMap['razorpay_key_id']) ? 'Configured' : 'Disabled'),
            'is_connected'  => true,
            'features'      => [
                'Dynamic booking payment links with expiry',
                'Auto-reconcile booking milestone status',
                'Instant automated receipt & GST invoice PDF'
            ]
        ],
        [
            'id'            => 'instamojo',
            'slug'          => 'instamojo',
            'title'         => 'Instamojo Gateway',
            'category'      => 'payments',
            'category_name' => 'Payments & Banking',
            'description'   => 'Collect online debit/credit card, netbanking, and UPI payments with instant settlement and automated receipts.',
            'icon'          => 'instamojo',
            'config_url'    => '/dashboard/integration/instamojo/',
            'toggle_key'    => 'enable_instamojo',
            'is_active'     => ($activePgFound === 'instamojo'),
            'status_label'  => ($activePgFound === 'instamojo') ? (!empty($configMap['instamojo_api_key']) ? 'Live' : 'Active') : (!empty($configMap['instamojo_api_key']) ? 'Configured' : 'Disabled'),
            'is_connected'  => true,
            'features'      => [
                'Multi-channel payment link creation',
                'Automated webhook status reconciliations',
                'Convenience fee and GST invoice handling'
            ]
        ],
        [
            'id'            => 'sabpaisa',
            'slug'          => 'sabpaisa',
            'title'         => 'SabPaisa Gateway',
            'category'      => 'payments',
            'category_name' => 'Payments & Banking',
            'description'   => 'Unified payment gateway supporting multi-banking aggregator channels, offline cash counters, UPI, and cards.',
            'icon'          => 'sabpaisa',
            'config_url'    => '/dashboard/integration/sabpaisa/',
            'toggle_key'    => 'enable_sabpaisa',
            'is_active'     => ($activePgFound === 'sabpaisa'),
            'status_label'  => ($activePgFound === 'sabpaisa') ? (!empty($configMap['sabpaisa_client_code']) ? 'Live' : 'Active') : (!empty($configMap['sabpaisa_client_code']) ? 'Configured' : 'Disabled'),
            'is_connected'  => true,
            'features'      => [
                '1.4M+ physical cash collection counters',
                'Multi-bank netbanking and dynamic UPI',
                'AES encrypted transaction verification'
            ]
        ],
        [
            'id'            => 'phonepe',
            'slug'          => 'phonepe',
            'title'         => 'PhonePe Gateway',
            'category'      => 'payments',
            'category_name' => 'Payments & Banking',
            'description'   => 'Integrate PhonePe Standard Checkout with zero friction, automated UPI Intent flow, and card processing.',
            'icon'          => 'phonepe',
            'config_url'    => '/dashboard/integration/phonepe/',
            'toggle_key'    => 'enable_phonepe',
            'is_active'     => ($activePgFound === 'phonepe'),
            'status_label'  => ($activePgFound === 'phonepe') ? (!empty($configMap['phonepe_merchant_id']) ? 'Live' : 'Active') : (!empty($configMap['phonepe_merchant_id']) ? 'Configured' : 'Disabled'),
            'is_connected'  => true,
            'features'      => [
                'Seamless zero-redirect UPI Intent flow',
                'Instant QR code on desktop checkout',
                'SHA-256 HMAC cryptographic signature'
            ]
        ],
        [
            'id'            => 'worldline',
            'slug'          => 'worldline',
            'title'         => 'Worldline (Ingenico)',
            'category'      => 'payments',
            'category_name' => 'Payments & Banking',
            'description'   => 'Enterprise multi-currency global payments gateway supporting Cards, Net Banking, e-Mandates, and SHA-512 validation.',
            'icon'          => 'worldline',
            'config_url'    => '/dashboard/integration/worldline/',
            'toggle_key'    => 'enable_worldline',
            'is_active'     => ($activePgFound === 'worldline'),
            'status_label'  => ($activePgFound === 'worldline') ? (!empty($configMap['worldline_merchant_code']) ? 'Live' : 'Active') : (!empty($configMap['worldline_merchant_code']) ? 'Configured' : 'Disabled'),
            'is_connected'  => true,
            'features'      => [
                'Enterprise Tier-1 multi-bank routing',
                'Domestic and international credit cards',
                'Automated settlement reconciliation feeds'
            ]
        ],
        [
            'id'            => 'payu',
            'slug'          => 'payu',
            'title'         => 'PayU Gateway',
            'category'      => 'payments',
            'category_name' => 'Payments & Banking',
            'description'   => 'Seamless checkout experience supporting Credit/Debit cards, Net Banking across 50+ banks, UPI QR, and PayLater.',
            'icon'          => 'payu',
            'config_url'    => '/dashboard/integration/payu/',
            'toggle_key'    => 'enable_payu',
            'is_active'     => ($activePgFound === 'payu'),
            'status_label'  => ($activePgFound === 'payu') ? (!empty($configMap['payu_merchant_key']) ? 'Live' : 'Active') : (!empty($configMap['payu_merchant_key']) ? 'Configured' : 'Disabled'),
            'is_connected'  => true,
            'features'      => [
                'Industry-leading payment success rates',
                'One-click saved cards and native OTP',
                'Seamless split settlement for tour vendors'
            ]
        ],
        [
            'id'            => 'phi_commerce',
            'slug'          => 'phi_commerce',
            'title'         => 'Phi Commerce (PayPhi)',
            'category'      => 'payments',
            'category_name' => 'Payments & Banking',
            'description'   => 'Omni-channel payment gateway solution providing unified checkout across POS, Payment Links, UPI, and Cards.',
            'icon'          => 'phicommerce',
            'config_url'    => '/dashboard/integration/phi_commerce/',
            'toggle_key'    => 'enable_phi_commerce',
            'is_active'     => ($activePgFound === 'phi_commerce'),
            'status_label'  => ($activePgFound === 'phi_commerce') ? (!empty($configMap['phi_commerce_merchant_id']) ? 'Live' : 'Active') : (!empty($configMap['phi_commerce_merchant_id']) ? 'Configured' : 'Disabled'),
            'is_connected'  => true,
            'features'      => [
                'Omni-channel payment link & QR dispatch',
                'Real-time fraud screening and monitoring',
                'Dynamic multi-currency conversion (DCC)'
            ]
        ],
        [
            'id'            => 'cashfree',
            'slug'          => 'cashfree',
            'title'         => 'Cashfree Payments',
            'category'      => 'payments',
            'category_name' => 'Payments & Banking',
            'description'   => 'High-speed payments suite offering Seamless Checkout, Auto-collect virtual accounts, and Instant Vendor Payouts.',
            'icon'          => 'cashfree',
            'config_url'    => '/dashboard/integration/cashfree/',
            'toggle_key'    => 'enable_cashfree',
            'is_active'     => ($activePgFound === 'cashfree'),
            'status_label'  => ($activePgFound === 'cashfree') ? (!empty($configMap['cashfree_app_id']) ? 'Live' : 'Active') : (!empty($configMap['cashfree_app_id']) ? 'Configured' : 'Disabled'),
            'is_connected'  => true,
            'features'      => [
                'Auto-collect virtual bank account numbers',
                '120+ payment modes & instant settlements',
                'Automated multi-vendor commission splits'
            ]
        ],
        // Independent UPI Dynamic QR (Not mutually exclusive with payment gateways)
        [
            'id'            => 'upi',
            'slug'          => 'upi',
            'title'         => 'UPI & Dynamic QR Code',
            'category'      => 'payments',
            'category_name' => 'Payments & Banking',
            'description'   => 'Generate dynamic NPCI-compliant UPI QR codes on quotations and vouchers for direct zero-surcharge bank remittances.',
            'icon'          => 'upi',
            'config_url'    => '/dashboard/integration/upi/',
            'toggle_key'    => 'enable_upi',
            'is_active'     => ($configMap['enable_upi'] ?? '1') === '1',
            'status_label'  => !empty($configMap['upi_details']) ? 'Active' : 'Configured',
            'is_connected'  => true,
            'features'      => [
                'Zero gateway fee direct bank transfers',
                'Dynamic amount-encoded UPI QR generation',
                'Compatible with GPay, PhonePe, Paytm, BHIM'
            ]
        ],
        // Developer & Automation
        [
            'id'            => 'workflows',
            'slug'          => 'workflows',
            'title'         => 'Automation Workflows',
            'category'      => 'developer',
            'category_name' => 'Visual Automation & Flowcharts',
            'description'   => 'Build visual drag-and-drop automation pipelines like Make.com: connect multi-channel triggers, lead routing, smart WhatsApp concierges, and instant quotes.',
            'icon'          => 'workflows',
            'config_url'    => '/dashboard/integration/workflows/',
            'toggle_key'    => 'enable_workflows',
            'is_active'     => ($configMap['enable_workflows'] ?? '1') === '1',
            'status_label'  => 'Active',
            'is_connected'  => true,
            'features'      => [
                'Make.com-style visual flowchart builder',
                'Multi-channel triggers, actions & conditional branching',
                'Instant customer simulation & execution logs'
            ]
        ],
        [
            'id'            => 'webhooks',
            'slug'          => 'webhooks',
            'title'         => 'Custom CRM Webhooks',
            'category'      => 'developer',
            'category_name' => 'Developer & Webhooks',
            'description'   => 'Stream real-time lead and booking payloads to external endpoints, Zapier, Make, and backend microservices.',
            'icon'          => 'webhooks',
            'config_url'    => '/dashboard/integration/webhooks/',
            'toggle_key'    => 'enable_webhooks',
            'is_active'     => ($configMap['enable_webhooks'] ?? '1') === '1',
            'status_label'  => (!empty($configMap['webhook_lead_created_url']) || !empty($configMap['webhook_payment_received_url']) || !empty($configMap['webhook_tour_booked_url'])) ? 'Configured' : 'Available',
            'is_connected'  => (!empty($configMap['webhook_lead_created_url']) || !empty($configMap['webhook_payment_received_url']) || !empty($configMap['webhook_tour_booked_url'])),
            'features'      => [
                'Live outbound triggers for leads & bookings',
                'HMAC SHA-256 webhook secret verification',
                'Plug-and-play Zapier & Make integration'
            ]
        ],
        [
            'id'            => 'chatgpt',
            'slug'          => 'chatgpt',
            'title'         => 'Connect with ChatGPT API',
            'category'      => 'developer',
            'category_name' => 'AI & Automation',
            'description'   => 'Paste your own OpenAI ChatGPT API key to replace the default platform ChatGPT API for AI itinerary generation and smart tools.',
            'icon'          => 'chatgpt',
            'config_url'    => '/dashboard/integration/chatgpt/',
            'toggle_key'    => 'enable_chatgpt_api',
            'is_active'     => ($configMap['enable_chatgpt_api'] ?? '0') === '1',
            'status_label'  => ($configMap['enable_chatgpt_api'] ?? '0') === '1'
                ? (!empty(trim((string)($configMap['chatgpt_custom_api_key'] ?? ''))) ? 'Custom Key Active' : 'Needs API Key')
                : (!empty(trim((string)($configMap['chatgpt_custom_api_key'] ?? ''))) ? 'Configured · Paused' : 'Available'),
            'is_connected'  => !empty(trim((string)($configMap['chatgpt_custom_api_key'] ?? ''))),
            'is_configured' => !empty(trim((string)($configMap['chatgpt_custom_api_key'] ?? ''))),
            'features'      => [
                'Use your own OpenAI API key & billing',
                'Replaces default ChatGPT API automatically',
                'Live API key verification & model selector'
            ]
        ]
    ];

    if (isset($site_access_type) && $site_access_type === 'digital_marketing') {
        $plugins = array_values(array_filter($plugins, function ($p) {
            return ($p['category'] ?? '') !== 'payments';
        }));
    }

    foreach ($plugins as &$pluginItem) {
        $slug      = (string) ($pluginItem['slug'] ?? '');
        $tKey      = (string) ($pluginItem['toggle_key'] ?? '');
        $isAct     = !empty($pluginItem['is_active']);
        $isPg      = isset($paymentGateways[$slug]);
        $isCfg     = $isPg
            ? !empty($pgConfiguredMap[$slug])
            : (isset($pluginItem['is_configured']) ? (bool) $pluginItem['is_configured'] : !empty($pluginItem['is_connected']));

        if ($slug === 'upi') {
            $isCfg = !empty($configMap['upi_details']);
        } elseif ($slug === 'webhooks') {
            $isCfg = (!empty($configMap['webhook_lead_created_url']) || !empty($configMap['webhook_payment_received_url']) || !empty($configMap['webhook_tour_booked_url']));
        } elseif ($slug === 'workflows') {
            $isCfg = $isAct;
        }

        $pluginItem['is_payment_gateway'] = $isPg;
        $pluginItem['is_configured']      = $isCfg;
        $pluginItem['is_installed']       = $isPg
            ? ($isAct || $isCfg)
            : ($isAct || $isCfg || ($tKey !== '' && array_key_exists($tKey, $configMap)));
        $pluginItem['icon_url']           = $iconUrlMap[$slug] ?? '';
    }
    unset($pluginItem);

    echo json_encode([
        'status'  => 'success',
        'plugins' => $plugins
    ]);
    exit;
}

// --------------------------------------------------------------------------
// 2. POST / PUT: Toggle Plugin Active State
// --------------------------------------------------------------------------
if ($method === 'POST' || $method === 'PUT') {
    $rawInput = file_get_contents('php://input');
    $jsonData = json_decode($rawInput, true) ?? [];
    $data = !empty($_POST) ? $_POST : $jsonData;

    $pluginSlug = trim($data['plugin_slug'] ?? ($data['slug'] ?? ''));
    $toggleKey  = trim($data['toggle_key'] ?? '');
    $isActive   = isset($data['is_active']) ? (int)$data['is_active'] : (isset($data['active']) ? (int)$data['active'] : 1);

    if (empty($toggleKey)) {
        $slugMap = array_merge([
            'facebook'            => 'enable_facebook_lead_ads',
            'whatsapp_web'        => 'enable_whatsapp_web_api',
            'google_ads'          => 'enable_google_ads',
            'web_forms'           => 'enable_web_forms',
            'social_video_hub'     => 'enable_social_video_hub',
            'landing_page_builder' => 'enable_landing_page_builder',
            'smtp'                 => 'enable_smtp_email',
            'upi'                 => 'enable_upi',
            'webhooks'            => 'enable_webhooks',
            'workflows'           => 'enable_workflows',
            'chatgpt'             => 'enable_chatgpt_api'
        ], $paymentGateways);
        $toggleKey = $slugMap[$pluginSlug] ?? '';
    }

    if (isset($site_access_type) && $site_access_type === 'digital_marketing') {
        if (in_array($pluginSlug, array_keys($paymentGateways), true) || in_array($toggleKey, array_values($paymentGateways), true) || $pluginSlug === 'upi' || $toggleKey === 'enable_upi') {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'msg'    => 'Access denied: Digital marketing team cannot modify payment gateways.'
            ]);
            exit;
        }
    }

    if (empty($toggleKey)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'msg'    => 'Invalid plugin or toggle key specified.'
        ]);
        exit;
    }

    $valStr = $isActive === 1 ? '1' : '0';
    $escKey = mysqli_real_escape_string($connection, $toggleKey);

    $sql = "INSERT INTO " . TABLE_PREFIX . "site_configuration 
            (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status)
            VALUES ({$siteId}, '{$escKey}', '{$valStr}', 1)
            ON DUPLICATE KEY UPDATE site_configuration_value = '{$valStr}', site_configuration_status = 1";

    $ok = mysqli_query($connection, $sql);

    $deactivatedSlugs = [];

    // If a Payment Gateway is activated, deactivate all OTHER payment gateways (Mutually Exclusive)
    if ($ok && $isActive === 1 && isset($paymentGateways[$pluginSlug])) {
        // Set pg_name to this payment gateway
        $escPg = mysqli_real_escape_string($connection, $pluginSlug);
        mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "site_configuration 
            (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status)
            VALUES ({$siteId}, 'pg_name', '{$escPg}', 1)
            ON DUPLICATE KEY UPDATE site_configuration_value = '{$escPg}', site_configuration_status = 1");

        // Deactivate all other payment gateways
        foreach ($paymentGateways as $otherSlug => $otherKey) {
            if ($otherSlug !== $pluginSlug) {
                $escOtherKey = mysqli_real_escape_string($connection, $otherKey);
                mysqli_query($connection, "INSERT INTO " . TABLE_PREFIX . "site_configuration 
                    (site_configuration_site_id, site_configuration_key, site_configuration_value, site_configuration_status)
                    VALUES ({$siteId}, '{$escOtherKey}', '0', 1)
                    ON DUPLICATE KEY UPDATE site_configuration_value = '0', site_configuration_status = 1");
                $deactivatedSlugs[] = $otherSlug;
            }
        }
    }

    if ($ok) {
        $stateWord = $isActive === 1 ? 'activated' : 'deactivated';
        $resPayload = [
            'status'            => 'success',
            'msg'               => "Integration {$stateWord} successfully.",
            'is_active'         => $isActive === 1,
            'is_payment_gateway'=> isset($paymentGateways[$pluginSlug]),
            'active_slug'       => $pluginSlug,
            'deactivated_slugs' => $deactivatedSlugs
        ];
        if ($pluginSlug === 'chatgpt' || $toggleKey === 'enable_chatgpt_api') {
            $chatGptHelperPath = (defined('ROOT') ? ROOT : dirname(__DIR__, 3)) . '/lib/modules/chatgpt.php';
            if (file_exists($chatGptHelperPath)) {
                require_once $chatGptHelperPath;
                iswSyncChatGptConfigState($connection, $siteId, $isActive === 1);
            }
        }
        if ($pluginSlug === 'whatsapp_web') {
            $chkDevQ = @mysqli_query($connection, "SELECT device_id FROM " . TABLE_PREFIX . "whatsapp_device WHERE device_site_id = {$siteId} AND device_status = 'connected' LIMIT 1");
            $resPayload['has_connected_device'] = ($chkDevQ && mysqli_num_rows($chkDevQ) > 0);
        }
        echo json_encode($resPayload);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'msg'    => 'Database error updating plugin status.'
        ]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'msg' => 'Method not allowed.']);
