<?php

/**
 * Standalone AI Landing Page App — Generic Page Fallback
 * Path: /app/landing_page/visitor/default/desktop/page.php
 */

$rootDir = defined('ROOT') ? rtrim((string) ROOT, '/') : dirname(__DIR__, 4);
if (file_exists($rootDir . '/router/landing-page.php')) {
    require_once $rootDir . '/router/landing-page.php';
}
