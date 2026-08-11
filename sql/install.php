<?php
/**
 * Create ps_nexerapay_transaction table.
 * Included by NexeraPay::install().
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

$sql = [];

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'nexerapay_transaction` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_order` INT(11) UNSIGNED NOT NULL DEFAULT 0,
    `id_cart` INT(11) UNSIGNED NOT NULL DEFAULT 0,
    `nexera_payment_id` VARCHAR(191) NOT NULL DEFAULT "",
    `reference` VARCHAR(64) NOT NULL DEFAULT "",
    `status` VARCHAR(32) NOT NULL DEFAULT "pending",
    `method` VARCHAR(32) NOT NULL DEFAULT "",
    `amount` BIGINT NOT NULL DEFAULT 0,
    `currency` VARCHAR(8) NOT NULL DEFAULT "",
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_payment_id` (`nexera_payment_id`),
    KEY `idx_reference` (`reference`),
    KEY `idx_id_order` (`id_order`),
    KEY `idx_id_cart` (`id_cart`),
    KEY `idx_status` (`status`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

foreach ($sql as $query) {
    if (!Db::getInstance()->execute($query)) {
        return false;
    }
}

return true;
