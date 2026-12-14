<?php

/**
 * Read Notifications & CRM Email Log Database Schema Initializer
 * Path: /api/v3/notifications/schema.php
 */

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    http_response_code(403);
    exit;
}

function initReadNotificationsSchema($connection)
{
    static $initialized = false;
    if ($initialized || !$connection) {
        return true;
    }

    $prefix = defined('TABLE_PREFIX') ? TABLE_PREFIX : 'isw_';

    // 1. Outbound CRM Email Log (correlates ZeptoMail Open Webhooks to Leads & Agents)
    $emailLogSql = "CREATE TABLE IF NOT EXISTS `{$prefix}crm_email_log` (
        `email_log_id` BIGINT(20) NOT NULL AUTO_INCREMENT,
        `email_site_id` BIGINT(20) NOT NULL,
        `email_lead_id` BIGINT(20) NOT NULL DEFAULT 0,
        `email_agent_id` BIGINT(20) NOT NULL DEFAULT 0,
        `email_recipient` VARCHAR(255) NOT NULL,
        `email_subject` VARCHAR(500) NOT NULL DEFAULT '',
        `email_category` VARCHAR(50) NOT NULL DEFAULT 'crm',
        `email_client_ref` VARCHAR(100) NOT NULL,
        `email_zepto_request_id` VARCHAR(160) DEFAULT NULL,
        `email_status` ENUM('sent', 'opened') NOT NULL DEFAULT 'sent',
        `email_first_opened_at` DATETIME DEFAULT NULL,
        `email_last_opened_at` DATETIME DEFAULT NULL,
        `email_open_count` INT(11) NOT NULL DEFAULT 0,
        `email_sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`email_log_id`),
        UNIQUE KEY `uq_client_ref` (`email_client_ref`),
        INDEX `idx_site_req` (`email_site_id`, `email_zepto_request_id`),
        INDEX `idx_site_recip` (`email_site_id`, `email_recipient`, `email_sent_at`),
        INDEX `idx_recip_sent` (`email_recipient`, `email_sent_at`),
        INDEX `idx_lead` (`email_lead_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    try {
        @mysqli_query($connection, $emailLogSql);
    } catch (\Throwable $e) {
    }

    // 2. Agent Read Notifications (unified feed for Email Open & WhatsApp Read alerts)
    $notifSql = "CREATE TABLE IF NOT EXISTS `{$prefix}agent_read_notification` (
        `notif_id` BIGINT(20) NOT NULL AUTO_INCREMENT,
        `notif_site_id` BIGINT(20) NOT NULL,
        `notif_target_user_id` BIGINT(20) NOT NULL DEFAULT 0,
        `notif_lead_id` BIGINT(20) NOT NULL DEFAULT 0,
        `notif_chat_id` BIGINT(20) NOT NULL DEFAULT 0,
        `notif_channel` ENUM('email', 'whatsapp') NOT NULL,
        `notif_source_ref` VARCHAR(120) NOT NULL,
        `notif_customer_name` VARCHAR(180) NOT NULL DEFAULT '',
        `notif_customer_contact` VARCHAR(180) NOT NULL DEFAULT '',
        `notif_title` VARCHAR(255) NOT NULL,
        `notif_preview_text` VARCHAR(500) NOT NULL DEFAULT '',
        `notif_event_count` INT(11) NOT NULL DEFAULT 1,
        `notif_target_url` VARCHAR(500) NOT NULL DEFAULT '/dashboard/leads/list/',
        `notif_is_read` TINYINT(1) NOT NULL DEFAULT 0,
        `notif_read_at` DATETIME DEFAULT NULL,
        `notif_last_event_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `notif_created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`notif_id`),
        INDEX `idx_site_user_read` (`notif_site_id`, `notif_target_user_id`, `notif_is_read`, `notif_last_event_at`),
        INDEX `idx_burst_lookup` (`notif_site_id`, `notif_channel`, `notif_target_user_id`, `notif_chat_id`, `notif_last_event_at`),
        INDEX `idx_source_ref` (`notif_site_id`, `notif_channel`, `notif_source_ref`),
        INDEX `idx_lead_id` (`notif_site_id`, `notif_lead_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    try {
        @mysqli_query($connection, $notifSql);
    } catch (\Throwable $e) {
    }

    // 3. Safely add message_read_at on whatsapp_message if the table exists
    try {
        $waTblCheck = @mysqli_query($connection, "SHOW TABLES LIKE '{$prefix}whatsapp_message'");
        if ($waTblCheck && mysqli_num_rows($waTblCheck) > 0) {
            $colCheck = @mysqli_query($connection, "SHOW COLUMNS FROM `{$prefix}whatsapp_message` LIKE 'message_read_at'");
            if ($colCheck && mysqli_num_rows($colCheck) === 0) {
                @mysqli_query($connection, "ALTER TABLE `{$prefix}whatsapp_message` ADD COLUMN `message_read_at` DATETIME DEFAULT NULL AFTER `message_status`");
            }
        }
    } catch (\Throwable $e) {
    }

    $initialized = true;
    return true;
}
