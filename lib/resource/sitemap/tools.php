<?php

    echo "<?xml version='1.0' encoding='UTF-8'?><?xml-stylesheet type='text/xsl' href='".str_replace(ROOT, '', RESOURCE)."sitemap/stylesheet/inner-style.xsl' ?>
    <urlset xmlns:xsi='http://www.w3.org/2001/XMLSchema-instance' xsi:schemaLocation='http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd' xmlns='http://www.sitemaps.org/schemas/sitemap/0.9'>";

    $toolPaths = [
        ['path' => '/tools/', 'priority' => '0.9'],
        ['path' => '/tools/qr-code-generator/', 'priority' => '0.9'],
        ['path' => '/tools/utm-builder/', 'priority' => '0.9'],
        ['path' => '/tools/google-review-card/', 'priority' => '0.9'],
        ['path' => '/tools/email-signature-generator/', 'priority' => '0.9'],
        ['path' => '/tools/roas-cpl-calculator/', 'priority' => '0.9'],
        ['path' => '/tools/whatsapp-template-formatter/', 'priority' => '0.9'],
        ['path' => '/tools/whatsapp-link-generator/', 'priority' => '0.9'],
        ['path' => '/tools/url-shortener/', 'priority' => '0.9'],
        ['path' => '/tools/upi-payment-qr-generator/', 'priority' => '0.9'],
        ['path' => '/tools/gst-margin-calculator/', 'priority' => '0.9'],
        ['path' => '/tools/invoice-generator/', 'priority' => '0.9'],
    ];

    $todayDate = date('Y-m-d');
    $baseSiteUrl = defined('SITE_URL') ? rtrim((string) SITE_URL, '/') : '';

    foreach ($toolPaths as $toolEntry) {
        echo "
        <url>
            <loc>" . htmlspecialchars($baseSiteUrl . $toolEntry['path'], ENT_XML1, 'UTF-8') . "</loc>
            <lastmod>{$todayDate}</lastmod>
            <changefreq>weekly</changefreq>
            <priority>{$toolEntry['priority']}</priority>
        </url>";
    }

echo "
</urlset>";
