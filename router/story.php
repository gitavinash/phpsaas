<?php

/**
 * Public Shareable Year Recap ("Web Story") Router
 * Handles public viewing of signed Web Story recaps without admin login.
 * Endpoints:
 *   /story/{token}/
 *   /recap/{token}/
 * Optional Query Params:
 *   ?slide={0-based_index}
 */

$docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : (defined('ROOT') ? ROOT : realpath(__DIR__ . '/../'));

$rawToken = '';
if (!empty($urlStructure[1])) {
    $rawToken = trim((string) $urlStructure[1]);
} elseif (!empty($_GET['token'])) {
    $rawToken = trim((string) $_GET['token']);
}

$_GET['token'] = $rawToken;

require_once $docRoot . '/api/v3/dashboard/public-story.php';
