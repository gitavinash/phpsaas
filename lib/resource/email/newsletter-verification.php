<?php

/**
 * Newsletter Subscription Verification Email Template
 * Path: /lib/resource/email/newsletter-verification.php
 */

$themeColor = defined('SITE_THEME_COLOUR') && !empty(SITE_THEME_COLOUR)
    ? SITE_THEME_COLOUR
    : (defined('SITE_THEME_COLOR') && !empty(SITE_THEME_COLOR) ? SITE_THEME_COLOR : '#3b4e3e');
$siteNameRaw = defined('SITE_NAME') && !empty(SITE_NAME)
    ? html_entity_decode((string) SITE_NAME, ENT_QUOTES, 'UTF-8')
    : 'Our Newsletter';
$siteName = htmlspecialchars($siteNameRaw, ENT_QUOTES, 'UTF-8');
$safeUrl = htmlspecialchars((string) ($verificationURL ?? ''), ENT_QUOTES, 'UTF-8');
$safeEmail = htmlspecialchars((string) ($email ?? ''), ENT_QUOTES, 'UTF-8');
$ttlMinutes = isset($ttlMinutes) ? max(1, (int) $ttlMinutes) : (int) ceil((defined('VERIFY_TTL') ? VERIFY_TTL : 600) / 60);

$subject = "Confirm your newsletter subscription - {$siteNameRaw}";

include __DIR__ . '/header.php';

$email_body = "
<table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='border-collapse: collapse; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif;'>
    <tr>
        <td style='padding: 10px 0 16px 0; text-align: left;'>
            <div style='display: inline-block; background-color: {$themeColor}15; color: {$themeColor}; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; padding: 5px 14px; border-radius: 20px; margin-bottom: 12px; border: 1px solid {$themeColor}30;'>
                Newsletter Verification
            </div>
            <h1 style='margin: 0 0 10px 0; font-size: 22px; font-weight: 700; color: #0f172a; line-height: 1.3;'>
                Confirm your subscription
            </h1>
            <p style='margin: 0 0 14px 0; font-size: 14.5px; color: #475569; line-height: 1.6;'>
                Thank you for subscribing to <strong>{$siteName}</strong> using <strong>{$safeEmail}</strong>.
            </p>
            <p style='margin: 0 0 22px 0; font-size: 14px; color: #475569; line-height: 1.6;'>
                Please verify your email address below so we can send you seasonal updates, announcements, and new event releases.
            </p>
        </td>
    </tr>

    <tr>
        <td style='padding: 4px 0 24px 0; text-align: center;'>
            <a href='{$safeUrl}' target='_blank' rel='noopener noreferrer' style='display: inline-block; background-color: {$themeColor}; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; letter-spacing: 0.02em; padding: 14px 30px; border-radius: 8px;'>
                Verify Subscription
            </a>
        </td>
    </tr>

    <tr>
        <td style='padding: 0 0 20px 0;'>
            <table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px;'>
                <tr>
                    <td style='font-size: 12.5px; color: #475569; line-height: 1.55; word-break: break-all;'>
                        <strong>Link not working?</strong> Copy and paste this URL into your browser:<br />
                        <a href='{$safeUrl}' target='_blank' style='color: {$themeColor}; text-decoration: underline;'>{$safeUrl}</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    <tr>
        <td style='padding: 0 0 16px 0;'>
            <table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='background: #fffbeb; border: 1px solid #fef3c7; border-radius: 8px; padding: 12px 16px;'>
                <tr>
                    <td style='font-size: 13px; color: #92400e; line-height: 1.5;'>
                        <strong>Note:</strong> This verification link expires in <strong>{$ttlMinutes} minutes</strong>.
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    <tr>
        <td style='padding: 0 0 10px 0;'>
            <p style='margin: 0; font-size: 12.5px; color: #94a3b8; line-height: 1.5;'>
                If you did not sign up for this newsletter, you can safely ignore this email and no messages will be sent.
            </p>
        </td>
    </tr>
</table>
";

$suppressAutoSend = true;
include __DIR__ . '/footer.php';
